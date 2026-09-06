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

        $tab = $request->get('tab', 'active');
        $status = $request->get('status', 'all');

        if ($tab === 'logs') {
            $logs = \App\Models\AuditLog::with('user')
                ->where('subject_type', 'App\Models\Employee')
                ->latest()
                ->paginate(request('per_page', 15))
                ->withQueryString();
            
            return Inertia::render('Employees/Index', [
                'logs' => $logs,
                'filters' => $request->only(['search', 'tab']),
                'tab' => $tab,
            ]);
        }

        $query = Employee::with(['department', 'jobTitle', 'user'])
            ->when($request->search, function ($q, $search) {
                $q->where(function($sub) use ($search) {
                    $sub->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('employee_code', 'like', "%{$search}%");
                });
            });

        if ($tab === 'trashed') {
            $query->onlyTrashed();
        } else {
            if ($status && $status !== 'all') {
                $query->where('status', $status);
            }
        }

        $employees = $query->latest()
            ->paginate(request('per_page', 10))
            ->withQueryString();

        return Inertia::render('Employees/Index', [
            'employees' => $employees,
            'filters' => $request->only(['search', 'tab', 'status']),
            'tab' => $tab,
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
            'agent_code' => 'nullable|string|max:10|unique:employees,agent_code',
            'nik' => 'nullable|string|max:20|unique:employees,nik',
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:employees,email',
            'phone' => 'nullable|string|max:20',
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string',
            'hire_date' => 'required|date',
            'branch_id' => 'nullable|exists:branches,id',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string',
            'npwp' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'create_user_account' => 'required|in:none,auto,manual'
        ]);

        $employeeId = null;
        $wantsManualUser = ($request->create_user_account === 'manual');

        DB::transaction(function () use ($validated, $request, &$employeeId) {
            $userId = null;
            
            if ($request->create_user_account === 'auto' && !empty($validated['email'])) {
                // Ensure email isn't already used in users table
                $userExists = User::where('email', $validated['email'])->exists();
                if (!$userExists) {
                    // Generate a base username from email prefix
                    $baseUsername = explode('@', $validated['email'])[0];
                    // Clean up username to be alphanumeric only
                    $baseUsername = preg_replace('/[^a-zA-Z0-9]/', '', $baseUsername);
                    $username = $baseUsername;
                    $counter = 1;
                    
                    // Ensure username is unique
                    while (User::where('username', $username)->exists()) {
                        $username = $baseUsername . $counter;
                        $counter++;
                    }

                    $user = User::create([
                        'full_name' => trim($validated['first_name'] . ' ' . ($validated['last_name'] ?? '')),
                        'username' => strtolower($username),
                        'email' => $validated['email'],
                        'password' => Hash::make('password123'),
                        'is_approved' => false, // Membutuhkan approval
                    ]);
                    $userId = $user->user_id;
                }
            }

            $photoPath = null;
            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('employees/photos', 'public');
            }

            // Remove non-DB fields
            unset($validated['create_user_account']);
            unset($validated['photo']);

            $employee = Employee::create(array_merge($validated, [
                'user_id' => $userId,
                'status' => 'inactive',
                'employment_status' => null,
                'department_id' => null,
                'job_title_id' => null,
                'photo_path' => $photoPath,
            ]));
            
            $employeeId = $employee->id;
        });

        if ($wantsManualUser) {
            return redirect()->route('admin.users.create', ['employee_id' => $employeeId])
                ->with('success', 'Data Karyawan berhasil disimpan. Silakan buat akun pengguna secara manual untuk karyawan ini.');
        }

        return redirect()->route('admin.employees.index')->with('success', 'Data Karyawan berhasil ditambahkan.');
    }

    public function show(Employee $employee)
    {
        Gate::authorize('view-employees');
        $employee->load(['department', 'jobTitle', 'user', 'branch']);
        return Inertia::render('Employees/Show', [
            'employee' => $employee,
            'hasActiveContract' => $employee->hasActiveContract(),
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
            'hasActiveContract' => $employee->hasActiveContract(),
        ]);
    }

    public function update(Request $request, Employee $employee)
    {
        Gate::authorize('edit-employees');

        $validated = $request->validate([
            'employee_code' => 'required|string|unique:employees,employee_code,' . $employee->id,
            'agent_code' => 'nullable|string|max:10|unique:employees,agent_code,' . $employee->id,
            'nik' => 'nullable|string|max:20|unique:employees,nik,' . $employee->id,
            'first_name' => 'required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:employees,email,' . $employee->id,
            'phone' => 'nullable|string|max:20',
            'gender' => ['required', Rule::in(['L', 'P'])],
            'birth_place' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'address' => 'nullable|string',
            'hire_date' => 'required|date',
            'branch_id' => 'nullable|exists:branches,id',
            'status' => ['required', Rule::in(['active', 'inactive', 'terminated', 'resigned'])],
            'resignation_date' => 'nullable|date|required_if:status,resigned|required_if:status,terminated',
            'bank_name' => 'nullable|string',
            'bank_account_number' => 'nullable|string',
            'npwp' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'create_user_account' => 'required|in:none,auto,manual'
        ]);

        $wantsManualUser = ($request->create_user_account === 'manual');

        DB::transaction(function () use (&$validated, $request, $employee) {
            if ($request->create_user_account === 'auto' && !empty($validated['email']) && !$employee->user_id) {
                $userExists = User::where('email', $validated['email'])->exists();
                if (!$userExists) {
                    $baseUsername = explode('@', $validated['email'])[0];
                    $baseUsername = preg_replace('/[^a-zA-Z0-9]/', '', $baseUsername);
                    $username = $baseUsername;
                    $counter = 1;
                    
                    while (User::where('username', $username)->exists()) {
                        $username = $baseUsername . $counter;
                        $counter++;
                    }

                    $user = User::create([
                        'full_name' => trim($validated['first_name'] . ' ' . ($validated['last_name'] ?? '')),
                        'username' => strtolower($username),
                        'email' => $validated['email'],
                        'password' => Hash::make('password123'),
                        'is_approved' => false, // Membutuhkan approval
                    ]);
                    $validated['user_id'] = $user->user_id;
                }
            }

            unset($validated['create_user_account']);

            // department_id, job_title_id, employment_status are no longer updated via this form.
            if ($request->hasFile('photo')) {
                // Delete old photo
                if ($employee->photo_path && Storage::disk('public')->exists($employee->photo_path)) {
                    Storage::disk('public')->delete($employee->photo_path);
                }
                $validated['photo_path'] = $request->file('photo')->store('employees/photos', 'public');
            }
            unset($validated['photo']);

            $employee->update($validated);

            if ($employee->user_id && in_array($validated['status'], ['terminated', 'resigned'])) {
                $employee->user->update(['is_locked' => true]);
            }
        });

        if ($wantsManualUser && !$employee->user_id) {
            return redirect()->route('admin.users.create', ['employee_id' => $employee->id])
                ->with('success', 'Data Karyawan berhasil diperbarui. Silakan buat akun pengguna secara manual untuk karyawan ini.');
        }

        return redirect()->route('admin.employees.index')->with('success', 'Data Karyawan berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Employee $employee)
    {
        Gate::authorize('edit-employees');

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive', 'terminated', 'resigned'])],
            'resignation_date' => 'nullable|date|required_if:status,resigned|required_if:status,terminated',
        ]);

        DB::transaction(function () use ($validated, $employee) {
            $employee->update($validated);

            if ($employee->user_id && in_array($validated['status'], ['terminated', 'resigned'])) {
                $employee->user->update(['is_locked' => true]);
            } else if ($employee->user_id && in_array($validated['status'], ['active'])) {
                // Opsional: Buka kunci jika diaktifkan kembali
                $employee->user->update(['is_locked' => false]);
            }
        });

        return back()->with('success', 'Status karyawan berhasil diperbarui.');
    }

    public function destroy(Employee $employee)
    {
        Gate::authorize('delete-employees');

        $employee->delete();

        return redirect()->route('admin.employees.index')->with('success', 'Karyawan berhasil dihapus.');
    }

    public function restore($id)
    {
        Gate::authorize('delete-employees');
        $employee = Employee::withTrashed()->findOrFail($id);
        $employee->restore();

        return redirect()->route('admin.employees.index', ['tab' => 'trashed'])->with('success', 'Karyawan berhasil dipulihkan.');
    }
}
