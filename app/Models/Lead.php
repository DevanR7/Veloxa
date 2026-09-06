<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use SoftDeletes;

    protected $primaryKey = 'lead_id';

    protected $fillable = [
        'lead_stage_id',
        'assigned_employee_id',
        'branch_id',
        'company_name',
        'first_name',
        'last_name',
        'email',
        'phone_number',
        'address',
        'lead_source',
        'expected_value',
        'actual_value',
        'expected_closing_date',
        'actual_closing_date',
        'lost_reason',
        'won_reason',
        'converted_client_id',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'expected_value' => 'decimal:2',
        'actual_value' => 'decimal:2',
        'expected_closing_date' => 'date',
        'actual_closing_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function stage()
    {
        return $this->belongsTo(LeadStage::class, 'lead_stage_id');
    }

    public function picEmployee()
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id', 'employee_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function convertedClient()
    {
        return $this->belongsTo(Client::class, 'converted_client_id', 'client_id');
    }

    public function activities()
    {
        return $this->hasMany(LeadActivity::class, 'lead_id')->orderBy('created_at', 'desc');
    }
}
