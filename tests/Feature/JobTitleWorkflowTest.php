<?php

use App\Models\User;
use App\Models\JobTitle;
use App\Models\Employee;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::first();
    $this->actingAs($this->admin);
});

test('index page renders successfully with proper inertia props', function () {
    $response = $this->get(route('admin.job-titles.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('JobTitles/Index', false)
        ->has('jobTitles')
        ->has('counts')
        ->has('kpis')
        ->has('filters')
        ->has('levelFilterOptions')
    );
});

test('create page renders successfully with proper inertia props', function () {
    $response = $this->get(route('admin.job-titles.create'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('JobTitles/Create', false)
        ->has('levelOptions')
    );
});

test('edit page renders successfully with proper inertia props', function () {
    $jobTitle = JobTitle::first();

    $response = $this->get(route('admin.job-titles.edit', $jobTitle->id));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('JobTitles/Edit', false)
        ->has('jobTitle')
        ->has('levelOptions')
    );
});

test('show page renders successfully with proper inertia props', function () {
    $jobTitle = JobTitle::first();

    $response = $this->get(route('admin.job-titles.show', $jobTitle->id));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('JobTitles/Show', false)
        ->has('jobTitle')
        ->has('employeesCount')
    );
});

test('store creates job title with uppercase code and valid level and redirects to index', function () {
    $response = $this->post(route('admin.job-titles.store'), [
        'name' => 'Senior Backend Engineer',
        'code' => 'sbe',
        'level' => 2,
        'min_salary' => 8000000,
        'max_salary' => 14000000,
        'description' => 'Bertanggung jawab atas arsitektur backend.',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.job-titles.index'));
    $response->assertSessionHas('success');

    $jobTitle = JobTitle::where('name', 'Senior Backend Engineer')->first();
    expect($jobTitle)->not->toBeNull();
    expect($jobTitle->code)->toBe('SBE');
    expect($jobTitle->level)->toBe(2);
    expect((float)$jobTitle->min_salary)->toBe(8000000.0);
    expect((float)$jobTitle->max_salary)->toBe(14000000.0);
});

test('store validates max_salary must be greater than or equal to min_salary', function () {
    $response = $this->post(route('admin.job-titles.store'), [
        'name' => 'Junior Designer',
        'code' => 'JD',
        'level' => 1,
        'min_salary' => 10000000,
        'max_salary' => 5000000, // Invalid: max < min
        'is_active' => true,
    ]);

    $response->assertSessionHasErrors(['max_salary']);
});

test('update updates job title attributes and redirects to index', function () {
    $jobTitle = JobTitle::create([
        'name' => 'UI Designer',
        'code' => 'UID',
        'level' => 1,
        'is_active' => true,
    ]);

    $response = $this->put(route('admin.job-titles.update', $jobTitle->id), [
        'name' => 'Lead UI/UX Designer',
        'code' => 'LUX',
        'level' => 3,
        'min_salary' => 12000000,
        'max_salary' => 18000000,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.job-titles.index'));
    $response->assertSessionHas('success');

    $jobTitle->refresh();
    expect($jobTitle->name)->toBe('Lead UI/UX Designer');
    expect($jobTitle->code)->toBe('LUX');
    expect($jobTitle->level)->toBe(3);
    expect((float)$jobTitle->min_salary)->toBe(12000000.0);
});

test('toggle status flips is_active boolean', function () {
    $jobTitle = JobTitle::create([
        'name' => 'Staf Gudang',
        'level' => 1,
        'is_active' => true,
    ]);

    $this->patch(route('admin.job-titles.toggle-status', $jobTitle->id));
    $jobTitle->refresh();
    expect($jobTitle->is_active)->toBeFalse();

    $this->patch(route('admin.job-titles.toggle-status', $jobTitle->id));
    $jobTitle->refresh();
    expect($jobTitle->is_active)->toBeTrue();
});

test('destroy succeeds when job title has no employees', function () {
    $jobTitle = JobTitle::create([
        'name' => 'Posisi Sementara',
        'level' => 1,
        'is_active' => true,
    ]);

    $response = $this->delete(route('admin.job-titles.destroy', $jobTitle->id));

    $response->assertRedirect(route('admin.job-titles.index'));
    $response->assertSessionHas('success');
    expect(JobTitle::find($jobTitle->id))->toBeNull();
});

test('destroy fails when job title is held by active employees', function () {
    $jobTitle = JobTitle::create([
        'name' => 'Finance Specialist',
        'level' => 2,
        'is_active' => true,
    ]);

    Employee::create([
        'job_title_id' => $jobTitle->id,
        'employee_code' => 'EMP-JOB-01',
        'first_name' => 'Ahmad',
        'status' => 'active',
        'hire_date' => now(),
    ]);

    $response = $this->delete(route('admin.job-titles.destroy', $jobTitle->id));

    $response->assertSessionHas('error');
    expect(JobTitle::find($jobTitle->id))->not->toBeNull();
});
