<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GoodsReceiptNote;
use App\Models\GoodsReceiptNoteItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\ProductStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class GoodsReceiptNoteController extends Controller
{
    public function index(Request $request): Response
    {
        $query = GoodsReceiptNote::with(['supplier', 'purchaseOrder']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('grn_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function ($subQ) use ($search) {
                      $subQ->where('name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('purchaseOrder', function ($subQ) use ($search) {
                      $subQ->where('po_number', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date') && $request->date !== 'all') {
            if ($request->date === 'today') {
                $query->whereDate('receipt_date', Carbon::today());
            } elseif ($request->date === 'this_week') {
                $query->whereBetween('receipt_date', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            } elseif ($request->date === 'this_month') {
                $query->whereMonth('receipt_date', Carbon::now()->month)->whereYear('receipt_date', Carbon::now()->year);
            } elseif ($request->date === 'last_month') {
                $query->whereMonth('receipt_date', Carbon::now()->subMonth()->month)->whereYear('receipt_date', Carbon::now()->subMonth()->year);
            } elseif ($request->date === 'this_year') {
                $query->whereYear('receipt_date', Carbon::now()->year);
            }
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('sort')) {
            $sort = $request->sort;
            if ($sort === 'terbaru') {
                $query->latest('receipt_date')->latest('created_at');
            } elseif ($sort === 'terlama') {
                $query->oldest('receipt_date')->oldest('created_at');
            } elseif ($sort === 'supplier_az') {
                $query->join('suppliers', 'goods_receipt_notes.supplier_id', '=', 'suppliers.supplier_id')
                      ->orderBy('suppliers.name', 'asc')
                      ->select('goods_receipt_notes.*');
            } elseif ($sort === 'supplier_za') {
                $query->join('suppliers', 'goods_receipt_notes.supplier_id', '=', 'suppliers.supplier_id')
                      ->orderBy('suppliers.name', 'desc')
                      ->select('goods_receipt_notes.*');
            }
        } else {
            $query->latest('receipt_date')->latest('created_at');
        }

        $grns = $query->paginate(request('per_page', 20))->appends($request->query());

        $counts = [
            'all' => GoodsReceiptNote::count(),
            'draft' => GoodsReceiptNote::where('status', 'draft')->count(),
            'approved' => GoodsReceiptNote::where('status', 'approved')->count(),
        ];

        $suppliers = Supplier::select('supplier_id', 'supplier_name')->orderBy('supplier_name')->get();

        return Inertia::render('GoodsReceiptNotes/Index', [
            'grns' => $grns,
            'filters' => $request->only(['search', 'status', 'sort', 'date', 'supplier_id']),
            'counts' => $counts,
            'suppliers' => $suppliers,
        ]);
    }

    public function create(Request $request): Response
    {
        $suppliers = Supplier::select('supplier_id', 'supplier_name')->orderBy('supplier_name')->get();
        $purchaseOrders = PurchaseOrder::with('supplier:supplier_id,supplier_name')
            ->where('status', 'ordered')
            ->orderBy('created_at', 'desc')
            ->get();

        return Inertia::render('GoodsReceiptNotes/Create', [
            'suppliers' => $suppliers,
            'purchaseOrders' => $purchaseOrders,
            'selectedPoId' => $request->po_id,
        ]);
    }

    public function getPendingPoItems($po_id)
    {
        $po = PurchaseOrder::with(['items.product.unit', 'items' => function($q) {
            $q->withSum('grnItems as total_received', 'received_quantity');
        }])->findOrFail($po_id);

        $pendingItems = $po->items->map(function ($item) {
            $received = $item->total_received ?? 0;
            $pending = $item->quantity - $received;
            return [
                'item_id' => $item->item_id,
                'product_id' => $item->product_id,
                'product_name' => $item->product->product_name ?? 'Unknown',
                'product_code' => $item->product->product_code ?? '',
                'unit' => $item->product->unit->name ?? '',
                'expected_quantity' => max(0, $pending),
                'received_quantity' => max(0, $pending), // Default to pending
                'rejected_quantity' => 0,
                'notes' => '',
            ];
        })->filter(function ($item) {
            return $item['expected_quantity'] > 0;
        })->values();

        return response()->json([
            'po' => [
                'po_id' => $po->po_id,
                'po_number' => $po->po_number,
                'supplier_id' => $po->supplier_id,
            ],
            'items' => $pendingItems
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,supplier_id',
            'purchase_order_id' => 'required|exists:purchase_orders,po_id',
            'receipt_date' => 'required|date',
            'reference_number' => 'nullable|string|max:100',
            'received_by' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.purchase_order_item_id' => 'required|exists:purchase_order_items,item_id',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.expected_quantity' => 'required|numeric|min:0',
            'items.*.received_quantity' => 'required|numeric|min:0',
            'items.*.rejected_quantity' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $date = Carbon::parse($validated['receipt_date']);
            $user = Auth::user();
            
            $grnNumber = 'DRAFT-GRN-' . time() . '-' . rand(100, 999);

            $grn = GoodsReceiptNote::create([
                'branch_id' => $user->branch_id ?? null,
                'supplier_id' => $validated['supplier_id'],
                'purchase_order_id' => $validated['purchase_order_id'],
                'grn_number' => $grnNumber,
                'receipt_date' => $validated['receipt_date'],
                'reference_number' => $validated['reference_number'],
                'received_by' => $validated['received_by'] ?? $user->name,
                'notes' => $validated['notes'],
                'status' => 'draft',
                'created_by' => $user->user_id,
            ]);

            foreach ($validated['items'] as $itemData) {
                // Only save if they actually received or rejected something
                if ($itemData['received_quantity'] > 0 || $itemData['rejected_quantity'] > 0) {
                    $grn->items()->create([
                        'purchase_order_item_id' => $itemData['purchase_order_item_id'],
                        'product_id' => $itemData['product_id'],
                        'expected_quantity' => $itemData['expected_quantity'],
                        'received_quantity' => $itemData['received_quantity'],
                        'rejected_quantity' => $itemData['rejected_quantity'],
                        'notes' => $itemData['notes'],
                    ]);
                }
            }

            if ($grn->items()->count() === 0) {
                throw new \Exception("Minimal harus ada barang yang diterima atau ditolak.");
            }

            DB::commit();

            return redirect()->route('admin.goods-receipt-notes.show', $grn->grn_id)
                ->with('success', 'GRN berhasil dibuat. Silakan periksa kembali dan lakukan Approve.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat GRN: ' . $e->getMessage());
        }
    }

    public function show(GoodsReceiptNote $goods_receipt_note): Response
    {
        $goods_receipt_note->load(['supplier', 'purchaseOrder', 'items.product.unit', 'creator']);
        return Inertia::render('GoodsReceiptNotes/Show', [
            'grn' => $goods_receipt_note,
        ]);
    }

    public function approve(GoodsReceiptNote $goods_receipt_note): RedirectResponse
    {
        if ($goods_receipt_note->status !== 'draft') {
            return back()->with('error', 'Hanya GRN Draft yang dapat disetujui.');
        }

        try {
            DB::beginTransaction();

            $goods_receipt_note->load('items');
            $branchId = $goods_receipt_note->branch_id;

            // IMPLEMENTASI LATE NUMBERING: Generate nomor GRN resmi saat disetujui
            if (str_starts_with($goods_receipt_note->grn_number, 'DRAFT-')) {
                $goods_receipt_note->grn_number = GoodsReceiptNote::generateGrnNumber($goods_receipt_note->receipt_date, $branchId);
            }

            foreach ($goods_receipt_note->items as $item) {
                if ($item->received_quantity > 0) {
                    // Update Stock
                    $stock = ProductStock::firstOrCreate(
                        ['product_id' => $item->product_id, 'branch_id' => $branchId],
                        ['stock_quantity' => 0]
                    );
                    
                    $stock->increment('stock_quantity', $item->received_quantity);
                }
            }

            $goods_receipt_note->update([
                'status' => 'approved',
                'grn_number' => $goods_receipt_note->grn_number
            ]);
            $goods_receipt_note->appendSystemLog("GRN disetujui. Stok gudang telah ditambahkan sejumlah kuantitas barang yang diterima.");

            // Check if PO is fully delivered
            $po = $goods_receipt_note->purchaseOrder;
            if ($po) {
                $allPoItems = $po->items()->withSum('grnItems as total_received', 'received_quantity')->get();
                $isFullyDelivered = true;
                foreach ($allPoItems as $poItem) {
                    if (($poItem->total_received ?? 0) < $poItem->quantity) {
                        $isFullyDelivered = false;
                        break;
                    }
                }
                
                $po->update([
                    'delivery_status' => $isFullyDelivered ? 'delivered' : 'partial'
                ]);
            }

            DB::commit();
            return back()->with('success', 'GRN disetujui dan stok telah diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyetujui GRN: ' . $e->getMessage());
        }
    }

    public function destroy(GoodsReceiptNote $goods_receipt_note): RedirectResponse
    {
        if ($goods_receipt_note->status === 'approved') {
            return back()->with('error', 'Tidak dapat menghapus GRN yang sudah disetujui.');
        }
        $goods_receipt_note->delete();
        return redirect()->route('admin.goods-receipt-notes.index')->with('success', 'GRN dihapus.');
    }

    public function forceDestroy(GoodsReceiptNote $grn): RedirectResponse
    {
        $grn->forceDelete();
        return redirect()->route('admin.goods-receipt-notes.index')->with('success', 'GRN dihapus permanen.');
    }
}
