<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Currency;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $currencies = [
            [
                'code' => 'IDR',
                'name' => 'Rupiah Indonesia',
                'symbol' => 'Rp',
                'exchange_rate' => 1.000000,
                'is_base' => true,
                'is_active' => true,
            ],
            [
                'code' => 'USD',
                'name' => 'Dolar Amerika Serikat',
                'symbol' => '$',
                'exchange_rate' => 16250.000000,
                'is_base' => false,
                'is_active' => true,
            ],
            [
                'code' => 'EUR',
                'name' => 'Euro',
                'symbol' => '€',
                'exchange_rate' => 17500.000000,
                'is_base' => false,
                'is_active' => true,
            ],
            [
                'code' => 'SGD',
                'name' => 'Dolar Singapura',
                'symbol' => 'S$',
                'exchange_rate' => 12050.000000,
                'is_base' => false,
                'is_active' => true,
            ],
            [
                'code' => 'JPY',
                'name' => 'Yen Jepang',
                'symbol' => '¥',
                'exchange_rate' => 105.000000,
                'is_base' => false,
                'is_active' => true,
            ],
            [
                'code' => 'GBP',
                'name' => 'Pound Sterling Inggris',
                'symbol' => '£',
                'exchange_rate' => 20600.000000,
                'is_base' => false,
                'is_active' => true,
            ],
            [
                'code' => 'AUD',
                'name' => 'Dolar Australia',
                'symbol' => 'A$',
                'exchange_rate' => 10850.000000,
                'is_base' => false,
                'is_active' => true,
            ],
            [
                'code' => 'CNY',
                'name' => 'Yuan Tiongkok',
                'symbol' => '¥',
                'exchange_rate' => 2240.000000,
                'is_base' => false,
                'is_active' => true,
            ],
            [
                'code' => 'MYR',
                'name' => 'Ringgit Malaysia',
                'symbol' => 'RM',
                'exchange_rate' => 3450.000000,
                'is_base' => false,
                'is_active' => true,
            ],
            [
                'code' => 'THB',
                'name' => 'Baht Thailand',
                'symbol' => '฿',
                'exchange_rate' => 445.000000,
                'is_base' => false,
                'is_active' => true,
            ],
        ];

        foreach ($currencies as $currencyData) {
            Currency::updateOrCreate(
                ['code' => $currencyData['code']],
                $currencyData
            );
        }
    }
}
