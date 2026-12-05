<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-branches', only: ['index']),
            new Middleware('can:create-branches', only: ['create', 'store']),
            new Middleware('can:edit-branches', only: ['edit', 'update']),
            new Middleware('can:delete-branches', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = Branch::with('inventorySource');

        $isTrashMode = $request->get('status') === 'trash';

        if ($isTrashMode) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Urutkan HQ di atas, lalu abjad
        $branches = $query->orderByDesc('is_hq')->orderBy('name')->paginate(request('per_page', 15))->withQueryString();

        return Inertia::render('Branches/Index', [
            'branches' => $branches,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        // Format untuk dropdown PrimeVue
        $parentBranches = Branch::where('is_hq', true)
            ->orWhereNull('inventory_source_branch_id')
            ->get(['id as value', 'name as label']);

        return Inertia::render('Branches/Create', [
            'parentBranches' => $parentBranches
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'code' => 'required|string|max:10|unique:branches,code',
            'is_hq' => 'nullable|boolean',
            'inventory_source_branch_id' => 'nullable|exists:branches,id',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'province_name' => 'nullable|string|max:100',
            'city_name' => 'nullable|string|max:100',
            'district_name' => 'nullable|string|max:100',
            'subdistrict_id' => 'nullable|integer',
            'postal_code' => 'nullable|string|max:10',
            'contact_person' => 'nullable|string|max:100',
        ]);

        $validated['is_hq'] = $request->boolean('is_hq');

        DB::beginTransaction();
        try {
            if ($validated['is_hq']) {
                Branch::where('is_hq', true)->update(['is_hq' => false]);
                $validated['inventory_source_branch_id'] = null;
            }

            Branch::create($validated);

            DB::commit();
            return redirect()->route('admin.branches.index')->with('success', 'Cabang baru berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menambahkan cabang: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(Branch $branch): Response
    {
        $parentBranches = Branch::where('id', '!=', $branch->id)
            ->get(['id as value', 'name as label']);

        return Inertia::render('Branches/Edit', [
            'branch' => $branch,
            'parentBranches' => $parentBranches
        ]);
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'code' => ['required', 'string', 'max:10', Rule::unique('branches')->ignore($branch->id)],
            'is_hq' => 'nullable|boolean',
            'inventory_source_branch_id' => [
                'nullable',
                'exists:branches,id',
                Rule::notIn([$branch->id])
            ],
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'province_name' => 'nullable|string|max:100',
            'city_name' => 'nullable|string|max:100',
            'district_name' => 'nullable|string|max:100',
            'subdistrict_id' => 'nullable|integer',
            'postal_code' => 'nullable|string|max:10',
            'contact_person' => 'nullable|string|max:100',
        ]);

        $validated['is_hq'] = $request->boolean('is_hq');

        DB::beginTransaction();
        try {
            if ($validated['is_hq']) {
                Branch::where('id', '!=', $branch->id)->where('is_hq', true)->update(['is_hq' => false]);
                $validated['inventory_source_branch_id'] = null;
            }

            $branch->update($validated);

            DB::commit();
            return redirect()->route('admin.branches.index')->with('success', 'Data cabang berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate cabang: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        if ($branch->is_hq) {
            return back()->with('error', 'Gagal: Cabang Pusat (HQ) tidak boleh dihapus. Set cabang lain sebagai HQ terlebih dahulu.');
        }

        if (Branch::where('inventory_source_branch_id', $branch->id)->exists()) {
            return back()->with('error', 'Gagal: Cabang ini sedang digunakan sebagai sumber stok oleh cabang lain.');
        }

        if ($branch->users()->exists()) {
            return back()->with('error', 'Gagal: Masih ada User yang terdaftar di cabang ini. Pindahkan mereka terlebih dahulu.');
        }

        $branch->delete();

        return redirect()->route('admin.branches.index')->with('success', 'Cabang dipindahkan ke arsip (sampah).');
    }

    public function restore($id): RedirectResponse
    {
        $branch = Branch::onlyTrashed()->findOrFail($id);
        $branch->restore();

        return redirect()->route('admin.branches.index', ['status' => 'trash'])->with('success', 'Cabang berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $branch = Branch::onlyTrashed()->findOrFail($id);

        try {
            $branch->forceDelete();
            return redirect()->route('admin.branches.index', ['status' => 'trash'])->with('success', 'Cabang dihapus permanen.');
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->with('error', 'Gagal: Cabang ini terikat dengan riwayat transaksi atau dokumen masa lalu. Data tidak dapat dihapus permanen demi keutuhan jejak audit.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus cabang permanen: ' . $e->getMessage());
        }
    }
}
