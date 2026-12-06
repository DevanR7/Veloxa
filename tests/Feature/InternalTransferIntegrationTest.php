<?php

use App\Models\User;
use App\Models\CompanyBankAccount;
use App\Models\ChartOfAccount;
use App\Models\InternalTransfer;
use App\Models\GeneralLedger;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    $this->superadmin = User::first();
    $this->actingAs($this->superadmin);

    // Need 2 company bank accounts
    $this->bankAccounts = CompanyBankAccount::take(2)->get();

    $this->adminFeeAccount = ChartOfAccount::where('account_type', 'Beban')->where('is_active', true)->first();
});

it('tests the procedural flow of Internal Transfer (Draft -> Update -> Cancel)', function () {
    $fromBank = $this->bankAccounts[0];
    $toBank = $this->bankAccounts[1];

    // 1. Create Draft Transfer
    $transferData = [
        'transfer_date' => now()->format('Y-m-d'),
        'amount' => 1500000,
        'from_bank_account_id' => $fromBank->company_bank_account_id,
        'to_bank_account_id' => $toBank->company_bank_account_id,
        'admin_fee_amount' => 0,
        'reference_number' => 'REF-TRF-001',
        'notes' => 'Test Draft Transfer',
        'action' => 'draft'
    ];

    $response = $this->post(route('admin.internal-transfers.store'), $transferData);
    $response->assertSessionHasNoErrors();
    $response->assertSessionMissing('error');
    
    $transfer = InternalTransfer::where('notes', 'Test Draft Transfer')->first();
    expect($transfer)->not->toBeNull();
    expect($transfer->status)->toBe('draft');
    expect($transfer->amount)->toBe(1500000.0);

    $journalCount = GeneralLedger::where('reference_type', InternalTransfer::class)
        ->where('reference_id', $transfer->transfer_id)
        ->count();
    expect($journalCount)->toBe(0);

    // 2. Update to Completed with Admin Fee
    $updateData = [
        'transfer_date' => now()->format('Y-m-d'),
        'amount' => 2000000,
        'from_bank_account_id' => $fromBank->company_bank_account_id,
        'to_bank_account_id' => $toBank->company_bank_account_id,
        'admin_fee_amount' => 2500,
        'admin_fee_account_id' => $this->adminFeeAccount->account_id,
        'reference_number' => 'REF-TRF-001-ED',
        'notes' => 'Test Completed Transfer',
        'action' => 'completed'
    ];
    
    $response = $this->put(route('admin.internal-transfers.update', $transfer), $updateData);
    $response->assertSessionHasNoErrors();
    $response->assertSessionMissing('error');
    
    $transfer->refresh();
    expect($transfer->amount)->toBe(2000000.0);
    expect($transfer->status)->toBe('completed');
    expect($transfer->notes)->toBe('Test Completed Transfer');

    // 3. Check Journal Entries
    $journalCount = GeneralLedger::where('reference_type', InternalTransfer::class)
        ->where('reference_id', $transfer->transfer_id)
        ->count();
    
    // Debit toBank, Debit adminFee, Credit fromBank = 3 entries
    expect($journalCount)->toBe(3);

    // 4. Cancel Transfer
    $response = $this->delete(route('admin.internal-transfers.destroy', $transfer), [
        'cancel_reason' => 'Batal transfer bos'
    ]);
    $response->assertSessionHasNoErrors();
    $response->assertSessionMissing('error');

    $transfer->refresh();
    expect($transfer->status)->toBe('cancelled');

    // Reversal journal check
    $reversalCount = GeneralLedger::where('reference_type', InternalTransfer::class)
        ->where('reference_id', $transfer->transfer_id)
        ->where('description', 'like', '%Reversal%')
        ->count();
    expect($reversalCount)->toBe(3);
});
