<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Carbon\Carbon;

class SalesOrderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-sales-orders', only: ['index', 'show', 'printOrder']),
            new Middleware('can:create-sales-orders', only: ['create', 'store']),
            new Middleware('can:edit-sales-orders', only: ['edit', 'update', 'cancel']),
        ];
    }
    
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);
        $user = Auth::user();

        $query = Order::with(['client', 'sales'])->where('order_source', 'sales');

        $tab = $request->get('tab', 'active');
        if ($tab === 'cancelled') {
            $query->where('status', 'rejected');
        } else {
            $query->where('status', '!=', 'rejected');
        }

        if ($user->hasRole('sales')) {
            $query->where('user_id_sales', $user->user_id);
        }

        $uniqueDatesQuery = Order::where('order_source', 'sales');
        if ($tab === 'cancelled') {
            $uniqueDatesQuery->where('status', 'rejected');
        } else {
            $uniqueDatesQuery->where('status', '!=', 'rejected');
        }
        
        if ($user->hasRole('sales')) {
            $uniqueDatesQuery->where('user_id_sales', $user->user_id);
        }

        $uniqueDates = $uniqueDatesQuery
            ->select(DB::raw("DATE_FORMAT(order_date, '%Y-%m') as ym"))
            ->distinct()
            ->orderBy('ym', 'desc')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->ym => Carbon::createFromFormat('Y-m', $item->ym)->isoFormat('MMMM YYYY')];
            });

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('client', function ($q) use ($search) {
                      $q->where('client_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date')) {
            try {
                $date = Carbon::createFromFormat('Y-m', $request->date);
                $query->whereYear('order_date', $date->year)
                      ->whereMonth('order_date', $date->month);
            } catch (\Exception $e) {}
        }

        if ($request->filled('status_filter') && $tab !== 'cancelled') {
             $query->where('status', $request->status_filter);
        }

        $sort = $request->get('sort', 'terbaru');
        switch ($sort) {
            case 'terlama':
                $query->orderBy('order_date', 'asc')->orderBy('order_id', 'asc');
                break;
            case 'klien_az':
                $query->join('clients', 'orders.client_id', '=', 'clients.client_id')
                      ->orderBy('clients.client_name', 'asc')
                      ->select('orders.*'); 
                break;
            case 'klien_za':
                $query->join('clients', 'orders.client_id', '=', 'clients.client_id')
                      ->orderBy('clients.client_name', 'desc')
                      ->select('orders.*');
                break;
            default:
                $query->orderBy('order_date', 'desc')->orderBy('order_id', 'desc');
                break;
        }

        $orders = $query->paginate(15)->appends($request->query());

        return view('admin.sales_orders.index', compact('orders', 'uniqueDates', 'tab'));
    }

    public function create(): View
    {
        Gate::authorize('create', Order::class);
        $clients = Client::orderBy('client_name')->get();
        $products = Product::where('is_active', true)->orderBy('product_name')->get(); 
        $salesUsers = User::getAvailableSales(); 

        return view('admin.sales_orders.create', compact('clients', 'products', 'salesUsers'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Order::class);

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'order_date' => 'required|date',
            'sales_id' => 'nullable|exists:users,user_id',
            'notes' => 'nullable|string',
            'products' => 'required|array|min:1', 
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01', 
        ]);

        try {
            DB::beginTransaction();

            $order = new Order();
            $order->client_id = $validated['client_id'];
            $order->order_date = $validated['order_date'];
            $order->notes = $validated['notes'] ?? null;
            
            $order->user_id_sales = $validated['sales_id'] ?? null;
            $order->order_number = Order::generateOrderNumber($order->user_id_sales);
            
            $order->status = 'pending';
            $order->order_source = 'sales';
            $order->total_amount = 0;
            $order->save();

            $totalAmount = 0;

            foreach ($validated['products'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                $price = $product->selling_price; 
                $subtotal = $itemData['quantity'] * $price;
                $totalAmount += $subtotal;

                OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $price,
                    'subtotal' => $subtotal,
                ]);
            }

            $order->update(['total_amount' => $totalAmount]);

            DB::commit();

            return redirect()
                ->route('admin.sales-orders.show', $order->order_id)
                ->with('success', 'Pesanan Penjualan berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->with('error', 'Gagal membuat pesanan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['client', 'sales', 'items.product']); 

        return view('admin.sales_orders.show', compact('order'));
    }

    public function edit(Order $order): View
    {
        Gate::authorize('update', $order);
        
        if ($order->status !== 'pending') {
            abort(403, 'Pesanan yang sudah diproses tidak dapat diedit.');
        }
        
        $order->load(['items.product']);
        
        $clients = Client::all();
        $products = Product::where('is_active', true)->get();
        $salesUsers = User::getAvailableSales();
        
        return view('admin.sales_orders.edit', compact('order', 'clients', 'products', 'salesUsers'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);
        
        if ($order->status !== 'pending') {
            return back()->with('error', 'Pesanan yang sudah diproses tidak dapat diedit.');
        }

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'order_date' => 'required|date',
            'sales_id' => 'nullable|exists:users,user_id',
            'notes' => 'nullable|string',
            'products' => 'required|array|min:1', 
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
        ]);

        try {
            DB::beginTransaction();
            
            // =======================================================================
            // FIX BUG 1062: GENERATE ULANG NOMOR SO JIKA SALES BERUBAH
            // =======================================================================
            $newSalesId = $validated['sales_id'] ?? null;
            $oldSalesId = $order->user_id_sales;

            if ($newSalesId != $oldSalesId) {
                // Karena berganti grup counter, minta nomor baru ke database
                $newOrderNumber = Order::generateOrderNumber($newSalesId);
            } else {
                $newOrderNumber = $order->order_number;
            }
            // =======================================================================
            
            $oldNotes = $order->notes ?? '';
            preg_match_all('/\[Sistem:.*?\]/s', $oldNotes, $matches);
            $systemLogs = $matches[0] ?? [];
            
            $finalNotes = $validated['notes'] ?? '';
            if (count($systemLogs) > 0) {
                $finalNotes .= "\n\n" . implode("\n\n", $systemLogs);
            }

            $updateData = [
                'order_number' => $newOrderNumber,
                'client_id' => $validated['client_id'],
                'user_id_sales' => $newSalesId, 
                'order_date' => $validated['order_date'],
                'notes' => trim($finalNotes),
            ];

            $order->update($updateData);
            $order->items()->delete();
            
            $totalAmount = 0;
            foreach ($validated['products'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                $price = $product->selling_price; 
                $subtotal = $itemData['quantity'] * $price;
                $totalAmount += $subtotal;

                OrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $price,
                    'subtotal' => $subtotal,
                ]);
            }

            $order->update(['total_amount' => $totalAmount]);
            DB::commit();

            return redirect()
                ->route('admin.sales-orders.index')
                ->with('success', 'Pesanan Penjualan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->with('error', 'Gagal mengupdate pesanan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function cancel(Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);
        
        if ($order->status !== 'pending') {
            return back()->with('error', 'Hanya pesanan dengan status Pending yang dapat dibatalkan.');
        }

        try {
            DB::beginTransaction();

            $order->update([
                'status' => 'rejected',
                'notes'  => $order->notes . "\n[Sistem: Dibatalkan Manual oleh Admin pada " . now()->format('d-m-Y H:i') . "]"
            ]);

            DB::commit();
            return redirect()->route('admin.sales-orders.show', $order->order_id)
                ->with('success', 'Pesanan berhasil dibatalkan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan pesanan: ' . $e->getMessage());
        }
    }
}