<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\BillOfMaterial;
use App\Models\BillOfMaterialItem;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Branch;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class BillOfMaterialController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-boms');
        $query = BillOfMaterial::with(['product.unit', 'branch', 'items.product.unit', 'items.unit', 'createdBy', 'approvedBy']);
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('bom_number', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($pq) use ($search) {
                      $pq->where('product_name', 'like', "%{$search}%")
                         ->orWhere('product_code', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->filled('date_start') && $request->filled('date_end')) {
            $query->whereBetween('bom_date', [
                $request->date_start,
                $request->date_end
            ]);
        }
        
        $sortField = $request->input('sort_field', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        
        $allowedSorts = ['bom_date', 'created_at', 'bom_number', 'name', 'status'];
        if (in_array($sortField, $allowedSorts)) {
            $query->orderBy($sortField, $sortOrder);
        } else {
            $query->latest('bom_date')->latest('id');
        }

        $perPage = $request->input('per_page', 10);
        $boms = $query->paginate($perPage)->withQueryString();

        $counts = [
            'all' => BillOfMaterial::count(),
            'draft' => BillOfMaterial::where('status', 'draft')->count(),
            'waiting_approval' => BillOfMaterial::where('status', 'waiting_approval')->count(),
            'approved' => BillOfMaterial::where('status', 'approved')->count(),
            'active' => BillOfMaterial::where('status', 'active')->count(),
            'inactive' => BillOfMaterial::where('status', 'inactive')->count(),
            'rejected' => BillOfMaterial::where('status', 'rejected')->count(),
        ];
        
        return Inertia::render('BillOfMaterials/Index', [
            'boms' => $boms,
            'filters' => $request->only(['search', 'status', 'branch_id', 'product_id', 'date_start', 'date_end', 'sort_field', 'sort_order', 'per_page']),
            'counts' => $counts,
        ]);
    }

    public function create()
    {
        Gate::authorize('create-boms');
        $products = Product::where('is_active', true)->with('unit')->get(['product_id', 'product_code', 'product_name', 'unit_id']);
        $units = Unit::where('is_active', true)->get(['unit_id', 'name']);
        $branches = Branch::all(['id', 'name']);
        
        return Inertia::render('BillOfMaterials/Create', [
            'products' => $products,
            'units' => $units,
            'branches' => $branches,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-boms');
        $validated = $request->validate([
            'bom_date' => 'required|date',
            'branch_id' => 'nullable|exists:branches,id',
            'product_id' => 'required|exists:products,product_id',
            'name' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'required|in:draft,waiting_approval',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_id' => 'required|exists:units,unit_id',
        ]);

        DB::beginTransaction();
        try {
            $bom = BillOfMaterial::create([
                'bom_number' => BillOfMaterial::generateNumber($validated['bom_date'], $validated['branch_id'] ?? null),
                'bom_date' => $validated['bom_date'],
                'branch_id' => $validated['branch_id'] ?? null,
                'product_id' => $validated['product_id'],
                'name' => $validated['name'],
                'notes' => $validated['notes'] ?? null,
                'status' => $validated['status'],
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                BillOfMaterialItem::create([
                    'bill_of_material_id' => $bom->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_id' => $item['unit_id'],
                ]);
            }

            DB::commit();
            return redirect()->route('admin.bill-of-materials.index')->with('success', 'Bill of Material berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat BOM: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        Gate::authorize('edit-boms');
        $bom = BillOfMaterial::with(['items.product.unit', 'items.unit'])->findOrFail($id);
        $products = Product::where('is_active', true)->with('unit')->get(['product_id', 'product_code', 'product_name', 'unit_id']);
        $units = Unit::where('is_active', true)->get(['unit_id', 'name']);
        $branches = Branch::all(['id', 'name']);
        
        return Inertia::render('BillOfMaterials/Edit', [
            'bom' => $bom,
            'products' => $products,
            'units' => $units,
            'branches' => $branches,
        ]);
    }

    public function update(Request $request, $id)
    {
        Gate::authorize('edit-boms');
        $bom = BillOfMaterial::findOrFail($id);
        
        if (!in_array($bom->status, ['draft', 'rejected'])) {
            return back()->with('error', 'BOM tidak dapat diedit karena sedang diproses atau sudah aktif.');
        }
        
        $validated = $request->validate([
            'bom_date' => 'required|date',
            'branch_id' => 'nullable|exists:branches,id',
            'product_id' => 'required|exists:products,product_id',
            'name' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'required|in:draft,waiting_approval',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_id' => 'required|exists:units,unit_id',
        ]);

        DB::beginTransaction();
        try {
            $dateFormatted = \Carbon\Carbon::parse($validated['bom_date'])->format('Y-m-d');
            $existingDateFormatted = $bom->bom_date ? $bom->bom_date->format('Y-m-d') : null;
            $bomNumber = $bom->bom_number;
            
            // Regenerate number if date or branch changed
            if (!$bomNumber || $existingDateFormatted !== $dateFormatted || $bom->branch_id != ($validated['branch_id'] ?? null)) {
                $bomNumber = BillOfMaterial::generateNumber($validated['bom_date'], $validated['branch_id'] ?? null);
            }

            $bom->update([
                'bom_number' => $bomNumber,
                'bom_date' => $validated['bom_date'],
                'branch_id' => $validated['branch_id'] ?? null,
                'product_id' => $validated['product_id'],
                'name' => $validated['name'],
                'notes' => $validated['notes'] ?? null,
                'status' => $validated['status'],
            ]);

            // Delete old items
            $bom->items()->delete();

            foreach ($validated['items'] as $item) {
                BillOfMaterialItem::create([
                    'bill_of_material_id' => $bom->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_id' => $item['unit_id'],
                ]);
            }

            DB::commit();
            return redirect()->route('admin.bill-of-materials.index')->with('success', 'Bill of Material berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui BOM: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        Gate::authorize('delete-boms');
        $bom = BillOfMaterial::findOrFail($id);
        
        if ($bom->status !== 'inactive') {
            return back()->with('error', 'Hanya BOM yang berstatus Batal/Void yang dapat dihapus permanen.');
        }
        
        $bom->delete();
        
        return redirect()->route('admin.bill-of-materials.index')->with('success', 'Bill of Material berhasil dihapus.');
    }

    public function show($id)
    {
        Gate::authorize('view-boms');
        $bom = BillOfMaterial::with(['product.unit', 'branch', 'items.product.unit', 'items.unit', 'createdBy', 'approvedBy'])->findOrFail($id);
        
        return Inertia::render('BillOfMaterials/Show', [
            'bom' => $bom,
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $bom = BillOfMaterial::findOrFail($id);
        $action = $request->input('action');
        
        DB::beginTransaction();
        try {
            switch ($action) {
                case 'submit_approval':
                case 'waiting_approval':
                    if (!Gate::allows('submit-boms') && !Gate::allows('request-approval-boms') && !Gate::allows('edit-boms')) {
                        abort(403, 'Unauthorized');
                    }
                    if (!in_array($bom->status, ['draft', 'rejected'])) {
                        throw new \Exception('Hanya BOM berstatus Draft atau Ditolak yang dapat diajukan.');
                    }
                    $bom->update(['status' => 'waiting_approval', 'rejection_reason' => null]);
                    $message = 'BOM berhasil diajukan untuk persetujuan.';
                    break;
                    
                case 'withdraw_approval':
                case 'draft':
                    if (!Gate::allows('submit-boms') && !Gate::allows('withdraw-approval-boms') && !Gate::allows('edit-boms')) {
                        abort(403, 'Unauthorized');
                    }
                    if ($bom->status !== 'waiting_approval') {
                        throw new \Exception('Hanya BOM yang sedang menunggu persetujuan yang dapat ditarik.');
                    }
                    $bom->update(['status' => 'draft']);
                    $message = 'Pengajuan BOM berhasil ditarik.';
                    break;
                    
                case 'approve':
                case 'approved':
                    Gate::authorize('approve-boms');
                    if ($bom->status !== 'waiting_approval') {
                        throw new \Exception('BOM tidak dalam status menunggu persetujuan.');
                    }
                    $request->validate(['reason' => 'nullable|string|max:1000']);
                    $bom->update([
                        'status' => 'approved',
                        'approved_by' => auth()->id(),
                        'approved_at' => now()
                    ]);
                    $bom->approvals()->create([
                        'level' => 1,
                        'approver_id' => auth()->id(),
                        'status' => 'approved',
                        'notes' => $request->input('reason'),
                        'action_at' => now(),
                    ]);
                    $message = 'BOM berhasil disetujui.';
                    break;
                    
                case 'reject':
                case 'rejected':
                    Gate::authorize('reject-boms');
                    if ($bom->status !== 'waiting_approval') {
                        throw new \Exception('BOM tidak dalam status menunggu persetujuan.');
                    }
                    $request->validate(['reason' => 'required|string|max:1000']);
                    $bom->update(['status' => 'rejected', 'rejection_reason' => $request->input('reason')]);
                    $bom->approvals()->create([
                        'level' => 1,
                        'approver_id' => auth()->id(),
                        'status' => 'rejected',
                        'notes' => $request->input('reason'),
                        'action_at' => now(),
                    ]);
                    $message = 'Pengajuan BOM ditolak.';
                    break;
                    
                case 'post':
                case 'active':
                    if (!Gate::allows('post-boms') && !Gate::allows('approve-boms') && !Gate::allows('toggle-status-boms')) {
                        abort(403, 'Unauthorized');
                    }
                    if (!in_array($bom->status, ['approved', 'waiting_approval', 'inactive'])) {
                        throw new \Exception('Hanya BOM yang telah disetujui atau nonaktif yang dapat diaktifkan.');
                    }
                    $bom->update(['status' => 'active']);
                    $message = 'BOM berhasil diaktifkan.';
                    break;
                    
                case 'cancel':
                case 'cancelled':
                case 'void':
                    if (!Gate::allows('void-boms') && !Gate::allows('edit-boms') && !Gate::allows('toggle-status-boms')) {
                        abort(403, 'Unauthorized');
                    }
                    if (!in_array($bom->status, ['active', 'approved', 'draft', 'rejected'])) {
                        throw new \Exception('Hanya BOM aktif, disetujui, atau draf yang dapat dibatalkan (void).');
                    }
                    $request->validate(['reason' => 'required|string|max:1000']);
                    \App\Models\BillOfMaterial::cancelDocument($bom, 'bom_number', $request->input('reason') ?? 'Dibatalkan tanpa alasan');
                    $bom->update(['status' => 'inactive']);
                    $message = 'BOM berhasil dibatalkan (Void).';
                    break;
                    
                case 'toggle_status':
                case 'inactive':
                    if (!Gate::allows('toggle-status-boms') && !Gate::allows('edit-boms')) {
                        abort(403, 'Unauthorized');
                    }
                    if ($action === 'inactive') {
                        $bom->update(['status' => 'inactive']);
                    } else {
                        $bom->update(['status' => $bom->status === 'active' ? 'inactive' : 'active']);
                    }
                    $message = 'Status BOM berhasil diubah.';
                    break;
                    
                default:
                    throw new \Exception('Aksi tidak valid: ' . ($action ?? 'kosong'));
            }
            
            DB::commit();
            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }
}
