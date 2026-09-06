<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class UnitController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-units', only: ['index']),
            new Middleware('can:create-units', only: ['create', 'store']),
            new Middleware('can:edit-units', only: ['edit', 'update']),
            new Middleware('can:delete-units', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = Unit::query();
        $isTrashMode = $request->get('status') === 'trash';

        if ($isTrashMode) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $units = $query->latest('unit_id')->paginate(request('per_page', 10))->withQueryString();

        return Inertia::render('Units/Index', [
            'units' => $units,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Units/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50|unique:units,name',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        Unit::create($validated);

        return redirect()->route('admin.units.index')->with('success', 'Satuan baru berhasil ditambahkan.');
    }

    public function edit(Unit $unit): Response
    {
        return Inertia::render('Units/Edit', [
            'unit' => $unit
        ]);
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('units')->ignore($unit->unit_id, 'unit_id')],
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');

        $unit->update($validated);

        return redirect()->route('admin.units.index')->with('success', 'Satuan berhasil diperbarui.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        if ($unit->products()->withTrashed()->count() > 0) {
             return back()->with('error', 'Gagal: Satuan ini digunakan oleh Produk (Aktif/Arsip). Non-aktifkan saja jika tidak ingin digunakan.');
        }

        $unit->delete();
        return redirect()->route('admin.units.index')->with('success', 'Satuan dipindahkan ke arsip.');
    }

    public function restore($id): RedirectResponse
    {
        $unit = Unit::onlyTrashed()->findOrFail($id);
        $unit->restore();

        return redirect()->route('admin.units.index', ['status' => 'trash'])
            ->with('success', 'Satuan berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $unit = Unit::onlyTrashed()->findOrFail($id);
        
        if ($unit->products()->withTrashed()->exists()) {
            return back()->with('error', 'Gagal: Satuan ini terikat dengan data produk historis. Tidak bisa dihapus permanen.');
        }

        $unit->forceDelete();

        return redirect()->route('admin.units.index', ['status' => 'trash'])
            ->with('success', 'Satuan dihapus permanen.');
    }
}
