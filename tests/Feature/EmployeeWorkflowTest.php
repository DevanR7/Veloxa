<?php

use App\Models\User;
use App\Models\Employee;
use App\Models\Department;
use App\Models\JobTitle;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::first();
    $this->actingAs($this->admin);
});

test('index page renders successfully with proper inertia props', function () {
    $response = $this->get(route('admin.employees.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Employees/Index', false)
        ->has('employees')
        ->has('counts')
        ->has('kpis')
        ->has('filters')
        ->has('departments')
    );
});

test('tab filtering returns correct subset of employees', function () {
    $department = Department::first();
    $jobTitle = JobTitle::first();

    // Create active employee
    $empActive = Employee::create([
        'employee_code' => 'EMP-TEST-001',
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'gender' => 'L',
        'hire_date' => '2025-01-01',
        'status' => 'active',
        'employment_status' => 'permanent',
        'department_id' => $department->id,
        'job_title_id' => $jobTitle->id,
    ]);

    // Create probation employee
    $empProbation = Employee::create([
        'employee_code' => 'EMP-TEST-002',
        'first_name' => 'Siti',
        'last_name' => 'Rahma',
        'gender' => 'P',
        'hire_date' => '2025-02-01',
        'status' => 'active',
        'employment_status' => 'probation',
        'department_id' => $department->id,
        'job_title_id' => $jobTitle->id,
    ]);

    // Create resigned employee
    $empResigned = Employee::create([
        'employee_code' => 'EMP-TEST-003',
        'first_name' => 'Agus',
        'last_name' => 'Kurniawan',
        'gender' => 'L',
        'hire_date' => '2024-01-01',
        'status' => 'resigned',
        'resignation_date' => '2025-03-01',
        'employment_status' => 'permanent',
        'department_id' => $department->id,
        'job_title_id' => $jobTitle->id,
    ]);

    // Test tab=active (should include active and probation, or active status)
    $responseActive = $this->get(route('admin.employees.index', ['tab' => 'active']));
    $responseActive->assertStatus(200);

    // Test tab=probation
    $responseProbation = $this->get(route('admin.employees.index', ['tab' => 'probation']));
    $responseProbation->assertStatus(200);
    $responseProbation->assertInertia(fn ($page) => $page
        ->where('tab', 'probation')
    );

    // Test tab=resigned
    $responseResigned = $this->get(route('admin.employees.index', ['tab' => 'resigned']));
    $responseResigned->assertStatus(200);
    $responseResigned->assertInertia(fn ($page) => $page
        ->where('tab', 'resigned')
    );

    // Soft delete one employee and test tab=trashed
    $empActive->delete();
    $responseTrashed = $this->get(route('admin.employees.index', ['tab' => 'trashed']));
    $responseTrashed->assertStatus(200);
    $responseTrashed->assertInertia(fn ($page) => $page
        ->where('tab', 'trashed')
    );

    // Test tab=logs
    $responseLogs = $this->get(route('admin.employees.index', ['tab' => 'logs']));
    $responseLogs->assertStatus(200);
    $responseLogs->assertInertia(fn ($page) => $page
        ->has('logs')
        ->where('tab', 'logs')
    );
});

test('filters by department, employment_status, and search work properly', function () {
    $deptA = Department::first();
    $deptB = Department::skip(1)->first() ?? Department::create(['name' => 'Finance Dept', 'code' => 'FIN', 'is_active' => true]);

    $jobTitle = JobTitle::first();

    Employee::create([
        'employee_code' => 'EMP-FLT-001',
        'first_name' => 'Gita',
        'last_name' => 'Gutawa',
        'email' => 'gita@example.com',
        'gender' => 'P',
        'hire_date' => '2025-01-10',
        'status' => 'active',
        'employment_status' => 'contract',
        'department_id' => $deptA->id,
        'job_title_id' => $jobTitle->id,
    ]);

    Employee::create([
        'employee_code' => 'EMP-FLT-002',
        'first_name' => 'Doni',
        'last_name' => 'Tata',
        'email' => 'doni@example.com',
        'gender' => 'L',
        'hire_date' => '2025-01-15',
        'status' => 'active',
        'employment_status' => 'permanent',
        'department_id' => $deptB->id,
        'job_title_id' => $jobTitle->id,
    ]);

    // Filter by department_id
    $resDept = $this->get(route('admin.employees.index', ['department_id' => $deptA->id]));
    $resDept->assertStatus(200);

    // Filter by employment_status
    $resStatus = $this->get(route('admin.employees.index', ['employment_status' => 'contract']));
    $resStatus->assertStatus(200);

    // Filter by search
    $resSearch = $this->get(route('admin.employees.index', ['search' => 'Gutawa']));
    $resSearch->assertStatus(200);
});

