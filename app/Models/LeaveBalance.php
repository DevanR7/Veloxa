<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalance extends Model
{
    use HasFactory;

    protected $primaryKey = 'leave_balance_id';

    protected $fillable = [
        'employee_id', 'leave_type_id', 'total_accrued', 'total_used',
        'reserved_balance', 'year'
    ];

    protected $casts = [
        'total_accrued' => 'float',
        'total_used' => 'float',
        'reserved_balance' => 'float',
    ];

    protected $appends = ['remaining_balance'];

    public function getRemainingBalanceAttribute()
    {
        return $this->total_accrued - $this->total_used - $this->reserved_balance;
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class, 'leave_type_id');
    }
}
