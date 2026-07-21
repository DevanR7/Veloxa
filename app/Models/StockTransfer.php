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
    use HasFactory, LogsActivity, \App\Traits\HasDocumentNumbering;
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
        'notes',
        'reject_notes',
        'returns_processed'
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

    public function cancellationLog(): \Illuminate\Database\Eloquent\Relations\MorphOne
    {
        return $this->morphOne(DocumentCancellationLog::class, 'document');
    }

    public static function generateNumber($date = null): string
    {
        $date = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $date->format('Y');
        $month = $date->format('m');
        $user = Auth::user();
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';
        $branchId = $user ? $user->branch_id : null;

        $prefix = "TRF";
        return self::generateGaplessNumber(
            $date,
            $prefix,
            'stock_transfers',
            'transfer_number',
            function($sequence) use ($prefix, $branchCode, $year, $month) {
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
            },
            $branchId,
            'TRF'
        );
    }
}
