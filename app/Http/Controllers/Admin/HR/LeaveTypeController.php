<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use App\Models\LeaveType;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeaveTypeController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-leaves', only: ['index']),
            new Middleware('can:create-leaves', only: ['store']),
            new Middleware('can:edit-leaves', only: ['update', 'toggleStatus']),
            new Middleware('can:delete-leaves', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = LeaveType::query()->withCount(['leaveRequests', 'leaveBalances']);

        $isTrashMode = $request->get('status') === 'trash';

        if ($isTrashMode) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $leaveTypes = $query->orderByDesc('is_active')
            ->orderBy('name', 'asc')
            ->paginate($request->input('per_page', 15))
            ->withQueryString();

        $counts = [
            'active' => LeaveType::count(),
            'trash' => LeaveType::onlyTrashed()->count(),
        ];

        return Inertia::render('HR/Leaves/Types/Index', [
            'leaveTypes' => $leaveTypes,
            'filters' => $request->only(['search', 'status']),
            'counts' => $counts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:leave_types,code',
            'is_paid' => 'boolean',
            'is_half_day_allowed' => 'boolean',
            'accrual_type' => 'required|in:yearly_upfront,monthly_accrual,none',
            'accrual_rate' => 'required|numeric|min:0',
            'max_balance' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        if ($validated['accrual_type'] === 'none') {
            $validated['accrual_rate'] = 0;
            $validated['max_balance'] = null;
        }

        LeaveType::create($validated);

        return back()->with('success', 'Tipe Cuti berhasil ditambahkan.');
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $leaveType = LeaveType::withTrashed()->findOrFail($id);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('leave_types', 'code')->ignore($id, 'leave_type_id'),
            ],
            'is_paid' => 'boolean',
            'is_half_day_allowed' => 'boolean',
            'accrual_type' => 'required|in:yearly_upfront,monthly_accrual,none',
            'accrual_rate' => 'required|numeric|min:0',
            'max_balance' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = strtoupper(trim($validated['code']));
        if ($validated['accrual_type'] === 'none') {
            $validated['accrual_rate'] = 0;
            $validated['max_balance'] = null;
        }

        $leaveType->update($validated);

        return back()->with('success', 'Tipe Cuti berhasil diperbarui.');
    }

    public function toggleStatus($id): RedirectResponse
    {
        $leaveType = LeaveType::findOrFail($id);
        $leaveType->is_active = !$leaveType->is_active;
        $leaveType->save();

        $statusLabel = $leaveType->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Status tipe cuti {$leaveType->name} berhasil {$statusLabel}.");
    }

    public function destroy($id): RedirectResponse
    {
        $leaveType = LeaveType::findOrFail($id);
        $name = $leaveType->name;
        $leaveType->delete();

        return back()->with('success', "Tipe Cuti {$name} berhasil diarsipkan.");
    }

    public function restore($id): RedirectResponse
    {
        $leaveType = LeaveType::onlyTrashed()->findOrFail($id);
        $name = $leaveType->name;
        $leaveType->restore();

        return back()->with('success', "Tipe Cuti {$name} berhasil dipulihkan dari arsip.");
    }

    public function forceDelete($id): RedirectResponse
    {
        $leaveType = LeaveType::onlyTrashed()->findOrFail($id);

        if (!$leaveType->canBeForceDeleted()) {
            return back()->with('error', "Tipe Cuti {$leaveType->name} tidak dapat dihapus permanen karena masih memiliki riwayat pengajuan cuti atau saldo cuti karyawan.");
        }

        $name = $leaveType->name;
        $leaveType->forceDelete();

        return back()->with('success', "Tipe Cuti {$name} berhasil dihapus permanen.");
    }
}

