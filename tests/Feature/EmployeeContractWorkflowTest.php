<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\Department;
use App\Models\JobTitle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::first();
    $this->actingAs($this->admin);

    $this->department = Department::first() ?? Department::create([
        'name' => 'Human Resources',
        'code' => 'HRD',
        'is_active' => true,
    ]);

    $this->jobTitle = JobTitle::first() ?? JobTitle::create([
        'name' => 'HR Officer',
        'code' => 'HRO',
        'level' => 2,
        'is_active' => true,
    ]);

    $this->employee = Employee::first() ?? Employee::create([
        'user_id' => $this->admin->id,
        'employee_code' => 'EMP-001',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'status' => 'active',
        'department_id' => $this->department->id,
        'job_title_id' => $this->jobTitle->id,
        'employment_status' => 'contract',
        'join_date' => now()->subMonths(6),
    ]);
});

test('index page renders successfully with proper inertia props', function () {
    $response = $this->get(route('admin.employee-contracts.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('EmployeeContracts/Index', false)
        ->has('contracts')
        ->has('counts')
        ->has('kpis')
        ->has('filters')
        ->has('expiringContracts')
    );
});

test('create page renders with required master data', function () {
    $response = $this->get(route('admin.employee-contracts.create'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('EmployeeContracts/Create', false)
        ->has('employees')
        ->has('departments')
        ->has('jobTitles')
    );
});

test('store creates pkwt contract successfully with document numbering and currency salary', function () {
    $startDate = Carbon::now()->addDay()->format('Y-m-d');
    $endDate = Carbon::now()->addYear()->format('Y-m-d');

    $response = $this->post(route('admin.employee-contracts.store'), [
        'employee_id' => $this->employee->id,
        'department_id' => $this->department->id,
        'job_title_id' => $this->jobTitle->id,
        'basic_salary' => 7500000,
        'contract_type' => 'pkwt',
        'contract_category' => 'new',
        'start_date' => $startDate,
        'end_date' => $endDate,
        'effective_date' => $startDate,
        'notes' => 'Kontrak kerja PKWT 1 tahun pertama',
    ]);

    $response->assertSessionHas('success');

    $contract = EmployeeContract::where('employee_id', $this->employee->id)->latest('contract_id')->first();
    expect($contract)->not->toBeNull();
    expect($contract->contract_type)->toBe('pkwt');
    expect($contract->status)->toBe('draft');
    expect((float)$contract->basic_salary)->toBe(7500000.0);
    expect($contract->contract_number)->toContain('CTR-');
});

test('store validates that pkwt requires end_date', function () {
    $startDate = Carbon::now()->format('Y-m-d');

    $response = $this->post(route('admin.employee-contracts.store'), [
        'employee_id' => $this->employee->id,
        'contract_type' => 'pkwt',
        'contract_category' => 'new',
        'start_date' => $startDate,
        'end_date' => null, // Invalid: PKWT must have end_date
    ]);

    $response->assertSessionHasErrors(['end_date']);
});

test('store creates pkwtt permanent contract with probation date', function () {
    $startDate = Carbon::now()->format('Y-m-d');
    $probationEnd = Carbon::now()->addMonths(3)->format('Y-m-d');

    $response = $this->post(route('admin.employee-contracts.store'), [
        'employee_id' => $this->employee->id,
        'contract_type' => 'pkwtt',
        'contract_category' => 'new',
        'start_date' => $startDate,
        'probation_end_date' => $probationEnd,
    ]);

    $response->assertSessionHas('success');

    $contract = EmployeeContract::where('employee_id', $this->employee->id)
        ->where('contract_type', 'pkwtt')
        ->first();
    expect($contract)->not->toBeNull();
    expect($contract->end_date)->toBeNull();
});

test('contract lifecycle transitions draft -> submit -> approve -> revertToDraft', function () {
    $contract = EmployeeContract::create([
        'employee_id' => $this->employee->id,
        'contract_number' => 'CTR-TEST-001',
        'contract_type' => 'pkwt',
        'contract_category' => 'new',
        'start_date' => Carbon::now(),
        'end_date' => Carbon::now()->addYear(),
        'status' => 'draft',
    ]);

    // Submit for approval
    $response = $this->patch(route('admin.employee-contracts.submit', $contract->contract_id));
    $response->assertSessionHas('success');
    expect($contract->fresh()->status)->toBe('pending');

    // Approve
    $response = $this->patch(route('admin.employee-contracts.approve', $contract->contract_id));
    $response->assertSessionHas('success');
    expect($contract->fresh()->status)->toBe('active');

    // Revert to draft
    $response = $this->patch(route('admin.employee-contracts.revert-to-draft', $contract->contract_id));
    $response->assertSessionHas('success');
    expect($contract->fresh()->status)->toBe('draft');
});

test('renew generates new draft contract linked to parent contract', function () {
    $contract = EmployeeContract::create([
        'employee_id' => $this->employee->id,
        'contract_number' => 'CTR-TEST-002',
        'contract_type' => 'pkwt',
        'contract_category' => 'new',
        'sequence_number' => 1,
        'start_date' => Carbon::now()->subYear(),
        'end_date' => Carbon::now()->subDay(),
        'status' => 'expired',
    ]);

    $response = $this->post(route('admin.employee-contracts.renew', $contract->contract_id));
    $response->assertSessionHas('success');

    $renewed = EmployeeContract::where('parent_contract_id', $contract->contract_id)->first();
    expect($renewed)->not->toBeNull();
    expect($renewed->contract_category)->toBe('renewal');
    expect($renewed->status)->toBe('draft');
    expect($renewed->sequence_number)->toBe(2);
});

test('addendum generates new draft addendum contract', function () {
    $contract = EmployeeContract::create([
        'employee_id' => $this->employee->id,
        'contract_number' => 'CTR-TEST-003',
        'contract_type' => 'pkwt',
        'contract_category' => 'new',
        'sequence_number' => 1,
        'start_date' => Carbon::now()->subMonths(6),
        'end_date' => Carbon::now()->addMonths(6),
        'status' => 'active',
    ]);

    $response = $this->post(route('admin.employee-contracts.addendum', $contract->contract_id));
    $response->assertSessionHas('success');

    $addendum = EmployeeContract::where('parent_contract_id', $contract->contract_id)->first();
    expect($addendum)->not->toBeNull();
    expect($addendum->contract_category)->toBe('addendum');
    expect($addendum->status)->toBe('draft');
    expect($addendum->contract_number)->toContain('ADD-');
});

test('destroy soft deletes and restore restores the contract', function () {
    $contract = EmployeeContract::create([
        'employee_id' => $this->employee->id,
        'contract_number' => 'CTR-TEST-004',
        'contract_type' => 'pkwt',
        'contract_category' => 'new',
        'start_date' => Carbon::now(),
        'end_date' => Carbon::now()->addYear(),
        'status' => 'draft',
    ]);

    // Soft delete
    $response = $this->delete(route('admin.employee-contracts.destroy', $contract->contract_id));
    $response->assertSessionHas('success');
    expect(EmployeeContract::find($contract->contract_id))->toBeNull();
    expect(EmployeeContract::withTrashed()->find($contract->contract_id))->not->toBeNull();

    // Restore
    $response = $this->patch(route('admin.employee-contracts.restore', $contract->contract_id));
    $response->assertSessionHas('success');
    expect(EmployeeContract::find($contract->contract_id))->not->toBeNull();
});

test('expiring filter correctly returns contracts ending within 30 days', function () {
    // Contract ending in 10 days
    EmployeeContract::create([
        'employee_id' => $this->employee->id,
        'contract_number' => 'CTR-EXPIRING-01',
        'contract_type' => 'pkwt',
        'contract_category' => 'new',
        'start_date' => Carbon::now()->subMonths(11),
        'end_date' => Carbon::now()->addDays(10),
        'status' => 'active',
    ]);

    // Contract ending in 90 days (not expiring soon)
    EmployeeContract::create([
        'employee_id' => $this->employee->id,
        'contract_number' => 'CTR-SAFE-01',
        'contract_type' => 'pkwt',
        'contract_category' => 'new',
        'start_date' => Carbon::now()->subMonths(6),
        'end_date' => Carbon::now()->addDays(90),
        'status' => 'active',
    ]);

    $response = $this->get(route('admin.employee-contracts.index', ['status' => 'expiring']));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->where('counts.expiring', fn ($val) => $val >= 1)
        ->has('contracts.data', fn ($page) => $page
            ->where('0.contract_number', 'CTR-EXPIRING-01')
        )
    );
});
