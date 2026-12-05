<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ShippingProvider;

class ShippingProviderSeeder extends Seeder
{
    public function run(): void
    {
        ShippingProvider::create([
            'name' => 'Ambil Sendiri (Self Pickup)',
            'code' => 'self_pickup',
            'type' => 'manual',
            'gateway_provider' => null,
            'pricing_type' => 'free',
            'flat_rate' => 0,
            'config' => [
                'description' => 'Pelanggan mengambil barang langsung di gudang / kantor cabang TDS.'
            ],
            'is_active' => true,
            'is_available_for_admin' => true,
            'is_available_for_client' => true,
        ]);

        ShippingProvider::create([
            'name' => 'Kurir Toko / Armada Sendiri',
            'code' => 'internal_courier',
            'type' => 'manual',
            'gateway_provider' => null,
            'pricing_type' => 'free',
            'flat_rate' => 0,
            'config' => [
                'description' => 'Pengiriman menggunakan supir dan armada kendaraan operasional internal.'
            ],
            'is_active' => true,
            'is_available_for_admin' => true,
            'is_available_for_client' => true,
        ]);

        ShippingProvider::create([
            'name' => 'Ekspedisi / Kargo Manual',
            'code' => 'manual_cargo',
            'type' => 'manual',
            'gateway_provider' => null,
            'pricing_type' => 'manual_input',
            'flat_rate' => 0,
            'config' => [
                'description' => 'Pengiriman via kargo/ekspedisi luar (Dakota, Indah Cargo, dll.) dengan input resi manual.'
            ],
            'is_active' => true,
            'is_available_for_admin' => true,
            'is_available_for_client' => false,
        ]);

        ShippingProvider::create([
            'name' => 'KiriminAja (Multi-Ekspedisi)',
            'code' => 'kiriminaja',
            'type' => 'gateway',
            'gateway_provider' => 'kiriminaja',
            'pricing_type' => 'calculated_api',
            'flat_rate' => 0,
            'config' => [
                'active_couriers' => ['jne', 'jnt', 'sicepat', 'anteraja', 'ninja', 'idexpress', 'sap'],
                'allow_cod' => false,
                'default_package_type' => 'parcel',
            ],
            'is_active' => true,
            'is_available_for_admin' => true,
            'is_available_for_client' => true,
        ]);
    }
}
