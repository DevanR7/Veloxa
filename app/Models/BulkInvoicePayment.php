<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class BulkInvoicePayment extends Model
{
    use HasFactory, LogsActivity, Tenantable, \App\Traits\HasDocumentNumbering;

    protected $table = 'bulk_invoice_payments';
    protected $primaryKey = 'bulk_invoice_payment_id';

    protected $fillable = [
        'branch_id', // <-- WAJIB ADA UNTUK MULTI-BRANCH
        'payment_number',
        'client_id',
        'processed_by_user_id',
        'payment_date',
        'total_amount',
        'payment_method_id',
        'company_bank_account_id',
        'notes',
        'status',
        'details', 
        'reference_number',
        'proof_of_payment_path',
        'approved_by_user_id',
        'approved_at',
        'rejected_by_user_id',
        'rejected_at',
        'rejection_reason',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'total_amount' => 'float',
        'details' => 'array', 
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id', 'client_id');
    }

    public function processedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by_user_id', 'user_id');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id', 'user_id');
    }

    public function rejectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by_user_id', 'user_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'bulk_invoice_payment_id', 'bulk_invoice_payment_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id', 'payment_method_id');
    }

    public function companyBankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    /**
     * GENERATOR NOMOR OTOMATIS ANTI-BOCOR (GAPLESS)
     */
    public static function generateNumber(?string $paymentDate = null): string
    {
        $date = $paymentDate ? \Carbon\Carbon::parse($paymentDate) : now();
        $year = $date->format('Y');
        $month = $date->format('m');

        // Deteksi User secara spesifik (Bisa Admin/Web, Bisa Client)
        $user = null;
        if (\Illuminate\Support\Facades\Auth::guard('web')->check()) {
            $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
        }

        // Jika Client yang bayar, branch otomatis null (masuk ke catatan HQ)
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return self::generateGaplessNumber(
            date: $date,
            prefix: "BULK/{$branchCode}/SLS",
            tableName: 'bulk_invoice_payments',
            columnName: 'payment_number',
            formatClosure: function ($sequence) use ($branchCode, $year, $month) {
                $seq = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "BULK/{$branchCode}/SLS/{$year}/{$month}/{$seq}";
            },
            branchId: $branchId,
            counterGroup: 'invoice'
        );
    }
}
