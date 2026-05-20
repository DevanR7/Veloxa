<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderChangeRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;

class OrderChangeRequestController extends Controller implements HasMiddleware
{
    
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-order-change-requests', only: ['index', 'show']),
            new Middleware('can:process-order-change-requests', only: ['process']),
        ];
    }
    
    public function index(Request $request): View
    {
        $view = $request->input('view', 'pending');

        // Query untuk dropdown bulan
        $uniqueDatesQuery = OrderChangeRequest::query();
        if ($view === 'pending') {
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

        // Base Query Data
        $query = OrderChangeRequest::with(['order', 'client']);

        // Filter berdasarkan Tab
        if ($view === 'pending') {
            $query->where('status', 'pending');
        } else {
            $query->where('status', '!=', 'pending');
        }

        // Pencarian
        if ($request->filled('search')) {
            $search = $request->search;
            $requestId = ltrim(str_ireplace('REQ-', '', $search), '0');

            $query->where(function ($q) use ($search, $requestId) {
                if (is_numeric($requestId) && $requestId > 0) {
                    $q->where('request_id', $requestId);
                }
                $q->orWhereHas('order', function ($subQ) use ($search) {
                    $subQ->where('order_number', 'like', "%{$search}%");
                })
                ->orWhereHas('client', function ($subQ) use ($search) {
                    $subQ->where('client_name', 'like', "%{$search}%");
                });
            });
        }

        // Filter Waktu & Tipe
        if ($request->filled('date_filter')) {
            try {
                $date = \Carbon\Carbon::createFromFormat('Y-m', $request->date_filter);
                $query->whereYear('created_at', $date->year)->whereMonth('created_at', $date->month);
            } catch (\Exception $e) {}
        }

        if ($request->filled('type_filter')) {
            $query->where('request_type', $request->type_filter);
        }

        if ($view === 'history' && $request->filled('status_filter')) {
            $query->where('status', $request->status_filter);
        }

        $sort = $request->get('sort', 'terbaru');
        $query->orderBy('created_at', $sort === 'terlama' ? 'asc' : 'desc');
        
        $changeRequests = $query->paginate(20)->appends($request->query());

        return view('admin.order_change_requests.index', compact('changeRequests', 'uniqueDates', 'view'));
    }

    public function show(OrderChangeRequest $changeRequest): View
    {
        $changeRequest->load(['order.items.product', 'client', 'items.product']);
        return view('admin.order_change_requests.show', compact('changeRequest'));
    }

    public function process(Request $request, OrderChangeRequest $changeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:approve,reject',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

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

            // HANYA JIKA ADMIN MENYETUJUI PERUBAHAN
            if ($newStatus === 'approved') {
                
                // KASUS 1: PEMBATALAN PESANAN
                if ($changeRequest->request_type === 'cancel') {
                    $order->update(['status' => 'rejected']);
                    
                    // [REVISI BUG]: Order berstatus 'pending' BELUM memotong stok, 
                    // jadi KITA TIDAK BOLEH melakukan increment (pengembalian) stok di sini!
                }
                
                // KASUS 2: MODIFIKASI ITEM
                elseif ($changeRequest->request_type === 'modify') {
                    $order->load('items');
                    $currentItems = $order->items->keyBy('product_id');
                    $newTotalAmount = 0;

                    foreach ($changeRequest->items as $reqItem) {
                        $productId = $reqItem->product_id;
                        $requestedQty = $reqItem->requested_quantity;
                        $price = $reqItem->price_per_unit;
                        $subtotal = $requestedQty * $price;
                        
                        $product = \App\Models\Product::find($productId);
                        
                        // [REVISI BUG]: Cek ketersediaan stok untuk validasi saja, JANGAN dikunci/dipotong
                        $stockRecord = getStockRecord($productId, false, $order->branch_id);

                        if ($reqItem->action === 'add') {
                            // Cek stok dulu
                            if (!$stockRecord || $stockRecord->stock_quantity < $requestedQty) {
                                $pname = $product ? $product->product_name : 'Unknown';
                                throw new \Exception("Gagal: Stok produk '{$pname}' tidak cukup untuk penambahan ini.");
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
                                $oldQty = $currentItems[$productId]->quantity;
                                $diff = $requestedQty - $oldQty; 
                                
                                // Validasi stok jika nambah
                                if ($diff > 0 && (!$stockRecord || $stockRecord->stock_quantity < $diff)) {
                                    $pname = $product ? $product->product_name : 'Unknown';
                                    throw new \Exception("Gagal: Stok produk '{$pname}' tidak cukup untuk penambahan qty.");
                                }

                                $currentItems[$productId]->update([
                                    'quantity' => $requestedQty,
                                    'price_per_unit' => $price,
                                    'subtotal' => $subtotal,
                                ]);
                            } else {
                                if (!$stockRecord || $stockRecord->stock_quantity < $requestedQty) {
                                     throw new \Exception("Stok tidak cukup.");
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
                    
                    // Recalculate total amount order
                    $finalTotal = $order->items()->sum('subtotal');
                    $order->update(['total_amount' => $finalTotal]);
                }
            }
            // ==========================================
            // FIX: JIKA ADMIN MENOLAK PERUBAHAN
            // ==========================================
            elseif ($newStatus === 'rejected') {
                $alasan = $validated['admin_notes'] ?: 'Ditolak oleh Admin tanpa catatan spesifik.';
                $reqFormat = "REQ-" . str_pad($changeRequest->request_id, 4, '0', STR_PAD_LEFT);
                
                // Suntikkan catatan penolakan ke dalam Sales Order agar staf Sales tahu
                $order->update([
                    'notes' => $order->notes . "\n\n[Sistem: Pengajuan Perubahan dari Klien ($reqFormat) telah DITOLAK. Alasan: $alasan]"
                ]);
            }

            DB::commit();

            return redirect()
                ->route('admin.order-change-requests.index')
                ->with('success', 'Permintaan perubahan pesanan berhasil di-' . $newStatus . '.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses permintaan: ' . $e->getMessage());
        }
    }
}