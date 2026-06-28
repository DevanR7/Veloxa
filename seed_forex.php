<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$account = App\Models\ChartOfAccount::firstOrCreate(
    ['account_number' => '700-02'], 
    [
        'account_name' => 'Laba/Rugi Selisih Kurs', 
        'account_type' => 'Pendapatan', 
        'normal_balance' => 'Kredit', 
        'is_active' => true
    ]
);

App\Models\Setting::updateOrCreate(
    ['key' => 'acct_default_forex_gain_loss'], 
    [
        'value' => $account->id, 
        'type' => 'number', 
        'group' => 'accounting', 
        'label' => 'Default Akun Selisih Kurs (Forex Gain/Loss)'
    ]
);

echo "Done seeding Forex Gain/Loss account and setting.\n";
