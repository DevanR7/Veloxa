<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering;
use App\Models\Setting;

class Payment extends Model
{
    use HasFactory, LogsActivity, Tenantable, HasDocumentNumbering;

    protected $primaryKey = 'payment_id';

    protected $fillable = [
        'branch_id', 
        'invoice_id',
        'bulk_invoice_payment_id',
        'payment_method_id',
        'company_bank_account_id',
        'payment_number',
        'reference_number',
        'payment_date',
        'amount',
        'proof_of_payment_path',
        
        // WAJIB ADA: Untuk menyimpan Transaction ID Midtrans / Referensi Unik
        'transaction_id', 
        
        'received_by_user_id',
        'status', // pending_verification, completed, failed
        'notes',
    ];

    protected $casts = [
        'payment_date' => 'date',
        'amount' => 'float',
    ];

    // --- RELASI ---

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'invoice_id');
    }

    public function companyBankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class, 'payment_method_id', 'payment_method_id');
    }
    
    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by_user_id', 'user_id');
    }

    public function bulkPayment(): BelongsTo
    {
        return $this->belongsTo(BulkInvoicePayment::class, 'bulk_invoice_payment_id', 'bulk_invoice_payment_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public static function generateReceiptNumber($paymentDate = null, $branchId = null): string
    {
        $date = $paymentDate ? \Carbon\Carbon::parse($paymentDate) : now();
        $prefix = strtoupper(Setting::getValue('prefix_receipt', 'RCP'));
        
        return self::generateStandardNumber(
            $date,
            $prefix,
            'payments',
            'payment_number',
            'payments',
            $branchId
        );
    }
}
