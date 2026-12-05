<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use App\Traits\HasDocumentNumbering;
use App\Traits\LogsActivity;

class Reimbursement extends Model
{
    use HasFactory, SoftDeletes, HasDocumentNumbering, LogsActivity;

    protected $primaryKey = 'reimbursement_id';

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->reimbursement_number)) {
                $model->reimbursement_number = static::generateDraftNumber();
            }
            if (empty($model->status)) {
                $model->status = 'draft';
            }
        });
    }

    protected $fillable = [
        'reimbursement_number', 'employee_id', 'date', 'description', 'amount',
        'status', 'expense_account_id', 'accrual_journal_group_id',
        'payment_journal_group_id', 'payment_date', 'bank_account_id', 'rejection_reason'
    ];

    protected $casts = [
        'date' => 'date',
        'payment_date' => 'date',
        'amount' => 'float',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'expense_account_id', 'account_id');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'bank_account_id', 'company_bank_account_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ReimbursementAttachment::class, 'reimbursement_id');
    }

    public function approvals(): MorphMany
    {
        return $this->morphMany(Approval::class, 'approvable')->orderBy('level');
    }

    public function getBranchIdAttribute(): ?int
    {
        return $this->employee?->branch_id ?? (\Illuminate\Support\Facades\Auth::user()?->branch_id ?? null);
    }

    public static function generateDraftNumber(): string
    {
        return 'DRAFT-REIM-' . now()->timestamp . '-' . mt_rand(1000, 9999);
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_reim', 'REIM'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'reimbursements',
            'reimbursement_number',
            'reimbursements',
            $branchId
        );
    }
}
