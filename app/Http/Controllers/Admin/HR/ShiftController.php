<?php

namespace App\Http\Controllers\Admin\HR;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Shift;
use Inertia\Inertia;
use Illuminate\Support\Facades\Gate;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-shifts');
        $shifts = Shift::orderBy('start_time')->get();
        return Inertia::render('HR/Shifts/Index', ['shifts' => $shifts]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-shifts');
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
        ]);

        Shift::create($validated);
        return back()->with('success', 'Shift berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        Gate::authorize('edit-shifts');
        $shift = Shift::findOrFail($id);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_time' => 'required',
            'end_time' => 'required',
            'is_active' => 'boolean',
        ]);

        $shift->update($validated);
        return back()->with('success', 'Shift berhasil diperbarui.');
    }

    public function destroy($id)
    {
        Gate::authorize('delete-shifts');
        Shift::findOrFail($id)->delete();
        return back()->with('success', 'Shift berhasil dihapus.');
    }
}
