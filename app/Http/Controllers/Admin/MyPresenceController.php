<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Models\PresenceSession;
use App\Models\PresenceLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class MyPresenceController extends Controller
{
    public function index()
    {
        Gate::authorize('view-my-presences');

        $user = Auth::user();

        // Get logs for the current user
        $logs = PresenceLog::with('session')->where('user_id', $user->user_id)
            ->orderBy('attended_at', 'desc')
            ->paginate(10);

        // Get active sessions for today
        $today = Carbon::today()->toDateString();
        $activeSessions = PresenceSession::where('date', $today)
            ->where('status', 'open')
            ->get();

        // Attach user's status for each active session
        $sessionsData = $activeSessions->map(function ($session) use ($user) {
            $log = PresenceLog::where('presence_session_id', $session->id)
                ->where('user_id', $user->user_id)
                ->where('status', '!=', 'cancelled')
                ->first();

            return [
                'id' => $session->id,
                'name' => $session->name,
                'start_time' => $session->start_time,
                'end_time' => $session->end_time,
                'has_attended' => $log ? true : false,
                'log_status' => $log ? $log->status : null,
            ];
        });

        return Inertia::render('MyPresence/Index', [
            'logs' => $logs,
            'active_sessions' => $sessionsData
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-my-presences');

        $request->validate([
            'presence_session_id' => 'required|exists:presence_sessions,id',
        ]);

        $session = PresenceSession::findOrFail($request->presence_session_id);
        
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
        $user = Auth::user();
        $exists = PresenceLog::where('presence_session_id', $session->id)
            ->where('user_id', $user->user_id)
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
            'user_id' => $user->user_id,
            'attended_at' => $now,
            'status' => $status,
        ]);

        return redirect()->back()->with('success', 'Presensi berhasil dicatat.');
    }
}


