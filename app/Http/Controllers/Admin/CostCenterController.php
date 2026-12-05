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
            new Middleware('can:view-cost-centers', only: ['index']),
            new Middleware('can:create-cost-centers', only: ['create', 'store']),
            new Middleware('can:edit-cost-centers', only: ['edit', 'update']),
            new Middleware('can:delete-cost-centers', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $status = $request->query('status', 'active');
        $query = CostCenter::query();

        if ($status === 'trash') {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $costCenters = $query->orderBy('code', 'asc')
            ->paginate($request->query('per_page', 10))
            ->withQueryString()
            ->through(function ($cc) {
                $activityCount = $cc->getActivityHistoryCount();
                return [
                    'id' => $cc->id,
                    'code' => $cc->code,
                    'name' => $cc->name,
                    'description' => $cc->description,
                    'is_active' => (bool) $cc->is_active,
                    'deleted_at' => $cc->deleted_at?->format('d/m/Y H:i'),
                    'activity_count' => $activityCount,
                    'can_force_delete' => $activityCount === 0,
                    'created_at' => $cc->created_at?->format('d/m/Y H:i'),
                ];
            });

        return Inertia::render('CostCenters/Index', [
            'costCenters' => $costCenters,
            'filters' => [
                'search' => $request->query('search', ''),
                'status' => $status,
            ]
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
        $code = $costCenter->code;
        $name = $costCenter->name;
        $costCenter->delete();

        return redirect()->route('admin.cost-centers.index')->with('success', "Pusat Biaya [{$code}] {$name} berhasil dipindahkan ke Arsip.");
    }

    public function restore(int $id): RedirectResponse
    {
        $costCenter = CostCenter::onlyTrashed()->findOrFail($id);
        $code = $costCenter->code;
        $name = $costCenter->name;
        $costCenter->restore();

        return redirect()->route('admin.cost-centers.index', ['status' => 'trash'])->with('success', "Pusat Biaya [{$code}] {$name} berhasil dipulihkan.");
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $costCenter = CostCenter::withTrashed()->findOrFail($id);

        // Aturan: Wajib diarsipkan terlebih dahulu
        if (!$costCenter->trashed()) {
            return back()->with('error', 'Gagal Hapus Permanen: Pusat Biaya harus diarsipkan terlebih dahulu sebelum dapat dihapus permanen.');
        }

        // Proteksi ERP: Cek riwayat transaksi pengeluaran kas dan alokasi anggaran
        if (!$costCenter->canBeForceDeleted()) {
            $count = $costCenter->getActivityHistoryCount();
            return back()->with('error', "Gagal Hapus Permanen: Pusat Biaya [{$costCenter->code}] {$costCenter->name} memiliki riwayat transaksi operasional ({$count} data). Demi integritas buku besar dan audit ERP, entitas ini hanya boleh diarsipkan.");
        }

        $code = $costCenter->code;
        $name = $costCenter->name;
        $costCenter->forceDelete();

        return redirect()->route('admin.cost-centers.index', ['status' => 'trash'])->with('success', "Pusat Biaya [{$code}] {$name} berhasil dihapus permanen dari sistem.");
    }
}