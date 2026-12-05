<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\HasDocumentNumbering;
use App\Traits\LogsActivity;

class Payroll extends Model
{
    use HasFactory, SoftDeletes, HasDocumentNumbering, LogsActivity;

    protected $primaryKey = 'payroll_id';

    protected $fillable = [
        'payroll_number', 'employee_id', 'period', 'start_date', 'end_date', 
        'basic_salary', 'total_earnings', 'total_deductions', 
        'take_home_pay', 'status', 'journal_group_id', 
        'payment_journal_group_id', 'payment_date', 'bank_account_id'
    ];

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->payroll_number)) {
                $model->payroll_number = self::generateDraftNumber();
            }
            if (empty($model->status)) {
                $model->status = 'draft';
            }
        });
    }

    public static function generateDraftNumber(): string
    {
        return 'DRAFT-PAY-' . now()->timestamp . '-' . mt_rand(1000, 9999);
    }

    public function getBranchIdAttribute(): ?int
    {
        return $this->employee?->branch_id ?? (\Illuminate\Support\Facades\Auth::user()?->branch_id ?? null);
    }

    public function cancellationLog()
    {
        return $this->morphOne(\App\Models\DocumentCancellationLog::class, 'document');
    }

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'payment_date' => 'date',
        'basic_salary' => 'decimal:2',
        'total_earnings' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'take_home_pay' => 'decimal:2'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function details()
    {
        return $this->hasMany(PayrollDetail::class, 'payroll_id', 'payroll_id');
    }

    public function bankAccount()
    {
        return $this->belongsTo(CompanyBankAccount::class, 'bank_account_id', 'company_bank_account_id');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_pay', 'PAY'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'payrolls',
            'payroll_number',
            'payrolls',
            $branchId
        );
    }
}
