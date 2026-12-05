<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\ChartOfAccount;
use App\Models\CompanyBankAccount;
use App\Models\Reimbursement;
use App\Models\GeneralLedger;
use App\Models\DocumentCancellationLog;
use Database\Seeders\DatabaseSeeder;
beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::first();
    $this->actingAs($this->admin);

    // Ensure employee exists
    $this->employee = Employee::first() ?? Employee::create([
        'employee_code' => 'EMP-TEST-001',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'status' => 'active',
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
    ]);

    // Ensure expense COA exists
    $this->expenseAccount = ChartOfAccount::where('account_type', 'Beban')->first() 
        ?? ChartOfAccount::create([
            'account_number' => '6101',
            'account_name' => 'Beban Operasional Kantor',
            'account_type' => 'Beban',
            'normal_balance' => 'Debit',
            'is_active' => true
        ]);

    // Ensure payable COA exists
    $this->payableAccount = ChartOfAccount::where('account_number', '2101')->first()
        ?? ChartOfAccount::create([
            'account_number' => '2101',
            'account_name' => 'Hutang Reimbursement Pegawai',
            'account_type' => 'Liabilitas',
            'normal_balance' => 'Kredit',
            'is_active' => true
        ]);

    // Ensure bank account exists
    $this->bankCoa = ChartOfAccount::where('account_number', '1101')->first()
        ?? ChartOfAccount::create([
            'account_number' => '1101',
            'account_name' => 'Kas Bank Operasional',
            'account_type' => 'Aset',
            'normal_balance' => 'Debit',
            'is_active' => true
        ]);

    $this->bankAccount = CompanyBankAccount::first() ?? CompanyBankAccount::create([
        'bank_name' => 'Bank Mandiri',
        'account_name' => 'PT Trois Dinamika Sentosa',
        'account_number' => '987654321',
        'chart_of_account_id' => $this->bankCoa->account_id,
        'is_active' => true
    ]);
});

test('late numbering: draft reimbursement receives draft placeholder number', function () {
    $response = $this->post(route('admin.reimbursements.store'), [
        'employee_id' => $this->employee->id,
        'date' => now()->toDateString(),
        'description' => 'Pembelian BBM operasional dinas luar kota',
        'amount' => 250000,
        'expense_account_id' => $this->expenseAccount->account_id,
    ]);

    $reimbursement = Reimbursement::latest('reimbursement_id')->first();

    expect($reimbursement)->not->toBeNull()
        ->and($reimbursement->status)->toBe('draft')
        ->and($reimbursement->reimbursement_number)->toStartWith('DRAFT-REIM-');
});

test('workflow: submit assigns official sequence number and revertToDraft returns to draft placeholder', function () {
    $reimbursement = Reimbursement::create([
        'employee_id' => $this->employee->id,
        'date' => now()->toDateString(),
        'description' => 'Uji submit dan revert',
        'amount' => 150000,
        'expense_account_id' => $this->expenseAccount->account_id,
    ]);

    expect($reimbursement->reimbursement_number)->toStartWith('DRAFT-REIM-');

    // 1. Submit for approval
    $this->post(route('admin.reimbursements.submit', $reimbursement->reimbursement_id))
        ->assertSessionHasNoErrors();

    $reimbursement->refresh();
    expect($reimbursement->status)->toBe('pending_approval')
        ->and($reimbursement->reimbursement_number)->not->toStartWith('DRAFT-REIM-')
        ->and($reimbursement->approvals()->count())->toBeGreaterThan(0);

    $officialNumber = $reimbursement->reimbursement_number;

    // 2. Revert to draft (withdraw)
    $this->post(route('admin.reimbursements.revert-to-draft', $reimbursement->reimbursement_id))
        ->assertSessionHasNoErrors();

    $reimbursement->refresh();
    expect($reimbursement->status)->toBe('draft')
        ->and($reimbursement->reimbursement_number)->toStartWith('DRAFT-REIM-')
        ->and($reimbursement->approvals()->count())->toBe(0);
});

