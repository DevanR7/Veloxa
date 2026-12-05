<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;
use App\Traits\Tenantable;
use App\Traits\HasDocumentNumbering;
use Illuminate\Support\Facades\Auth;

class DeliveryOrder extends Model
{
    use HasFactory, SoftDeletes, LogsActivity, Tenantable, HasDocumentNumbering;

    protected $primaryKey = 'delivery_order_id';

    protected $fillable = [
        'branch_id', 'client_id', 'invoice_id', 'delivery_order_number',
        'delivery_date', 'driver_name', 'license_plate', 'status', 'cuts_stock',
        'shipping_provider_id', 'courier_code', 'courier_service', 'tracking_number',
        'booking_id', 'shipping_cost', 'shipping_label_url', 'tracking_history',
        'pickup_scheduled_at', 'notes', 'system_notes', 'created_by'
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'cuts_stock' => 'boolean',
        'shipping_cost' => 'float',
        'tracking_history' => 'array',
        'pickup_scheduled_at' => 'datetime',
    ];

    protected $appends = [
        'is_cancelled'
    ];

    public function getIsCancelledAttribute(): bool
    {
        return str_contains($this->delivery_order_number, '-CANC');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function shippingProvider(): BelongsTo
    {
        return $this->belongsTo(ShippingProvider::class, 'shipping_provider_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DeliveryOrderItem::class, 'delivery_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    public static function generateDeliveryOrderNumber(
        $deliveryDate, 
        $branchId = null, 
        $clientId = null,
        $invoiceId = null
    ): string {
        $date = \Carbon\Carbon::parse($deliveryDate);
        $year = $date->format('Y');
        $month = $date->format('m');
        
        $basePrefix = strtoupper(\App\Models\Setting::getValue('prefix_do', 'SJ'));
        $prefix = $invoiceId ? $basePrefix . '-INV' : $basePrefix;
        
        return self::generateStandardNumber(
            $date,
            $basePrefix,
            'delivery_orders',
            'delivery_order_number',
            'delivery_orders',
            $branchId,
            $prefix
        );
    }
}