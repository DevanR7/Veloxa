<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryOrder;
use App\Models\ShippingProvider;
use App\Services\Gateways\KiriminAjaGateway;
use App\Services\ShippingGatewayFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShippingGatewayController extends Controller
{
    /**
     * Memeriksa estimasi tarif pengiriman (ongkir) dari form Order/Invoice.
     */
    public function checkRates(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'shipping_provider_id' => 'nullable|exists:shipping_providers,shipping_provider_id',
            'origin' => 'nullable|integer',
            'destination' => 'nullable|integer',
            'weight' => 'nullable|numeric|min:1',
            'couriers' => 'nullable',
            'item_value' => 'nullable|numeric',
        ]);

        $provider = null;
        if (!empty($validated['shipping_provider_id'])) {
            $provider = ShippingProvider::find($validated['shipping_provider_id']);
        } else {
            $provider = ShippingProvider::where('type', 'gateway')->where('is_active', true)->first();
        }

        if (!$provider) {
            return response()->json([
                'status' => 'error',
                'message' => 'Provider pengiriman tidak ditemukan atau belum aktif.',
                'data' => []
            ], 422);
        }

        $gateway = ShippingGatewayFactory::makeFromProvider($provider);
        $result = $gateway->checkRates($validated);

        return response()->json($result);
    }

    /**
     * Helper Wilayah: Daftar Provinsi
     */
    public function getProvinces(): JsonResponse
    {
        $gateway = new KiriminAjaGateway();
        $provinces = $gateway->getProvinces();
        return response()->json(['status' => 'success', 'data' => $provinces]);
    }

    /**
     * Helper Wilayah: Daftar Kota / Kabupaten
     */
    public function getCities(Request $request): JsonResponse
    {
        $request->validate(['province_id' => 'required']);
        $gateway = new KiriminAjaGateway();
        $cities = $gateway->getCities($request->province_id);
        return response()->json(['status' => 'success', 'data' => $cities]);
    }

    /**
     * Helper Wilayah: Daftar Kecamatan
     */
    public function getDistricts(Request $request): JsonResponse
    {
        $request->validate(['city_id' => 'required']);
        $gateway = new KiriminAjaGateway();
        $districts = $gateway->getDistricts($request->city_id);
        return response()->json(['status' => 'success', 'data' => $districts]);
    }

    /**
     * Helper Wilayah: Daftar Kelurahan / Subdistrict
     */
    public function getSubdistricts(Request $request): JsonResponse
    {
        $request->validate(['district_id' => 'required']);
        $gateway = new KiriminAjaGateway();
        $subdistricts = $gateway->getSubdistricts($request->district_id);
        return response()->json(['status' => 'success', 'data' => $subdistricts]);
    }

    /**
     * Request Pickup / Booking ke KiriminAja untuk Surat Jalan tertentu.
     */
    public function requestPickup(Request $request, int $id): JsonResponse
    {
        $deliveryOrder = DeliveryOrder::with(['client', 'invoice', 'branch', 'items.product'])->findOrFail($id);

        $validated = $request->validate([
            'courier_code' => 'required|string',
            'courier_service' => 'required|string',
            'shipping_cost' => 'nullable|numeric|min:0',
            'pickup_time' => 'nullable|string',
            'weight' => 'nullable|numeric|min:100',
        ]);

        $provider = null;
        if ($deliveryOrder->shipping_provider_id) {
            $provider = ShippingProvider::find($deliveryOrder->shipping_provider_id);
        }

        if (!$provider || $provider->type !== 'gateway') {
            $provider = ShippingProvider::where('type', 'gateway')
                ->where('gateway_provider', 'kiriminaja')
                ->where('is_active', true)
                ->first();
        }

        if (!$provider) {
            return response()->json([
                'status' => 'error',
                'message' => 'Provider gateway KiriminAja belum diaktifkan.',
            ], 422);
        }

        $gateway = ShippingGatewayFactory::makeFromProvider($provider);
        $result = $gateway->createShipment($deliveryOrder, $validated);

        if ($result['status'] === 'success') {
            return response()->json([
                'status' => 'success',
                'message' => $result['message'] ?? 'Request pickup berhasil.',
                'data' => $deliveryOrder->fresh(['shippingProvider', 'client']),
            ]);
        }

        return response()->json($result, 422);
    }

    /**
     * Lacak Status Resi Realtime untuk Surat Jalan tertentu.
     */
    public function track(Request $request, int $id): JsonResponse
    {
        $deliveryOrder = DeliveryOrder::findOrFail($id);

        if (empty($deliveryOrder->tracking_number)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Surat Jalan ini belum memiliki nomor resi (AWB).',
            ], 422);
        }

        $provider = $deliveryOrder->shippingProvider;
        $gateway = $provider ? ShippingGatewayFactory::makeFromProvider($provider) : new KiriminAjaGateway();

        $result = $gateway->trackShipment(
            $deliveryOrder->tracking_number,
            $deliveryOrder->courier_code
        );

        return response()->json($result);
    }

    /**
     * Membatalkan Booking Pengiriman ke Ekspedisi.
     */
    public function cancelShipment(Request $request, int $id): JsonResponse
    {
        $deliveryOrder = DeliveryOrder::findOrFail($id);
        $reason = $request->input('reason', 'Dibatalkan oleh staf logistik');

        $provider = $deliveryOrder->shippingProvider;
        $gateway = $provider ? ShippingGatewayFactory::makeFromProvider($provider) : new KiriminAjaGateway();

        $result = $gateway->cancelShipment($deliveryOrder, $reason);

        return response()->json($result);
    }
}
