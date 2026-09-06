<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Models\PresenceSession;
use App\Models\PresenceLog;
use App\Models\MyPresence;
use App\Models\Branch;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class MyPresenceController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', MyPresence::class);

        $user = Auth::user();
        $employee = $user->employee;

        if (!$employee) {
            return redirect()->route('admin.dashboard')->with('error', 'Akun login Anda belum terhubung dengan data Karyawan. Hubungi HR untuk penyetelan.');
        }

        // Get logs for the current user's employee profile with date filtering
        $query = PresenceLog::with('session')->where('employee_id', $employee->id);

        if ($request->filled('start_date')) {
            $query->whereDate('attended_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('attended_at', '<=', $request->end_date);
        }

        $logs = $query->orderBy('attended_at', 'desc')
            ->paginate($request->query('per_page', 10))
            ->withQueryString();

        // Get active sessions for today
        $today = Carbon::today()->toDateString();

        // Administrator / Global User (tanpa cabang khusus) dapat melihat seluruh sesi di semua cabang
        $isGlobalUser = $user->isGlobal() || (is_null($user->branch_id) && is_null($employee->branch_id));

        $activeSessionsQuery = PresenceSession::withoutGlobalScope('branch')->where('date', $today);

        if (!$isGlobalUser) {
            $userBranchId = $employee->branch_id ?? $user->branch_id;
            $activeSessionsQuery->where(function ($q) use ($userBranchId) {
                $q->where('branch_id', $userBranchId)
                  ->orWhereNull('branch_id');
            });
        }

        $activeSessions = $activeSessionsQuery->get();

        // Attach user's status for each active session
        $now = Carbon::now();
        $sessionsData = $activeSessions->map(function ($session) use ($employee, $now) {
            $log = PresenceLog::where('presence_session_id', $session->id)
                ->where('employee_id', $employee->id)
                ->where('status', '!=', 'cancelled')
                ->first();

            $endTime = Carbon::parse($session->date . ' ' . $session->end_time);
            $isClosed = $session->status === 'closed' || ($session->is_auto_close && $now->greaterThan($endTime));

            return [
                'id' => $session->id,
                'name' => $session->name,
                'start_time' => $session->start_time,
                'end_time' => $session->end_time,
                'is_auto_close' => (bool) $session->is_auto_close,
                'status' => $isClosed ? 'closed' : $session->status,
                'has_attended' => $log ? true : false,
                'log_status' => $log ? $log->status : null,
            ];
        });

        return Inertia::render('MyPresence/Index', [
            'logs' => $logs,
            'active_sessions' => $sessionsData,
            'active_tab' => $request->query('tab', 'active-sessions'),
            'filters' => $request->only(['start_date', 'end_date']),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', MyPresence::class);

        $request->validate([
            'presence_session_id' => 'required|exists:presence_sessions,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();
        $employee = $user->employee;
        if (!$employee) {
            return redirect()->back()->with('error', 'Akun login Anda belum terhubung dengan data Karyawan.');
        }

        $session = PresenceSession::withoutGlobalScope('branch')->findOrFail($request->presence_session_id);
        
        $isGlobalUser = $user->isGlobal() || (is_null($user->branch_id) && is_null($employee->branch_id));
        if (!$isGlobalUser && !is_null($session->branch_id)) {
            $userBranchId = $employee->branch_id ?? $user->branch_id;
            if ($session->branch_id != $userBranchId) {
                return redirect()->back()->with('error', 'Anda tidak memiliki akses presensi pada cabang sesi ini.');
            }
        }

        if ($session->status === 'closed') {
            return redirect()->back()->with('error', 'Sesi presensi sudah ditutup.');
        }

        if ($session->date !== Carbon::today()->toDateString()) {
            return redirect()->back()->with('error', 'Sesi presensi bukan untuk hari ini.');
        }

        $now = Carbon::now();
        $startTime = Carbon::parse($session->date . ' ' . $session->start_time);
        $endTime = Carbon::parse($session->date . ' ' . $session->end_time);

        if ($now->lessThan($startTime)) {
            return redirect()->back()->with('error', 'Sesi presensi belum dimulai.');
        }

        if ($session->is_auto_close && $now->greaterThan($endTime)) {
            return redirect()->back()->with('error', 'Waktu sesi presensi sudah habis (Tutup Otomatis).');
        }

        // Check if user already attended
        $exists = PresenceLog::where('presence_session_id', $session->id)
            ->where('employee_id', $employee->id)
            ->where('status', '!=', 'cancelled')
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', 'Anda sudah melakukan presensi di sesi ini.');
        }

        // Determine status
        $status = 'on_time';
        if ($now->greaterThan($endTime)) {
            $status = 'late';
        }

        PresenceLog::create([
            'presence_session_id' => $session->id,
            'employee_id' => $employee->id,
            'attended_at' => $now,
            'status' => $status,
            'notes' => $request->notes,
            'ip_address' => $request->ip(),
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
        ]);

        return redirect()->back()->with('success', 'Presensi berhasil dicatat.');
    }
}


