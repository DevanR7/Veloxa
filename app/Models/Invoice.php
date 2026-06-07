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

class Invoice extends Model
{
    use HasFactory, LogsActivity, Tenantable;

    protected $primaryKey = 'invoice_id';

    protected $fillable = [
        'branch_id',
        'client_id',
        'user_id_sales',
        'invoice_number',
        'order_date',
        'due_date',
        'subtotal',
        'discount_percentage',
        'discount_amount',
        'total_amount',
        'amount_paid',
        'status', 
        'delivery_status',
        'pending_snap_token',
        'pending_snap_expires_at',
        'notes',
        'total_coly',
        'apply_disc_fee',
        'disc_fee_percent',
        'disc_fee_amount',
        'apply_rounding_discount',
        'rounding_discount_amount',
        'use_custom_dpp_factor',
        'custom_dpp_factor',
        'taxable_amount',
        'dpp',
        'ppn'
    ];

    protected $casts = [
        'order_date' => 'date',
        'due_date' => 'date',
        'total_amount' => 'float',
        'subtotal' => 'float',
        'discount_percentage' => 'float',
        'discount_amount' => 'float',
        'amount_paid' => 'float',
        'pending_snap_expires_at' => 'datetime',
        'disc_fee_percent' => 'float',
        'disc_fee_amount' => 'float',
        'rounding_discount_amount' => 'float',
        'custom_dpp_factor' => 'float',
        'taxable_amount' => 'float',
        'dpp' => 'float',
        'ppn' => 'float',
        'apply_disc_fee' => 'boolean',
        'apply_rounding_discount' => 'boolean',
        'use_custom_dpp_factor' => 'boolean',
    ];

