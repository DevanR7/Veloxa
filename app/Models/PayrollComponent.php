<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class PayrollComponent extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'component_id';

    protected $fillable = [
        'name', 'type', 'amount_type', 'default_amount', 
        'formula', 'prorate_method', 'effective_date', 
        'is_taxable', 'account_id', 'is_active'
    ];

    protected $casts = [
        'is_taxable' => 'boolean',
        'is_active' => 'boolean',
        'effective_date' => 'date',
        'default_amount' => 'decimal:2'
    ];

    public function account()
    {
        return $this->belongsTo(ChartOfAccount::class, 'account_id', 'account_id');
    }
}
