<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EmployeePayrollComponent extends Model
{
    use HasFactory;

    protected $primaryKey = 'employee_component_id';

    protected $fillable = [
        'employee_id', 'payroll_component_id', 'amount', 
        'effective_date', 'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'effective_date' => 'date',
        'amount' => 'decimal:2'
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function component()
    {
        return $this->belongsTo(PayrollComponent::class, 'payroll_component_id', 'component_id');
    }
}
