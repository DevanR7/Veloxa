<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering;
use App\Models\Setting;
use App\Models\InvoiceReturn;

class Invoice extends Model
{
    use HasFactory, LogsActivity, Tenantable, HasDocumentNumbering;

    protected $primaryKey = 'invoice_id';

    protected $fillable = [
        'branch_id', 'client_id', 'project_id', 'employee_id_sales', 'serving_employee_id',
        'primary_commission_percentage', 'serving_commission_percentage',
        'invoice_number', 'order_date', 'due_date', 'subtotal', 'discount_percentage',
        'discount_amount', 'total_amount', 'amount_paid', 'status', 
        'delivery_status', 'shipping_provider_id', 'shipping_cost', 'shipping_courier_code',
        'shipping_courier_service', 'shipping_tracking_number', 'pending_snap_token', 'pending_snap_order_id', 'pending_snap_expires_at',
        'notes', 'total_coly', 'apply_disc_fee', 'disc_fee_percent',
        'disc_fee_amount', 'apply_rounding_discount', 'rounding_discount_amount',
        'use_custom_dpp_factor', 'custom_dpp_factor', 'taxable_amount',
        'dpp', 'ppn', 'tax_id', 'currency_code', 'exchange_rate', 'system_notes',
        'efaktur_number', 'is_efaktur_exported', 'efaktur_exported_at',
        'withholding_tax_id', 'withholding_tax_amount'
    ];

    protected $casts = [
        'order_date' => 'date', 'due_date' => 'date', 'total_amount' => 'float',
        'subtotal' => 'float', 'discount_percentage' => 'float', 'discount_amount' => 'float',
        'amount_paid' => 'float', 'pending_snap_expires_at' => 'datetime',
        'disc_fee_percent' => 'float', 'disc_fee_amount' => 'float',
        'rounding_discount_amount' => 'float', 'custom_dpp_factor' => 'float',
        'taxable_amount' => 'float', 'dpp' => 'float', 'ppn' => 'float',
        'apply_disc_fee' => 'boolean', 'apply_rounding_discount' => 'boolean',
        'use_custom_dpp_factor' => 'boolean', 'exchange_rate' => 'float',
        'primary_commission_percentage' => 'float', 'serving_commission_percentage' => 'float',
        'is_efaktur_exported' => 'boolean', 'efaktur_exported_at' => 'datetime',
        'withholding_tax_amount' => 'float',
        'shipping_cost' => 'float',
    ];

    // public function currency(): BelongsTo { return $this->belongsTo(Currency::class, 'currency_code', 'code'); }

    protected $appends = [
        'remaining_balance',
        'real_remaining_balance',
        'available_overpayment',
        'final_total_amount',
        'has_adjustment',
        'is_cancelled',
        'public_notes'
    ];

    public function getIsCancelledAttribute(): bool
    {
        return str_contains($this->invoice_number, '-CANC');
    }

    public function getPublicNotesAttribute(): string
    {
        if (empty($this->notes)) {
            return '';
        }
        
        $lines = explode("\n", $this->notes);
        $publicLines = array_filter($lines, function($line) {
            $trimmed = trim($line);
            return !preg_match('/^\[(Sistem|System):/i', $trimmed);
        });
        
        return trim(implode("\n", $publicLines));
    }

    // --- RELASI ---
    public function client(): BelongsTo { return $this->belongsTo(Client::class, 'client_id', 'client_id'); }
    public function picEmployee(): BelongsTo { return $this->belongsTo(Employee::class, 'employee_id_sales'); }
    public function salesperson(): BelongsTo { return $this->belongsTo(Employee::class, 'employee_id_sales'); }
    public function servingSalesperson(): BelongsTo { return $this->belongsTo(Employee::class, 'serving_employee_id'); }
    public function items(): HasMany { return $this->hasMany(InvoiceItem::class, 'invoice_id', 'invoice_id'); }
    
    // GANTI RELASI TAX MENJADI BELONGS TO SINGLE
    public function tax(): BelongsTo { return $this->belongsTo(Tax::class, 'tax_id', 'id'); }
    public function withholdingTax(): BelongsTo { return $this->belongsTo(Tax::class, 'withholding_tax_id', 'id'); }
    
