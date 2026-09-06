<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Models\PresenceLog;
use App\Models\PresenceSession;
use App\Models\Employee;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

use Illuminate\Support\Facades\Auth;

class PresenceLogController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', PresenceLog::class);

        $query = PresenceLog::with(['session', 'employee', 'branch']);

        if ($request->filled('session_id')) {
            $query->where('presence_session_id', $request->session_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->whereHas('employee', function($q) use ($request) {
                $q->where('first_name', 'like', '%' . $request->search . '%')
                  ->orWhere('last_name', 'like', '%' . $request->search . '%');
            });
        }

        $user = Auth::user();
        if ($user->isGlobal() && $request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $logs = $query->orderBy('attended_at', 'desc')->paginate(request('per_page', 10))->withQueryString();

        // Get sessions list for the filter dropdown
        $sessionsQuery = PresenceSession::withoutGlobalScope('branch')->orderBy('date', 'desc')->orderBy('start_time', 'desc')->limit(50);
        if (!$user->isGlobal()) {
            $sessionsQuery->where(function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id)
                  ->orWhereNull('branch_id');
            });
        }
        $sessions = $sessionsQuery->get();

        $branches = $user->isGlobal() ? \App\Models\Branch::orderBy('name')->get() : [];

        return Inertia::render('PresenceLogs/Index', [
            'logs' => $logs,
            'sessions' => $sessions,
            'filters' => $request->only('search', 'session_id', 'status', 'branch_id'),
            'branches' => $branches
        ]);
    }

    public function create()
    {
        Gate::authorize('create', PresenceLog::class);
        $user = Auth::user();

        $sessionsQuery = PresenceSession::withoutGlobalScope('branch')->with('branch')->orderBy('date', 'desc')->orderBy('start_time', 'desc')->limit(50);
        $employeesQuery = Employee::with('branch')->where('status', 'active')->orderBy('first_name');

        if (!$user->isGlobal()) {
            $sessionsQuery->where(function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id)
                  ->orWhereNull('branch_id');
            });
            $employeesQuery->where('branch_id', $user->branch_id);
        }

        return Inertia::render('PresenceLogs/Create', [
            'sessions' => $sessionsQuery->get(),
            'employees' => $employeesQuery->get()
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', PresenceLog::class);

        $validator = Validator::make($request->all(), [
            'presence_session_id' => 'required|exists:presence_sessions,id',
            'employee_id' => 'required|exists:employees,id',
            'attended_at' => 'required|date',
            'status' => 'required|in:on_time,late,cancelled',
            'notes' => 'nullable|string|max:255',
            'ip_address' => 'nullable|string|max:45',
            'latitude' => 'nullable|string|max:50',
            'longitude' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        // Enforce branch_id from the employee's branch to ensure data integrity
        $employee = Employee::findOrFail($data['employee_id']);
        $data['branch_id'] = $employee->branch_id;

        // Validate uniqueness if status is not cancelled
        if ($data['status'] !== 'cancelled') {
            $exists = PresenceLog::where('presence_session_id', $data['presence_session_id'])
                ->where('employee_id', $data['employee_id'])
                ->where('status', '!=', 'cancelled')
                ->exists();
            if ($exists) {
                return redirect()->back()->withErrors(['employee_id' => 'Karyawan ini sudah memiliki data presensi aktif di sesi ini.'])->withInput();
            }
        }

        PresenceLog::create($data);

        return redirect()->route('admin.presence-logs.index')
            ->with('success', 'Data presensi berhasil ditambahkan.');
    }

    public function edit(PresenceLog $presence_log)
    {
        Gate::authorize('update', $presence_log);
        $presence_log->load(['session', 'employee']);
        $user = Auth::user();

        $sessionsQuery = PresenceSession::withoutGlobalScope('branch')->with('branch')->orderBy('date', 'desc')->orderBy('start_time', 'desc')->limit(50);
        $employeesQuery = Employee::with('branch')->where('status', 'active')->orderBy('first_name');

        if (!$user->isGlobal()) {
            $sessionsQuery->where(function ($q) use ($user) {
                $q->where('branch_id', $user->branch_id)
                  ->orWhereNull('branch_id');
            });
            $employeesQuery->where('branch_id', $user->branch_id);
        }

        return Inertia::render('PresenceLogs/Edit', [
            'log'      => $presence_log,
            'sessions' => $sessionsQuery->get(),
            'employees' => $employeesQuery->get()
        ]);
    }

    public function update(Request $request, PresenceLog $presence_log)
    {
        Gate::authorize('update', $presence_log);

        $validator = Validator::make($request->all(), [
            'presence_session_id' => 'required|exists:presence_sessions,id',
            'employee_id' => 'required|exists:employees,id',
            'attended_at' => 'required|date',
            'status' => 'required|in:on_time,late,cancelled',
            'notes' => 'nullable|string|max:255',
            'ip_address' => 'nullable|string|max:45',
            'latitude' => 'nullable|string|max:50',
            'longitude' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        // Enforce branch_id from the employee's branch
        $employee = Employee::findOrFail($data['employee_id']);
        $data['branch_id'] = $employee->branch_id;

        if ($data['status'] !== 'cancelled') {
            $exists = PresenceLog::where('presence_session_id', $data['presence_session_id'])
                ->where('employee_id', $data['employee_id'])
                ->where('status', '!=', 'cancelled')
                ->where('id', '!=', $presence_log->id)
                ->exists();
            if ($exists) {
                return redirect()->back()->withErrors(['employee_id' => 'Karyawan ini sudah memiliki data presensi aktif di sesi ini.'])->withInput();
            }
        }

        $presence_log->update($data);

        return redirect()->route('admin.presence-logs.index')
            ->with('success', 'Data presensi berhasil diperbarui.');
    }

    public function destroy(PresenceLog $presence_log)
    {
        Gate::authorize('delete', $presence_log);
        $presence_log->delete();
        return redirect()->route('admin.presence-logs.index')
            ->with('success', 'Data presensi berhasil dihapus.');
    }

    // Custom method to quickly cancel
    public function cancel(PresenceLog $presence_log)
    {
        Gate::authorize('update', $presence_log);
        $presence_log->update(['status' => 'cancelled']);
        return redirect()->back()
            ->with('success', 'Presensi berhasil dibatalkan.');
    }
}





