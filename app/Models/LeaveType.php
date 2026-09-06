<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveType extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'leave_type_id';

    protected $fillable = [
        'name', 'code', 'is_paid', 'is_half_day_allowed',
        'accrual_type', 'accrual_rate', 'max_balance', 'is_active'
    ];

    protected $casts = [
        'is_paid' => 'boolean',
        'is_half_day_allowed' => 'boolean',
        'is_active' => 'boolean',
        'accrual_rate' => 'float',
    ];
}
