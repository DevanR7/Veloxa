<?php

use App\Models\User;
use App\Models\Loan;
use App\Models\ChartOfAccount;
use App\Models\GeneralLedger;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    $this->superadmin = User::first();
    $this->actingAs($this->superadmin);

    $this->loanAccount = ChartOfAccount::where('account_type', 'Liabilitas')->where('is_active', true)->first();
    $this->cashAccount = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->first();
});

it('tests the procedural flow of Loan (Draft -> Pending -> Approve -> Cancel)', function () {
    // 1. Create Draft Loan
    $loanData = [
        'lender_name' => 'Bank Mandiri',
        'reference_number' => 'REF-LOAN-001',
        'loan_date' => now()->format('Y-m-d'),
        'principal_amount' => 50000000,
        'description' => 'Test Loan Integration',
        'loan_account_id' => $this->loanAccount->account_id,
        'cash_bank_account_id' => $this->cashAccount->account_id,
    ];

    $response = $this->post(route('admin.loans.store'), $loanData);
    $response->assertSessionHasNoErrors();
    
    $loan = Loan::where('lender_name', 'Bank Mandiri')->first();
    expect($loan)->not->toBeNull();
    expect($loan->status)->toBe('draft');
    expect($loan->remaining_balance)->toBe(50000000.0);

    // 2. Submit Loan
    $response = $this->post(route('admin.loans.submit', $loan));
    $response->assertSessionHasNoErrors();
    
    $loan->refresh();
    expect($loan->status)->toBe('pending');

    // 3. Approve Loan
    $response = $this->post(route('admin.loans.approve', $loan));
    $response->assertSessionHasNoErrors();
    
    $loan->refresh();
    expect($loan->status)->toBe('active');
    expect($loan->approved_by)->not->toBeNull();

    // Check Journal Entries
    $journalCount = GeneralLedger::where('reference_type', Loan::class)
        ->where('reference_id', $loan->loan_id)
        ->count();
    expect($journalCount)->toBe(2);

    // 4. Cancel Loan
    $response = $this->delete(route('admin.loans.cancel', $loan), [
        'cancel_reason' => 'Batal pinjam bos'
    ]);
    $response->assertSessionHasNoErrors();

    $loan->refresh();
    expect($loan->status)->toBe('cancelled');

    // Check Reversal Journal
    $reversalCount = GeneralLedger::where('reference_type', Loan::class)
        ->where('reference_id', $loan->loan_id)
        ->where('description', 'like', '%Void%')
        ->count();
    expect($reversalCount)->toBe(2);
});
