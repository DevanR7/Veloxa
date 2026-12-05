<?php

use App\Models\User;
use App\Models\Department;
use App\Models\Employee;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->admin = User::first();
    $this->actingAs($this->admin);
});

test('index page renders successfully with proper inertia props', function () {
    $response = $this->get(route('admin.departments.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Departments/Index', false)
        ->has('departments')
        ->has('counts')
        ->has('kpis')
        ->has('departmentTree')
        ->has('filters')
    );
});

test('create page renders successfully with proper inertia props', function () {
    $response = $this->get(route('admin.departments.create'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Departments/Create', false)
        ->has('parentDepartments')
    );
});

test('edit page renders successfully with proper inertia props', function () {
    $dept = Department::first();

    $response = $this->get(route('admin.departments.edit', $dept->id));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Departments/Edit', false)
        ->has('department')
        ->has('parentDepartments')
    );
});

test('show page renders successfully with proper inertia props', function () {
    $dept = Department::first();

    $response = $this->get(route('admin.departments.show', $dept->id));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Departments/Show', false)
        ->has('department')
        ->has('employeesCount')
    );
});

test('store creates root department with level 0 and uppercase code and redirects to index', function () {
    $response = $this->post(route('admin.departments.store'), [
        'name' => 'Direktorat Utama',
        'code' => 'dir-ut',
        'parent_department_id' => null,
        'description' => 'Pucuk pimpinan korporat',
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.departments.index'));
    $response->assertSessionHas('success');

    $dept = Department::where('name', 'Direktorat Utama')->first();
    expect($dept)->not->toBeNull();
    expect($dept->code)->toBe('DIR-UT');
    expect($dept->level)->toBe(0);
    expect($dept->parent_department_id)->toBeNull();
});

test('store creates child department with auto-calculated level', function () {
    $parent = Department::create([
        'name' => 'Divisi Operasional',
        'code' => 'OPS',
        'level' => 0,
        'is_active' => true,
    ]);

    $response = $this->post(route('admin.departments.store'), [
        'name' => 'Seksi Logistik & Gudang',
        'code' => 'LOG',
        'parent_department_id' => $parent->id,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.departments.index'));
    $response->assertSessionHas('success');

    $child = Department::where('code', 'LOG')->first();
    expect($child)->not->toBeNull();
    expect($child->level)->toBe(1);
    expect($child->parent_department_id)->toBe($parent->id);
});

test('update updates department and recursively recalculates child levels and redirects to index', function () {
    $root = Department::create(['name' => 'Level 0 Root', 'level' => 0, 'is_active' => true]);
    $child1 = Department::create(['name' => 'Level 1 Child', 'parent_department_id' => $root->id, 'level' => 1, 'is_active' => true]);
    $child2 = Department::create(['name' => 'Level 2 Grandchild', 'parent_department_id' => $child1->id, 'level' => 2, 'is_active' => true]);

    $newRoot = Department::create(['name' => 'New Super Root', 'level' => 0, 'is_active' => true]);

    // Move $root to become child of $newRoot -> $root becomes level 1, $child1 level 2, $child2 level 3
    $response = $this->put(route('admin.departments.update', $root->id), [
        'name' => 'Level 0 Root (Moved)',
        'parent_department_id' => $newRoot->id,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('admin.departments.index'));
    $response->assertSessionHas('success');

    $root->refresh();
    $child1->refresh();
    $child2->refresh();

    expect($root->level)->toBe(1);
    expect($child1->level)->toBe(2);
    expect($child2->level)->toBe(3);
});

test('anti-circular reference: department cannot set parent to itself', function () {
    $dept = Department::create(['name' => 'Departemen IT', 'level' => 0, 'is_active' => true]);

    $response = $this->put(route('admin.departments.update', $dept->id), [
        'name' => 'Departemen IT',
        'parent_department_id' => $dept->id,
        'is_active' => true,
    ]);

    $response->assertSessionHas('error');
    $dept->refresh();
    expect($dept->parent_department_id)->toBeNull();
});

test('anti-circular reference: department cannot set parent to its descendant', function () {
    $parent = Department::create(['name' => 'Parent Dept', 'level' => 0, 'is_active' => true]);
    $child = Department::create(['name' => 'Child Dept', 'parent_department_id' => $parent->id, 'level' => 1, 'is_active' => true]);

    // Try setting parent's parent to child
    $response = $this->put(route('admin.departments.update', $parent->id), [
        'name' => 'Parent Dept',
        'parent_department_id' => $child->id,
        'is_active' => true,
    ]);

    $response->assertSessionHas('error');
    $parent->refresh();
    expect($parent->parent_department_id)->toBeNull();
});

test('toggle status flips is_active boolean', function () {
    $dept = Department::create(['name' => 'Divisi HR', 'is_active' => true]);

    $this->patch(route('admin.departments.toggle-status', $dept->id));
    $dept->refresh();
    expect($dept->is_active)->toBeFalse();

    $this->patch(route('admin.departments.toggle-status', $dept->id));
    $dept->refresh();
    expect($dept->is_active)->toBeTrue();
});

test('destroy succeeds when department has no employees and no children', function () {
    $dept = Department::create(['name' => 'Dept Sementara', 'is_active' => true]);

    $response = $this->delete(route('admin.departments.destroy', $dept->id));

    $response->assertSessionHas('success');
    expect(Department::find($dept->id))->toBeNull();
});

test('destroy fails when department has active employees', function () {
    $dept = Department::create(['name' => 'Dept Finansial', 'is_active' => true]);

    Employee::create([
        'department_id' => $dept->id,
        'employee_code' => 'EMP-FIN-01',
        'first_name' => 'Siti',
        'status' => 'active',
        'hire_date' => now(),
    ]);

    $response = $this->delete(route('admin.departments.destroy', $dept->id));

    $response->assertSessionHas('error');
    expect(Department::find($dept->id))->not->toBeNull();
});

test('destroy fails when department has sub-departments', function () {
    $parent = Department::create(['name' => 'Divisi Induk', 'level' => 0, 'is_active' => true]);
    Department::create(['name' => 'Seksi Anak', 'parent_department_id' => $parent->id, 'level' => 1, 'is_active' => true]);

    $response = $this->delete(route('admin.departments.destroy', $parent->id));

    $response->assertSessionHas('error');
    expect(Department::find($parent->id))->not->toBeNull();
});
