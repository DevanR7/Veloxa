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

class PresenceLogController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-presence-logs');

        $query = PresenceLog::with(['session', 'employee']);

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

        $logs = $query->orderBy('attended_at', 'desc')->paginate(10)->withQueryString();
        $sessions = PresenceSession::orderBy('date', 'desc')->orderBy('start_time', 'desc')->limit(50)->get();

        return Inertia::render('PresenceLogs/Index', [
            'logs' => $logs,
            'sessions' => $sessions,
            'filters' => $request->only('search', 'session_id', 'status')
        ]);
    }

    public function create()
    {
        Gate::authorize('manage-presence-logs');
        $sessions = PresenceSession::orderBy('date', 'desc')->orderBy('start_time', 'desc')->limit(50)->get();
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();

        return Inertia::render('PresenceLogs/Create', [
            'sessions' => $sessions,
            'employees' => $employees
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('manage-presence-logs');

        $validator = Validator::make($request->all(), [
            'presence_session_id' => 'required|exists:presence_sessions,id',
            'employee_id' => 'required|exists:employees,id',
            'attended_at' => 'required|date',
            'status' => 'required|in:on_time,late,cancelled',
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        // Validate uniqueness if status is not cancelled
        $data = $validator->validated();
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
        Gate::authorize('manage-presence-logs');
        $presence_log->load(['session', 'employee']);
        $sessions = PresenceSession::orderBy('date', 'desc')->orderBy('start_time', 'desc')->limit(50)->get();
        $employees = Employee::where('status', 'active')->orderBy('first_name')->get();

        return Inertia::render('PresenceLogs/Edit', [
            'log'      => $presence_log,
            'sessions' => $sessions,
            'employees' => $employees
        ]);
    }

    public function update(Request $request, PresenceLog $presence_log)
    {
        Gate::authorize('manage-presence-logs');

        $validator = Validator::make($request->all(), [
            'presence_session_id' => 'required|exists:presence_sessions,id',
            'employee_id' => 'required|exists:employees,id',
            'attended_at' => 'required|date',
            'status' => 'required|in:on_time,late,cancelled',
            'notes' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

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
        Gate::authorize('manage-presence-logs');
        $presence_log->delete();
        return redirect()->route('admin.presence-logs.index')
            ->with('success', 'Data presensi berhasil dihapus.');
    }

    // Custom method to quickly cancel
    public function cancel(PresenceLog $presence_log)
    {
        Gate::authorize('manage-presence-logs');
        $presence_log->update(['status' => 'cancelled']);
        return redirect()->back()
            ->with('success', 'Presensi berhasil dibatalkan.');
    }
}





