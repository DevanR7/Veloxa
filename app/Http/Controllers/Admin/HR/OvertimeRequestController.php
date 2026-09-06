<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\OvertimeRequest;
use App\Models\Employee;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class OvertimeRequestController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-overtime-requests');
        $query = OvertimeRequest::with(['employee', 'approver']);
        
        if ($request->status) {
            $query->where('status', $request->status);
        }
        
        $overtimes = $query->orderBy('created_at', 'desc')->paginate(request('per_page', 10))->withQueryString();
        $employees = Employee::where('status', 'active')->get(['id', 'first_name', 'last_name']);
        
        return Inertia::render('HR/Overtime/Index', [
            'overtimes' => $overtimes,
            'employees' => $employees,
            'filters' => $request->only(['status'])
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-overtime-requests');
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'overtime_date' => 'required|date',
            'start_time' => 'required',
            'end_time' => 'required|after:start_time',
            'reason' => 'required|string',
            'overtime_rate' => 'nullable|numeric|min:0',
        ]);

        // Calculate hours roughly
        $start = \Carbon\Carbon::parse($validated['start_time']);
        $end = \Carbon\Carbon::parse($validated['end_time']);
        $hours = $end->diffInMinutes($start) / 60;

        $rate = $validated['overtime_rate'] ?? 0;
        $total = $hours * $rate;

        OvertimeRequest::create([
            'employee_id' => $validated['employee_id'],
            'overtime_date' => $validated['overtime_date'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'total_hours' => $hours,
            'reason' => $validated['reason'],
            'status' => 'pending',
            'overtime_rate' => $rate,
            'total_amount' => $total,
        ]);

        return back()->with('success', 'Pengajuan lembur berhasil dibuat.');
    }

    public function updateStatus(Request $request, $id)
    {
        Gate::authorize('approve-overtime-requests');
        $overtime = OvertimeRequest::findOrFail($id);
        
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        if ($overtime->status !== 'pending') {
            return back()->with('error', 'Hanya pengajuan pending yang dapat diubah statusnya.');
        }

        $overtime->update([
            'status' => $validated['status'],
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Status pengajuan lembur berhasil diperbarui.');
    }
}