test('workflow: approve posts accrual journal and pay posts payment journal and void reverses them', function () {
    $reimbursement = Reimbursement::create([
        'employee_id' => $this->employee->id,
        'date' => now()->toDateString(),
        'description' => 'Biaya makan siang bersama klien',
        'amount' => 300000,
        'expense_account_id' => $this->expenseAccount->account_id,
    ]);

    // Submit
    $this->post(route('admin.reimbursements.submit', $reimbursement->reimbursement_id));
    $reimbursement->refresh();

    // Approve all pending levels
    while ($reimbursement->approvals()->where('status', 'pending')->exists()) {
        $this->post(route('admin.reimbursements.approve', $reimbursement->reimbursement_id), [
            'notes' => 'Disetujui sesuai nota'
        ]);
        $reimbursement->refresh();
    }

    expect($reimbursement->status)->toBe('approved')
        ->and($reimbursement->accrual_journal_group_id)->not->toBeNull();

    // Verify General Ledger has accrual journal entries
    $glAccrual = GeneralLedger::where('journal_group_id', $reimbursement->accrual_journal_group_id)->get();
    expect($glAccrual->count())->toBe(2);

    // Pay
    $this->post(route('admin.reimbursements.pay', $reimbursement->reimbursement_id), [
        'bank_account_id' => $this->bankAccount->company_bank_account_id
    ]);

    $reimbursement->refresh();
    expect($reimbursement->status)->toBe('paid')
        ->and($reimbursement->payment_journal_group_id)->not->toBeNull();

    // Verify General Ledger has payment journal entries
    $glPay = GeneralLedger::where('journal_group_id', $reimbursement->payment_journal_group_id)->get();
    expect($glPay->count())->toBe(2);

    // Void
    $this->post(route('admin.reimbursements.void', $reimbursement->reimbursement_id), [
        'reason' => 'Klaim dibatalkan atas permintaan pemohon'
    ]);

    $reimbursement->refresh();
    expect($reimbursement->status)->toBe('void')
        ->and($reimbursement->reimbursement_number)->toContain('-VOID-');

    // Verify DocumentCancellationLog recorded
    $log = DocumentCancellationLog::where('original_number', '!=', '')->latest()->first();
    expect($log)->not->toBeNull()
        ->and($log->cancel_reason)->toBe('Klaim dibatalkan atas permintaan pemohon');
});

test('SOP gap filling: voiding an official reimbursement frees its sequence number for the next submission', function () {
    // Document 1
    $reim1 = Reimbursement::create([
        'employee_id' => $this->employee->id,
        'date' => now()->toDateString(),
        'description' => 'Klaim pertama',
        'amount' => 100000,
        'expense_account_id' => $this->expenseAccount->account_id,
    ]);
    $this->post(route('admin.reimbursements.submit', $reim1->reimbursement_id));
    $reim1->refresh();

    $firstOfficialNumber = $reim1->reimbursement_number;
    expect($firstOfficialNumber)->not->toStartWith('DRAFT-REIM-');

    // Void Document 1
    $this->post(route('admin.reimbursements.void', $reim1->reimbursement_id), [
        'reason' => 'Salah entri nota'
    ]);
    $reim1->refresh();
    expect($reim1->reimbursement_number)->toContain('-VOID-');

    // Document 2 (New claim submitted in the same month)
    $reim2 = Reimbursement::create([
        'employee_id' => $this->employee->id,
        'date' => now()->toDateString(),
        'description' => 'Klaim kedua pengisi celah batal',
        'amount' => 200000,
        'expense_account_id' => $this->expenseAccount->account_id,
    ]);
    $this->post(route('admin.reimbursements.submit', $reim2->reimbursement_id));
    $reim2->refresh();

    // The gap was filled: Document 2 takes over the freed sequence number
    expect($reim2->reimbursement_number)->toBe($firstOfficialNumber);
});

test('SOP protection: official documents cannot be deleted via destroy, only drafts can be deleted', function () {
    // 1. Draft can be deleted
    $draft = Reimbursement::create([
        'employee_id' => $this->employee->id,
        'date' => now()->toDateString(),
        'description' => 'Klaim draf untuk dihapus',
        'amount' => 50000,
        'expense_account_id' => $this->expenseAccount->account_id,
    ]);
    $this->delete(route('admin.reimbursements.destroy', $draft->reimbursement_id))
        ->assertRedirect(route('admin.reimbursements.index'))
        ->assertSessionHas('success');

    expect(Reimbursement::find($draft->reimbursement_id))->toBeNull();

    // 2. Official (submitted) document CANNOT be deleted via destroy
    $official = Reimbursement::create([
        'employee_id' => $this->employee->id,
        'date' => now()->toDateString(),
        'description' => 'Klaim resmi tidak boleh dihapus',
        'amount' => 75000,
        'expense_account_id' => $this->expenseAccount->account_id,
    ]);
    $this->post(route('admin.reimbursements.submit', $official->reimbursement_id));
    $official->refresh();

    $this->delete(route('admin.reimbursements.destroy', $official->reimbursement_id))
        ->assertSessionHas('error');

    // Record still exists in database
    expect(Reimbursement::find($official->reimbursement_id))->not->toBeNull();
});

test('SOP CLI rescue: reorganize-sequence reim command reorganizes sequence numbers', function () {
    $currentYm = now()->format('Ym');

    $reim = Reimbursement::create([
        'employee_id' => $this->employee->id,
        'date' => now()->toDateString(),
        'description' => 'Klaim untuk reorganisasi urutan',
        'amount' => 120000,
        'expense_account_id' => $this->expenseAccount->account_id,
    ]);
    $this->post(route('admin.reimbursements.submit', $reim->reimbursement_id));

    $this->artisan("tds:reorganize-sequence reim {$currentYm}")
        ->expectsConfirmation('Are you absolutely sure you want to shift document numbers?', 'yes')
        ->assertSuccessful();
});