    // --- RELASI ---

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function sales(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id_sales', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id', 'invoice_id');
    }

    public function taxes()
    {
        return $this->belongsToMany(Tax::class, 'invoice_tax', 'invoice_id', 'tax_id')
                    ->withPivot('name', 'rate', 'amount');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'invoice_id', 'invoice_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturn::class, 'sales_invoice_id', 'invoice_id');
    }

    public function deductingReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class, 'sales_invoice_id', 'invoice_id')
                    ->where('return_handling_type', 'deduct_invoice');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(InvoiceAdjustment::class, 'sales_invoice_id', 'invoice_id');
    }

    public function additionalCosts()
    {
        return $this->hasMany(InvoiceAdditionalCost::class, 'invoice_id', 'invoice_id');
    }

    // --- 3 LAPIS SALDO (DELTA ENGINE FIX) ---

    // 1. Nilai mentah (Digunakan MURNI oleh Mesin Delta Overpayment)
    public function getRemainingBalanceAttribute(): float
    {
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

    // 2. Nilai Real yang dilihat oleh Manusia / UI (Ditambah Refund)
    public function getRealRemainingBalanceAttribute(): float
    {
        $refunded = $this->total_refunded ?? 0;
        return round($this->remaining_balance + $refunded, 2);
    }

    // 3. Sisa Kelebihan Bayar yang BISA dicairkan / Di-refund
    public function getAvailableOverpaymentAttribute(): float
    {
        $realBalance = $this->real_remaining_balance;
        return $realBalance < -0.01 ? abs($realBalance) : 0;
    }

    public function updatePaymentStatus()
    {
        if ($this->status == 'cancelled') return;

        // Hitung total paid aktual yang benar-benar tersimpan di DB
        $totalPaid = $this->payments()->where('status', 'completed')->sum('amount');

        // Gunakan logic real_remaining_balance agar status akurat
        $sisaTagihan = $this->real_remaining_balance;
        
        if ($sisaTagihan <= 0.01) { 
            $newStatus = 'paid';
        } elseif ($totalPaid > 0.01) { 
            $newStatus = 'partially_paid';
        } else {
            $newStatus = 'unpaid';
        }

        // Jika ada perubahan status atau nominal, update ke database
        if ($this->status != $newStatus || abs($this->amount_paid - $totalPaid) > 0.01) {
            $this->update([
                'status' => $newStatus,
                'amount_paid' => $totalPaid
            ]);
            
            // Bersihkan token Midtrans jika lunas
            if ($newStatus === 'paid') {
                $this->update([
                    'pending_snap_token' => null, 
                    'pending_snap_expires_at' => null
                ]);
            }
        }

        // Sinkronisasi Status Deposit Retur
        if ($newStatus === 'paid') {
            // Rilis Deposit Pending
            ClientLedger::where('invoice_id', $this->invoice_id)
                ->where('status', 'pending')
                ->where('type', 'credit')
                ->where('reference_type', SalesReturn::class)
                ->update([
                    'status' => 'available',
                    'description' => DB::raw("REPLACE(description, '(Tertahan: Menunggu Pelunasan Invoice)', '(Rilis: Invoice Lunas)')")
                ]);
        } else {
            // Tahan Kembali Deposit
            ClientLedger::where('invoice_id', $this->invoice_id)
                ->where('status', 'available')
                ->where('type', 'credit')
                ->where('reference_type', SalesReturn::class)
                ->update([
                    'status' => 'pending',
                    'description' => DB::raw("CONCAT(REPLACE(description, '(Rilis: Invoice Lunas)', ''), ' (Tertahan: Menunggu Pelunasan Invoice)')")
                ]);
        }
    }

    // =========================================================================
    // GENERATOR NOMOR INVOICE DINAMIS (ANTI DUPLICATE ENTRY 1062)
    // =========================================================================
    public static function generateInvoiceNumber($salesUserId = null, $orderSource = null): string
    {
        $yearMonth = now()->format('Ym');
        $year = now()->format('Y');
        $month = now()->format('m');
        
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

        $prefix = strtoupper(Setting::getValue('prefix_invoice', 'INV'));
        $hqAlias = strtoupper(Setting::getValue('hq_code_alias', 'HQ'));

        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : $hqAlias; 

        return DB::transaction(function() use ($yearMonth, $counterGroup, $year, $month, $invoiceSuffix, $branchId, $branchCode, $prefix) {
            
            $isUnique = false;
            $invoiceNumber = '';

            // FIX BUG: Loop Self-Healing. Terus berhitung sampai ketemu slot yang benar-benar kosong di tabel asli!
            while (!$isUnique) {
                $counter = DB::table('invoice_counters')
                    ->where('branch_id', $branchId)
                    ->where('ym', $yearMonth)
                    ->where('counter_group', $counterGroup)
                    ->lockForUpdate()
                    ->first();
                
                if ($counter) {
                    $nextSequence = $counter->last_sequence + 1;
                    DB::table('invoice_counters')
                        ->where('id', $counter->id)
                        ->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                } else {
                    $nextSequence = 1;
                    try {
                        DB::table('invoice_counters')->insert([
                            'branch_id' => $branchId,
                            'ym' => $yearMonth, 
                            'counter_group' => $counterGroup, 
                            'last_sequence' => $nextSequence, 
                            'created_at' => now(), 
                            'updated_at' => now()
                        ]);
                    } catch (\Exception $e) {
                         // Jika terjadi race condition dengan proses lain
                         $counter = DB::table('invoice_counters')->where('branch_id', $branchId)->where('ym', $yearMonth)->where('counter_group', $counterGroup)->lockForUpdate()->first();
                         $nextSequence = $counter->last_sequence + 1;
                         DB::table('invoice_counters')->where('id', $counter->id)->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                    }
                }
                
                $sequencePadded = str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
                $invoiceNumber = "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}{$invoiceSuffix}";
                
                // VALIDASI AKHIR: Pastikan nomor ini TIDAK ADA di tabel invoices
                $exists = DB::table('invoices')->where('invoice_number', $invoiceNumber)->exists();
                if (!$exists) {
                    $isUnique = true; // Aman, keluar dari loop!
                }
            }
            
            return $invoiceNumber;
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}