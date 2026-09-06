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
        'cost_center_id', 'project_id', 'attachment_path'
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
    public function project(): BelongsTo { return $this->belongsTo(Project::class, 'project_id', 'project_id'); }

    public function cancellationLog()
    {
        return $this->morphOne(\App\Models\DocumentCancellationLog::class, 'document');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_exp', 'EXP'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'expenses',
            'expense_number',
            'expenses',
            $branchId
        );
    }
}