<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\EfakturRange;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class EfakturRangeController extends Controller
{
    public function index()
    {
        $ranges = EfakturRange::with('creator:user_id,first_name,last_name')
            ->orderBy('is_active', 'desc')
            ->orderBy('issue_date', 'desc')
            ->get();

        return Inertia::render('EfakturRanges/Index', [
            'ranges' => $ranges
        ]);
    }

    public function create()
    {
        return Inertia::render('EfakturRanges/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'prefix' => 'required|string|max:10',
            'start_number' => 'required|string|max:50',
            'end_number' => 'required|string|max:50',
            'issue_date' => 'required|date',
            'is_active' => 'boolean',
        ]);

        $validated['current_number'] = $validated['start_number'];
        $validated['created_by'] = Auth::id();

        // If setting as active, deactivate others
        if ($validated['is_active'] ?? true) {
            EfakturRange::where('is_active', true)->update(['is_active' => false]);
            $validated['is_active'] = true;
        } else {
            $validated['is_active'] = false;
        }

        EfakturRange::create($validated);

        return redirect()->route('admin.efaktur-ranges.index')
            ->with('success', 'e-Faktur NSFP range added successfully.');
    }

    public function edit(string $id)
    {
        $range = EfakturRange::findOrFail($id);
        return Inertia::render('EfakturRanges/Edit', [
            'range' => $range
        ]);
    }

    public function update(Request $request, string $id)
    {
        $range = EfakturRange::findOrFail($id);

        $validated = $request->validate([
            'prefix' => 'required|string|max:10',
            'start_number' => 'required|string|max:50',
            'end_number' => 'required|string|max:50',
            'current_number' => 'required|string|max:50',
            'issue_date' => 'required|date',
            'is_active' => 'boolean',
        ]);

        $validated['updated_by'] = Auth::id();

        if ($validated['is_active']) {
            EfakturRange::where('efaktur_range_id', '!=', $id)->update(['is_active' => false]);
        }

        $range->update($validated);

        return redirect()->route('admin.efaktur-ranges.index')
            ->with('success', 'e-Faktur NSFP range updated successfully.');
    }

    public function destroy(string $id)
    {
        $range = EfakturRange::findOrFail($id);
        $range->delete();

        return redirect()->route('admin.efaktur-ranges.index')
            ->with('success', 'e-Faktur NSFP range deleted successfully.');
    }
}
