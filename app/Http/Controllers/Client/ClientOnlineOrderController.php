<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientOrder;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class ClientOnlineOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $client = Client::findOrFail(session('active_client_id'));
        $query = $client->orders()->where('order_source', 'client');

        $uniqueDates = $client->orders()
            ->select(DB::raw("DATE_FORMAT(order_date, '%Y-%m') as ym"))
            ->distinct()
            ->orderBy('ym', 'desc')
            ->get()
            ->mapWithKeys(fn($item) => [
                $item->ym => Carbon::createFromFormat('Y-m', $item->ym)->isoFormat('MMMM YYYY'),
            ]);

        if ($request->filled('search')) {
            $query->where('order_number', 'like', "%{$request->search}%");
        }
        if ($request->filled('date_filter')) {
            try {
                $date = Carbon::createFromFormat('Y-m', $request->date_filter);
                $query->whereYear('order_date', $date->year)->whereMonth('order_date', $date->month);
            } catch (\Exception $e) {}
        }
        if ($request->filled('status_filter')) {
            $query->where('status', $request->status_filter);
        }
        if ($request->filled('source_filter')) {
            $query->where('order_source', $request->source_filter);
        }
        $sort = $request->get('sort', 'terbaru');
        match ($sort) {
            'terlama'     => $query->orderBy('order_date', 'asc'),
            'amount_asc'  => $query->orderBy('total_amount', 'asc'),
            'amount_desc' => $query->orderBy('total_amount', 'desc'),
            default       => $query->orderBy('order_date', 'desc'),
        };

        $myOrders = $query->paginate(15)->appends($request->query());
        
        $statusCounts = $client->orders()
            ->where('order_source', 'client')
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        return Inertia::render('Client/ClientOrders/Index', [
            'myOrders' => $myOrders,
            'uniqueDates' => $uniqueDates,
            'statusCounts' => $statusCounts,
            'hasBranch' => !empty($client->branch_id),
            'filters' => $request->only(['search', 'date_filter', 'status_filter', 'source_filter', 'sort'])
        ]);
    }

    public function show(ClientOrder $order): Response|RedirectResponse
    {
        if ($order->client_id !== session('active_client_id')) {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak ditemukan.');
        }
        $order->load(['items.product', 'salesperson', 'changeRequests.items.product', 'changeRequests.processor']);
        return Inertia::render('Client/ClientOrders/Show', [
            'order' => $order
        ]);
    }

    public function create(): Response|RedirectResponse
    {
        $clientId = session('active_client_id');
        $client = $clientId ? Client::find($clientId) : null;

        if (!$client || !$client->branch_id) {
            return redirect()->route('client.client-orders.index')
                ->with('error', 'Profil perusahaan Anda belum dilengkapi dengan data Cabang. Silakan hubungi Admin untuk penataan cabang agar Anda dapat melakukan pemesanan online.');
        }

        $branch = $client->branch;
        $sourceBranchId = $branch ? ($branch->inventory_source_branch_id ?? $branch->id) : $client->branch_id;

        // Query produk yang memiliki stok > 0 di cabang sumber persediaan Klien
        $products = Product::whereHas('stocks', function($query) use ($sourceBranchId) {
                if ($sourceBranchId) {
                    $query->where('branch_id', $sourceBranchId);
                }
                $query->where('stock_quantity', '>', 0)
                      ->whereNotNull('selling_price');
            })
            ->with(['unit'])
            ->orderBy('product_name')
            ->get()
            ->map(function ($p) {
                return [
                    'product_id' => $p->product_id,
                    'product_code' => $p->product_code,
                    'product_name' => $p->product_name,
                    'unit_name' => $p->unit ? $p->unit->name : 'Unit',
                    'selling_price' => (float) $p->selling_price,
                    'stock_quantity' => (float) $p->stock_quantity,
                ];
            });
            
        return Inertia::render('Client/ClientOrders/Create', [
            'products' => $products
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Sanitasi koma ke titik untuk kuantitas
        $inputData = $request->all();
        if (isset($inputData['products']) && is_array($inputData['products'])) {
            foreach ($inputData['products'] as $key => $item) {
                if (isset($item['quantity'])) {
                    $inputData['products'][$key]['quantity'] = str_replace(',', '.', $item['quantity']);
                }
            }
            $request->replace($inputData);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
        ]);

        $client = Client::findOrFail(session('active_client_id'));
        $itemsDataForOrder = [];
        if (!$client->branch_id) {
            return back()->with('error', 'Profil perusahaan Anda belum dilengkapi dengan data Cabang. Silakan hubungi tim kami untuk melengkapi data agar Anda dapat melakukan pemesanan.');
        }

        $branch = $client->branch;
        $branchId = $client->branch_id;
        $sourceBranchId = $branch ? ($branch->inventory_source_branch_id ?? $branch->id) : $branchId;

        try {
            DB::beginTransaction();
            $totalAmount = 0;

            foreach ($validated['products'] as $productData) {
                $product = Product::find($productData['product_id']);
                if (!$product) throw new \Exception("Produk tidak valid.");

                $stockRecord = ProductStock::where('product_id', $product->product_id)
                    ->where('branch_id', $sourceBranchId)
                    ->lockForUpdate()
                    ->first();

                $reqQty = (float)$productData['quantity'];
                if (!$stockRecord || (float)$stockRecord->stock_quantity < $reqQty) {
                    $sisa = $stockRecord ? floatval($stockRecord->stock_quantity) : 0;
                    throw new \Exception("Stok produk '{$product->product_name}' tidak mencukupi (Sisa: {$sisa}).");
                }

                $price = $stockRecord->selling_price ?? 0;
                $subtotal = $reqQty * $price;
                $totalAmount += $subtotal;

                $itemsDataForOrder[] = [
                    'product_id' => $product->product_id,
                    'quantity' => $reqQty,
                    'price_per_unit' => $price,
                    'subtotal' => $subtotal,
                ];
            }

            $order = $client->orders()->create([
                'branch_id' => $branchId, 
                'order_number' => 'DRAFT-' . now()->format('YmdHis'), 
                'employee_id_sales' => $client->employee_id_sales,
                'order_date' => now(), // Sementara
                'notes' => $validated['notes'] ?? null,
                'total_amount' => $totalAmount,
                'status' => 'draft',
                'order_source' => 'client',
            ]);

            $order->items()->createMany($itemsDataForOrder);

            DB::commit();

            return redirect()->route('client.client-orders.show', $order->order_id)
                ->with('success', 'Draft pesanan berhasil dibuat. Silakan tinjau dan klik "Ajukan Pemesanan".');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat draft pesanan: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(ClientOrder $order): Response|RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || !in_array($order->status, ['draft', 'revision_requested'])) {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak dapat diedit.');
        }

        $order->load(['items.product.unit']);

        $hqBranch = Branch::where('is_hq', true)->first();
        $hqBranchId = $hqBranch ? $hqBranch->id : null;

        $products = Product::whereHas('stocks', function($query) use ($hqBranchId) {
                if ($hqBranchId) {
                    $query->where('branch_id', $hqBranchId);
                }
                $query->where('stock_quantity', '>', 0)
                      ->whereNotNull('selling_price');
            })
            ->with(['unit'])
            ->orderBy('product_name')
            ->get()
            ->map(function ($p) {
                return [
                    'product_id' => $p->product_id,
                    'product_code' => $p->product_code,
                    'product_name' => $p->product_name,
                    'unit_name' => $p->unit ? $p->unit->name : 'Unit',
                    'selling_price' => (float) $p->selling_price,
                    'stock_quantity' => (float) $p->stock_quantity,
                ];
            });
            
        return Inertia::render('Client/ClientOrders/Edit', [
            'products' => $products,
            'order' => $order
        ]);
    }

    public function update(Request $request, ClientOrder $order): RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || !in_array($order->status, ['draft', 'revision_requested'])) {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak valid untuk diedit.');
        }

        $inputData = $request->all();
        if (isset($inputData['products']) && is_array($inputData['products'])) {
            foreach ($inputData['products'] as $key => $item) {
                if (isset($item['quantity'])) {
                    $inputData['products'][$key]['quantity'] = str_replace(',', '.', $item['quantity']);
                }
            }
            $request->replace($inputData);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
        ]);

        $hqBranchId = $order->branch_id;

        try {
            DB::beginTransaction();
            
            // Hapus items lama
            $order->items()->delete();
            
            $totalAmount = 0;
            $itemsDataForOrder = [];

            foreach ($validated['products'] as $productData) {
                $product = Product::find($productData['product_id']);
                if (!$product) throw new \Exception("Produk tidak valid.");

                $stockRecord = ProductStock::where('product_id', $product->product_id)
                    ->where('branch_id', $hqBranchId)
                    ->lockForUpdate()
                    ->first();

                $reqQty = (float)$productData['quantity'];
                if (!$stockRecord || (float)$stockRecord->stock_quantity < $reqQty) {
                    $sisa = $stockRecord ? floatval($stockRecord->stock_quantity) : 0;
                    throw new \Exception("Stok produk '{$product->product_name}' tidak mencukupi (Sisa: {$sisa}).");
                }

                $price = $stockRecord->selling_price ?? 0;
                $subtotal = $reqQty * $price;
                $totalAmount += $subtotal;

                $itemsDataForOrder[] = [
                    'product_id' => $product->product_id,
                    'quantity' => $reqQty,
                    'price_per_unit' => $price,
                    'subtotal' => $subtotal,
                ];
            }

            $wasRevisionRequested = $order->status === 'revision_requested';

            $order->notes = $validated['notes'] ?? null;
            if ($wasRevisionRequested) {
                $order->status = 'pending_review';
                $order->original_items_snapshot = null;
                $order->appendSystemLog("Klien TELAH MEMPERBARUI PESANAN sesuai revisi Admin pada " . now()->format('d/m/Y H:i'));
            }
            $order->total_amount = $totalAmount;
            $order->save();

            $order->items()->createMany($itemsDataForOrder);

            DB::commit();

            $successMessage = $wasRevisionRequested
                ? 'Revisi pesanan berhasil disimpan dan diajukan kembali ke Admin.'
                : 'Draft pesanan berhasil diperbarui.';

            return redirect()->route('client.client-orders.show', $order->order_id)
                ->with('success', $successMessage);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui draft pesanan: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(ClientOrder $order): RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || $order->status !== 'draft') {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak valid untuk dihapus.');
        }

        try {
            DB::beginTransaction();
            // Do not delete items, so they are restored when the order is restored
            $order->delete();
            DB::commit();

            return redirect()->route('client.client-orders.index')->with('success', 'Draft pesanan berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus draft pesanan: ' . $e->getMessage());
        }
    }

    public function trashed(Request $request): Response
    {
        $client = Client::findOrFail(session('active_client_id'));
        $myOrders = $client->orders()
            ->where('order_source', 'client')
            ->where('status', 'draft')
            ->onlyTrashed()
            ->orderBy('deleted_at', 'desc')
            ->paginate(15);

        return Inertia::render('Client/ClientOrders/TrashedDrafts', [
            'myOrders' => $myOrders
        ]);
    }

    public function restore($id): RedirectResponse
    {
        $order = ClientOrder::onlyTrashed()
            ->where('client_id', session('active_client_id'))
            ->where('order_id', $id)
            ->firstOrFail();

        try {
            $order->restore();
            return back()->with('success', 'Draft pesanan berhasil dipulihkan.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memulihkan draft pesanan: ' . $e->getMessage());
        }
    }

    public function forceDelete($id): RedirectResponse
    {
        $order = ClientOrder::onlyTrashed()
            ->where('client_id', session('active_client_id'))
            ->where('order_id', $id)
            ->firstOrFail();

        try {
            DB::beginTransaction();
            $order->items()->delete();
            $order->forceDelete();
            DB::commit();

            return back()->with('success', 'Draft pesanan berhasil dihapus permanen.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus draft pesanan secara permanen: ' . $e->getMessage());
        }
    }

    public function submit(ClientOrder $order): RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || $order->status !== 'draft') {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak valid.');
        }

        try {
            DB::beginTransaction();
            
            $now = now();
            $order->status = 'pending_review';
            $order->order_date = $now;
            $order->order_number = ClientOrder::generateOrderNumber(
                salesUserId: null, 
                orderDate: $now, 
                orderSource: 'client', 
                branchId: $order->branch_id, 
                clientId: $order->client_id
            );
            $order->save();

            DB::commit();

            return redirect()->route('client.client-orders.show', $order->order_id)
                ->with('success', 'Pesanan berhasil diajukan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengajukan pesanan: ' . $e->getMessage());
        }
    }

    public function undoSubmit(ClientOrder $order): RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || $order->status !== 'pending_review') {
            return redirect()->route('client.client-orders.show', $order->order_id)->with('error', 'Pesanan tidak valid untuk dibatalkan.');
        }

        try {
            DB::beginTransaction();
            
            $order->status = 'draft';
            $order->order_number = 'DRAFT-' . now()->format('YmdHis');
            $order->appendSystemLog("Klien MEMBATALKAN PENGAJUAN pesanan dan mengembalikannya ke Draft pada " . now()->format('d/m/Y H:i'));
            $order->save();

            DB::commit();

            return redirect()->route('client.client-orders.show', $order->order_id)
                ->with('success', 'Pengajuan pesanan dibatalkan. Pesanan kembali ke status Draft.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan pengajuan: ' . $e->getMessage());
        }
    }

    public function rejectRevision(Request $request, ClientOrder $order): RedirectResponse
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        if ($order->client_id !== session('active_client_id') || $order->status !== 'revision_requested') {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak valid.');
        }

        try {
            DB::beginTransaction();
            
            // Kembalikan items ke snapshot asli jika ada
            if (!empty($order->original_items_snapshot)) {
                $order->items()->delete();
                $totalAmount = 0;
                $itemsToRestore = [];
                
                foreach ($order->original_items_snapshot as $item) {
                    $itemsToRestore[] = [
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price_per_unit' => $item['price_per_unit'],
                        'subtotal' => $item['subtotal'],
                    ];
                    $totalAmount += $item['subtotal'];
                }
                
                if (!empty($itemsToRestore)) {
                    $order->items()->createMany($itemsToRestore);
                }
                
                $order->total_amount = $totalAmount;
                $order->original_items_snapshot = null;
            }
            
            $order->status = 'pending_review';
            $order->appendSystemLog("Klien MENOLAK REVISI Admin dan mengembalikan pesanan ke bentuk semula pada " . now()->format('d/m/Y H:i') . ". Alasan: " . $request->reason);
            $order->save();

            DB::commit();

            return redirect()->route('client.client-orders.show', $order->order_id)
                ->with('success', 'Permintaan revisi ditolak. Pesanan dikembalikan ke rincian asli dan menunggu tinjauan ulang Admin.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses penolakan revisi: ' . $e->getMessage());
        }
    }
}
