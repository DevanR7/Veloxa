<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;  

class BulkPurchasePayment extends Model
{
    use HasFactory, LogsActivity, Tenantable, \App\Traits\HasDocumentNumbering;
    protected $table = 'bulk_purchase_payments';
    protected $primaryKey = 'bulk_purchase_payment_id'; 

    protected $fillable = [
        'branch_id', 
        'payment_number',
        'supplier_id',
        'processed_by_user_id',
        'payment_date',
        'total_amount',
        'payment_method_id',
        'company_bank_account_id',
        'status',
        'reference_number',
        'proof_of_payment_path',
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'total_amount' => 'float',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by_user_id', 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchaseOrderPayment::class, 'bulk_purchase_payment_id', 'bulk_purchase_payment_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id', 'payment_method_id');
    }

    public function companyBankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    public static function generateNumber($paymentDate = null): string
    {
        $date = $paymentDate ? \Carbon\Carbon::parse($paymentDate) : now();
        $year = $date->format('Y');
        $month = $date->format('m');

        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return self::generateGaplessNumber(
            date: $date,
            prefix: "BULK/{$branchCode}/PO",
            tableName: 'bulk_purchase_payments',
            columnName: 'payment_number',
            formatClosure: function ($sequence) use ($branchCode, $year, $month) {
                $seqFormatted = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "BULK/{$branchCode}/PO/{$year}/{$month}/{$seqFormatted}";
            },
            branchId: $branchId,
            counterGroup: 'purchase'
        );
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
