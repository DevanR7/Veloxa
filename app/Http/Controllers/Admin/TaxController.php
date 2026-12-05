<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tax;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class TaxController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-taxes', only: ['index']),
            new Middleware('can:create-taxes', only: ['create', 'store']),
            new Middleware('can:edit-taxes', only: ['edit', 'update']),
            new Middleware('can:delete-taxes', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $status = $request->query('status', 'active');
        $query = Tax::query();

        // Filter Sampah
        if ($status === 'trash') {
            $query->onlyTrashed();
        }

        // Pencarian
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $taxes = $query->orderBy('name', 'asc')
            ->paginate($request->query('per_page', 10))
            ->withQueryString()
            ->through(function ($tax) {
                $activityCount = $tax->getActivityHistoryCount();
                return [
                    'id' => $tax->id,
                    'name' => $tax->name,
                    'rate' => (float) $tax->rate,
                    'tax_type' => $tax->tax_type,
                    'is_withholding' => (bool) $tax->is_withholding,
                    'is_active' => (bool) $tax->is_active,
                    'deleted_at' => $tax->deleted_at?->format('d/m/Y H:i'),
                    'activity_count' => $activityCount,
                    'can_force_delete' => $activityCount === 0,
                    'created_at' => $tax->created_at?->format('d/m/Y H:i'),
                ];
            });

        return Inertia::render('Taxes/Index', [
            'taxes' => $taxes,
            'filters' => [
                'search' => $request->query('search', ''),
                'status' => $status,
            ]
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Taxes/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'rate' => 'required|numeric|min:0|max:100',
            'tax_type' => 'required|string|in:ppn,pph_21,pph_23,pph_4_2',
            'is_withholding' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['is_withholding'] = $request->has('is_withholding');
        
        Tax::create($validated);

        return redirect()->route('admin.taxes.index')->with('success', 'Tarif pajak baru berhasil dibuat.');
    }

    public function edit(Tax $tax): Response
    {
        return Inertia::render('Taxes/Edit', [
            'tax' => $tax
        ]);
    }

    public function update(Request $request, Tax $tax): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('taxes')->ignore($tax->id)],
            'rate' => 'required|numeric|min:0|max:100',
            'tax_type' => 'required|string|in:ppn,pph_21,pph_23,pph_4_2',
            'is_withholding' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['is_withholding'] = $request->has('is_withholding');
        
        $tax->update($validated);

        return redirect()->route('admin.taxes.index')->with('success', 'Tarif pajak berhasil diupdate.');
    }

    public function destroy(Tax $tax): RedirectResponse
    {
        $name = $tax->name;
        $tax->delete();
        return redirect()->route('admin.taxes.index')->with('success', "Tarif pajak [{$name}] berhasil dipindahkan ke Arsip.");
    }

    public function restore($id): RedirectResponse
    {
        $tax = Tax::onlyTrashed()->findOrFail($id);
        $name = $tax->name;
        $tax->restore();

        return redirect()->route('admin.taxes.index', ['status' => 'trash'])
            ->with('success', "Tarif pajak [{$name}] berhasil dipulihkan.");
    }

    public function forceDelete($id): RedirectResponse
    {
        $tax = Tax::withTrashed()->findOrFail($id);

        if (!$tax->trashed()) {
            return back()->with('error', 'Gagal Hapus Permanen: Tarif pajak harus diarsipkan terlebih dahulu sebelum dapat dihapus permanen.');
        }
        
        if (!$tax->canBeForceDeleted()) {
            $count = $tax->getActivityHistoryCount();
            return back()->with('error', "Gagal Hapus Permanen: Tarif pajak [{$tax->name}] masih terikat dengan data transaksi Invoice atau Purchase Order historis ({$count} dokumen). Demi kepatuhan audit perpajakan, tarif ini hanya boleh diarsipkan.");
        }

        $name = $tax->name;
        $tax->forceDelete();

        return redirect()->route('admin.taxes.index', ['status' => 'trash'])
            ->with('success', "Tarif pajak [{$name}] berhasil dihapus permanen dari sistem.");
    }
}
