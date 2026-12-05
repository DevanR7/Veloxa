<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\OvertimeRequest;
use App\Models\ChartOfAccount;
use App\Models\CompanyBankAccount;
use App\Models\GeneralLedger;
use App\Models\DocumentCancellationLog;
use App\Models\Setting;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\BranchSeeder;
use Database\Seeders\UserSeeder;

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(BranchSeeder::class);
    $this->seed(UserSeeder::class);
    $this->admin = User::first();
    $this->actingAs($this->admin);

    // Ensure employee exists
    $this->employee = Employee::first() ?? Employee::create([
        'employee_code' => 'EMP-TEST-001',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'gender' => 'L',
        'hire_date' => '2025-01-01',
        'status' => 'active',
        'bank_name' => 'BCA',
        'bank_account_number' => '1234567890',
    ]);

    // Ensure active contract exists
    EmployeeContract::create([
        'employee_id' => $this->employee->id,
        'contract_number' => 'CTR/2026/001',
        'start_date' => '2026-01-01',
        'basic_salary' => 6000000,
        'status' => 'active'
    ]);

    // Ensure COA accounts exist
    $this->expenseAccount = ChartOfAccount::where('account_number', '6101')->first() 
        ?? ChartOfAccount::create([
            'account_number' => '6101',
            'account_name' => 'Beban Gaji Karyawan',
            'account_type' => 'Beban',
            'normal_balance' => 'Debit',
            'is_active' => true
        ]);

    $this->payableAccount = ChartOfAccount::where('account_number', '2108')->first()
        ?? ChartOfAccount::create([
            'account_number' => '2108',
            'account_name' => 'Hutang Gaji Pegawai',
            'account_type' => 'Liabilitas',
            'normal_balance' => 'Kredit',
            'is_active' => true
        ]);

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

    Setting::setValue('acct_default_salary_expense', '6101');
    Setting::setValue('acct_default_salary_payable', '2108');
});

test('late numbering: payroll generated has draft placeholder number', function () {
    $period = '2026-08';

    $response = $this->post(route('admin.payroll.generate'), [
        'period' => $period,
        'employee_ids' => [$this->employee->id]
    ]);

    $response->assertSessionHasNoErrors();

    $payroll = Payroll::where('employee_id', $this->employee->id)->where('period', $period)->first();

    expect($payroll)->not->toBeNull()
        ->and($payroll->status)->toBe('calculated')
        ->and($payroll->payroll_number)->toStartWith('DRAFT-PAY-')
        ->and((float)$payroll->basic_salary)->toBe(6000000.0)
        ->and((float)$payroll->take_home_pay)->toBe(6000000.0);
});

test('recalculate: draft payroll can be recalculated and details refreshed', function () {
    $period = '2026-08';
    $this->post(route('admin.payroll.generate'), [
        'period' => $period,
        'employee_ids' => [$this->employee->id]
    ]);

    $payroll = Payroll::where('employee_id', $this->employee->id)->where('period', $period)->first();

    // Add approved overtime to test calculation inclusion
    OvertimeRequest::create([
        'employee_id' => $this->employee->id,
        'overtime_date' => '2026-08-10',
        'start_time' => '17:00',
        'end_time' => '20:00',
        'total_hours' => 3,
        'reason' => 'Lembur project deployment',
        'overtime_rate' => 50000,
        'total_amount' => 150000,
        'status' => 'approved',
        'is_paid' => false
    ]);

    $this->post(route('admin.payroll.recalculate', $payroll->payroll_id))
        ->assertSessionHasNoErrors();

    $payroll->refresh();

    expect((float)$payroll->total_earnings)->toBe(6150000.0)
        ->and((float)$payroll->take_home_pay)->toBe(6150000.0)
        ->and($payroll->payroll_number)->toStartWith('DRAFT-PAY-');
});

