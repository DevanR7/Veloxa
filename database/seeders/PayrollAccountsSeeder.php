<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ChartOfAccount;

class PayrollAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'account_number' => '6101',
                'account_name' => 'Beban Gaji & Upah',
                'account_type' => 'Beban',
                'normal_balance' => 'Debit',
                'description' => 'Beban Gaji Karyawan',
                'is_active' => true,
            ],
            [
                'account_number' => '6102',
                'account_name' => 'Beban Tunjangan',
                'account_type' => 'Beban',
                'normal_balance' => 'Debit',
                'description' => 'Beban Tunjangan Karyawan',
                'is_active' => true,
            ],
            [
                'account_number' => '6103',
                'account_name' => 'Beban Lembur',
                'account_type' => 'Beban',
                'normal_balance' => 'Debit',
                'description' => 'Beban Lembur Karyawan',
                'is_active' => true,
            ],
            [
                'account_number' => '2108',
                'account_name' => 'Hutang Gaji & Upah',
                'account_type' => 'Liabilitas',
                'normal_balance' => 'Kredit',
                'description' => 'Hutang Gaji Karyawan (Accrual)',
                'is_active' => true,
            ],
            [
                'account_number' => '2109',
                'account_name' => 'Hutang BPJS',
                'account_type' => 'Liabilitas',
                'normal_balance' => 'Kredit',
                'description' => 'Hutang Iuran BPJS',
                'is_active' => true,
            ],
            [
                'account_number' => '2110',
                'account_name' => 'Hutang PPh 21',
                'account_type' => 'Liabilitas',
                'normal_balance' => 'Kredit',
                'description' => 'Hutang Pajak PPh 21',
                'is_active' => true,
            ]
        ];

        foreach ($accounts as $acc) {
            ChartOfAccount::updateOrCreate(
                ['account_number' => $acc['account_number']],
                $acc
            );
        }
    }
}
