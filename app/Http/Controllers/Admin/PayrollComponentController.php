<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Models\PayrollComponent;
use App\Models\ChartOfAccount;
use Inertia\Inertia;
use Inertia\Response;

class PayrollComponentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-payroll', only: ['index']),
            new Middleware('can:create-payroll', only: ['store']),
            new Middleware('can:edit-payroll', only: ['update', 'toggleStatus']),
            new Middleware('can:delete-payroll', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $tab = $request->input('tab', 'all');

        // Hitung statistik counter untuk tab switcher
        $allCount = PayrollComponent::count();
        $earningCount = PayrollComponent::where('type', 'earning')->count();
        $deductionCount = PayrollComponent::where('type', 'deduction')->count();
        $trashCount = PayrollComponent::onlyTrashed()->count();

        $query = PayrollComponent::query()
            ->with(['account:account_id,account_number,account_name,account_type'])
            ->withCount(['employeePayrollComponents', 'payrollDetails']);

        // Filter Tab
        if ($tab === 'trash') {
            $query->onlyTrashed();
        } elseif ($tab === 'earning') {
            $query->where('type', 'earning');
        } elseif ($tab === 'deduction') {
            $query->where('type', 'deduction');
        }

        // Filter Pencarian
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('formula', 'like', "%{$search}%")
                  ->orWhereHas('account', function ($qa) use ($search) {
                      $qa->where('account_number', 'like', "%{$search}%")
                         ->orWhere('account_name', 'like', "%{$search}%");
                  });
            });
        }

        $components = $query->orderByDesc('is_active')
            ->orderBy('type', 'asc')
            ->orderBy('name', 'asc')
            ->paginate($request->input('per_page', 15))
            ->withQueryString();

        $accounts = ChartOfAccount::whereIn('account_type', ['Beban', 'Liabilitas'])
            ->orderBy('account_number', 'asc')
            ->get(['account_id', 'account_number', 'account_name', 'account_type']);

        return Inertia::render('Payroll/Components/Index', [
            'components' => $components,
            'accounts' => $accounts,
            'filters' => [
                'search' => $request->input('search', ''),
                'tab' => $tab,
            ],
            'counts' => [
                'all' => $allCount,
                'earning' => $earningCount,
                'deduction' => $deductionCount,
                'trash' => $trashCount,
            ]
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:earning,deduction',
            'amount_type' => 'required|in:fixed,percentage,formula',
            'default_amount' => 'nullable|numeric|min:0',
            'formula' => 'nullable|string|max:500',
            'prorate_method' => 'required|in:full_month,working_days,calendar_days,actual_attendance',
            'effective_date' => 'nullable|date',
            'is_taxable' => 'boolean',
            'account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'is_active' => 'boolean'
        ]);

        if ($validated['amount_type'] === 'formula') {
            $validated['default_amount'] = null;
        } elseif ($validated['amount_type'] === 'fixed' || $validated['amount_type'] === 'percentage') {
            $validated['formula'] = null;
        }

        PayrollComponent::create($validated);

        return back()->with('success', "Komponen gaji {$validated['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $payrollComponent = PayrollComponent::withTrashed()->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:earning,deduction',
            'amount_type' => 'required|in:fixed,percentage,formula',
            'default_amount' => 'nullable|numeric|min:0',
            'formula' => 'nullable|string|max:500',
            'prorate_method' => 'required|in:full_month,working_days,calendar_days,actual_attendance',
            'effective_date' => 'nullable|date',
            'is_taxable' => 'boolean',
            'account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'is_active' => 'boolean'
        ]);

        if ($validated['amount_type'] === 'formula') {
            $validated['default_amount'] = null;
        } elseif ($validated['amount_type'] === 'fixed' || $validated['amount_type'] === 'percentage') {
            $validated['formula'] = null;
        }

        $payrollComponent->update($validated);

        return back()->with('success', "Komponen gaji {$payrollComponent->name} berhasil diperbarui.");
    }

    public function toggleStatus($id): RedirectResponse
    {
        $payrollComponent = PayrollComponent::findOrFail($id);
        $payrollComponent->is_active = !$payrollComponent->is_active;
        $payrollComponent->save();

        $statusText = $payrollComponent->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Status komponen {$payrollComponent->name} berhasil {$statusText}.");
    }

    public function destroy($id): RedirectResponse
    {
        $payrollComponent = PayrollComponent::findOrFail($id);
        $name = $payrollComponent->name;
        $payrollComponent->delete();

        return back()->with('success', "Komponen gaji {$name} berhasil diarsipkan.");
    }

    public function restore($id): RedirectResponse
    {
        $payrollComponent = PayrollComponent::onlyTrashed()->findOrFail($id);
        $name = $payrollComponent->name;
        $payrollComponent->restore();

        return back()->with('success', "Komponen gaji {$name} berhasil dipulihkan dari arsip.");
    }

    public function forceDelete($id): RedirectResponse
    {
        $payrollComponent = PayrollComponent::onlyTrashed()->findOrFail($id);

        if (!$payrollComponent->canBeForceDeleted()) {
            return back()->with('error', "Komponen gaji {$payrollComponent->name} tidak dapat dihapus permanen karena masih terkait dengan riwayat slip gaji atau penugasan komponen karyawan.");
        }

        $name = $payrollComponent->name;
        $payrollComponent->forceDelete();

        return back()->with('success', "Komponen gaji {$name} berhasil dihapus permanen.");
    }
}