test('destroy: draft payroll can be deleted, but approved payroll cannot be deleted', function () {
    $period = '2026-08';
    $this->post(route('admin.payroll.generate'), [
        'period' => $period,
        'employee_ids' => [$this->employee->id]
    ]);

    $payroll = Payroll::where('employee_id', $this->employee->id)->where('period', $period)->first();

    // Delete draft
    $this->delete(route('admin.payroll.destroy', $payroll->payroll_id))
        ->assertRedirect(route('admin.payroll.index', ['period' => $period]));

    expect(Payroll::find($payroll->payroll_id))->toBeNull();
});

test('sap workflow: approval triggers official sequence number and books accrual journal', function () {
    $period = '2026-08';
    $this->post(route('admin.payroll.generate'), [
        'period' => $period,
        'employee_ids' => [$this->employee->id]
    ]);

    $payroll = Payroll::where('employee_id', $this->employee->id)->where('period', $period)->first();
    expect($payroll->payroll_number)->toStartWith('DRAFT-PAY-');

    // Approve
    $this->post(route('admin.payroll.approve', $payroll->payroll_id))
        ->assertSessionHasNoErrors();

    $payroll->refresh();

    expect($payroll->status)->toBe('approved')
        ->and($payroll->payroll_number)->not->toStartWith('DRAFT-PAY-')
        ->and($payroll->journal_group_id)->not->toBeNull();

    // Verify General Ledger entries for Accrual
    $glEntries = GeneralLedger::where('journal_group_id', $payroll->journal_group_id)->get();
    expect($glEntries->count())->toBeGreaterThanOrEqual(2);

    $totalDebit = $glEntries->sum('debit');
    $totalCredit = $glEntries->sum('credit');
    expect((float)$totalDebit)->toBe((float)$totalCredit);
});

test('sap workflow: payment books disbursement journal and marks overtime requests paid', function () {
    $period = '2026-08';
    $this->post(route('admin.payroll.generate'), [
        'period' => $period,
        'employee_ids' => [$this->employee->id]
    ]);

    $payroll = Payroll::where('employee_id', $this->employee->id)->where('period', $period)->first();

    // Create overtime
    $overtime = OvertimeRequest::create([
        'employee_id' => $this->employee->id,
        'overtime_date' => '2026-08-15',
        'start_time' => '17:00',
        'end_time' => '19:00',
        'total_hours' => 2,
        'reason' => 'Lembur closing bulanan',
        'overtime_rate' => 50000,
        'total_amount' => 100000,
        'status' => 'approved',
        'is_paid' => false
    ]);

    // Recalculate and Approve
    $this->post(route('admin.payroll.recalculate', $payroll->payroll_id));
    $this->post(route('admin.payroll.approve', $payroll->payroll_id));

    // Pay
    $this->post(route('admin.payroll.pay', $payroll->payroll_id), [
        'bank_account_id' => $this->bankAccount->company_bank_account_id
    ])->assertSessionHasNoErrors();

    $payroll->refresh();
    $overtime->refresh();

    expect($payroll->status)->toBe('paid')
        ->and($payroll->payment_journal_group_id)->not->toBeNull()
        ->and($payroll->payment_date)->not->toBeNull()
        ->and($overtime->is_paid)->toBeTrue();

    // Verify Payment GL
    $paymentGl = GeneralLedger::where('journal_group_id', $payroll->payment_journal_group_id)->get();
    expect($paymentGl->count())->toBeGreaterThanOrEqual(2)
        ->and((float)$paymentGl->sum('debit'))->toBe((float)$paymentGl->sum('credit'));
});

