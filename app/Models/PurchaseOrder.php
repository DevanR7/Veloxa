<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Supplier;
use App\Models\PurchaseOrderItem;
use App\Models\Tax;
use App\Models\PurchaseOrderPayment;
use App\Models\PurchaseReturn;
use App\Models\PurchaseOrderAdjustment;
use App\Models\SupplierLedger;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Models\Setting;

class PurchaseOrder extends Model
{
    use HasFactory, LogsActivity, Tenantable;
    
    protected $primaryKey = 'po_id';

    protected $fillable = [
        'branch_id', 
        'po_number',
        'supplier_invoice_number',
        'supplier_id',
        'requester_user_id',
        'user_id_admin',
        'order_date',
        'due_date',
        'expected_delivery_date',
        'status',
        'notes',
        'tax_id',
        'subtotal',
        'apply_disc_fee',
        'disc_fee_percent',
        'disc_fee_amount',
        'apply_rounding_discount',
        'rounding_discount_amount',
        'use_custom_dpp_factor',
        'custom_dpp_factor',
        'shipping_amount',
        'taxable_amount',
        'dpp',
        'ppn',
        'payment_status',
        'total_amount',
        'grand_total',
        'amount_paid',
        'total_refunded',
        'total_returned', 
    ];

    protected $casts = [
        'order_date' => 'date',
        'due_date' => 'date',
        'expected_delivery_date' => 'date',
        'apply_disc_fee' => 'boolean',
        'apply_rounding_discount' => 'boolean',
        'use_custom_dpp_factor' => 'boolean',
        'subtotal' => 'float',
        'disc_fee_percent' => 'float',
        'disc_fee_amount' => 'float',
        'rounding_discount_amount' => 'float',
        'custom_dpp_factor' => 'float',
        'shipping_amount' => 'float',
        'taxable_amount' => 'float',
        'dpp' => 'float',
        'ppn' => 'float',
        'total_amount' => 'float',
        'grand_total' => 'float',
        'amount_paid' => 'float',
        'total_refunded' => 'float',
        'total_returned' => 'float',
    ];
    
    // =========================================================================
    // FIX BUG: GENERATOR NOMOR PO DINAMIS (ANTI DUPLICATE ENTRY 1062)
    // =========================================================================
    public static function generatePoNumber($supplierId): string
    {
        if (empty($supplierId)) {
            throw new \Exception("Supplier ID diperlukan.");
        }

        $ym = now()->format('Ym');
        $year = now()->format('Y');
        $month = now()->format('m');
        
        $prefixPO = strtoupper(Setting::getValue('prefix_po', 'PO'));
        $hqAlias = strtoupper(Setting::getValue('hq_code_alias', 'HQ'));

        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : $hqAlias;

        $supplier = Supplier::find($supplierId);
        $supCode = ($supplier && !empty($supplier->supplier_code)) ? strtoupper($supplier->supplier_code) : "SUP-{$supplierId}";

        return DB::transaction(function() use ($ym, $supplierId, $branchId, $branchCode, $prefixPO, $supCode, $year, $month) {
            
            $isUnique = false;
            $poNumber = '';

            // Loop Self-Healing: Mencari angka unik yang benar-benar belum terpakai di tabel asli
            while (!$isUnique) {
                $counter = DB::table('po_counters')
                    ->where('branch_id', $branchId)
                    ->where('ym', $ym)
                    ->where('supplier_id', $supplierId)
                    ->lockForUpdate()
                    ->first();

                if (!$counter) {
                    $nextSeq = 1;
                    try {
                        DB::table('po_counters')->insert([
                            'branch_id' => $branchId,
                            'ym' => $ym,
                            'supplier_id' => $supplierId,
                            'last_sequence' => $nextSeq,
                            'created_at' => now(),
                            'updated_at' => now()
                        ]);
                    } catch (\Exception $e) {
                        // Jika kena race condition saat Insert, ambil datanya dan Update
                        $counter = DB::table('po_counters')->where('branch_id', $branchId)->where('ym', $ym)->where('supplier_id', $supplierId)->lockForUpdate()->first();
                        $nextSeq = $counter->last_sequence + 1;
                        DB::table('po_counters')->where('id', $counter->id)->update(['last_sequence' => $nextSeq, 'updated_at' => now()]);
                    }
                } else {
                    $nextSeq = $counter->last_sequence + 1;
                    DB::table('po_counters')
                        ->where('id', $counter->id)
                        ->update(['last_sequence' => $nextSeq, 'updated_at' => now()]);
                }

                $seqFormatted = str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
                $poNumber = "{$prefixPO}/{$branchCode}/{$supCode}/{$year}/{$month}/{$seqFormatted}";

                // Pengecekan tabel nyata
                $exists = DB::table('purchase_orders')->where('po_number', $poNumber)->exists();
                if (!$exists) {
                    $isUnique = true; 
                }
            }
            
            return $poNumber;
        });
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_user_id', 'user_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class, 'po_id', 'po_id');
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(Tax::class, 'tax_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchaseOrderPayment::class, 'po_id', 'po_id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class, 'purchase_order_id', 'po_id');
    }

    public function deductingReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class, 'purchase_order_id', 'po_id')
                    ->where('return_handling_type', 'deduct_invoice');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(PurchaseOrderAdjustment::class, 'purchase_order_id', 'po_id');
    }

    // --- 3 LAPIS SALDO (DELTA ENGINE FIX) ---

    // 1. Nilai mentah (Digunakan MURNI oleh Mesin Delta Overpayment)
    public function getRemainingBalanceAttribute(): float
    {
        $total = $this->grand_total; 
        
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

        $totalPaid = $this->payments()->where('status', 'completed')->sum('amount');
        $sisaTagihan = $this->real_remaining_balance;
        
        if ($sisaTagihan <= 0.01) { 
            $newStatus = 'paid';
        } elseif ($totalPaid > 0.01) {
            $newStatus = 'partially_paid';
        } else {
            $newStatus = 'unpaid';
        }

        if ($this->payment_status != $newStatus || abs($this->amount_paid - $totalPaid) > 0.01) {
            $this->update([
                'payment_status' => $newStatus,
                'amount_paid' => $totalPaid
            ]);
        }

        // Sinkronisasi Ledger 
        if ($newStatus == 'paid') {
            try {
                SupplierLedger::where('purchase_order_id', $this->po_id)
                            ->where('status', 'pending')
                            ->update([
                                'status' => 'available',
                                'description' => DB::raw("REPLACE(description, ' (Ditahan)', '')") 
                            ]);
            } catch (\Exception $e) {
                Log::error("Gagal melepaskan SupplierLedger: " . $e->getMessage());
            }
        } else {
            try {
                SupplierLedger::where('purchase_order_id', $this->po_id)
                            ->where('status', 'available')
                            ->where('reference_type', PurchaseReturn::class) 
                            ->update([
                                'status' => 'pending',
                                'description' => DB::raw("CONCAT(description, ' (Ditahan)')") 
                            ]);
            } catch (\Exception $e) {
                Log::error("Gagal mengunci kembali SupplierLedger: " . $e->getMessage());
            }
        }
    }

    public function additionalCosts(): HasMany
    {
        return $this->hasMany(PurchaseOrderAdditionalCost::class, 'po_id', 'po_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}