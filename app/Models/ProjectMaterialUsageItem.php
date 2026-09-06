<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectMaterialUsageItem extends Model
{
    use HasFactory;

    protected $primaryKey = 'project_material_usage_item_id';
    public $timestamps = false; // We didn't define timestamps in migration for this

    protected $fillable = [
        'project_material_usage_id',
        'product_id',
        'unit_id',
        'quantity',
        'unit_cost',
        'subtotal',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    public function usage()
    {
        return $this->belongsTo(ProjectMaterialUsage::class, 'project_material_usage_id', 'project_material_usage_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class, 'unit_id', 'unit_id');
    }
}
