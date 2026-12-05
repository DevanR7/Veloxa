<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientOrder;
use App\Models\ClientOrderItem;
use App\Models\OrderChangeRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use App\Http\Requests\Admin\OrderChangeRequest\ProcessOrderChangeRequest;
use App\Http\Requests\Admin\OrderChangeRequest\ReconcileOrderChangeRequest;

class OrderChangeRequestController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-order-change-requests', only: ['index', 'show']),
            new Middleware('can:process-order-change-requests', only: ['process', 'reconcile']),
        ];
    }
    
    public function index(Request $request): Response
    {
        $viewTab = $request->input('view', 'pending');
        $sourceFilter = $request->input('source'); // 'client' or 'sales'

        $uniqueDatesQuery = OrderChangeRequest::query();
        
        if ($sourceFilter) {
            $uniqueDatesQuery->whereHas('order', function ($q) use ($sourceFilter) {
                $q->where('order_source', $sourceFilter);
            });
        }

        if ($viewTab === 'pending') {
            $uniqueDatesQuery->where('status', 'pending');
        } else {
            $uniqueDatesQuery->where('status', '!=', 'pending');
        }

        $uniqueDates = $uniqueDatesQuery
            ->select(DB::raw("DATE_FORMAT(created_at, '%Y-%m') as ym"))
            ->distinct()
            ->orderBy('ym', 'desc')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->ym => \Carbon\Carbon::createFromFormat('Y-m', $item->ym)->isoFormat('MMMM YYYY')];
            });

        $query = OrderChangeRequest::with(['order', 'client']);

        if ($sourceFilter) {
            $query->whereHas('order', function ($q) use ($sourceFilter) {
                $q->where('order_source', $sourceFilter);
            });
        }

        if ($viewTab === 'pending') {
            $query->where('status', 'pending');
        } else {
            $query->where('status', '!=', 'pending');
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                  ->orWhereHas('order', function ($subQ) use ($search) {
                      $subQ->where('order_number', 'like', "%{$search}%");
                  })
                  ->orWhereHas('client', function ($subQ) use ($search) {
                      $subQ->where('client_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date_filter')) {
            try {
                $date = \Carbon\Carbon::createFromFormat('Y-m', $request->date_filter);
                $query->whereYear('created_at', $date->year)->whereMonth('created_at', $date->month);
            } catch (\Exception $e) {}
        }

        if ($request->filled('type_filter')) {
            $query->where('request_type', $request->type_filter);
        }

        if ($viewTab === 'history' && $request->filled('status_filter')) {
            $query->where('status', $request->status_filter);
        }

        $sort = $request->get('sort', 'terbaru');
        $query->orderBy('created_at', $sort === 'terlama' ? 'asc' : 'desc');
        
        $changeRequests = $query->paginate(request('per_page', 20))->appends($request->query());

        $metricsAgg = OrderChangeRequest::when($sourceFilter, fn($q) => $q->whereHas('order', fn($sq) => $sq->where('order_source', $sourceFilter)))
            ->selectRaw("
                COUNT(*) as total_count,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_count,
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_count,
                COUNT(CASE WHEN status != 'pending' THEN 1 END) as history_count
            ")
            ->first();

        $counts = [
            'pending' => (int) ($metricsAgg->pending_count ?? 0),
            'history' => (int) ($metricsAgg->history_count ?? 0),
        ];

        $metrics = [
            'total' => (int) ($metricsAgg->total_count ?? 0),
            'pending' => (int) ($metricsAgg->pending_count ?? 0),
            'approved' => (int) ($metricsAgg->approved_count ?? 0),
            'rejected' => (int) ($metricsAgg->rejected_count ?? 0),
        ];

        return Inertia::render('OrderChangeRequests/Index', [
            'changeRequests' => $changeRequests,
            'uniqueDates' => $uniqueDates,
            'viewTab' => $viewTab,
            'counts' => $counts,
            'metrics' => $metrics,
            'filters' => array_merge($request->only(['search', 'date_filter', 'type_filter', 'status_filter', 'sort']), ['source' => $sourceFilter])
        ]);
    }

    public function show(OrderChangeRequest $changeRequest): Response
    {
        $changeRequest->load(['order.items.product.unit', 'client', 'items.product.unit', 'processor']);
        return Inertia::render('OrderChangeRequests/Show', [
            'changeRequest' => $changeRequest
        ]);
    }

    public function process(ProcessOrderChangeRequest $request, OrderChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validated();

        if ($changeRequest->status !== 'pending') {
            return back()->with('error', 'Permintaan ini sudah diproses sebelumnya.');
        }

        try {
            DB::beginTransaction();

            $action = $validated['action'];
            $newStatus = $action === 'approve' ? 'approved' : 'rejected';
            $order = $changeRequest->order;

            $changeRequest->update([
                'status' => $newStatus,
                'admin_notes' => $validated['admin_notes'] ?? null,
                'processed_by_user_id' => Auth::id(),
                'processed_at' => now(),
            ]);

            if ($newStatus === 'approved') {
                if ($changeRequest->request_type === 'cancel') {
                    $order->update(['status' => 'rejected']);
                }
                elseif ($changeRequest->request_type === 'modify') {
                    $order->load('items');
                    $currentItems = $order->items->keyBy('product_id');
                    $newTotalAmount = 0;

                    $targetBranchId = $order->branch_id ?: (Auth::user()?->branch_id ?: (\App\Models\Branch::where('is_hq', true)->first()->id ?? \App\Models\Branch::first()->id ?? 1));
                    if (!$order->branch_id && $targetBranchId) {
                        $order->branch_id = $targetBranchId;
                        $order->save();
                    }

                    foreach ($changeRequest->items as $reqItem) {
                        $productId = $reqItem->product_id;
                        $requestedQty = (float) $reqItem->requested_quantity;
                        $price = (float) $reqItem->price_per_unit;
                        $subtotal = $requestedQty * $price;
                        
                        $product = \App\Models\Product::find($productId);
                        $stockRecord = \App\Models\ProductStock::where('product_id', $productId)
                            ->where('branch_id', $targetBranchId)
                            ->first();

                        if (!$stockRecord) {
                            $stockRecord = \App\Models\ProductStock::where('product_id', $productId)->first();
                        }

                        $availableStock = $stockRecord ? (float) $stockRecord->stock_quantity : 0;

                        if ($reqItem->action === 'add') {
                            if ($availableStock < $requestedQty) {
                                $pname = $product ? $product->product_name : 'Unknown';
                                throw new \Exception("Gagal: Stok produk '{$pname}' tidak cukup untuk penambahan ini (Sisa tersedia: {$availableStock}).");
                            }
                            
                            $order->items()->create([
                                'product_id' => $productId,
                                'quantity' => $requestedQty,
                                'price_per_unit' => $price,
                                'subtotal' => $subtotal,
                            ]);
                            $newTotalAmount += $subtotal;
                        }
                        elseif ($reqItem->action === 'remove') {
                            if (isset($currentItems[$productId])) {
                                $currentItems[$productId]->delete();
                            }
                        }
                        elseif ($reqItem->action === 'update_qty') {
                            if (isset($currentItems[$productId])) {
                                $oldQty = (float) $currentItems[$productId]->quantity;
                                $diff = $requestedQty - $oldQty; 
                                
                                if ($diff > 0 && ($availableStock < $diff)) {
                                    $pname = $product ? $product->product_name : 'Unknown';
                                    throw new \Exception("Gagal: Stok produk '{$pname}' tidak cukup untuk penambahan qty (Sisa tersedia: {$availableStock}).");
                                }

                                $currentItems[$productId]->update([
                                    'quantity' => $requestedQty,
                                    'price_per_unit' => $price,
                                    'subtotal' => $subtotal,
                                ]);
                            } else {
                                if ($availableStock < $requestedQty) {
                                    $pname = $product ? $product->product_name : 'Unknown';
                                    throw new \Exception("Gagal: Stok produk '{$pname}' tidak cukup (Sisa tersedia: {$availableStock}).");
                                }
                                $order->items()->create([
                                    'product_id' => $productId,
                                    'quantity' => $requestedQty,
                                    'price_per_unit' => $price,
                                    'subtotal' => $subtotal,
                                ]);
                            }
                            $newTotalAmount += $subtotal;
                        }
                    }
                    
                    $finalTotal = $order->items()->sum('subtotal');
                    $itemCount = $order->items()->count();

                    if ($itemCount === 0) {
                        $order->update([
                            'total_amount' => 0,
                            'status' => 'rejected'
                        ]);
                        $order->appendSystemLog("Pesanan otomatis dibatalkan karena semua item telah dihapus melalui pengajuan perubahan.");
                    } else {
                        $order->update(['total_amount' => $finalTotal]);
                    }
                }
            }
            elseif ($newStatus === 'rejected') {
                $alasan = $validated['admin_notes'] ?: 'Ditolak oleh Admin tanpa catatan spesifik.';
                $reqFormat = $changeRequest->request_number ?: "REQ-" . str_pad($changeRequest->request_id, 4, '0', STR_PAD_LEFT);
                
                $order->appendSystemLog("Pengajuan Perubahan dari Klien ($reqFormat) telah DITOLAK. Alasan: $alasan");
            }

            DB::commit();
            return redirect()
                ->route('admin.order-change-requests.index', ['source' => $order->order_source])
                ->with('success', 'Permintaan perubahan pesanan berhasil diproses (Status: ' . strtoupper($newStatus) . ').');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses permintaan: ' . $e->getMessage());
        }
    }

    public function reconcile(ReconcileOrderChangeRequest $request, OrderChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validated();

        if ($changeRequest->status !== 'pending' && $changeRequest->status !== 'negotiation') {
            return back()->with('error', 'Permintaan ini tidak dalam status yang dapat direkonsiliasi.');
        }

        try {
            DB::beginTransaction();

            $changeRequest->update([
                'status' => 'negotiation',
                'admin_notes' => $validated['admin_notes'] ?? null,
                'admin_reconciled_data' => $validated['items'],
                'reconciled_subtotal' => $validated['reconciled_subtotal'],
                'reconciled_discount_percentage' => $validated['reconciled_discount_percentage'] ?? 0,
                'reconciled_discount_amount' => $validated['reconciled_discount_amount'] ?? 0,
                'reconciled_total' => $validated['reconciled_total'],
                'reconciled_at' => now(),
                'negotiation_round' => DB::raw('negotiation_round + 1'),
                'processed_by_user_id' => Auth::id(),
                'processed_at' => now(),
            ]);

            $order = $changeRequest->order;
            $reqFormat = $changeRequest->request_number ?: "REQ-" . str_pad($changeRequest->request_id, 4, '0', STR_PAD_LEFT);
            $order->appendSystemLog("Admin mengirimkan penyesuaian (Rekonsiliasi) atas Pengajuan Perubahan ($reqFormat). Menunggu respons klien.");

            DB::commit();
            return redirect()
                ->route('admin.order-change-requests.index', ['source' => $order->order_source])
                ->with('success', 'Counter-proposal berhasil dikirim ke Klien (Status: NEGOTIATION).');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses rekonsiliasi: ' . $e->getMessage());
        }
    }
}
