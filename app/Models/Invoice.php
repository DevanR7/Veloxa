<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Models\Setting;
use App\Models\InvoiceReturn;

class Invoice extends Model
{
    use HasFactory, LogsActivity, Tenantable;

    protected $primaryKey = 'invoice_id';

    protected $fillable = [
        'branch_id', 'client_id', 'user_id_sales', 'invoice_number',
        'order_date', 'due_date', 'subtotal', 'discount_percentage',
        'discount_amount', 'total_amount', 'amount_paid', 'status', 
        'delivery_status', 'pending_snap_token', 'pending_snap_order_id', 'pending_snap_expires_at',
        'notes', 'total_coly', 'apply_disc_fee', 'disc_fee_percent',
        'disc_fee_amount', 'apply_rounding_discount', 'rounding_discount_amount',
        'use_custom_dpp_factor', 'custom_dpp_factor', 'taxable_amount',
        'dpp', 'ppn', 'tax_id' // <-- TAMBAHKAN tax_id DI SINI
    ];

    protected $casts = [
        'order_date' => 'date', 'due_date' => 'date', 'total_amount' => 'float',
        'subtotal' => 'float', 'discount_percentage' => 'float', 'discount_amount' => 'float',
        'amount_paid' => 'float', 'pending_snap_expires_at' => 'datetime',
        'disc_fee_percent' => 'float', 'disc_fee_amount' => 'float',
        'rounding_discount_amount' => 'float', 'custom_dpp_factor' => 'float',
        'taxable_amount' => 'float', 'dpp' => 'float', 'ppn' => 'float',
        'apply_disc_fee' => 'boolean', 'apply_rounding_discount' => 'boolean',
        'use_custom_dpp_factor' => 'boolean',
    ];

    protected $appends = [
        'remaining_balance',
        'real_remaining_balance',
        'available_overpayment'
    ];

    // --- RELASI ---
    public function client(): BelongsTo { return $this->belongsTo(Client::class, 'client_id', 'client_id'); }
    public function sales(): BelongsTo { return $this->belongsTo(User::class, 'user_id_sales', 'user_id'); }
    public function items(): HasMany { return $this->hasMany(InvoiceItem::class, 'invoice_id', 'invoice_id'); }
    
    // GANTI RELASI TAX MENJADI BELONGS TO SINGLE
    public function tax(): BelongsTo { return $this->belongsTo(Tax::class, 'tax_id', 'id'); }
    
