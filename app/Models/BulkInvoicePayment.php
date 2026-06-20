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
    use HasFactory, LogsActivity, Tenantable;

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
     * GENERATOR NOMOR OTOMATIS ANTI-BOCOR (ATOMIC INCREMENT)
     */
    public static function generateNumber(?string $paymentDate = null): string
    {
        $date = $paymentDate ? \Carbon\Carbon::parse($paymentDate) : now();
        $ym = $date->format('Ym');
        $type = 'invoice';

        // Deteksi User secara spesifik (Bisa Admin/Web, Bisa Client)
        $user = null;
        if (\Illuminate\Support\Facades\Auth::guard('web')->check()) {
            $user = \Illuminate\Support\Facades\Auth::guard('web')->user();
        }

        // Jika Client yang bayar, branch otomatis null (masuk ke catatan HQ)
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return DB::transaction(function() use ($ym, $type, $branchId, $branchCode, $date) {
            
            // 1. Pastikan record counter ADA menggunakan updateOrInsert (Mencegah Error 1062)
            DB::table('bulk_payment_counters')->updateOrInsert(
                [
                    'branch_id' => $branchId, 
                    'ym' => $ym, 
                    'type' => $type
                ],
                [
                    'updated_at' => now()
                ] 
            );

            // 2. Lakukan Increment langsung di database (Sangat Cepat & Pasti Berurutan)
            DB::table('bulk_payment_counters')
                ->where('branch_id', $branchId)
                ->where('ym', $ym)
                ->where('type', $type)
                ->increment('last_sequence');

            // 3. Ambil angka terakhir yang sudah berhasil ditambah
            $counter = DB::table('bulk_payment_counters')
                ->where('branch_id', $branchId)
                ->where('ym', $ym)
                ->where('type', $type)
                ->first();

            $seq = str_pad($counter->last_sequence, 4, '0', STR_PAD_LEFT);
            return "BULK/{$branchCode}/SLS/" . $date->format('Y') . "/" . $date->format('m') . "/" . $seq;
        });
    }
}