    public function payments(): HasMany { return $this->hasMany(Payment::class, 'invoice_id', 'invoice_id'); }
    public function returns(): HasMany { return $this->hasMany(InvoiceReturn::class, 'invoice_id', 'invoice_id'); }
    public function deductingReturns(): HasMany { return $this->hasMany(InvoiceReturn::class, 'invoice_id', 'invoice_id')->where('return_handling_type', 'deduct_invoice'); }
    public function adjustments(): HasMany { return $this->hasMany(InvoiceAdjustment::class, 'invoice_id', 'invoice_id'); }
    public function additionalCosts(): HasMany { return $this->hasMany(InvoiceAdditionalCost::class, 'invoice_id', 'invoice_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class, 'branch_id'); }
    public function project(): BelongsTo { return $this->belongsTo(Project::class, 'project_id', 'project_id'); }
    public function shippingProvider(): BelongsTo { return $this->belongsTo(ShippingProvider::class, 'shipping_provider_id'); }
    
    public function deliveryOrder()
    {
        return $this->hasOne(DeliveryOrder::class, 'invoice_id');
    }

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class, 'invoice_id');
    }

    public function cancellationLog(): \Illuminate\Database\Eloquent\Relations\MorphOne
    {
        return $this->morphOne(DocumentCancellationLog::class, 'document');
    }

    // --- KALKULASI DELTA (SAMA SEPERTI SEBELUMNYA) ---
    public function getRemainingBalanceAttribute(): float {
        $total = $this->total_amount; 
        $wht = $this->withholding_tax_amount ?? 0;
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
        $netObligation = $total - $wht + $totalAdjustments - $totalReturns;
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

    public function getFinalTotalAmountAttribute(): float
    {
        $total = $this->total_amount;
        $wht = $this->withholding_tax_amount ?? 0;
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
        return round($total - $wht + $totalAdjustments - $totalReturns, 2);
    }

    public function getHasAdjustmentAttribute(): bool
    {
        if ($this->relationLoaded('adjustments')) {
            return $this->adjustments->reject(fn($adj) => str_starts_with($adj->reason, 'System: Pindah overpayment'))->count() > 0;
        }
        return $this->adjustments()->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')->exists();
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
                
                // Trigger Sales Commission Calculation
                \App\Services\SalesCommissionService::calculateForInvoice($this);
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
    public static function generateInvoiceNumber(
        $orderDate, 
        $salesUserId = null, 
        $orderSource = 'sales', 
        $hasTax = false, 
        $branchId = null, 
        $clientId = null
    ): string {
        $date = \Carbon\Carbon::parse($orderDate);
        $yearMonth = $date->format('Ym');
        $year = $date->format('Y');
        $month = $date->format('m');
        
        $counterGroup = 'invoices';
        $invoiceSuffix = null;

        $sales = null;
        if ($salesUserId) {
            $sales = Employee::with('branch')->find($salesUserId);
            if ($sales) {
                $code = strtoupper($sales->agent_code ?? $sales->sales_code ?? '');
                if ($code) {
                    $invoiceSuffix = $code;
                }
            }
        } elseif ($orderSource === 'client') {
            $invoiceSuffix = 'OL';
        }

        // --- REGULASI PREFIX PKP VS NON-PKP ---
        $prefixBase = strtoupper(Setting::getValue('prefix_invoice', 'INV'));
        $prefix = $hasTax ? $prefixBase . '-TX' : $prefixBase;

        $hqAlias = strtoupper(Setting::getValue('hq_code_alias', 'HQ'));
        
        $targetBranch = null;
        if ($branchId) {
            $targetBranch = Branch::find($branchId);
        }
        if (!$targetBranch && $sales && $sales->branch) {
            $targetBranch = $sales->branch;
            $branchId = $sales->branch_id;
        }
        if (!$targetBranch && $clientId) {
            $client = Client::with('branch')->find($clientId);
            if ($client && $client->branch) {
                $targetBranch = $client->branch;
                $branchId = $client->branch_id;
            }
        }
        if (!$targetBranch) {
            $user = \Illuminate\Support\Facades\Auth::user();
            if ($user && $user->branch) {
                $targetBranch = $user->branch;
                $branchId = $user->branch_id;
            }
        }

        $branchCode = $targetBranch ? strtoupper($targetBranch->code) : $hqAlias; 

        return self::generateStandardNumber(
            $date,
            $prefixBase,
            'invoices',
            'invoice_number',
            $counterGroup,
            $branchId,
            $prefix,
            null,
            $invoiceSuffix
        );
    }
}
