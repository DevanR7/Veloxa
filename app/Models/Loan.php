<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ChartOfAccount;
use App\Models\User;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering;

class Loan extends Model
{
    use HasFactory, LogsActivity, Tenantable, HasDocumentNumbering; 
    
    protected $primaryKey = 'loan_id';

    protected $fillable = [
        'branch_id',
        'loan_number', 
        'lender_name',
        'reference_number',
        'description',
        'loan_date',
        'principal_amount',
        'remaining_balance',
        'status',
        'user_id',
        'approved_by', // Akses baru
        'approved_at', // Akses baru
        'loan_account_id',
        'cash_bank_account_id', 
    ];

    protected $casts = [
        'loan_date' => 'date',
        'principal_amount' => 'float',
        'remaining_balance' => 'float',
        'approved_at' => 'datetime',
    ];

    public function user(): BelongsTo { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    
    // Relasi ke Atasan/Manajer yang menyetujui
    public function approver(): BelongsTo { return $this->belongsTo(User::class, 'approved_by', 'user_id'); }

    public function payments(): HasMany { return $this->hasMany(LoanPayment::class, 'loan_id', 'loan_id')->latest('payment_date'); }
    public function loanAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'loan_account_id', 'account_id'); }
    public function cashBankAccount(): BelongsTo { return $this->belongsTo(ChartOfAccount::class, 'cash_bank_account_id', 'account_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class, 'branch_id'); }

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

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_loan', 'LOAN'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'loans',
            'loan_number',
            'loans',
            $branchId
        );
    }
}