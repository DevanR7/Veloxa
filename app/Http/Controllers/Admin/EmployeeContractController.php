<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmployeeContract;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Gate;

class EmployeeContractController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-employee-contracts', only: ['index', 'show']),
            new Middleware('can:create-employee-contracts', only: ['create', 'store']),
            new Middleware('can:edit-employee-contracts', only: ['edit', 'update']),
            new Middleware('can:delete-employee-contracts', only: ['destroy']),
        ];
    }

    public function index(Request $request): Response
    {
        Gate::authorize('view-employee-contracts');

        $query = EmployeeContract::with('employee');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('contract_number', 'like', '%' . $request->search . '%')
                  ->orWhereHas('employee', function ($q2) use ($request) {
                      $q2->where('first_name', 'like', '%' . $request->search . '%')
                         ->orWhere('last_name', 'like', '%' . $request->search . '%')
                         ->orWhere('employee_code', 'like', '%' . $request->search . '%');
                  });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $query->where('contract_type', $request->type);
        }

        $contracts = $query->latest('start_date')->paginate(10)->withQueryString();

        return Inertia::render('EmployeeContracts/Index', [
            'contracts' => $contracts,
            'filters' => $request->only(['search', 'status', 'type']),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create-employee-contracts');

        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();

        return Inertia::render('EmployeeContracts/Create', [
            'employees' => $employees,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-employee-contracts');

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'contract_number' => 'required|string|max:50|unique:employee_contracts,contract_number',
            'contract_type' => 'required|in:pkwt,pkwtt,internship,freelance,daily',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,expired,terminated',
            'notes' => 'nullable|string',
            'document_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120', // Max 5MB
        ]);

        $validator->sometimes('end_date', 'required|date|after_or_equal:start_date', function ($input) {
            return in_array($input->contract_type, ['pkwt', 'internship', 'freelance', 'daily']);
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        if ($request->hasFile('document_file')) {
            $data['document_path'] = $request->file('document_file')->store('contracts', 'public');
        }

        EmployeeContract::create($data);

        return redirect()->route('admin.employee-contracts.index')->with('success', 'Kontrak karyawan berhasil ditambahkan.');
    }

    public function edit(EmployeeContract $employee_contract): Response
    {
        Gate::authorize('edit-employee-contracts');

        $employees = Employee::orderBy('first_name')->get();

        return Inertia::render('EmployeeContracts/Edit', [
            'contract' => $employee_contract,
            'employees' => $employees,
        ]);
    }

    public function update(Request $request, EmployeeContract $employee_contract)
    {
        Gate::authorize('edit-employee-contracts');

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:employees,id',
            'contract_number' => 'required|string|max:50|unique:employee_contracts,contract_number,' . $employee_contract->contract_id . ',contract_id',
            'contract_type' => 'required|in:pkwt,pkwtt,internship,freelance,daily',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'required|in:active,expired,terminated',
            'notes' => 'nullable|string',
            'document_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $validator->sometimes('end_date', 'required|date|after_or_equal:start_date', function ($input) {
            return in_array($input->contract_type, ['pkwt', 'internship', 'freelance', 'daily']);
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        if ($request->hasFile('document_file')) {
            if ($employee_contract->document_path) {
                Storage::disk('public')->delete($employee_contract->document_path);
            }
            $data['document_path'] = $request->file('document_file')->store('contracts', 'public');
        }

        $employee_contract->update($data);

        return redirect()->route('admin.employee-contracts.index')->with('success', 'Kontrak karyawan berhasil diperbarui.');
    }

    public function destroy(EmployeeContract $employee_contract)
    {
        Gate::authorize('delete-employee-contracts');

        if ($employee_contract->document_path) {
            Storage::disk('public')->delete($employee_contract->document_path);
        }

        $employee_contract->delete();

        return redirect()->route('admin.employee-contracts.index')->with('success', 'Kontrak karyawan berhasil dihapus.');
    }
}
