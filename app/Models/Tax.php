<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Invoice;
use App\Traits\LogsActivity;

class Tax extends Model
{
    use HasFactory, SoftDeletes, LogsActivity; 

    protected $fillable = [
        'name',
        'rate',
        'is_active',
        'tax_type',
        'is_withholding',
    ];

    protected $casts = [
        'rate' => 'float',
        'is_active' => 'boolean',
        'is_withholding' => 'boolean',
    ];
    
    public function invoices()
    {
        return $this->belongsToMany(Invoice::class, 'invoice_tax', 'tax_id', 'invoice_id');
    }
}
