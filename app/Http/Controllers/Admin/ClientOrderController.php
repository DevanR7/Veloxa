<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Product;
use App\Models\ClientOrder;
use App\Models\ClientOrderItem;
use App\Models\User;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ClientOrderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-client-orders', only: ['index', 'show', 'printOrder']),
            new Middleware('can:create-client-orders', only: ['create', 'store']),
            new Middleware('can:edit-client-orders', only: ['edit', 'update', 'cancel']),
        ];
    }
    
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ClientOrder::class);
        $user = Auth::user();

        $query = ClientOrder::with(['client', 'salesperson'])->where('order_source', 'sales');

        $tab = $request->get('tab', 'active');
        if ($tab === 'cancelled') {
            $query->where('status', 'rejected');
        } else {
            $query->where('status', '!=', 'rejected');
        }

        if ($user->hasRole(['sales', 'sales_executive', 'branch_sales'])) {
            $employeeId = $user->employee ? $user->employee->id : null;
            $query->where('employee_id_sales', $employeeId);
        }

        $uniqueDatesQuery = ClientOrder::where('order_source', 'sales');
        if ($tab === 'cancelled') {
            $uniqueDatesQuery->where('status', 'rejected');
        } else {
            $uniqueDatesQuery->where('status', '!=', 'rejected');
        }
        
        if ($user->hasRole(['sales', 'sales_executive', 'branch_sales'])) {
            $employeeId = $user->employee ? $user->employee->id : null;
            $uniqueDatesQuery->where('employee_id_sales', $employeeId);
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

        return Inertia::render('ClientOrders/Index', [
            'orders' => $orders,
            'uniqueDates' => $uniqueDates,
            'tab' => $tab,
            'filters' => $request->only(['search', 'date', 'status_filter', 'sort'])
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', ClientOrder::class);
        $clients = Client::orderBy('client_name')->get();
        $products = Product::with(['unit'])->where('is_active', true)->orderBy('product_name')->get()->each->append(['selling_price']); 
        $salesUsers = Employee::getAvailableSales();

        return Inertia::render('ClientOrders/Create', [
            'clients' => $clients,
            'products' => $products,
            'salesUsers' => $salesUsers
        ]);
    }

    public function predictNumber(Request $request)
    {
        Gate::authorize('create', ClientOrder::class);
        $date = $request->get('order_date') ?: now();
        $salesId = $request->get('sales_id');
        
        $predictedNumber = ClientOrder::generateOrderNumber($salesId, $date);
        
        return response()->json([
            'predicted_number' => $predictedNumber
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ClientOrder::class);

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'order_date' => 'required|date',
            'sales_id' => 'nullable|exists:employees,id',
            'notes' => 'nullable|string',
            'products' => 'required|array|min:1', 
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01', 
            'products.*.selling_price' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $order = new ClientOrder();
            $order->client_id = $validated['client_id'];
            $order->order_date = $validated['order_date'];
            $order->notes = $validated['notes'] ?? null;
            
            if (Auth::user()->hasRole(['sales', 'sales_executive', 'branch_sales'])) {
                $order->employee_id_sales = Auth::user()->employee ? Auth::user()->employee->id : null;
            } else {
                $order->employee_id_sales = $validated['sales_id'] ?? null;
            }

            if (Auth::user()->branch_id !== null) {
                $order->branch_id = Auth::user()->branch_id;
            } elseif ($order->employee_id_sales) {
                $salesEmployee = Employee::find($order->employee_id_sales);
                $order->branch_id = $salesEmployee ? $salesEmployee->branch_id : null;
            } else {
                $order->branch_id = null;
            }

            $order->order_number = ClientOrder::generateOrderNumber($order->employee_id_sales, $order->order_date);
            
            $order->status = 'pending';
            $order->order_source = 'sales';
            $order->total_amount = 0;
            
            // Check Credit Limit Later
            $order->save();

            $totalAmount = 0;

            foreach ($validated['products'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                $price = $itemData['selling_price']; 
                $subtotal = $itemData['quantity'] * $price;
                $totalAmount += $subtotal;

                ClientOrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $price,
                    'subtotal' => $subtotal,
                ]);
            }

            // Credit Limit Check (Hard Block 100%)
            $client = Client::find($validated['client_id']);
            if ($client && $client->has_credit_limit && $client->credit_limit > 0) {
                $exposure = $client->getCreditExposure();
                if (($exposure + $totalAmount) > $client->credit_limit) {
                    $order->status = 'pending_review';
                    $order->notes = ($order->notes ? $order->notes . "\n\n" : "") . "[Sistem: Pesanan DIBLOKIR otomatis karena estimasi eksposur kredit (Rp " . number_format($exposure + $totalAmount, 2, ',', '.') . ") melebihi Limit Kredit (Rp " . number_format($client->credit_limit, 2, ',', '.') . "). Menunggu Persetujuan Manajer.]";
                }
            }

            $order->update([
                'total_amount' => $totalAmount,
                'status' => $order->status,
                'notes' => $order->notes
            ]);

            DB::commit();

            return redirect()
                ->route('admin.client-orders.show', $order->order_id)
                ->with('success', 'Pesanan Penjualan berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->with('error', 'Gagal membuat pesanan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function show(ClientOrder $order): Response
    {
        Gate::authorize('view', $order);
        $order->load(['client', 'salesperson', 'items.product.unit']); 

        if ($order->status === 'rejected') {
            $order->load('cancellationLog.user');
        }

        return Inertia::render('ClientOrders/Show', [
            'order' => $order
        ]);
    }

    public function edit(ClientOrder $order): Response
    {
        Gate::authorize('update', $order);
        
        if ($order->status !== 'pending') {
            abort(403, 'Pesanan yang sudah diproses tidak dapat diedit.');
        }
        
        $order->load(['items.product']);
        
        $clients = Client::all();
        $products = Product::with(['unit'])->where('is_active', true)->get()->each->append(['selling_price']);
        $salesUsers = Employee::getAvailableSales();
        
        return Inertia::render('ClientOrders/Edit', [
            'order' => $order,
            'clients' => $clients,
            'products' => $products,
            'salesUsers' => $salesUsers
        ]);
    }

    public function update(Request $request, ClientOrder $order): RedirectResponse
    {
        Gate::authorize('update', $order);
        
        if ($order->status !== 'pending') {
            return back()->with('error', 'Pesanan yang sudah diproses tidak dapat diedit.');
        }

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'order_date' => 'required|date',
            'sales_id' => 'nullable|exists:employees,id',
            'notes' => 'nullable|string',
            'products' => 'required|array|min:1', 
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'products.*.selling_price' => 'required|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();
            
            if (Auth::user()->hasRole(['sales', 'sales_executive', 'branch_sales'])) {
                $newSalesId = Auth::user()->employee ? Auth::user()->employee->id : null;
            } else {
                $newSalesId = $validated['sales_id'] ?? null;
            }
            $oldSalesId = $order->employee_id_sales;

            $newOrderDate = \Carbon\Carbon::parse($validated['order_date']);
            $oldOrderDate = \Carbon\Carbon::parse($order->order_date);
            
            $dateChanged = ($newOrderDate->format('Y-m') !== $oldOrderDate->format('Y-m'));
            $salesChanged = ($newSalesId != $oldSalesId);

            if ($salesChanged || $dateChanged) {
                $newOrderNumber = ClientOrder::generateOrderNumber($newSalesId, $newOrderDate);
            } else {
                $newOrderNumber = $order->order_number;
            }
            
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
                'employee_id_sales' => $newSalesId, 
                'order_date' => $validated['order_date'],
                'notes' => trim($finalNotes),
            ];

            $order->update($updateData);
            $order->items()->delete();
            
            $totalAmount = 0;
            foreach ($validated['products'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                $price = $itemData['selling_price']; 
                $subtotal = $itemData['quantity'] * $price;
                $totalAmount += $subtotal;

                ClientOrderItem::create([
                    'order_id' => $order->order_id,
                    'product_id' => $itemData['product_id'],
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $price,
                    'subtotal' => $subtotal,
                ]);
            }

            // Credit Limit Check (Hard Block 100%)
            $client = Client::find($validated['client_id']);
            $finalStatus = $order->status;
            $finalNotesStr = $finalNotes;
            
            if ($client && $client->has_credit_limit && $client->credit_limit > 0) {
                // Ignore current order's old amount in exposure since it's being updated
                // The new totalAmount is added. Actually, getCreditExposure will sum ALL orders
                // including this one (since we haven't updated total_amount yet? Wait, getCreditExposure 
                // reads from DB. The DB still has the old `total_amount` for this order.
                // It's safer to subtract old total_amount, then add new totalAmount)
                $oldAmount = $order->total_amount;
                $exposure = $client->getCreditExposure() - $oldAmount;
                
                if (($exposure + $totalAmount) > $client->credit_limit) {
                    $finalStatus = 'pending_review';
                    $finalNotesStr = ($finalNotes ? $finalNotes . "\n\n" : "") . "[Sistem: Pesanan DIBLOKIR otomatis karena estimasi eksposur kredit (Rp " . number_format($exposure + $totalAmount, 2, ',', '.') . ") melebihi Limit Kredit (Rp " . number_format($client->credit_limit, 2, ',', '.') . "). Menunggu Persetujuan Manajer.]";
                } else if ($finalStatus === 'pending_review') {
                    // If it was pending_review but now it's fine (e.g. quantity reduced), revert to pending
                    $finalStatus = 'pending';
                }
            }

            $order->update([
                'total_amount' => $totalAmount,
                'status' => $finalStatus,
                'notes' => $finalNotesStr
            ]);
            DB::commit();

            return redirect()
                ->route('admin.client-orders.index')
                ->with('success', 'Pesanan Penjualan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->with('error', 'Gagal mengupdate pesanan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function cancel(Request $request, ClientOrder $order): RedirectResponse
    {
        Gate::authorize('update', $order);
        
        if ($order->status !== 'pending') {
            return back()->with('error', 'Hanya pesanan dengan status Pending yang dapat dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        try {
            DB::beginTransaction();

            ClientOrder::cancelDocument($order, 'order_number', $request->cancel_reason);
            $order->update([
                'status' => 'rejected',
                'notes'  => $order->notes . "\n[Sistem: Dibatalkan Manual oleh Admin pada " . now()->format('d-m-Y H:i') . "]"
            ]);

            DB::commit();
            return redirect()->route('admin.client-orders.show', $order->order_id)
                ->with('success', 'Pesanan berhasil dibatalkan (Void).');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan pesanan: ' . $e->getMessage());
        }
    }

    public function forceDestroy(ClientOrder $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        if ($order->status !== 'rejected') {
            return back()->with('error', 'Hanya pesanan yang sudah Ditolak/Batal yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            ClientOrder::forceDestroyDocument($order, 'order_number');
            $order->items()->delete();
            $order->changeRequests()->delete();
            $order->forceDelete();

            DB::commit();
            return redirect()->route('admin.client-orders.index')
                ->with('success', 'Pesanan dihapus permanen dari database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus permanen: ' . $e->getMessage());
        }
    }
}