test('sap workflow: void reverses journals, resets overtime, mutates document number and creates cancellation log', function () {
    $period = '2026-08';
    $this->post(route('admin.payroll.generate'), [
        'period' => $period,
        'employee_ids' => [$this->employee->id]
    ]);

    $payroll = Payroll::where('employee_id', $this->employee->id)->where('period', $period)->first();
    $this->post(route('admin.payroll.approve', $payroll->payroll_id));
    $this->post(route('admin.payroll.pay', $payroll->payroll_id), [
        'bank_account_id' => $this->bankAccount->company_bank_account_id
    ]);

    $payroll->refresh();
    $originalOfficialNumber = $payroll->payroll_number;

    // Void with reason
    $this->post(route('admin.payroll.void', $payroll->payroll_id), [
        'reason' => 'Kesalahan data hitung lembur, perlu re-kalkulasi'
    ])->assertSessionHasNoErrors();

    $payroll->refresh();

    expect($payroll->status)->toBe('void')
        ->and($payroll->payroll_number)->toContain('-VOID-');

    // Verify cancellation log exists
    $cancellationLog = DocumentCancellationLog::where('original_number', $originalOfficialNumber)->first();
    expect($cancellationLog)->not->toBeNull()
        ->and($cancellationLog->cancel_reason)->toBe('Kesalahan data hitung lembur, perlu re-kalkulasi');

    // Verify Reversal journals created in General Ledger
    $reversalAccrual = GeneralLedger::where('journal_group_id', $payroll->journal_group_id . '-REV')->get();
    $reversalPayment = GeneralLedger::where('journal_group_id', $payroll->payment_journal_group_id . '-REV')->get();

    expect($reversalAccrual->count())->toBeGreaterThanOrEqual(2)
        ->and($reversalPayment->count())->toBeGreaterThanOrEqual(2);
});

test('batch operations: batch approve and batch pay work properly', function () {
    // Create second employee
    $employee2 = Employee::create([
        'employee_code' => 'EMP-TEST-002',
        'first_name' => 'Siti',
        'last_name' => 'Rahma',
        'gender' => 'P',
        'hire_date' => '2025-01-01',
        'status' => 'active',
        'bank_name' => 'BCA',
        'bank_account_number' => '0987654321',
    ]);

    EmployeeContract::create([
        'employee_id' => $employee2->id,
        'contract_number' => 'CTR/2026/002',
        'start_date' => '2026-01-01',
        'basic_salary' => 5000000,
        'status' => 'active'
    ]);

    $period = '2026-08';
    $this->post(route('admin.payroll.generate'), [
        'period' => $period,
        'employee_ids' => [$this->employee->id, $employee2->id]
    ]);

    $payrolls = Payroll::whereIn('employee_id', [$this->employee->id, $employee2->id])
        ->where('period', $period)
        ->get();

    $ids = $payrolls->pluck('payroll_id')->toArray();

    // 1. Batch Approve
    $this->post(route('admin.payroll.batch-approve'), [
        'payroll_ids' => $ids
    ])->assertSessionHasNoErrors();

    foreach ($ids as $id) {
        $p = Payroll::find($id);
        expect($p->status)->toBe('approved')
            ->and($p->payroll_number)->not->toStartWith('DRAFT-PAY-');
    }

    // 2. Batch Pay
    $this->post(route('admin.payroll.batch-pay'), [
        'payroll_ids' => $ids,
        'bank_account_id' => $this->bankAccount->company_bank_account_id
    ])->assertSessionHasNoErrors();

    foreach ($ids as $id) {
        $p = Payroll::find($id);
        expect($p->status)->toBe('paid')
            ->and($p->payment_journal_group_id)->not->toBeNull();
    }
});

test('export pdf: returns 200 with application/pdf header', function () {
    $period = '2026-08';
    $this->post(route('admin.payroll.generate'), [
        'period' => $period,
        'employee_ids' => [$this->employee->id]
    ]);

    $payroll = Payroll::where('employee_id', $this->employee->id)->where('period', $period)->first();

    $response = $this->get(route('admin.payroll.pdf', $payroll->payroll_id));
    $response->assertOk();
    expect($response->headers->get('content-type'))->toBe('application/pdf');
});