    public function payments(): HasMany { return $this->hasMany(Payment::class, 'invoice_id', 'invoice_id'); }
    public function returns(): HasMany { return $this->hasMany(InvoiceReturn::class, 'invoice_id', 'invoice_id'); }
    public function deductingReturns(): HasMany { return $this->hasMany(InvoiceReturn::class, 'invoice_id', 'invoice_id')->where('return_handling_type', 'deduct_invoice'); }
    public function adjustments(): HasMany { return $this->hasMany(InvoiceAdjustment::class, 'invoice_id', 'invoice_id'); }
    public function additionalCosts(): HasMany { return $this->hasMany(InvoiceAdditionalCost::class, 'invoice_id', 'invoice_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class, 'branch_id'); }

    // --- KALKULASI DELTA (SAMA SEPERTI SEBELUMNYA) ---
    public function getRemainingBalanceAttribute(): float {
        $total = $this->total_amount; 
        if ($this->relationLoaded('adjustments')) {
            $totalAdjustments = $this->adjustments->where('is_calculation_adjustment', true) 
                ->filter(fn($adj) => !str_starts_with($adj->reason, 'System: Pindah overpayment'))
                ->reduce(fn ($carry, $adj) => $carry + ($adj->type === 'debit_note' ? $adj->amount : -$adj->amount), 0);
        } else {
            $totalDebit = $this->adjustments()->where('is_calculation_adjustment', true)->where('type', 'debit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')->sum('amount');
            $totalCredit = $this->adjustments()->where('is_calculation_adjustment', true)->where('type', 'credit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')->sum('amount');
            $totalAdjustments = $totalDebit - $totalCredit;
        }
        $totalReturns = $this->relationLoaded('deductingReturns') ? $this->deductingReturns->sum('total_amount') : $this->deductingReturns()->sum('total_amount');
        $netObligation = $total + $totalAdjustments - $totalReturns;
        $totalPaid = $this->payments()->where('status', 'completed')->sum('amount');
        return round($netObligation - $totalPaid, 2);
    }

    public function getRealRemainingBalanceAttribute(): float {
        $refunded = $this->total_refunded ?? 0;
        return round($this->remaining_balance + $refunded, 2);
    }

    public function getAvailableOverpaymentAttribute(): float {
        $realBalance = $this->real_remaining_balance;
        return $realBalance < -0.01 ? abs($realBalance) : 0;
    }

    public function updatePaymentStatus() {
        if ($this->status == 'cancelled') return;
        $totalPaid = $this->payments()->where('status', 'completed')->sum('amount');
        $sisaTagihan = $this->real_remaining_balance; 
        
        if ($sisaTagihan <= 0.01) { $newStatus = 'paid'; } 
        elseif ($totalPaid > 0.01) { $newStatus = 'partially_paid'; } 
        else { $newStatus = 'unpaid'; }

        if ($this->status != $newStatus || abs($this->amount_paid - $totalPaid) > 0.01) {
            $this->update(['status' => $newStatus, 'amount_paid' => $totalPaid]);
            if ($newStatus === 'paid') {
                $this->update(['pending_snap_token' => null, 'pending_snap_expires_at' => null]);
            }
        }

        if ($newStatus === 'paid') {
            ClientLedger::where('invoice_id', $this->invoice_id)->where('status', 'pending')->where('type', 'credit')->where('reference_type', InvoiceReturn::class)
                ->update(['status' => 'available', 'description' => DB::raw("REPLACE(description, '(Tertahan: Menunggu Pelunasan Invoice)', '(Rilis: Invoice Lunas)')")]);
        } else {
            ClientLedger::where('invoice_id', $this->invoice_id)->where('status', 'available')->where('type', 'credit')->where('reference_type', InvoiceReturn::class)
                ->update(['status' => 'pending', 'description' => DB::raw("CONCAT(REPLACE(description, '(Rilis: Invoice Lunas)', ''), ' (Tertahan: Menunggu Pelunasan Invoice)')")]);
        }
    }

    // =========================================================================
    // GENERATOR NOMOR INVOICE (DENGAN GAP FINDER ALGORITHM)
    // =========================================================================
    public static function generateInvoiceNumber($orderDate, $salesUserId = null, $orderSource = 'sales', $hasTax = false): string
    {
        $date = \Carbon\Carbon::parse($orderDate);
        $yearMonth = $date->format('Ym');
        $year = $date->format('Y');
        $month = $date->format('m');
        
        $counterGroup = 'GENERAL';
        $invoiceSuffix = '';

        if ($salesUserId) {
            $sales = User::find($salesUserId);
            if ($sales && !empty($sales->sales_code)) {
                $code = strtoupper($sales->sales_code);
                $counterGroup = $code;
                $invoiceSuffix = '/' . $code;
            }
        } elseif ($orderSource === 'client') {
            $counterGroup = 'ONLINE';
            $invoiceSuffix = '/OL';
        }

        // --- REGULASI PREFIX PKP VS NON-PKP ---
        $prefixBase = strtoupper(Setting::getValue('prefix_invoice', 'INV'));
        $prefix = $hasTax ? $prefixBase . '-TX' : $prefixBase;
        $counterGroup = $hasTax ? $counterGroup . '_TX' : $counterGroup . '_NTX';

        $hqAlias = strtoupper(Setting::getValue('hq_code_alias', 'HQ'));
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : $hqAlias; 

        return DB::transaction(function() use ($yearMonth, $counterGroup, $year, $month, $invoiceSuffix, $branchId, $branchCode, $prefix) {
            
            // 1. Cari semua nomor yang sudah terpakai di bulan & grup ini (Abaikan yang sudah di-CANC)
            $pattern = "{$prefix}/{$branchCode}/{$year}/{$month}/%";
            
            $existingInvoices = DB::table('invoices')
                ->where('branch_id', $branchId)
                ->where('invoice_number', 'LIKE', $pattern)
                ->where('invoice_number', 'NOT LIKE', '%-CANC%')
                ->pluck('invoice_number');

            $usedSequences = [];
            $prefixString = "{$prefix}/{$branchCode}/{$year}/{$month}/";
            foreach ($existingInvoices as $invNum) {
                if (strpos($invNum, $prefixString) === 0) {
                    $remainder = substr($invNum, strlen($prefixString));
                    if (preg_match('/^(\d{4})/', $remainder, $matches)) {
                        $usedSequences[] = (int) $matches[1];
                    }
                }
            }
            
            // 2. GAP FINDER: Cari angka terkecil mulai dari 1 yang belum ada di $usedSequences
            $nextSequence = 1;
            while (in_array($nextSequence, $usedSequences)) {
                $nextSequence++;
            }

            $sequencePadded = str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
            $invoiceNumber = "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}{$invoiceSuffix}";
            
            // 3. Update tabel counter hanya untuk formalitas pencatatan angka tertinggi
            $counter = DB::table('invoice_counters')
                ->where('branch_id', $branchId)
                ->where('ym', $yearMonth)
                ->where('counter_group', $counterGroup)
                ->lockForUpdate()
                ->first();
                
            if ($counter) {
                if ($nextSequence > $counter->last_sequence) {
                    DB::table('invoice_counters')->where('id', $counter->id)->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                }
            } else {
                DB::table('invoice_counters')->insert([
                    'branch_id' => $branchId,
                    'ym' => $yearMonth, 
                    'counter_group' => $counterGroup, 
                    'last_sequence' => $nextSequence, 
                    'created_at' => now(), 
                    'updated_at' => now()
                ]);
            }

            return $invoiceNumber;
        });
    }
}
