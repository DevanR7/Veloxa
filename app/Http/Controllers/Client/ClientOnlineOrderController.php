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
use Carbon\Carbon;

class ClientOnlineOrderController extends Controller
{
    public function index(Request $request): View
    {
        $client = Auth::guard('client')->user();
        $query = $client->orders()->where('order_source', 'client');

        $uniqueDates = $client->orders()
            ->where('order_source', 'client')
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

        $sort = $request->get('sort', 'terbaru');
        $query->orderBy('order_date', $sort === 'terlama' ? 'asc' : 'desc');

        $myOrders = $query->paginate(15)->appends($request->query());

        return view('client.client_online_orders.index', compact('myOrders', 'uniqueDates'));
    }

    public function show(ClientOrder $order): View|RedirectResponse
    {
        if ($order->client_id !== Auth::guard('client')->id() || $order->order_source !== 'client') {
            return redirect()->route('client.client-orders.index')->with('error', 'Pesanan tidak ditemukan.');
        }
        $order->load(['items.product']);
        return view('client.client_online_orders.show', compact('order'));
    }

    public function create(): View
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
            ->orderBy('product_name')
            ->get();
            
        return view('client.client_online_orders.create', compact('products'));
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
            'order_date' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:1000',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            // FIX DESIMAL: Gunakan numeric untuk mendukung desimal (1.5)
            'products.*.quantity' => 'required|numeric|min:0.01',
        ]);

        $client = Auth::guard('client')->user();
        $itemsDataForOrder = [];
        
        // SUNTIKAN WAJIB (FIX YATIM PIATU): Cari ID Cabang Pusat (HQ), jika tidak ada, buat otomatis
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

                // Validasi Stok dengan Float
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

            // SIMPAN KE DATABASE DENGAN CABANG HQ
            $order = $client->orders()->create([
                'branch_id' => $hqBranchId, // DIJAMIN TIDAK NULL AGAR TERBACA ADMIN
                'order_number' => ClientOrder::generateOrderNumber(null), 
                'salesperson_employee_id' => null,
                'order_date' => $validated['order_date'],
                'notes' => $validated['notes'],
                'total_amount' => $totalAmount,
                'status' => 'pending_review',
                'order_source' => 'client',
            ]);

            $order->items()->createMany($itemsDataForOrder);

            DB::commit();

            return redirect()->route('client.client-orders.index')
                ->with('success', 'Pesanan Anda berhasil dikirim dan masuk ke antrean Admin.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat pesanan: ' . $e->getMessage())->withInput();
        }
    }
}
