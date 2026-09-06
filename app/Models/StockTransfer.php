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
        'approved_by',
        'received_by', 
        'transfer_date', 
        'approved_at',
        'received_date',
        'status', 
        'notes',
        'reject_notes',
        'approval_notes',
        'returns_processed'
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'approved_at' => 'datetime',
        'received_date' => 'date',
        'returns_processed' => 'boolean',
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

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'user_id');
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

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_stf', 'STF'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'stock_transfers',
            'transfer_number',
            'stock_transfers',
            $branchId
        );
    }

    public static function generateDraftNumber(): string
    {
        return 'DRAFT-STF-' . now()->timestamp . '-' . mt_rand(1000, 9999);
    }
}
