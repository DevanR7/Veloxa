<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Models\PresenceSession;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PresenceSessionController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', PresenceSession::class);

        $query = PresenceSession::with('branch');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $user = Auth::user();
        if ($user->isGlobal() && $request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sessions = $query->orderBy('date', 'desc')->orderBy('start_time', 'desc')->paginate(request('per_page', 10))->withQueryString();
        $branches = $user->isGlobal() ? \App\Models\Branch::orderBy('name')->get() : [];

        // Count queries for status tabs
        $countQuery = PresenceSession::query();
        if ($user->isGlobal() && $request->filled('branch_id')) {
            $countQuery->where('branch_id', $request->branch_id);
        }
        if ($request->filled('search')) {
            $countQuery->where('name', 'like', '%' . $request->search . '%');
        }
        $counts = [
            'all' => (clone $countQuery)->count(),
            'open' => (clone $countQuery)->where('status', 'open')->count(),
            'closed' => (clone $countQuery)->where('status', 'closed')->count(),
        ];

        return Inertia::render('PresenceSessions/Index', [
            'sessions' => $sessions,
            'counts' => $counts,
            'filters' => $request->only('search', 'branch_id', 'status'),
            'branches' => $branches,
        ]);
    }

    public function create()
    {
        Gate::authorize('create', PresenceSession::class);
        $user = Auth::user();
        $branches = $user->isGlobal() ? \App\Models\Branch::orderBy('name')->get() : [];

        return Inertia::render('PresenceSessions/Create', [
            'branches' => $branches
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', PresenceSession::class);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_auto_close' => 'boolean',
            'status' => 'required|in:open,closed',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        // For non-global users, branch_id is automatically handled by Tenantable, but we can set it explicitly to be safe during validation checks
        $user = Auth::user();
        if (!$user->isGlobal()) {
            $data['branch_id'] = $user->branch_id;
        }

        // Check for overlaps (scoped to the same branch)
        $overlap = PresenceSession::where('date', $data['date'])
            ->where('branch_id', $data['branch_id'] ?? null)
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
            return redirect()->back()->withErrors(['start_time' => 'Rentang waktu bertabrakan dengan sesi lain di hari yang sama pada cabang ini.'])->withInput();
        }

        PresenceSession::create($data);

        return redirect()->route('admin.presence-sessions.index')
            ->with('success', 'Sesi presensi berhasil dibuat.');
    }

    public function edit(PresenceSession $presence_session)
    {
        Gate::authorize('update', $presence_session);
        $user = Auth::user();
        $branches = $user->isGlobal() ? \App\Models\Branch::orderBy('name')->get() : [];

        return Inertia::render('PresenceSessions/Edit', [
            'session' => $presence_session,
            'branches' => $branches
        ]);
    }

    public function update(Request $request, PresenceSession $presence_session)
    {
        Gate::authorize('update', $presence_session);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_auto_close' => 'boolean',
            'status' => 'required|in:open,closed',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        $user = Auth::user();
        if (!$user->isGlobal()) {
            $data['branch_id'] = $user->branch_id;
        }

        // Check for overlaps (scoped to the same branch, excluding this session)
        $overlap = PresenceSession::where('date', $data['date'])
            ->where('id', '!=', $presence_session->id)
            ->where('branch_id', $data['branch_id'] ?? null)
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
            return redirect()->back()->withErrors(['start_time' => 'Rentang waktu bertabrakan dengan sesi lain di hari yang sama pada cabang ini.'])->withInput();
        }

        $presence_session->update($data);

        return redirect()->route('admin.presence-sessions.index')
            ->with('success', 'Sesi presensi berhasil diperbarui.');
    }

    public function destroy(PresenceSession $presence_session)
    {
        Gate::authorize('delete', $presence_session);
        $presence_session->delete();
        return redirect()->route('admin.presence-sessions.index')
            ->with('success', 'Sesi presensi berhasil dihapus.');
    }
}


