<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransferItem extends Model
{
    use HasFactory;
    protected $primaryKey = 'item_id';

    protected $fillable = ['transfer_id', 'product_id', 'quantity', 'cost_per_unit'];

    protected $casts = [
        'quantity' => 'float',
        'cost_per_unit' => 'float',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }
}
