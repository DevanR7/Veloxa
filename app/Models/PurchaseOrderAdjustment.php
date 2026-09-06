<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes; // TAMBAHKAN INI
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Traits\LogsActivity;
use App\Traits\HasDocumentNumbering;

class PurchaseOrderAdjustment extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, HasDocumentNumbering; // TAMBAHKAN SoftDeletes
    
    protected $primaryKey = 'adjustment_id';

    protected $fillable = [
        'purchase_order_id',
        'user_id',
        'adjustment_date',
        'type',
        'currency_code',
        'amount',
        'exchange_rate',
        'is_calculation_adjustment', // <--- TAMBAHKAN INI
        'reason',
        'details',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
        'amount' => 'decimal:2',
        'exchange_rate' => 'decimal:6',
        'is_calculation_adjustment' => 'boolean', // <--- TAMBAHKAN INI
        'details' => 'array',
    ];

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id', 'po_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public static function generateNumber($date = null, $branchId = null): string
    {
        $d = $date ? \Carbon\Carbon::parse($date) : now();
        $user = \Illuminate\Support\Facades\Auth::user();
        
        if (!$branchId && $user && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $prefix = strtoupper(\App\Models\Setting::getValue('prefix_padj', 'PADJ'));

        return self::generateStandardNumber(
            $d,
            $prefix,
            'purchase_order_adjustments',
            'adjustment_number',
            'purchase_order_adjustments',
            $branchId
        );
    }
}
