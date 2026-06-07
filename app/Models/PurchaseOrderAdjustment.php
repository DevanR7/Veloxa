<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes; // TAMBAHKAN INI
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\LogsActivity;

class PurchaseOrderAdjustment extends Model
{
    use HasFactory, SoftDeletes, LogsActivity; // TAMBAHKAN SoftDeletes
    
    protected $primaryKey = 'adjustment_id';

    protected $fillable = [
        'purchase_order_id',
        'user_id',
        'adjustment_date',
        'type',
        'amount',
        'is_calculation_adjustment', // <--- TAMBAHKAN INI
        'reason',
        'details',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
        'amount' => 'float',
        'is_calculation_adjustment' => 'boolean', // <--- TAMBAHKAN INI
        'details' => 'array',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseClientOrder::class, 'purchase_order_id', 'po_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}