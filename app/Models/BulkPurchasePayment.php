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
    use HasFactory, LogsActivity, Tenantable;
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
        $ym = $date->format('Ym');
        $year = $date->format('Y');
        $month = $date->format('m');
        $type = 'purchase';

        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return DB::transaction(function() use ($ym, $type, $branchId, $branchCode, $year, $month) {
            $isUnique = false;
            $nextSequence = 1;
            $paymentNumber = '';

            // Self-Healing Loop to prevent sequence gaps by searching for the first unused sequence
            while (!$isUnique) {
                $seqFormatted = str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
                $paymentNumber = "BULK/{$branchCode}/PO/{$year}/{$month}/{$seqFormatted}";

                $exists = DB::table('bulk_purchase_payments')
                    ->where('payment_number', $paymentNumber)
                    ->exists();

                if (!$exists) {
                    $isUnique = true;
                } else {
                    $nextSequence++;
                }
            }

            // Sync/update counter table so it maintains the high water mark
            $counter = DB::table('bulk_payment_counters')
                ->where('branch_id', $branchId)
                ->where('ym', $ym)
                ->where('type', $type)
                ->lockForUpdate()
                ->first();

            if ($counter) {
                if ($nextSequence > $counter->last_sequence) {
                    DB::table('bulk_payment_counters')
                        ->where('branch_id', $branchId)
                        ->where('ym', $ym)
                        ->where('type', $type)
                        ->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                }
            } else {
                try {
                    DB::table('bulk_payment_counters')->insert([
                        'branch_id' => $branchId,
                        'ym' => $ym,
                        'type' => $type,
                        'last_sequence' => $nextSequence,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                } catch (\Exception $e) {
                    $counter = DB::table('bulk_payment_counters')
                        ->where('branch_id', $branchId)
                        ->where('ym', $ym)
                        ->where('type', $type)
                        ->lockForUpdate()
                        ->first();
                    if ($counter && $nextSequence > $counter->last_sequence) {
                        DB::table('bulk_payment_counters')
                            ->where('branch_id', $branchId)
                            ->where('ym', $ym)
                            ->where('type', $type)
                            ->update(['last_sequence' => $nextSequence, 'updated_at' => now()]);
                    }
                }
            }

            return $paymentNumber;
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
