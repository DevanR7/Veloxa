<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSupplier extends Model
{
    use HasFactory;

    protected $table = 'product_suppliers';

    protected $fillable = [
        'product_id',
        'supplier_id',
        'is_primary',
        'is_taxable',
        'is_active',
        'supplier_product_code',
        'supplier_product_name',
        'purchase_price',
        'minimum_order_qty',
        'lead_time_days',
        'notes',
    ];

    protected $casts = [
        'is_primary'       => 'boolean',
        'is_taxable'       => 'boolean',
        'is_active'        => 'boolean',
        'purchase_price'   => 'float',
        'minimum_order_qty'=> 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'supplier_id', 'supplier_id');
    }
}
