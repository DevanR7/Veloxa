<?php

namespace App\Services;

use App\Contracts\ShippingGatewayInterface;
use App\Models\ShippingProvider;
use App\Services\Gateways\KiriminAjaGateway;
use App\Services\Gateways\ManualShippingGateway;
use Exception;

class ShippingGatewayFactory
{
    /**
     * Membuat instance Shipping Gateway berdasarkan nama provider atau slug.
     *
     * @param string|null $provider (kiriminaja, manual, internal_courier, self_pickup, dll)
     * @param ShippingProvider|null $shippingProvider
     * @return ShippingGatewayInterface
     */
    public static function make(?string $provider = null, ?ShippingProvider $shippingProvider = null): ShippingGatewayInterface
    {
        $provider = strtolower($provider ?? 'manual');

        return match ($provider) {
            'kiriminaja' => new KiriminAjaGateway($shippingProvider),
            'manual', 'internal_courier', 'self_pickup', 'manual_cargo' => new ManualShippingGateway($shippingProvider),
            default => new ManualShippingGateway($shippingProvider),
        };
    }

    /**
     * Membuat instance Shipping Gateway langsung dari model ShippingProvider.
     *
     * @param ShippingProvider $shippingProvider
     * @return ShippingGatewayInterface
     */
    public static function makeFromProvider(ShippingProvider $shippingProvider): ShippingGatewayInterface
    {
        if ($shippingProvider->type === 'gateway' && !empty($shippingProvider->gateway_provider)) {
            return self::make($shippingProvider->gateway_provider, $shippingProvider);
        }

        return self::make('manual', $shippingProvider);
    }
}
