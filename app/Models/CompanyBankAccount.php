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
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_in_invoice' => 'boolean',
        'show_in_purchase_order' => 'boolean',
        'show_in_pdf' => 'boolean',
        'show_in_client_portal' => 'boolean',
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

    public function purchasePayments(): HasMany
    {
        return $this->hasMany(PurchaseOrderPayment::class, 'company_bank_account_id', 'company_bank_account_id');
    }
    
    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id', 'account_id');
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
