<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$coa = \App\Models\ChartOfAccount::firstOrCreate(
    ['account_number' => '8-1000'],
    [
        'account_name' => 'Laba/Rugi Pelepasan Aset',
        'account_type' => 'Pendapatan', // Other Income
        'normal_balance' => 'Kredit',
        'description' => 'Mencatat gain/loss dari disposal fixed asset',
        'is_active' => true
    ]
);

\App\Models\Setting::updateOrCreate(
    ['key' => 'acct_default_asset_disposal_gain_loss'],
    [
        'value' => $coa->account_id,
        'type' => 'integer',
        'group' => 'accounting',
        'label' => 'Akun Laba/Rugi Pelepasan Aset'
    ]
);

echo "Disposal COA created and saved to settings.\n";
