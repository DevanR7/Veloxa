<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class ProductStock extends Model
{
    use LogsActivity;
    protected $fillable = [
        'product_id',
        'branch_id',
        'stock_quantity',
        'purchase_price',
        'selling_price',
        'average_cost'
    ];

    protected $casts = [
        'stock_quantity' => 'float',
        'purchase_price' => 'float',
        'selling_price'  => 'float',
        'average_cost'   => 'float',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
