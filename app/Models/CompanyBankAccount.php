<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use App\Models\ChartOfAccount;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\PurchaseOrderPayment;
use App\Models\BulkInvoicePayment;
use App\Models\BulkPurchasePayment;
use App\Models\BankReconciliation;
use App\Models\InternalTransfer;
use App\Models\Payroll;
use App\Models\Reimbursement;
use App\Traits\LogsActivity;

class CompanyBankAccount extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;
    protected $primaryKey = 'company_bank_account_id';

    protected $fillable = [
        'branch_id', // TAMBAHAN
        'bank_name',
        'account_name',
        'account_number',
        'chart_of_account_id',
        'is_active',
        'show_in_invoice',
        'show_in_purchase_order',
        'show_in_pdf',
        'show_in_client_portal',
        'show_in_web',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_in_invoice' => 'boolean',
        'show_in_purchase_order' => 'boolean',
        'show_in_pdf' => 'boolean',
        'show_in_client_portal' => 'boolean',
        'show_in_web' => 'boolean',
    ];

    // Relasi ke Branch
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function invoicePayments(): HasMany
    {
        return $this->hasMany(Payment::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    /**
     * Alias untuk kompatibilitas Controller/Service
     */
    public function salesPayments(): HasMany
    {
        return $this->invoicePayments();
    }

    public function purchasePayments(): HasMany
    {
        return $this->hasMany(PurchaseOrderPayment::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    public function bulkInvoicePayments(): HasMany
    {
        return $this->hasMany(BulkInvoicePayment::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    public function bulkPurchasePayments(): HasMany
    {
        return $this->hasMany(BulkPurchasePayment::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    public function bankReconciliations(): HasMany
    {
        return $this->hasMany(BankReconciliation::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    public function internalTransfersFrom(): HasMany
    {
        return $this->hasMany(InternalTransfer::class, 'from_bank_account_id', 'company_bank_account_id');
    }

    public function internalTransfersTo(): HasMany
    {
        return $this->hasMany(InternalTransfer::class, 'to_bank_account_id', 'company_bank_account_id');
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class, 'bank_account_id', 'company_bank_account_id');
    }

    public function reimbursements(): HasMany
    {
        return $this->hasMany(Reimbursement::class, 'bank_account_id', 'company_bank_account_id');
    }
    
    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id', 'account_id');
    }

    /**
     * Alias for chart_of_account relation standard
     */
    public function chartOfAccount(): BelongsTo
    {
        return $this->account();
    }

    /**
     * Menghitung total keterlibatan rekening bank pada transaksi perbankan & akuntansi
     */
    public function getActivityHistoryCount(): int
    {
        $count = 0;
        $count += $this->invoicePayments()->count();
        $count += $this->purchasePayments()->count();
        $count += $this->bulkInvoicePayments()->count();
        $count += $this->bulkPurchasePayments()->count();
        $count += $this->bankReconciliations()->count();
        $count += $this->internalTransfersFrom()->count();
        $count += $this->internalTransfersTo()->count();
        $count += $this->payrolls()->count();
        $count += $this->reimbursements()->count();

        return $count;
    }

    /**
     * Memeriksa apakah rekening bank aman untuk dihapus permanen (hard delete)
     * Rekening yang pernah dipakai mencatat transaksi keuangan DILARANG dihapus demi integritas audit & pembukuan.
     */
    public function canBeForceDeleted(): bool
    {
        return $this->getActivityHistoryCount() === 0;
    }

    /**
     * HELPER FASE 1: Mengambil Rekening Bank yang boleh dilihat oleh User yang sedang login
     * Aturan: User Cabang melihat kas cabangnya + Bank Pusat (HQ). User Pusat melihat semua.
     */
    public static function getAvailableBanks()
    {
        $query = self::where('is_active', true)->orderBy('bank_name');
        
        if (Auth::check()) {
            $user = Auth::user();
            if (!$user->isGlobal()) {
                $query->where(function($q) use ($user) {
                    $q->where('branch_id', $user->branch_id) // Bank Cabang Sendiri
                      ->orWhereNull('branch_id');            // Bank Pusat (HQ)
                });
            }
        }
        
        return $query->get();
    }
}
