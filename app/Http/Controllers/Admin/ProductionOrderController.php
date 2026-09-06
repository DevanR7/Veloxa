<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Models\BillOfMaterial;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Unit;
use App\Models\Branch;
use App\Services\InventoryService;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ProductionOrderController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-production-orders');
        $query = ProductionOrder::with(['product.unit', 'branch', 'billOfMaterial', 'createdBy']);
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($pq) use ($search) {
                      $pq->where('product_name', 'like', "%{$search}%")
                         ->orWhere('product_code', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('tab') && $request->tab !== 'all') {
            $query->where('status', $request->tab);
        }
        
        $orders = $query->orderBy('created_at', 'desc')->paginate(request('per_page', 10))->withQueryString();

        $counts = [
            'all' => ProductionOrder::count(),
            'draft' => ProductionOrder::where('status', 'draft')->count(),
            'waiting_approval' => ProductionOrder::where('status', 'waiting_approval')->count(),
            'approved' => ProductionOrder::where('status', 'approved')->count(),
            'in_progress' => ProductionOrder::where('status', 'in_progress')->count(),
            'completed' => ProductionOrder::where('status', 'completed')->count(),
            'rejected' => ProductionOrder::where('status', 'rejected')->count(),
            'cancelled' => ProductionOrder::whereIn('status', ['cancelled', 'void'])->count(),
        ];
        
        return Inertia::render('ProductionOrders/Index', [
            'orders' => $orders,
            'counts' => $counts,
            'filters' => $request->only(['search', 'tab']),
        ]);
    }

    public function create(Request $request)
    {
        Gate::authorize('create-production-orders');
        $boms = BillOfMaterial::with(['items.product.unit', 'items.unit', 'product.unit'])->where('status', 'active')->get();
        $products = Product::where('is_active', true)->with('unit')->get(['product_id', 'product_code', 'product_name', 'unit_id']);
        $branches = Branch::all(['id', 'name']);
        $units = Unit::where('is_active', true)->get(['unit_id', 'name']);
        
        // Generate Standard Auto PO Number
        $poNumber = ProductionOrder::generateNumber(now());

        return Inertia::render('ProductionOrders/Create', [
            'boms' => $boms,
            'products' => $products,
            'branches' => $branches,
            'units' => $units,
            'default_po_number' => $poNumber,
            'default_bom_id' => $request->bill_of_material_id ? (int) $request->bill_of_material_id : null
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create-production-orders');
        $validated = $request->validate([
            'po_number' => 'nullable|string|unique:production_orders,po_number',
            'branch_id' => 'nullable|exists:branches,id',
            'bill_of_material_id' => 'nullable|exists:bill_of_materials,id',
            'product_id' => 'required|exists:products,product_id',
            'quantity' => 'required|numeric|min:0.0001',
            'start_date' => 'nullable|date',
            'completion_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.planned_quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_id' => 'required|exists:units,unit_id',
        ]);

        $poNumber = !empty($validated['po_number'])
            ? $validated['po_number']
            : ProductionOrder::generateNumber($validated['start_date'] ?? now(), $validated['branch_id'] ?? null);

        DB::beginTransaction();
        try {
            $order = ProductionOrder::create([
                'po_number' => $poNumber,
                'branch_id' => $validated['branch_id'] ?? null,
                'bill_of_material_id' => $validated['bill_of_material_id'] ?? null,
                'product_id' => $validated['product_id'],
                'quantity' => $validated['quantity'],
                'status' => 'draft',
                'start_date' => $validated['start_date'] ?? now(),
                'completion_date' => $validated['completion_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($validated['items'] as $item) {
                ProductionOrderItem::create([
                    'production_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'planned_quantity' => $item['planned_quantity'],
                    'unit_id' => $item['unit_id'],
                ]);
            }

            DB::commit();
            return redirect()->route('admin.production-orders.show', $order->id)->with('success', 'Perintah Produksi berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat Perintah Produksi: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        Gate::authorize('view-production-orders');
        $order = ProductionOrder::with(['product.unit', 'branch', 'billOfMaterial', 'items.product.unit', 'items.unit', 'createdBy', 'approvedBy'])->findOrFail($id);
        
        return Inertia::render('ProductionOrders/Show', [
            'order' => $order,
        ]);
    }

    public function edit($id)
    {
        Gate::authorize('edit-production-orders');
        $order = ProductionOrder::with(['items.product.unit', 'items.unit', 'product.unit'])->findOrFail($id);
        
        if ($order->status !== 'draft') {
            return redirect()->route('admin.production-orders.show', $id)->with('error', 'Hanya order dengan status Draf yang dapat diubah.');
        }

        $boms = BillOfMaterial::with(['items.product.unit', 'items.unit', 'product.unit'])->where('status', 'active')->get();
        $products = Product::where('is_active', true)->with('unit')->get(['product_id', 'product_code', 'product_name', 'unit_id']);
        $branches = Branch::all(['id', 'name']);
        $units = Unit::where('is_active', true)->get(['unit_id', 'name']);
        
        return Inertia::render('ProductionOrders/Edit', [
            'order' => $order,
            'boms' => $boms,
            'products' => $products,
            'branches' => $branches,
            'units' => $units,
        ]);
    }

    public function update(Request $request, $id)
    {
        Gate::authorize('edit-production-orders');
        $order = ProductionOrder::findOrFail($id);
        
        if ($order->status !== 'draft') {
            return redirect()->route('admin.production-orders.show', $id)->with('error', 'Only draft orders can be edited.');
        }

        $validated = $request->validate([
            'po_number' => 'required|string|unique:production_orders,po_number,' . $id,
            'branch_id' => 'nullable|exists:branches,id',
            'bill_of_material_id' => 'nullable|exists:bill_of_materials,id',
            'product_id' => 'required|exists:products,product_id',
            'quantity' => 'required|numeric|min:0.01',
            'start_date' => 'nullable|date',
            'completion_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.planned_quantity' => 'required|numeric|min:0.01',
            'items.*.unit_id' => 'required|exists:units,unit_id',
        ]);

        DB::beginTransaction();
        try {
            $order->update([
                'po_number' => $validated['po_number'],
                'branch_id' => $validated['branch_id'] ?? null,
                'bill_of_material_id' => $validated['bill_of_material_id'] ?? null,
                'product_id' => $validated['product_id'],
                'quantity' => $validated['quantity'],
                'start_date' => $validated['start_date'] ?? now(),
                'completion_date' => $validated['completion_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $order->items()->delete();

            foreach ($validated['items'] as $item) {
                ProductionOrderItem::create([
                    'production_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'planned_quantity' => $item['planned_quantity'],
                    'unit_id' => $item['unit_id'],
                ]);
            }

            DB::commit();
            return redirect()->route('admin.production-orders.show', $order->id)->with('success', 'Production Order updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error updating Production Order: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $order = ProductionOrder::with('items')->findOrFail($id);
        $action = $request->input('action');
        $validated = $request->validate([
            'actual_quantities' => 'nullable|array', // Required when completing
        ]);

        DB::beginTransaction();
        try {
            switch ($action) {
                case 'submit_approval':
                case 'waiting_approval':
                    if (!Gate::allows('submit-production-orders') && !Gate::allows('update-status-production-orders') && !Gate::allows('edit-production-orders')) {
                        abort(403, 'Unauthorized');
                    }
                    if (!in_array($order->status, ['draft', 'rejected'])) {
                        throw new \Exception('Hanya SPK berstatus Draft atau Ditolak yang dapat diajukan.');
                    }
                    $order->update(['status' => 'waiting_approval', 'rejection_reason' => null]);
                    $message = 'SPK berhasil diajukan untuk persetujuan.';
                    break;
                    
                case 'withdraw_approval':
                case 'draft':
                    if (!Gate::allows('submit-production-orders') && !Gate::allows('update-status-production-orders') && !Gate::allows('edit-production-orders')) {
                        abort(403, 'Unauthorized');
                    }
                    if ($order->status !== 'waiting_approval') {
                        throw new \Exception('Hanya SPK yang sedang menunggu persetujuan yang dapat ditarik.');
                    }
                    $order->update(['status' => 'draft']);
                    $message = 'Pengajuan SPK berhasil ditarik.';
                    break;
                    
                case 'approve':
                case 'approved':
                    if (!Gate::allows('approve-production-orders') && !Gate::allows('update-status-production-orders')) {
                        abort(403, 'Unauthorized');
                    }
                    if ($order->status !== 'waiting_approval') {
                        throw new \Exception('SPK tidak dalam status menunggu persetujuan.');
                    }
                    $request->validate(['reason' => 'nullable|string|max:1000']);
                    $order->update([
                        'status' => 'approved',
                        'approved_by' => Auth::id()
                    ]);
                    $order->approvals()->create([
                        'level' => 1,
                        'approver_id' => Auth::id(),
                        'status' => 'approved',
                        'notes' => $request->input('reason'),
                        'action_at' => now(),
                    ]);
                    $message = 'SPK berhasil disetujui.';
                    break;
                    
                case 'reject':
                case 'rejected':
                    if (!Gate::allows('reject-production-orders') && !Gate::allows('update-status-production-orders')) {
                        abort(403, 'Unauthorized');
                    }
                    if ($order->status !== 'waiting_approval') {
                        throw new \Exception('SPK tidak dalam status menunggu persetujuan.');
                    }
                    $request->validate(['reason' => 'required|string|max:1000']);
                    $order->update(['status' => 'rejected', 'rejection_reason' => $request->input('reason')]);
                    $order->approvals()->create([
                        'level' => 1,
                        'approver_id' => Auth::id(),
                        'status' => 'rejected',
                        'notes' => $request->input('reason'),
                        'action_at' => now(),
                    ]);
                    $message = 'Pengajuan SPK ditolak.';
                    break;
                    
                case 'post':
                case 'in_progress':
                    if (!Gate::allows('post-production-orders') && !Gate::allows('update-status-production-orders')) {
                        abort(403, 'Unauthorized');
                    }
                    if (!in_array($order->status, ['approved', 'waiting_approval'])) {
                        throw new \Exception('Hanya SPK yang telah disetujui yang dapat diposting (In Progress).');
                    }
                    $order->update(['status' => 'in_progress']);
                    $message = 'SPK berhasil diposting dan mulai dikerjakan (In Progress).';
                    break;
                    
                case 'complete':
                    Gate::authorize('post-production-orders'); // or 'update-status-production-orders'
                    if ($order->status !== 'in_progress') {
                        throw new \Exception('Hanya SPK In Progress yang dapat diselesaikan.');
                    }
                    
                    if (!$request->has('actual_quantities')) {
                        throw new \Exception("Actual quantities are required to complete the order.");
                    }

                    $totalCost = 0;
                    $targetBranchId = $order->branch_id;
                    
                    if (!$targetBranchId) {
                        $hq = Branch::where('is_hq', true)->first() ?? Branch::first();
                        if (!$hq) throw new \Exception("Sistem membutuhkan minimal 1 Cabang/Gudang untuk menyimpan stok fisik.");
                        $targetBranchId = $hq->id;
                    }

                    // 1. Process Raw Materials (Deduct)
                    foreach ($order->items as $index => $item) {
                        $actualQty = $validated['actual_quantities'][$item->id] ?? $item->planned_quantity;
                        
                        $stockRecord = ProductStock::firstOrCreate(
                            ['product_id' => $item->product_id, 'branch_id' => $targetBranchId],
                            ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                        );

                        $unitCost = $stockRecord->average_cost > 0 ? $stockRecord->average_cost : $stockRecord->purchase_price;
                        $itemTotalCost = $actualQty * $unitCost;
                        
                        $item->update([
                            'actual_quantity' => $actualQty,
                            'unit_cost' => $unitCost,
                            'total_cost' => $itemTotalCost
                        ]);

                        $totalCost += $itemTotalCost;
                        $stockRecord->decrement('stock_quantity', $actualQty);

                        InventoryService::recordMovement(
                            $item->product_id,
                            $targetBranchId,
                            'production_order_usage',
                            $order->id,
                            $order->po_number,
                            'Pemakaian Bahan Baku Produksi',
                            0,
                            $actualQty,
                            $unitCost,
                            Auth::id(),
                            now()
                        );
                    }

                    // 2. Process Finished Good (Increase)
                    $finishedStockRecord = ProductStock::firstOrCreate(
                        ['product_id' => $order->product_id, 'branch_id' => $targetBranchId],
                        ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                    );

                    $producedQty = (float) $order->quantity;
                    $pricePerUnit = $producedQty > 0 ? ($totalCost / $producedQty) : 0;

                    $oldStock = (float) $finishedStockRecord->stock_quantity;
                    $oldAvgCost = (float) $finishedStockRecord->average_cost;

                    $totalNewStock = $oldStock + $producedQty;
                    $newAvgCost = $oldAvgCost;

                    if ($totalNewStock > 0) {
                        if ($oldStock < 0) {
                            $newAvgCost = $pricePerUnit;
                        } else {
                            $totalOldValue = $oldStock * $oldAvgCost;
                            $totalNewValue = $producedQty * $pricePerUnit;
                            $newAvgCost = ($totalOldValue + $totalNewValue) / $totalNewStock;
                        }
                    } else {
                        $newAvgCost = $pricePerUnit;
                    }

                    $finishedStockRecord->stock_quantity = $totalNewStock;
                    $finishedStockRecord->average_cost = round($newAvgCost, 4);
                    $finishedStockRecord->save();

                    InventoryService::recordMovement(
                        $order->product_id,
                        $targetBranchId,
                        'production_order_result',
                        $order->id,
                        $order->po_number,
                        'Hasil Produksi Barang Jadi',
                        $producedQty,
                        0,
                        $pricePerUnit,
                        Auth::id(),
                        now()
                    );

                    $order->update([
                        'status' => 'completed',
                        'completion_date' => now(),
                        'total_cost' => $totalCost
                    ]);
                    $message = 'SPK berhasil diselesaikan.';
                    break;
                    
                case 'cancel':
                case 'cancelled':
                case 'void':
                    if (!Gate::allows('void-production-orders') && !Gate::allows('edit-production-orders') && !Gate::allows('update-status-production-orders')) {
                        abort(403, 'Unauthorized');
                    }
                    if (!in_array($order->status, ['in_progress', 'completed', 'approved', 'draft', 'waiting_approval', 'rejected'])) {
                        throw new \Exception('Dokumen SPK tidak dapat dibatalkan (void).');
                    }
                    
                    $request->validate(['reason' => 'required|string|max:1000']);
                    
                    // REVERSAL LOGIC: If completed, return materials and deduct finished goods
                    if ($order->status === 'completed') {
                        $targetBranchId = $order->branch_id;
                        if (!$targetBranchId) {
                            $hq = Branch::where('is_hq', true)->first() ?? Branch::first();
                            $targetBranchId = $hq ? $hq->id : 1; // Fallback
                        }
                        
                        // 1. Return Raw Materials
                        foreach ($order->items as $item) {
                            if ($item->actual_quantity > 0) {
                                $stockRecord = ProductStock::where('product_id', $item->product_id)->where('branch_id', $targetBranchId)->first();
                                if ($stockRecord) {
                                    $stockRecord->increment('stock_quantity', $item->actual_quantity);
                                }
                                InventoryService::recordMovement(
                                    $item->product_id, $targetBranchId, 'production_order_reversal',
                                    $order->id, $order->po_number . '-VOID', 'Pengembalian Bahan Baku (Batal Produksi)',
                                    $item->actual_quantity, 0, $item->unit_cost, Auth::id(), now()
                                );
                            }
                        }
                        
                        // 2. Deduct Finished Goods
                        if ($order->quantity > 0) {
                            $finishedStockRecord = ProductStock::where('product_id', $order->product_id)->where('branch_id', $targetBranchId)->first();
                            if ($finishedStockRecord) {
                                $finishedStockRecord->decrement('stock_quantity', $order->quantity);
                            }
                            $pricePerUnit = $order->quantity > 0 ? ($order->total_cost / $order->quantity) : 0;
                            InventoryService::recordMovement(
                                $order->product_id, $targetBranchId, 'production_order_reversal',
                                $order->id, $order->po_number . '-VOID', 'Pembatalan Hasil Produksi',
                                0, $order->quantity, $pricePerUnit, Auth::id(), now()
                            );
                        }
                    }

                    \App\Models\ProductionOrder::cancelDocument($order, 'po_number', $request->input('reason'));
                    $order->update(['status' => 'cancelled']);
                    $message = 'SPK berhasil dibatalkan dan direversal (Void).';
                    break;
                    
                default:
                    throw new \Exception("Aksi tidak valid.");
            }

            // Log Audit
            \App\Models\AuditLog::create([
                'user_id' => Auth::id(),
                'action' => 'production_order_action_' . $action,
                'description' => "Production Order {$order->po_number} action: {$action}",
                'ip_address' => $request->ip(),
            ]);

            DB::commit();
            return back()->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        Gate::authorize('delete-production-orders');
        $order = ProductionOrder::findOrFail($id);
        
        if (!in_array($order->status, ['void', 'cancelled'])) {
            return back()->with('error', 'Hanya SPK yang berstatus Batal/Void yang dapat dihapus permanen.');
        }
        
        $order->delete();
        return redirect()->route('admin.production-orders.index')->with('success', 'Perintah Produksi berhasil dihapus.');
    }
}
