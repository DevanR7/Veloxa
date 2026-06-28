<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use App\Models\PresenceSchedule;
use Illuminate\Support\Facades\Validator;

class PresenceScheduleController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-presence-schedules');

        $query = PresenceSchedule::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->status === 'archived') {
            $query->where('is_active', false);
        } else {
            $query->where('is_active', true);
        }

        $schedules = $query->orderBy('day_of_week')->orderBy('start_time')->paginate(10)->withQueryString();

        return Inertia::render('PresenceSchedules/Index', [
            'schedules' => $schedules,
            'filters'   => $request->only('search', 'status')
        ]);
    }

    public function create()
    {
        Gate::authorize('create-presence-schedules');
        return Inertia::render('PresenceSchedules/Create');
    }

    public function store(Request $request)
    {
        Gate::authorize('create-presence-schedules');

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'day_of_week' => 'required|integer|min:1|max:7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_auto_close' => 'boolean',
            'is_active' => 'boolean',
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
        Gate::authorize('edit-presence-schedules');
        return Inertia::render('PresenceSchedules/Edit', [
            'schedule' => $presence_schedule
        ]);
    }

    public function update(Request $request, PresenceSchedule $presence_schedule)
    {
        Gate::authorize('edit-presence-schedules');

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'day_of_week' => 'required|integer|min:1|max:7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'is_auto_close' => 'boolean',
            'is_active' => 'boolean',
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
        Gate::authorize('delete-presence-schedules');
        
        $presence_schedule->delete();
        
        return redirect()->route('admin.presence-schedules.index')
            ->with('success', 'Jadwal presensi berhasil dihapus (arsip).');
    }
}


