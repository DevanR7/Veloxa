<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Department;
use App\Models\JobTitle;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-employees');

        $employees = Employee::with(['department', 'jobTitle', 'user'])
            ->when($request->search, function ($query, $search) {
                $query->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('employee_code', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('Employees/Index', [
            'employees' => $employees,
            'filters' => $request->only(['search'])
        ]);
    }

    public function create()
    {
        Gate::authorize('create-employees');

        return Inertia::render('Employees/Create', [
            'departments' => Department::where('is_active', true)->get(),
            'jobTitles' => JobTitle::where('is_active', true)->get(),
            'branches' => Branch::all(),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-employees');

        $validated = $request->validate([
            'employee_code' => 'required|string|unique:employees,employee_code',
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:employees,email',
            'phone' => 'nullable|string|max:20',
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string',
            'hire_date' => 'required|date',
            'department_id' => 'required|exists:departments,id',
            'job_title_id' => 'required|exists:job_titles,id',
            'branch_id' => 'nullable|exists:branches,id',
            'employment_status' => ['required', Rule::in(['permanent', 'contract', 'probation', 'intern', 'freelance', 'part_time'])],
            'bank_name' => 'nullable|string',
            'bank_account_number' => 'nullable|string',
            'npwp' => 'nullable|string',
            'create_user_account' => 'boolean'
        ]);

        DB::transaction(function () use ($validated, $request) {
            $userId = null;
            
            if ($request->create_user_account && $validated['email']) {
                // Ensure email isn't already used in users table
                $userExists = User::where('email', $validated['email'])->exists();
                if (!$userExists) {
                    $user = User::create([
                        'name' => trim($validated['first_name'] . ' ' . $validated['last_name']),
                        'email' => $validated['email'],
                        'password' => Hash::make('password123'),
                    ]);
                    $userId = $user->id;
                }
            }

            // Remove non-DB fields
            unset($validated['create_user_account']);

            Employee::create(array_merge($validated, [
                'user_id' => $userId,
                'status' => 'active'
            ]));
        });

        return redirect()->route('admin.employees.index')->with('success', 'Data Karyawan berhasil ditambahkan.');
    }

    public function show(Employee $employee)
    {
        Gate::authorize('view-employees');
        $employee->load(['department', 'jobTitle', 'user', 'branch']);
        return Inertia::render('Employees/Show', [
            'employee' => $employee
        ]);
    }

    public function edit(Employee $employee)
    {
        Gate::authorize('edit-employees');

        return Inertia::render('Employees/Edit', [
            'employee' => $employee,
            'departments' => Department::where('is_active', true)->get(),
            'jobTitles' => JobTitle::where('is_active', true)->get(),
            'branches' => Branch::all(),
        ]);
    }

    public function update(Request $request, Employee $employee)
    {
        Gate::authorize('edit-employees');

        $validated = $request->validate([
            'employee_code' => 'required|string|unique:employees,employee_code,' . $employee->id,
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:employees,email,' . $employee->id,
            'phone' => 'nullable|string|max:20',
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string',
            'hire_date' => 'required|date',
            'department_id' => 'required|exists:departments,id',
            'job_title_id' => 'required|exists:job_titles,id',
            'branch_id' => 'nullable|exists:branches,id',
            'employment_status' => ['required', Rule::in(['permanent', 'contract', 'probation', 'intern', 'freelance', 'part_time'])],
            'status' => ['required', Rule::in(['active', 'inactive', 'terminated', 'resigned'])],
            'resignation_date' => 'nullable|date|required_if:status,resigned|required_if:status,terminated',
            'bank_name' => 'nullable|string',
            'bank_account_number' => 'nullable|string',
            'npwp' => 'nullable|string',
        ]);

        $employee->update($validated);

        return redirect()->route('admin.employees.index')->with('success', 'Data Karyawan berhasil diperbarui.');
    }

    public function destroy(Employee $employee)
    {
        Gate::authorize('delete-employees');

        $employee->delete();

        return redirect()->route('admin.employees.index')->with('success', 'Karyawan berhasil dihapus.');
    }
}
