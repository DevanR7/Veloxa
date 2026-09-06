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
        $query = Tax::query();

        // Filter Sampah
        if ($request->get('status') === 'trash') {
            $query->onlyTrashed();
        }

        // Pencarian
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $taxes = $query->latest()->paginate(request('per_page', 10))->withQueryString();

        return Inertia::render('Taxes/Index', [
            'taxes' => $taxes,
            'filters' => $request->only(['search', 'status'])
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
        $tax->delete();
        return redirect()->route('admin.taxes.index')->with('success', 'Tarif pajak dipindahkan ke sampah.');
    }

    public function restore($id): RedirectResponse
    {
        $tax = Tax::onlyTrashed()->findOrFail($id);
        $tax->restore();

        return redirect()->route('admin.taxes.index', ['status' => 'trash'])
            ->with('success', 'Tarif pajak berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $tax = Tax::onlyTrashed()->findOrFail($id);
        
        if ($tax->invoices()->count() > 0) {
            return back()->with('error', 'Gagal: Pajak ini masih terikat dengan data Invoice historis. Tidak bisa dihapus permanen.');
        }

        $tax->forceDelete();

        return redirect()->route('admin.taxes.index', ['status' => 'trash'])
            ->with('success', 'Tarif pajak dihapus permanen.');
    }
}
