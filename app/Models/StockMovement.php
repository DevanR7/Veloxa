<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $table = 'stock_movements';

    protected $fillable = [
        'branch_id',
        'product_id',
        'reference_type',
        'reference_id',
        'reference_number',
        'description',
        'qty_in',
        'qty_out',
        'balance_after',
        'cost_per_unit',
        'created_by',
        'movement_date',
    ];

    protected $casts = [
        'movement_date' => 'date',
        'qty_in' => 'decimal:2',
        'qty_out' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'cost_per_unit' => 'decimal:2',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id', 'product_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }
}
