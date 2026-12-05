<?php

namespace App\Services\Gateways;

use App\Contracts\ShippingGatewayInterface;
use App\Models\DeliveryOrder;
use App\Models\ShippingProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Exception;

class KiriminAjaGateway implements ShippingGatewayInterface
{
    protected string $apiToken;
    protected string $baseUrl;
    protected string $mode;
    protected int $timeout;
    protected ?ShippingProvider $provider;

    public function __construct(?ShippingProvider $provider = null)
    {
        $this->provider = $provider;
        $this->apiToken = (string) config('kiriminaja.api_token');
        $this->baseUrl = rtrim((string) config('kiriminaja.base_url', 'https://api.kiriminaja.com'), '/');
        $this->mode = (string) config('kiriminaja.mode', 'staging');
        $this->timeout = (int) config('kiriminaja.timeout', 30);
    }

    /**
     * Helper HTTP client instance
     */
    protected function client()
    {
        $client = Http::withToken($this->apiToken)
            ->baseUrl($this->baseUrl)
            ->timeout($this->timeout)
            ->acceptJson();

        // Di environment local / sandbox, hindari cURL error 60 SSL certificate issue pada Windows
        if (app()->environment('local') || $this->mode === 'sandbox' || $this->mode === 'staging') {
            $client->withoutVerifying();
        }

        return $client;
    }

    /**
     * Memeriksa estimasi tarif pengiriman (ongkir).
     */
    public function checkRates(array $params): array
    {
        try {
            $origin = $params['origin'] ?? $params['origin_subdistrict_id'] ?? null;
            $destination = $params['destination'] ?? $params['destination_subdistrict_id'] ?? null;
            $weight = max(1, (int) ($params['weight'] ?? 1000)); // Minimal 1 gram (biasanya 1000g / 1kg)
            
            $couriers = $params['couriers'] ?? ($this->provider?->config['active_couriers'] ?? [
                'jne', 'jnt', 'sicepat', 'anteraja', 'ninja', 'idexpress', 'sap'
            ]);

            if (is_string($couriers)) {
                $couriers = explode(',', $couriers);
            }

            $payload = [
                'origin' => (int) $origin,
                'destination' => (int) $destination,
                'weight' => $weight,
                'couriers' => $couriers,
            ];

            if (!empty($params['item_value'])) {
                $payload['item_value'] = (float) $params['item_value'];
            }

            // Coba endpoint Mitra API v6.1 terlebih dahulu (sesuai api-1.yaml)
            $response = $this->client()->post('/api/mitra/v6.1/shipping_price', $payload);

            // Fallback ke endpoint legacy v3 jika v6.1 belum aktif / 404
            if (!$response->successful()) {
                $response = $this->client()->post('/api/v3/shipping_rate', $payload);
            }

            if ($response->successful()) {
                $result = $response->json();
                $rates = [];

                // Normalisasi response data KiriminAja
                $dataList = $result['data'] ?? $result['results'] ?? $result['pricing'] ?? [];
                foreach ($dataList as $rate) {
                    $rates[] = [
                        'courier' => strtolower($rate['courier'] ?? $rate['courier_name'] ?? 'courier'),
                        'courier_name' => strtoupper($rate['courier'] ?? $rate['courier_name'] ?? ''),
                        'service' => $rate['service'] ?? $rate['service_name'] ?? 'REG',
                        'service_name' => $rate['service_name'] ?? ($rate['service'] ?? 'Regular'),
                        'cost' => (float) ($rate['cost'] ?? $rate['price'] ?? $rate['tariff'] ?? $rate['shipping_cost'] ?? 0),
                        'etd' => $rate['etd'] ?? $rate['estimation'] ?? $rate['duration'] ?? '-',
                        'description' => $rate['description'] ?? null,
                    ];
                }

                return [
                    'status' => 'success',
                    'data' => $rates,
                ];
            }

            Log::error('KiriminAja checkRates error: ' . $response->body());
            return [
                'status' => 'error',
                'message' => $response->json('message') ?? 'Gagal mengambil tarif dari KiriminAja.',
                'data' => [],
            ];
        } catch (Exception $e) {
            Log::error('KiriminAja checkRates Exception: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => 'Koneksi ke KiriminAja bermasalah: ' . $e->getMessage(),
                'data' => [],
            ];
        }
    }

