<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Traits\LogsActivity;

class StockTransfer extends Model
{
    use HasFactory, LogsActivity;
    protected $primaryKey = 'transfer_id';

    protected $fillable = [
        'transfer_number', 
        'origin_branch_id', 
        'destination_branch_id',
        'created_by', 
        'received_by', 
        'transfer_date', 
        'received_date',
        'status', 
        'notes'
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'received_date' => 'date',
    ];

    public function originBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'origin_branch_id');
    }

    public function destinationBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'destination_branch_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by', 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class, 'transfer_id', 'transfer_id');
    }

    public static function generateNumber(): string
    {
        $ym = now()->format('Ym');
        $user = Auth::user();
        $branchId = $user ? $user->branch_id : null;
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';

        return DB::transaction(function() use ($ym, $branchId, $branchCode) {
            // Meminjam tabel counter invoice group 'TRF-STOK'
            $counter = DB::table('invoice_counters')
                ->where('branch_id', $branchId) // <--- PERBAIKAN TEMUAN 3
                ->where('ym', $ym)
                ->where('counter_group', 'TRF-STOK')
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
                        'counter_group' => 'TRF-STOK', 
                        'last_sequence' => $nextSeq, 
                        'created_at' => now(), 
                        'updated_at' => now()
                    ]);
                } catch (\Exception $e) {
                     // Jika terjadi race condition, baca ulang dan update
                     $counter = DB::table('invoice_counters')
                        ->where('branch_id', $branchId)
                        ->where('ym', $ym)
                        ->where('counter_group', 'TRF-STOK')
                        ->lockForUpdate()
                        ->first();
                    $nextSeq = $counter->last_sequence + 1;
                    DB::table('invoice_counters')
                        ->where('id', $counter->id)
                        ->update(['last_sequence' => $nextSeq, 'updated_at' => now()]);
                }
            }
            
            $seqFormatted = str_pad($nextSeq, 4, '0', STR_PAD_LEFT);
            return "TF-STOK/{$branchCode}/" . now()->format('Y/m') . "/{$seqFormatted}";
        });
    }
}
