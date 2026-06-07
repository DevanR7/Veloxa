<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseOrderAdditionalCost extends Model
{
    use HasFactory;
    
    // Nama tabel disesuaikan dengan migration
    protected $table = 'purchase_order_additional_costs';

    protected $fillable = [
        'po_id', 
        'description', 
        'amount'
    ];
    
    protected $casts = [
        'amount' => 'float'
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseClientOrder::class, 'po_id', 'po_id');
    }
}