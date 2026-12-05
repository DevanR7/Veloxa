<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\LogsActivity;

class ShippingProvider extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $primaryKey = 'shipping_provider_id';

    protected $fillable = [
        'name',
        'code',
        'type',
        'gateway_provider',
        'pricing_type',
        'flat_rate',
        'config',
        'is_active',
        'is_available_for_admin',
        'is_available_for_client',
    ];

    protected $casts = [
        'flat_rate' => 'float',
        'config' => 'array',
        'is_active' => 'boolean',
        'is_available_for_admin' => 'boolean',
        'is_available_for_client' => 'boolean',
    ];

    public function deliveryOrders(): HasMany
    {
        return $this->hasMany(DeliveryOrder::class, 'shipping_provider_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'shipping_provider_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'shipping_provider_id');
    }
}
