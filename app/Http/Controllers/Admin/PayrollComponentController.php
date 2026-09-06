<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\PayrollComponent;
use App\Models\ChartOfAccount;
use Inertia\Inertia;

class PayrollComponentController extends Controller
{
    public function index(Request $request)
    {
        $components = PayrollComponent::with('account')
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(request('per_page', 15))
            ->withQueryString();

        $accounts = ChartOfAccount::whereIn('account_type', ['Beban', 'Liabilitas'])->get();

        return Inertia::render('Payroll/Components/Index', [
            'components' => $components,
            'accounts' => $accounts,
            'filters' => $request->only(['search'])
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:earning,deduction',
            'amount_type' => 'required|in:fixed,percentage,formula',
            'default_amount' => 'nullable|numeric|min:0',
            'formula' => 'nullable|string',
            'prorate_method' => 'required|in:full_month,working_days,calendar_days,actual_attendance',
            'effective_date' => 'nullable|date',
            'is_taxable' => 'boolean',
            'account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'is_active' => 'boolean'
        ]);

        PayrollComponent::create($validated);

        return back()->with('success', 'Komponen gaji berhasil ditambahkan.');
    }

    public function update(Request $request, PayrollComponent $payrollComponent)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:earning,deduction',
            'amount_type' => 'required|in:fixed,percentage,formula',
            'default_amount' => 'nullable|numeric|min:0',
            'formula' => 'nullable|string',
            'prorate_method' => 'required|in:full_month,working_days,calendar_days,actual_attendance',
            'effective_date' => 'nullable|date',
            'is_taxable' => 'boolean',
            'account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'is_active' => 'boolean'
        ]);

        $payrollComponent->update($validated);

        return back()->with('success', 'Komponen gaji berhasil diperbarui.');
    }

    public function destroy(PayrollComponent $payrollComponent)
    {
        // Don't physically delete if used, but we handle it via soft deletes, or we can just deactivate it.
        $payrollComponent->update(['is_active' => false]);
        return back()->with('success', 'Komponen gaji berhasil dinonaktifkan.');
    }
}
