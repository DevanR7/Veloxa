<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class InternalTransfer extends Model
{
    use HasFactory, LogsActivity, Tenantable;

    protected $primaryKey = 'transfer_id';

    protected $fillable = [
        'branch_id', // Pastikan ini ada di fillable
        'transfer_number',
        'from_bank_account_id',
        'to_bank_account_id',
        'amount',
        'transfer_date',
        'reference_number',
        'notes',
        'user_id',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'amount' => 'float',
    ];

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'from_bank_account_id', 'company_bank_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'to_bank_account_id', 'company_bank_account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public static function generateNumber(): string
    {
        $ym = now()->format('Ym');
        
        $user = Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return DB::transaction(function() use ($ym, $branchId, $branchCode) {
            // Gunakan tabel counter invoice (group khusus mutasi)
            $counter = DB::table('invoice_counters')
                ->where('branch_id', $branchId) // <--- PERBAIKAN TEMUAN 3
                ->where('ym', $ym)
                ->where('counter_group', 'MUTASI')
                ->lockForUpdate()
                ->first();
            
            $nextSeq = 1;
            if ($counter) {
                $nextSeq = $counter->last_sequence + 1;
                DB::table('invoice_counters')
                    ->where('id', $counter->id)
                    ->update(['last_sequence' => $nextSeq, 'updated_at' => now()]);
            } else {
                try {
                    DB::table('invoice_counters')->insert([
                        'branch_id' => $branchId, // <--- PERBAIKAN TEMUAN 3
                        'ym' => $ym, 
                        'counter_group' => 'MUTASI', 
                        'last_sequence' => $nextSeq,
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                } catch (\Exception $e) {
                    // Jika terjadi race condition, baca ulang dan update
                    $counter = DB::table('invoice_counters')
                        ->where('branch_id', $branchId)
                        ->where('ym', $ym)
                        ->where('counter_group', 'MUTASI')
                        ->lockForUpdate()
                        ->first();
                    $nextSeq = $counter->last_sequence + 1;
                    DB::table('invoice_counters')
                        ->where('id', $counter->id)
                        ->update(['last_sequence' => $nextSeq, 'updated_at' => now()]);
                }
            }

            $seqFormatted = str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            return "TRF/{$branchCode}/" . now()->format('Y/m') . "/{$seqFormatted}";
        });
    }
}
