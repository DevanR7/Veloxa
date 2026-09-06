<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\LeaveType;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LeaveTypeController extends Controller
{
    public function index()
    {
        $leaveTypes = LeaveType::orderBy('name', 'asc')->paginate(request('per_page', 15));
        return Inertia::render('HR/Leaves/Types/Index', [
            'leaveTypes' => $leaveTypes
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:leave_types,code',
            'is_paid' => 'boolean',
            'is_half_day_allowed' => 'boolean',
            'accrual_type' => 'required|in:yearly_upfront,monthly_accrual,none',
            'accrual_rate' => 'required|numeric|min:0',
            'max_balance' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        LeaveType::create($validated);
        return back()->with('success', 'Tipe Cuti berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $leaveType = LeaveType::findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:leave_types,code,' . $id . ',leave_type_id',
            'is_paid' => 'boolean',
            'is_half_day_allowed' => 'boolean',
            'accrual_type' => 'required|in:yearly_upfront,monthly_accrual,none',
            'accrual_rate' => 'required|numeric|min:0',
            'max_balance' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $leaveType->update($validated);
        return back()->with('success', 'Tipe Cuti berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $leaveType = LeaveType::findOrFail($id);
        // Maybe check if it's used before deleting, or just soft delete
        $leaveType->delete();
        return back()->with('success', 'Tipe Cuti berhasil dihapus (soft delete).');
    }
}
