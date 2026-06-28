<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Models\PresenceSession;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PresenceSessionController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-presence-sessions');

        $query = PresenceSession::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $sessions = $query->orderBy('date', 'desc')->orderBy('start_time', 'desc')->paginate(10)->withQueryString();

        return Inertia::render('PresenceSessions/Index', [
            'sessions' => $sessions,
            'filters' => $request->only('search')
        ]);
    }

    public function create()
    {
        Gate::authorize('manage-presence-sessions');
        return Inertia::render('PresenceSessions/Create');
    }

    public function store(Request $request)
    {
        Gate::authorize('manage-presence-sessions');

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_auto_close' => 'boolean',
            'status' => 'required|in:open,closed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        // Check for overlaps
        $overlap = PresenceSession::where('date', $data['date'])
            ->where(function($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                  ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                  ->orWhere(function($sub) use ($data) {
                      $sub->where('start_time', '<=', $data['start_time'])
                          ->where('end_time', '>=', $data['end_time']);
                  });
            })
            ->exists();

        if ($overlap) {
            return redirect()->back()->withErrors(['start_time' => 'Rentang waktu bertabrakan dengan sesi lain di hari yang sama.'])->withInput();
        }

        PresenceSession::create($data);

        return redirect()->route('admin.presence-sessions.index')
            ->with('success', 'Sesi presensi berhasil dibuat.');
    }

    public function edit(PresenceSession $presence_session)
    {
        Gate::authorize('manage-presence-sessions');
        return Inertia::render('PresenceSessions/Edit', [
            'session' => $presence_session
        ]);
    }

    public function update(Request $request, PresenceSession $presence_session)
    {
        Gate::authorize('manage-presence-sessions');

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_auto_close' => 'boolean',
            'status' => 'required|in:open,closed',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        // Check for overlaps
        $overlap = PresenceSession::where('date', $data['date'])
            ->where('id', '!=', $presence_session->id)
            ->where(function($q) use ($data) {
                $q->whereBetween('start_time', [$data['start_time'], $data['end_time']])
                  ->orWhereBetween('end_time', [$data['start_time'], $data['end_time']])
                  ->orWhere(function($sub) use ($data) {
                      $sub->where('start_time', '<=', $data['start_time'])
                          ->where('end_time', '>=', $data['end_time']);
                  });
            })
            ->exists();

        if ($overlap) {
            return redirect()->back()->withErrors(['start_time' => 'Rentang waktu bertabrakan dengan sesi lain di hari yang sama.'])->withInput();
        }

        $presence_session->update($data);

        return redirect()->route('admin.presence-sessions.index')
            ->with('success', 'Sesi presensi berhasil diperbarui.');
    }

    public function destroy(PresenceSession $presence_session)
    {
        Gate::authorize('manage-presence-sessions');
        $presence_session->delete();
        return redirect()->route('admin.presence-sessions.index')
            ->with('success', 'Sesi presensi berhasil dihapus.');
    }
}


