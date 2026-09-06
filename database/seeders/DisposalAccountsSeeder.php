<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DisposalAccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accounts = [
            [
                'account_number' => '700101',
                'account_name' => 'Laba Pelepasan Aset Tetap',
                'account_type' => 'Pendapatan',
                'normal_balance' => 'Kredit',
                'description' => 'Keuntungan dari penjualan atau pelepasan aset tetap perusahaan',
                'is_active' => true,
            ],
            [
                'account_number' => '800101',
                'account_name' => 'Rugi Pelepasan Aset Tetap',
                'account_type' => 'Beban',
                'normal_balance' => 'Debit',
                'description' => 'Kerugian dari penjualan, write-off, atau pelepasan aset tetap perusahaan',
                'is_active' => true,
            ]
        ];

        foreach ($accounts as $account) {
            \App\Models\ChartOfAccount::updateOrCreate(
                ['account_number' => $account['account_number']],
                $account
            );
        }
    }
}
