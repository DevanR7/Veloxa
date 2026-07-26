<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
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
        $client = Auth::guard('client')->user();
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
        $query->orderBy('order_date', $sort === 'terlama' ? 'asc' : 'desc');

        $myOrders = $query->paginate(15)->appends($request->query());

        return Inertia::render('Client/ClientOrders/Index', [
            'myOrders' => $myOrders,
            'uniqueDates' => $uniqueDates,
            'filters' => $request->only(['search', 'date_filter', 'status_filter', 'source_filter', 'sort'])
        ]);
    }

    public function show(ClientOrder $order): Response|RedirectResponse
    {
        if ($order->client_id !== Auth::guard('client')->id()) {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak ditemukan.');
        }
        $order->load(['items.product', 'salesperson', 'changeRequests.items.product', 'changeRequests.processor']);
        return Inertia::render('Client/ClientOrders/Show', [
            'order' => $order
        ]);
    }

    public function create(): Response
    {
        // Cari ID cabang Pusat (HQ) karena ini pesanan dari klien online
        $hqBranch = Branch::where('is_hq', true)->first();
        $hqBranchId = $hqBranch ? $hqBranch->id : null;

        // Query produk yang memiliki stok > 0 di cabang Pusat (HQ)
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

        $client = Auth::guard('client')->user();
        $itemsDataForOrder = [];
        
        $hqBranch = Branch::where('is_hq', true)->first();
        if (!$hqBranch) {
            $hqBranch = Branch::create([
                'name' => 'Kantor Pusat (HQ)',
                'code' => 'HQ',
                'is_hq' => true
            ]);
        }
        $hqBranchId = $hqBranch->id;

        try {
            DB::beginTransaction();
            $totalAmount = 0;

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

            $order = $client->orders()->create([
                'branch_id' => $hqBranchId, 
                'order_number' => 'DRAFT-' . strtoupper(uniqid()), 
                'salesperson_employee_id' => null,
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
        if ($order->client_id !== Auth::guard('client')->id() || $order->status !== 'draft') {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak dapat diedit karena status bukan draft.');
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
        if ($order->client_id !== Auth::guard('client')->id() || $order->status !== 'draft') {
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

            $order->notes = $validated['notes'] ?? null;
            $order->total_amount = $totalAmount;
            $order->save();

            $order->items()->createMany($itemsDataForOrder);

            DB::commit();

            return redirect()->route('client.client-orders.show', $order->order_id)
                ->with('success', 'Draft pesanan berhasil diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui draft pesanan: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(ClientOrder $order): RedirectResponse
    {
        if ($order->client_id !== Auth::guard('client')->id() || $order->status !== 'draft') {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak valid untuk dihapus.');
        }

        try {
            DB::beginTransaction();
            $order->items()->delete();
            $order->delete();
            DB::commit();

            return redirect()->route('client.client-orders.index')->with('success', 'Draft pesanan berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus draft pesanan: ' . $e->getMessage());
        }
    }

    public function submit(ClientOrder $order): RedirectResponse
    {
        if ($order->client_id !== Auth::guard('client')->id() || $order->status !== 'draft') {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak valid.');
        }

        try {
            DB::beginTransaction();
            
            $now = now();
            $order->status = 'pending_review';
            $order->order_date = $now;
            $order->order_number = ClientOrder::generateOrderNumber(null, $now);
            $order->save();

            DB::commit();

            return redirect()->route('client.client-orders.show', $order->order_id)
                ->with('success', 'Pesanan Anda berhasil diajukan dan masuk ke antrean Admin.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengajukan pesanan: ' . $e->getMessage());
        }
    }
}
