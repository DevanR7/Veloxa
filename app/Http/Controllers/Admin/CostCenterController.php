<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CostCenter;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class CostCenterController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-expenses', only: ['index']), // Menyelaraskan izin dengan modul keuangan
            new Middleware('can:create-expenses', only: ['create', 'store']),
            new Middleware('can:edit-expenses', only: ['edit', 'update']),
            new Middleware('can:delete-expenses', only: ['destroy']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = CostCenter::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $costCenters = $query->orderBy('code', 'asc')->paginate(10)->appends($request->query());

        return Inertia::render('CostCenters/Index', [
            'costCenters' => $costCenters,
            'filters' => $request->only('search')
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('CostCenters/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:cost_centers,code',
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ], [
            'code.unique' => 'Kode Cost Center sudah terdaftar di sistem.',
        ]);

        CostCenter::create($validated);

        return redirect()->route('admin.cost-centers.index')->with('success', 'Pusat Biaya (Cost Center) baru berhasil ditambahkan.');
    }

    public function edit(CostCenter $costCenter): Response
    {
        return Inertia::render('CostCenters/Edit', [
            'costCenter' => $costCenter
        ]);
    }

    public function update(Request $request, CostCenter $costCenter): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:cost_centers,code,' . $costCenter->id,
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'required|boolean',
        ], [
            'code.unique' => 'Kode Cost Center sudah digunakan oleh departemen lain.',
        ]);

        $costCenter->update($validated);

        return redirect()->route('admin.cost-centers.index')->with('success', 'Data Pusat Biaya berhasil diperbarui.');
    }

    public function destroy(CostCenter $costCenter): RedirectResponse
    {
        // Proteksi ERP: Cek apakah Cost Center sudah pernah digunakan di transaksi pengeluaran kas
        if ($costCenter->expenses()->exists()) {
            return back()->with('error', 'Gagal Hapus: Pusat Biaya ini tidak bisa dihapus karena sudah memiliki riwayat transaksi pengeluaran biaya.');
        }

        $costCenter->delete();

        return redirect()->route('admin.cost-centers.index')->with('success', 'Pusat Biaya berhasil dihapus dari sistem.');
    }
}