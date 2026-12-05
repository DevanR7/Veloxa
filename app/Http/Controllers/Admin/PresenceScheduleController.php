<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Models\PresenceSchedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class PresenceScheduleController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', PresenceSchedule::class);

        $query = PresenceSchedule::with('branch');

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->status === 'archived') {
            $query->where('is_active', false);
        } else {
            $query->where('is_active', true);
        }

        $user = Auth::user();
        if ($user->isGlobal() && $request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $schedules = $query->orderBy('day_of_week')
            ->orderBy('start_time')
            ->paginate(request('per_page', 10))
            ->withQueryString();

        $branches = $user->isGlobal() ? \App\Models\Branch::orderBy('name')->get() : [];

        // Count queries for status tabs
        $countQuery = PresenceSchedule::query();
        if ($user->isGlobal() && $request->filled('branch_id')) {
            $countQuery->where('branch_id', $request->branch_id);
        }
        if ($request->filled('search')) {
            $countQuery->where('name', 'like', '%' . $request->search . '%');
        }
        $counts = [
            'active' => (clone $countQuery)->where('is_active', true)->count(),
            'archived' => (clone $countQuery)->where('is_active', false)->count(),
        ];

        return Inertia::render('PresenceSchedules/Index', [
            'schedules' => $schedules,
            'counts'    => $counts,
            'filters'   => $request->only('search', 'status', 'branch_id'),
            'branches'  => $branches,
        ]);
    }

    public function create()
    {
        Gate::authorize('create', PresenceSchedule::class);
        $user = Auth::user();
        $branches = $user->isGlobal() ? \App\Models\Branch::orderBy('name')->get() : [];

        return Inertia::render('PresenceSchedules/Create', [
            'branches' => $branches
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', PresenceSchedule::class);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'day_of_week' => 'required|integer|min:1|max:7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_auto_close' => 'boolean',
            'is_active' => 'boolean',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        PresenceSchedule::create($validator->validated());

        return redirect()->route('admin.presence-schedules.index')
            ->with('success', 'Jadwal presensi berhasil dibuat.');
    }

    public function edit(PresenceSchedule $presence_schedule)
    {
        Gate::authorize('update', $presence_schedule);
        $user = Auth::user();
        $branches = $user->isGlobal() ? \App\Models\Branch::orderBy('name')->get() : [];

        return Inertia::render('PresenceSchedules/Edit', [
            'schedule' => $presence_schedule,
            'branches' => $branches
        ]);
    }

    public function update(Request $request, PresenceSchedule $presence_schedule)
    {
        Gate::authorize('update', $presence_schedule);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'day_of_week' => 'required|integer|min:1|max:7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_auto_close' => 'boolean',
            'is_active' => 'boolean',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $presence_schedule->update($validator->validated());

        return redirect()->route('admin.presence-schedules.index')
            ->with('success', 'Jadwal presensi berhasil diperbarui.');
    }

    public function destroy(PresenceSchedule $presence_schedule)
    {
        Gate::authorize('delete', $presence_schedule);
        
        $presence_schedule->delete();
        
        return redirect()->route('admin.presence-schedules.index')
            ->with('success', 'Jadwal presensi berhasil dihapus (arsip).');
    }
}