    /**
     * Membuat booking pengiriman / request pickup kurir.
     */
    public function createShipment(DeliveryOrder $deliveryOrder, array $options = []): array
    {
        try {
            $deliveryOrder->loadMissing(['branch', 'client', 'items.product', 'invoice']);

            $branch = $deliveryOrder->branch;
            $client = $deliveryOrder->client;

            // Hitung berat total jika belum di-set
            $calculatedWeight = 0;
            foreach ($deliveryOrder->items as $item) {
                $itemWeight = $item->product->weight_gram ?? 250; // default 250 gram jika kosong
                $calculatedWeight += ($itemWeight * ($item->quantity ?? 1));
            }
            $weight = max(100, $options['weight'] ?? $calculatedWeight);

            $courier = $options['courier_code'] ?? $deliveryOrder->courier_code ?? 'jne';
            $service = $options['courier_service'] ?? $deliveryOrder->courier_service ?? 'REG';

            $payload = [
                'address' => [
                    'origin_name' => $branch?->contact_person ?? $branch?->name ?? config('app.name'),
                    'origin_phone' => $branch?->phone ?? '08123456789',
                    'origin_address' => $branch?->address ?? 'Alamat Gudang',
                    'origin_subdistrict_id' => (int) ($branch?->subdistrict_id ?? 0),
                    'origin_postal_code' => $branch?->postal_code ?? '',
                    
                    'destination_name' => $client?->person_in_charge ?? $client?->client_name ?? 'Pelanggan',
                    'destination_phone' => $client?->phone_numbers[0] ?? $client?->email ?? '08987654321',
                    'destination_address' => $client?->address ?? 'Alamat Tujuan',
                    'destination_subdistrict_id' => (int) ($client?->subdistrict_id ?? 0),
                    'destination_postal_code' => $client?->postal_code ?? '',
                ],
                'package' => [
                    'order_id' => $deliveryOrder->delivery_order_number,
                    'courier' => strtolower($courier),
                    'service' => strtoupper($service),
                    'weight' => (int) $weight,
                    'item_name' => 'Barang Pesanan ' . $deliveryOrder->delivery_order_number,
                    'item_value' => (float) ($deliveryOrder->invoice?->total_amount ?? 0),
                    'cod' => false,
                    'note' => $deliveryOrder->notes ?? 'Handle with care',
                ],
            ];

            if (!empty($options['pickup_time'])) {
                $payload['schedule'] = $options['pickup_time'];
            }

            $response = $this->client()->post('/api/v3/request_pickup', $payload);

            if ($response->successful()) {
                $resData = $response->json('data') ?? $response->json();

                $bookingId = $resData['booking_id'] ?? $resData['order_id'] ?? null;
                $trackingNumber = $resData['tracking_number'] ?? $resData['awb'] ?? null;
                $labelUrl = $resData['label_url'] ?? $resData['shipping_label'] ?? null;
                $shippingCost = (float) ($resData['shipping_cost'] ?? $options['shipping_cost'] ?? 0);

                // Update DeliveryOrder
                $deliveryOrder->update([
                    'shipping_provider_id' => $this->provider?->shipping_provider_id ?? $deliveryOrder->shipping_provider_id,
                    'courier_code' => $courier,
                    'courier_service' => $service,
                    'tracking_number' => $trackingNumber,
                    'booking_id' => $bookingId,
                    'shipping_label_url' => $labelUrl,
                    'shipping_cost' => $shippingCost,
                    'status' => 'pending', // Menunggu pickup kurir
                    'pickup_scheduled_at' => !empty($options['pickup_time']) ? \Carbon\Carbon::parse($options['pickup_time']) : now(),
                ]);

                // Update invoice jika terhubung
                if ($deliveryOrder->invoice) {
                    $deliveryOrder->invoice->update([
                        'shipping_courier_code' => $courier,
                        'shipping_courier_service' => $service,
                        'shipping_tracking_number' => $trackingNumber,
                        'delivery_status' => 'processing',
                    ]);
                }

                return [
                    'status' => 'success',
                    'message' => 'Request pickup KiriminAja berhasil dibuat.',
                    'booking_id' => $bookingId,
                    'tracking_number' => $trackingNumber,
                    'label_url' => $labelUrl,
                    'shipping_cost' => $shippingCost,
                ];
            }

            Log::error('KiriminAja requestPickup error: ' . $response->body());
            return [
                'status' => 'error',
                'message' => $response->json('message') ?? 'Gagal melakukan request pickup ke KiriminAja.',
                'errors' => $response->json('errors') ?? [],
            ];
        } catch (Exception $e) {
            Log::error('KiriminAja createShipment Exception: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat memproses booking KiriminAja: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Melacak status pengiriman berdasarkan nomor resi.
     */
    public function trackShipment(string $trackingNumber, ?string $courierCode = null): array
    {
        try {
            $payload = [
                'tracking_number' => $trackingNumber,
            ];

            if ($courierCode) {
                $payload['courier'] = strtolower($courierCode);
            }

            $response = $this->client()->post('/api/v3/tracking', $payload);

            if ($response->successful()) {
                $data = $response->json('data') ?? $response->json();

                // Sinkronisasi riwayat ke DeliveryOrder jika ada di DB
                $deliveryOrder = DeliveryOrder::where('tracking_number', $trackingNumber)->first();
                if ($deliveryOrder) {
                    $deliveryOrder->update([
                        'tracking_history' => $data['history'] ?? $data['manifest'] ?? [],
                    ]);

                    // Jika status sudah delivered
                    $currentStatus = strtolower($data['status'] ?? '');
                    if (in_array($currentStatus, ['delivered', 'pod', 'selesai', 'diterima'])) {
                        $deliveryOrder->update(['status' => 'delivered']);
                        if ($deliveryOrder->invoice) {
                            $deliveryOrder->invoice->update(['delivery_status' => 'delivered']);
                        }
                    }
                }

                return [
                    'status' => 'success',
                    'data' => $data,
                ];
            }

            return [
                'status' => 'error',
                'message' => $response->json('message') ?? 'Resi tidak ditemukan atau belum terupdate oleh kurir.',
                'data' => [],
            ];
        } catch (Exception $e) {
            Log::error('KiriminAja trackShipment Exception: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => 'Gagal melacak resi: ' . $e->getMessage(),
                'data' => [],
            ];
        }
    }

    /**
     * Membatalkan pengiriman / request pickup.
     */
    public function cancelShipment(DeliveryOrder $deliveryOrder, ?string $reason = null): array
    {
        try {
            $orderId = $deliveryOrder->booking_id ?? $deliveryOrder->delivery_order_number;

            $payload = [
                'order_id' => $orderId,
                'reason' => $reason ?? 'Pembatalan dari admin TDS',
            ];

            $response = $this->client()->post('/api/v3/cancel_shipment', $payload);

            if ($response->successful()) {
                $deliveryOrder->update([
                    'status' => 'cancelled',
                    'system_notes' => trim(($deliveryOrder->system_notes ?? '') . "\n[KiriminAja Batal: " . ($reason ?? 'Dibatalkan oleh staf') . "]"),
                ]);

                return [
                    'status' => 'success',
                    'message' => 'Pengiriman KiriminAja berhasil dibatalkan.',
                ];
            }

            return [
                'status' => 'error',
                'message' => $response->json('message') ?? 'Gagal membatalkan pengiriman di KiriminAja.',
            ];
        } catch (Exception $e) {
            Log::error('KiriminAja cancelShipment Exception: ' . $e->getMessage());
            return [
                'status' => 'error',
                'message' => 'Terjadi kesalahan pembatalan: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Mendapatkan URL cetak label resi thermal/PDF.
     */
    public function getShippingLabel(DeliveryOrder $deliveryOrder): ?string
    {
        if (!empty($deliveryOrder->shipping_label_url)) {
            return $deliveryOrder->shipping_label_url;
        }

        try {
            $orderId = $deliveryOrder->booking_id ?? $deliveryOrder->delivery_order_number;
            $response = $this->client()->get("/api/v3/shipping_label", ['order_id' => $orderId]);

            if ($response->successful()) {
                $url = $response->json('data.label_url') ?? $response->json('label_url');
                if ($url) {
                    $deliveryOrder->update(['shipping_label_url' => $url]);
                    return $url;
                }
            }
        } catch (Exception $e) {
            Log::error('KiriminAja getShippingLabel Exception: ' . $e->getMessage());
        }

        return null;
    }

    // =========================================================================
    // WILAYAH & ADDRESS COVERAGE HELPERS
    // =========================================================================

    public function getProvinces(): array
    {
        return Cache::remember('kiriminaja_provinces', 86400, function () {
            try {
                // Sesuai api-1.yaml: POST /api/mitra/province
                $response = $this->client()->post('/api/mitra/province');

                // Fallback jika 404
                if (!$response->successful()) {
                    $response = $this->client()->get('/api/v3/address/provinces');
                }

                if ($response->successful()) {
                    $raw = $response->json('datas') ?? $response->json('data') ?? [];
                    return array_map(function ($item) {
                        return [
                            'id' => (int) ($item['id'] ?? $item['province_id'] ?? 0),
                            'name' => (string) ($item['provinsi_name'] ?? $item['name'] ?? $item['province_name'] ?? ''),
                        ];
                    }, $raw);
                }
                return [];
            } catch (Exception $e) {
                Log::error('KiriminAja getProvinces: ' . $e->getMessage());
                return [];
            }
        });
    }

    public function getCities(string|int $provinceId): array
    {
        return Cache::remember("kiriminaja_cities_{$provinceId}", 86400, function () use ($provinceId) {
            try {
                // Sesuai api-1.yaml: POST /api/mitra/city dengan body { provinsi_id }
                $response = $this->client()->post('/api/mitra/city', ['provinsi_id' => (int) $provinceId]);

                // Fallback jika 404
                if (!$response->successful()) {
                    $response = $this->client()->get('/api/v3/address/cities', ['province_id' => $provinceId]);
                }

                if ($response->successful()) {
                    $raw = $response->json('datas') ?? $response->json('data') ?? [];
                    return array_map(function ($item) {
                        $rawName = $item['kabupaten_name'] ?? $item['city_name'] ?? $item['name'] ?? '';
                        $type = !empty($item['type']) ? trim($item['type']) . ' ' : '';
                        $displayName = trim($type . $rawName);

                        return [
                            'id' => (int) ($item['id'] ?? $item['city_id'] ?? 0),
                            'name' => $displayName ?: (string) $rawName,
                            'type' => (string) ($item['type'] ?? ''),
                            'postal_code' => (string) ($item['postal_code'] ?? ''),
                        ];
                    }, $raw);
                }
                return [];
            } catch (Exception $e) {
                Log::error('KiriminAja getCities: ' . $e->getMessage());
                return [];
            }
        });
    }

    public function getDistricts(string|int $cityId): array
    {
        return Cache::remember("kiriminaja_districts_{$cityId}", 86400, function () use ($cityId) {
            try {
                // Sesuai api-1.yaml: POST /api/mitra/kecamatan dengan body { kabupaten_id }
                $response = $this->client()->post('/api/mitra/kecamatan', ['kabupaten_id' => (int) $cityId]);

                // Fallback jika 404
                if (!$response->successful()) {
                    $response = $this->client()->get('/api/v3/address/districts', ['city_id' => $cityId]);
                }

                if ($response->successful()) {
                    $raw = $response->json('datas') ?? $response->json('data') ?? [];
                    return array_map(function ($item) {
                        return [
                            'id' => (int) ($item['id'] ?? $item['district_id'] ?? 0),
                            'name' => (string) ($item['kecamatan_name'] ?? $item['name'] ?? $item['district_name'] ?? ''),
                        ];
                    }, $raw);
                }
                return [];
            } catch (Exception $e) {
                Log::error('KiriminAja getDistricts: ' . $e->getMessage());
                return [];
            }
        });
    }

    public function getSubdistricts(string|int $districtId): array
    {
        return Cache::remember("kiriminaja_subdistricts_{$districtId}", 86400, function () use ($districtId) {
            try {
                // Sesuai api-1.yaml: POST /api/mitra/kelurahan dengan body { kecamatan_id }
                $response = $this->client()->post('/api/mitra/kelurahan', ['kecamatan_id' => (int) $districtId]);

                // Fallback jika 404
                if (!$response->successful()) {
                    $response = $this->client()->get('/api/v3/address/subdistricts', ['district_id' => $districtId]);
                }

                if ($response->successful()) {
                    // Sesuai catatan api-1.yaml: endpoint kelurahan merespons dengan key 'results' bukan 'datas'
                    $raw = $response->json('results') ?? $response->json('datas') ?? $response->json('data') ?? [];
                    return array_map(function ($item) {
                        return [
                            'id' => (int) ($item['id'] ?? $item['subdistrict_id'] ?? 0),
                            'name' => (string) ($item['kelurahan_name'] ?? $item['name'] ?? $item['subdistrict_name'] ?? ''),
                            'postal_code' => (string) ($item['post_code'] ?? $item['postal_code'] ?? $item['zip_code'] ?? ''),
                        ];
                    }, $raw);
                }
                return [];
            } catch (Exception $e) {
                Log::error('KiriminAja getSubdistricts: ' . $e->getMessage());
                return [];
            }
        });
    }
}
