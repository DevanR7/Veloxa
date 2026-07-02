<?php

use App\Models\User;
use App\Models\Expense;
use App\Models\ChartOfAccount;
use App\Models\CostCenter;
use App\Models\GeneralLedger;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    $this->superadmin = User::first();
    $this->actingAs($this->superadmin);

    // Get an expense account and a cash account
    $this->expenseAccount = ChartOfAccount::where('account_type', 'Beban')->where('is_active', true)->first();
    $this->cashAccount = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)
        ->where(function($q) {
            $q->where('account_name', 'like', '%kas%')
              ->orWhere('account_name', 'like', '%bank%');
        })->first();
});

it('tests the procedural flow of an Expense', function () {
    // 1. Create Draft Expense
    $expenseData = [
        'expense_date' => now()->format('Y-m-d'),
        'amount' => 500000,
        'description' => 'Test Expense Procedural',
        'chart_of_account_id' => $this->expenseAccount->account_id,
        'cash_bank_account_id' => $this->cashAccount->account_id,
        'reference_number' => 'REF-EXP-001',
        'submit_action' => 'draft'
    ];

    $response = $this->post(route('admin.expenses.store'), $expenseData);
    if (isset($response->exception)) {
        dd($response->exception->getMessage(), $response->exception->getTraceAsString());
    }
    if ($response->getSession()->has('error')) {
        dd($response->getSession()->get('error'));
    }
    $response->assertSessionHasNoErrors();
    
    $expense = Expense::where('description', 'Test Expense Procedural')->first();
    expect($expense)->not->toBeNull();
    expect($expense->status)->toBe('draft');

    // 2. Edit Draft Expense
    $updateData = [
        'expense_date' => now()->format('Y-m-d'),
        'amount' => 600000,
        'description' => 'Test Expense Procedural Edited',
        'chart_of_account_id' => $this->expenseAccount->account_id,
        'cash_bank_account_id' => $this->cashAccount->account_id,
        'reference_number' => 'REF-EXP-001-ED',
        'submit_action' => 'draft'
    ];
    $this->put(route('admin.expenses.update', $expense), $updateData)->assertSessionHasNoErrors();
    
    $expense->refresh();
    expect($expense->amount)->toBe(600000.0);
    expect($expense->description)->toBe('Test Expense Procedural Edited');

    // 3. Request Approval
    $this->post(route('admin.expenses.requestApproval', $expense))->assertSessionHasNoErrors();
    
    $expense->refresh();
    expect($expense->status)->toBe('pending_approval');

    // 4. Reject Approval
    $this->post(route('admin.expenses.rejectApproval', $expense), [
        'reject_notes' => 'Need clarification'
    ])->assertSessionHasNoErrors();
    
    $expense->refresh();
    expect($expense->status)->toBe('draft');

    // 5. Request Approval Again & Approve (Confirm)
    $this->post(route('admin.expenses.requestApproval', $expense))->assertSessionHasNoErrors();
    $this->post(route('admin.expenses.confirm', $expense))->assertSessionHasNoErrors();
    
    $expense->refresh();
    expect($expense->status)->toBe('completed');
    expect($expense->approved_by)->toBe($this->superadmin->user_id);

    // 6. Check Journal Entries
    $journalCount = GeneralLedger::where('reference_type', Expense::class)
        ->where('reference_id', $expense->expense_id)
        ->count();
    
    expect($journalCount)->toBeGreaterThan(0);
});

it('tests bypass posting and cancellation', function () {
    // 1. Create & Post Directly
    $expenseData = [
        'expense_date' => now()->format('Y-m-d'),
        'amount' => 750000,
        'description' => 'Test Expense Bypass',
        'chart_of_account_id' => $this->expenseAccount->account_id,
        'cash_bank_account_id' => $this->cashAccount->account_id,
        'submit_action' => 'posting'
    ];

    $this->post(route('admin.expenses.store'), $expenseData)->assertSessionHasNoErrors();
    
    $expense = Expense::where('description', 'Test Expense Bypass')->first();
    expect($expense)->not->toBeNull();
    expect($expense->status)->toBe('completed');

    $journalCount = GeneralLedger::where('reference_type', Expense::class)
        ->where('reference_id', $expense->expense_id)
        ->count();
    expect($journalCount)->toBe(2); // 1 Debit, 1 Credit

    // 2. Cancel Expense
    $this->delete(route('admin.expenses.cancel', $expense), [
        'cancel_reason' => 'Wrong entry'
    ])->assertSessionHasNoErrors();

    $expense->refresh();
    expect($expense->status)->toBe('cancelled');

    // Reversal journal check
    $reversalCount = GeneralLedger::where('reference_type', Expense::class)
        ->where('reference_id', $expense->expense_id)
        ->where('description', 'like', '%Reversal%')
        ->count();
    expect($reversalCount)->toBe(2);
});
