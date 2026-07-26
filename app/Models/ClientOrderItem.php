<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\ClientOrder;
use App\Models\Product;

class ClientOrderItem extends Model
{
    use HasFactory;
    protected $table = 'order_items';
    protected $primaryKey = 'item_id';

    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'price_per_unit',
        'discounts',
        'subtotal',
    ];

    protected $casts = [
        'discounts' => 'array',
    ];

    public function order(): BelongsTo 
    {
        return $this->belongsTo(ClientOrder::class, 'order_id', 'order_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
