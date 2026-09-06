<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;
use App\Models\ChartOfAccount;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Profil Perusahaan
        $settings = [
            ['key' => 'company_name', 'value' => 'Trois Dinamika Sentosa'],
            ['key' => 'company_owner', 'value' => 'Tjen, Djan Sen'],
            ['key' => 'company_address', 'value' => 'Permata Batursari Blok K3 No. 15, Plamongan Indah'],
            ['key' => 'company_city_province', 'value' => 'Semarang, Jawa Tengah'],
            ['key' => 'company_npwp', 'value' => '07.807.425.9-508.000'],
            ['key' => 'company_phone', 'value' => '081-809-550-671'],
            ['key' => 'system_version', 'value' => '2.5.8'],
            ['key' => 'target_sales_monthly', 'value' => '500000000'],
            ['key' => 'depreciation_start_policy', 'value' => 'full_month_from_acquisition'],
        ];

        foreach ($settings as $s) {
            Setting::updateOrCreate(['key' => $s['key']], ['value' => $s['value']]);
        }

        // 2. Mapping Akun Default (PENTING UNTUK CONTROLLER)
        $accountMapping = [
            'acct_default_ar'                => '1102', // Piutang Usaha
            'acct_default_ap'                => '2101', // Hutang Dagang
            'acct_default_inventory'         => '1105', // Persediaan
            'acct_default_sales_revenue'     => '4101', // Pendapatan
            'acct_default_cogs'              => '5101', // HPP
            'acct_default_invoice_return'    => '4102', // Retur Jual
            'acct_default_purchase_return'   => '5102', // Retur Beli
            'acct_default_client_deposit'    => '2105', // Deposit Klien
            'acct_default_supplier_deposit'  => '1106', // Deposit Supplier
            'acct_default_inventory_adjustment' => '6201', // Selisih Stok
            'acct_default_gateway'           => '1101.99', // Midtrans
            'acct_default_retained_earnings' => '3103', // Laba Ditahan
            'acct_default_rounding_difference' => '6202', // Selisih Pembulatan
            'acct_default_vat_in'            => '1107', // PPN Masukan
            'acct_default_vat_out'           => '2107', // PPN Keluaran
            'acct_default_other_income'             => '7101', // Pendapatan Biaya Tambahan
            'acct_default_asset_disposal_gain'      => '700101', // Laba Pelepasan Aset
            'acct_default_asset_disposal_loss'      => '800101', // Rugi Pelepasan Aset
            'acct_default_forex_gain_loss'          => '7103', // Laba Selisih Kurs
            'acct_default_salary_expense'           => '6101', // Beban Gaji & Upah
            'acct_default_salary_payable'           => '2108', // Hutang Gaji & Upah
            'acct_default_bpjs_payable'             => '2109', // Hutang BPJS
            'acct_default_tax_payable'              => '2110', // Hutang PPh 21
        ];

        foreach ($accountMapping as $key => $accNumber) {
            $account = ChartOfAccount::where('account_number', $accNumber)->first();
            if ($account) {
                Setting::updateOrCreate(['key' => $key], ['value' => $account->account_id]);
            }
        }

        // 3. Prefix Penomoran Dokumen
        $prefixes = [
            'prefix_sq' => 'SQ',
            'prefix_do' => 'SJ',
            'prefix_sr' => 'SR',
            'prefix_receipt' => 'RCP',
            'prefix_bulk_sls' => 'BIP',
            'prefix_grn' => 'GRN',
            'prefix_pr' => 'PR',
            'prefix_receipt_po' => 'PPO',
            'prefix_bulk_po' => 'BPP',
            'prefix_ocr' => 'OCR',
            'prefix_stf' => 'STF',
            'prefix_sop' => 'SOP',
            'prefix_itf' => 'ITF',
            'prefix_exp' => 'EXP',
            'prefix_loan' => 'LOAN',
            'prefix_eq' => 'EQ',
            'prefix_rec' => 'REC',
            'prefix_jum' => 'JUM',
            'prefix_fa' => 'FA',
            'prefix_ctr' => 'CTR',
            'prefix_pay' => 'PAY',
            'prefix_lpay' => 'LPAY',
            'prefix_lrq' => 'LRQ',
            'prefix_otr' => 'OTR',
            'prefix_iadj' => 'ADJ-INV',
            'prefix_padj' => 'ADJ-PO',
            'prefix_bom' => 'BOM',
            'prefix_mpo' => 'MPO',
            'prefix_prj' => 'PRJ',
            'prefix_pmu' => 'PMU',
            'prefix_reim' => 'REIM',
        ];

        foreach ($prefixes as $key => $val) {
            Setting::firstOrCreate(['key' => $key], ['value' => $val]);
        }
    }
}
