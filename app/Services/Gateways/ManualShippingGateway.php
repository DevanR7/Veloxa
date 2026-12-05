<?php

namespace App\Services\Gateways;

use App\Contracts\ShippingGatewayInterface;
use App\Models\DeliveryOrder;
use App\Models\ShippingProvider;
use Illuminate\Support\Facades\Log;

class ManualShippingGateway implements ShippingGatewayInterface
{
    protected ?ShippingProvider $provider;

    public function __construct(?ShippingProvider $provider = null)
    {
        $this->provider = $provider;
    }

    public function checkRates(array $params): array
    {
        if (!$this->provider) {
            return [
                'status' => 'success',
                'data' => []
            ];
        }

        $cost = 0;
        $serviceName = $this->provider->name;

        if ($this->provider->pricing_type === 'flat') {
            $cost = (float) $this->provider->flat_rate;
        } elseif ($this->provider->pricing_type === 'free') {
            $cost = 0;
        }

        return [
            'status' => 'success',
            'data' => [
                [
                    'courier' => $this->provider->code ?? 'manual',
                    'service' => 'STANDARD',
                    'service_name' => $serviceName,
                    'cost' => $cost,
                    'etd' => '1-3 Hari',
                    'pricing_type' => $this->provider->pricing_type,
                ]
            ]
        ];
    }

    public function createShipment(DeliveryOrder $deliveryOrder, array $options = []): array
    {
        $trackingNumber = $options['tracking_number'] ?? $deliveryOrder->tracking_number ?? ('DO-' . $deliveryOrder->delivery_order_number);

        $deliveryOrder->update([
            'tracking_number' => $trackingNumber,
            'driver_name' => $options['driver_name'] ?? $deliveryOrder->driver_name,
            'license_plate' => $options['license_plate'] ?? $deliveryOrder->license_plate,
            'courier_code' => $this->provider->code ?? 'manual',
            'courier_service' => $options['courier_service'] ?? 'STANDARD',
            'shipping_cost' => $options['shipping_cost'] ?? $deliveryOrder->shipping_cost ?? 0,
            'status' => $options['status'] ?? 'shipped',
        ]);

        return [
            'status' => 'success',
            'message' => 'Pengiriman manual berhasil diproses.',
            'tracking_number' => $trackingNumber,
            'booking_id' => null,
            'label_url' => route('admin.delivery-orders.print', $deliveryOrder->delivery_order_id),
        ];
    }

    public function trackShipment(string $trackingNumber, ?string $courierCode = null): array
    {
        $deliveryOrder = DeliveryOrder::where('tracking_number', $trackingNumber)
            ->orWhere('delivery_order_number', $trackingNumber)
            ->first();

        if (!$deliveryOrder) {
            return [
                'status' => 'error',
                'message' => 'Data pengiriman tidak ditemukan di sistem.',
                'data' => []
            ];
        }

        return [
            'status' => 'success',
            'data' => [
                'tracking_number' => $deliveryOrder->tracking_number,
                'status' => $deliveryOrder->status,
                'courier' => $deliveryOrder->courier_code ?? 'Armada Internal / Manual',
                'service' => $deliveryOrder->courier_service ?? 'STANDARD',
                'driver_name' => $deliveryOrder->driver_name,
                'license_plate' => $deliveryOrder->license_plate,
                'history' => [
                    [
                        'date' => $deliveryOrder->created_at?->format('Y-m-d H:i:s'),
                        'desc' => 'Surat Jalan diterbitkan (' . $deliveryOrder->delivery_order_number . ')',
                        'location' => $deliveryOrder->branch?->name ?? 'Gudang'
                    ],
                    [
                        'date' => $deliveryOrder->delivery_date?->format('Y-m-d'),
                        'desc' => 'Status pengiriman: ' . strtoupper($deliveryOrder->status),
                        'location' => $deliveryOrder->client?->client_name ?? 'Tujuan'
                    ]
                ]
            ]
        ];
    }

    public function cancelShipment(DeliveryOrder $deliveryOrder, ?string $reason = null): array
    {
        $deliveryOrder->update([
            'status' => 'cancelled',
            'system_notes' => trim(($deliveryOrder->system_notes ?? '') . "\n[Batal Pengiriman: " . ($reason ?? 'Dibatalkan oleh staf') . "]"),
        ]);

        return [
            'status' => 'success',
            'message' => 'Pengiriman berhasil dibatalkan.'
        ];
    }

    public function getShippingLabel(DeliveryOrder $deliveryOrder): ?string
    {
        return route('admin.delivery-orders.print', $deliveryOrder->delivery_order_id);
    }
}
