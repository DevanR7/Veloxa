<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;
use App\Models\ChartOfAccount;

class VatOutSettingSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        
        // Find Short Term Liabilities parent (2100) or root Liabilities (2000)
        $parentAccount = ChartOfAccount::where('account_number', '2100')->first();
        if (!$parentAccount) {
            $parentAccount = ChartOfAccount::where('account_number', '2000')->first();
        }
        
        $parentId = $parentAccount ? $parentAccount->account_id : null;
        
        // Create 2107 - PPN Keluaran if not exists
        $account = ChartOfAccount::firstOrCreate(
            ['account_number' => '2107'],
            [
                'parent_account_id' => $parentId,
                'account_name' => 'PPN Keluaran',
                'account_type' => 'Liabilitas',
                'normal_balance' => 'Kredit',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now
            ]
        );
        
        // Update Setting mapping
        Setting::updateOrCreate(
            ['key' => 'acct_default_vat_out'],
            ['value' => $account->account_id]
        );
    }
}
