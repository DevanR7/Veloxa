<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;

class InternalTransfer extends Model
{
    use HasFactory, LogsActivity, Tenantable, \App\Traits\HasDocumentNumbering;

    protected $primaryKey = 'transfer_id';

    protected $fillable = [
        'branch_id', // Pastikan ini ada di fillable
        'transfer_number',
        'from_bank_account_id',
        'to_bank_account_id',
        'amount',
        'transfer_date',
        'reference_number',
        'notes',
        'admin_fee_amount',
        'admin_fee_account_id',
        'user_id',
        'status',
    ];

    protected $casts = [
        'transfer_date' => 'date',
        'amount' => 'float',
    ];

    public function fromAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'from_bank_account_id', 'company_bank_account_id');
    }

    public function toAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class, 'to_bank_account_id', 'company_bank_account_id');
    }

    public function adminFeeAccount(): BelongsTo
    {
        return $this->belongsTo(ChartOfAccount::class, 'admin_fee_account_id', 'account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_itf', 'ITF'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'internal_transfers',
            'transfer_number',
            'internal_transfers',
            $branchId
        );
    }
}
