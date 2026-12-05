<?php

namespace App\Contracts;

use App\Models\DeliveryOrder;

interface ShippingGatewayInterface
{
    /**
     * Memeriksa estimasi tarif pengiriman (ongkir).
     *
     * @param array $params [origin, destination, weight, couriers, item_value, etc.]
     * @return array
     */
    public function checkRates(array $params): array;

    /**
     * Membuat booking pengiriman / request pickup kurir.
     *
     * @param DeliveryOrder $deliveryOrder
     * @param array $options
     * @return array
     */
    public function createShipment(DeliveryOrder $deliveryOrder, array $options = []): array;

    /**
     * Melacak status pengiriman berdasarkan nomor resi.
     *
     * @param string $trackingNumber
     * @param string|null $courierCode
     * @return array
     */
    public function trackShipment(string $trackingNumber, ?string $courierCode = null): array;

    /**
     * Membatalkan pengiriman / request pickup.
     *
     * @param DeliveryOrder $deliveryOrder
     * @param string|null $reason
     * @return array
     */
    public function cancelShipment(DeliveryOrder $deliveryOrder, ?string $reason = null): array;

    /**
     * Mendapatkan URL link cetak label resi kurir.
     *
     * @param DeliveryOrder $deliveryOrder
     * @return string|null
     */
    public function getShippingLabel(DeliveryOrder $deliveryOrder): ?string;
}
