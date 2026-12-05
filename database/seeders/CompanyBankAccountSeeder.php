<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CompanyBankAccount;
use App\Models\ChartOfAccount;

class CompanyBankAccountSeeder extends Seeder
{
    public function run(): void
    {
        $kasTunai    = ChartOfAccount::where('account_number', '1101.01')->first();
        $bankBca     = ChartOfAccount::where('account_number', '1101.02')->first();
        $bankMandiri = ChartOfAccount::where('account_number', '1101.03')->first();
        $kasMidtrans = ChartOfAccount::where('account_number', '1101.99')->first();

        $accounts = [
            [
                'bank_name' => 'BCA',
                'account_name' => 'Tjen Djan Sen',
                'account_number' => '462-034-2896',
                'chart_of_account_id' => $bankBca?->account_id, 
                'is_active' => true,
            ],
            [
                'bank_name' => 'Cash/Tunai',
                'account_name' => 'Trois Dinamika Sentosa',
                'account_number' => null,
                'chart_of_account_id' => $kasTunai?->account_id, 
                'is_active' => true,
            ],
            [
                'bank_name' => 'Midtrans',
                'account_name' => 'Payment Gateway',
                'account_number' => null,
                'chart_of_account_id' => $kasMidtrans?->account_id, 
                'is_active' => true,
                'show_in_purchase_order' => false,
                'show_in_invoice' => false,
                'show_in_pdf' => false,
                'show_in_client_portal' => false,
                'show_in_web' => false,
            ],
        ];

        foreach ($accounts as $account) {
            CompanyBankAccount::updateOrCreate(
                ['bank_name' => $account['bank_name']],
                $account
            );
        }
    }
}
