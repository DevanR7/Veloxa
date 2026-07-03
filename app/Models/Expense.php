<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\ChartOfAccount;
use App\Models\CostCenter;
use App\Models\User;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class Expense extends Model
{
    use HasFactory, LogsActivity, Tenantable, \App\Traits\HasDocumentNumbering;
    protected $primaryKey = 'expense_id';

    protected $fillable = [
        'branch_id', 'expense_number', 'reference_number', 'status',
        'expense_date', 'category', 'description', 'amount',
        'employee_id', 'approved_by', 'approved_at', // Tambahan Jejak Audit
        'chart_of_account_id', 'cash_bank_account_id',
        'cost_center_id', 'attachment_path'
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'float',
        'approved_at' => 'datetime',
    ];

    public function claimant(): BelongsTo { return $this->belongsTo(Employee::class, 'employee_id'); }
    
    // Relasi untuk menarik data penyetuju
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by', 'user_id'); }
    
    public function expenseAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'chart_of_account_id', 'account_id'); }
    public function cashBankAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'cash_bank_account_id', 'account_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class, 'branch_id'); }
    public function costCenter(): BelongsTo { return $this->belongsTo(CostCenter::class, 'cost_center_id', 'id'); }

    public function cancellationLog()
    {
        return $this->morphOne(\App\Models\DocumentCancellationLog::class, 'document');
    }

    public static function generateNumber($date = null): string
    {
        $date = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $date->format('Y');
        $month = $date->format('m');
        $user = auth()->user();
        $branchCode = ($user && $user->branch) ? strtoupper($user->branch->code) : 'HQ';
        $branchId = $user ? $user->branch_id : null;

        $prefix = "EXP";
        return self::generateGaplessNumber(
            $date, $prefix, 'expenses', 'expense_number',
            function($sequence) use ($prefix, $branchCode, $year, $month) {
                $sequencePadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
                return "{$prefix}/{$branchCode}/{$year}/{$month}/{$sequencePadded}";
            },
            $branchId, 'EXP'
        );
    }
}