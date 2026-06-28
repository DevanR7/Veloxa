<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering;

class BankReconciliation extends Model
{
    use HasFactory, LogsActivity, Tenantable, HasDocumentNumbering;

    protected $primaryKey = 'reconciliation_id';

    protected $fillable = [
        'branch_id', 
        'reconciliation_number',
        'chart_of_account_id', 
        'company_bank_account_id',
        'statement_date', 
        'statement_balance', 
        'closing_balance',
        'difference', 
        'status', 
        'user_id',
    ];

    protected $casts = [
        'statement_date' => 'date',
        'statement_balance' => 'float',
        'closing_balance' => 'float',
        'difference' => 'float',
    ];

    public static function generateNumber($date = null): string
    {
        $dateObj = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $dateObj->format('Y');
        $month = $dateObj->format('m');
        $user = auth()->user();
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';
        $branchId = $user ? $user->branch_id : null;

        $prefix = "REC";
        return self::generateGaplessNumber(
            $dateObj, $prefix, 'bank_reconciliations', 'reconciliation_number',
            function($sequence) use ($prefix, $branchCode, $year, $month) {
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
            },
            $branchId, 'REC'
        );
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id', 'account_id');
    }

    public function companyBankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'company_bank_account_id', 'company_bank_account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(GeneralLedger::class, 'bank_reconciliation_id', 'reconciliation_id');
    }

    // FITUR BARU: Pelacakan log pembatalan
    public function cancellationLog()
    {
        return $this->morphOne(\App\Models\DocumentCancellationLog::class, 'document');
    }
}