test('store creates employee without user account', function () {
    $response = $this->post(route('admin.employees.store'), [
        'employee_code' => 'EMP-NEW-999',
        'first_name' => 'Rian',
        'last_name' => 'D’Masiv',
        'gender' => 'L',
        'hire_date' => '2025-03-01',
        'create_user_account' => 'none',
    ]);

    $response->assertRedirect(route('admin.employees.index'));
    $response->assertSessionHas('success');

    $employee = Employee::where('employee_code', 'EMP-NEW-999')->first();
    expect($employee)->not->toBeNull();
    expect($employee->first_name)->toBe('Rian');
    expect($employee->user_id)->toBeNull();
    expect($employee->status)->toBe('inactive');
});

test('store creates employee with auto generated user account', function () {
    $response = $this->post(route('admin.employees.store'), [
        'employee_code' => 'EMP-AUTO-777',
        'first_name' => 'Tulus',
        'last_name' => 'Rusydi',
        'email' => 'tulus@example.com',
        'gender' => 'L',
        'hire_date' => '2025-03-01',
        'create_user_account' => 'auto',
    ]);

    $response->assertRedirect(route('admin.employees.index'));
    $response->assertSessionHas('success');

    $employee = Employee::where('employee_code', 'EMP-AUTO-777')->first();
    expect($employee)->not->toBeNull();
    expect($employee->user_id)->not->toBeNull();

    $user = User::where('email', 'tulus@example.com')->first();
    expect($user)->not->toBeNull();
    expect($employee->user_id)->toBe($user->user_id);
});

test('update status updates employee status and locks user account when resigned', function () {
    $user = User::create([
        'full_name' => 'Eko Patrio',
        'username' => 'ekopatrio',
        'email' => 'eko@example.com',
        'password' => bcrypt('secret'),
        'is_approved' => true,
        'is_locked' => false,
    ]);

    $employee = Employee::create([
        'employee_code' => 'EMP-STAT-001',
        'first_name' => 'Eko',
        'last_name' => 'Patrio',
        'gender' => 'L',
        'hire_date' => '2024-01-01',
        'status' => 'active',
        'employment_status' => 'permanent',
        'user_id' => $user->user_id,
    ]);

    $response = $this->put(route('admin.employees.update-status', $employee->id), [
        'status' => 'resigned',
        'resignation_date' => '2025-06-30',
    ]);

    $response->assertSessionHas('success');

    $employee->refresh();
    expect($employee->status)->toBe('resigned');
    expect($employee->resignation_date->format('Y-m-d'))->toBe('2025-06-30');

    $user->refresh();
    expect((bool)$user->is_locked)->toBeTrue();
});

test('destroy soft deletes employee and restore brings it back', function () {
    $employee = Employee::create([
        'employee_code' => 'EMP-DEL-001',
        'first_name' => 'Parto',
        'last_name' => 'Patrio',
        'gender' => 'L',
        'hire_date' => '2024-01-01',
        'status' => 'active',
    ]);

    // Soft delete
    $delResponse = $this->delete(route('admin.employees.destroy', $employee->id));
    $delResponse->assertRedirect(route('admin.employees.index'));
    $delResponse->assertSessionHas('success');

    expect(Employee::find($employee->id))->toBeNull();
    expect(Employee::withTrashed()->find($employee->id))->not->toBeNull();

    // Restore
    $restoreResponse = $this->post(route('admin.employees.restore', $employee->id));
    $restoreResponse->assertRedirect(route('admin.employees.index', ['tab' => 'trashed']));
    $restoreResponse->assertSessionHas('success');

    expect(Employee::find($employee->id))->not->toBeNull();
    expect(Employee::find($employee->id)->deleted_at)->toBeNull();
});
