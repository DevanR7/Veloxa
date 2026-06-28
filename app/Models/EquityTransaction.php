<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\ChartOfAccount;
use App\Models\User;
use App\Traits\LogsActivity;
use App\Traits\HasDocumentNumbering;

class EquityTransaction extends Model
{
    use HasFactory, LogsActivity, HasDocumentNumbering;
    protected $primaryKey = 'transaction_id';

    protected $fillable = [
        'branch_id', 
        'transaction_number',
        'status', 
        'transaction_date', 
        'type', 
        'description',
        'amount', 
        'user_id', 
        'approved_by', 
        'approved_at', 
        'equity_account_id', 
        'cash_bank_account_id',
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'amount' => 'float',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by', 'user_id');
    }

    public function equityAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'equity_account_id', 'account_id');
    }

    public function cashBankAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'cash_bank_account_id', 'account_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function cancellationLog()
    {
        return $this->morphOne(\App\Models\DocumentCancellationLog::class, 'document');
    }

    public static function generateNumber($date = null): string
    {
        $dateObj = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $dateObj->format('Y');
        $month = $dateObj->format('m');
        $user = auth()->user();
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';
        $branchId = $user ? $user->branch_id : null;

        $prefix = "EQ";
        return self::generateGaplessNumber(
            $dateObj, $prefix, 'equity_transactions', 'transaction_number',
            function($sequence) use ($prefix, $branchCode, $year, $month) {
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
            },
            $branchId, 'EQ'
        );
    }
}