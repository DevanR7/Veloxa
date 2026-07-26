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
        } elseif ($tab === 'draft') {
            $query->where('status', 'draft');
            $isAdminOrManager = $user->hasRole(['administrator', 'executive_admin', 'general_manager', 'operations_manager', 'branch_manager']) || $user->can('approve-client-orders');
            if (!$isAdminOrManager) {
                $employeeId = $user->employee ? $user->employee->id : null;
                $query->where('employee_id_sales', $employeeId);
            }
        } else {
            $query->whereNotIn('status', ['rejected', 'draft']);
        }

        if ($user->hasRole(['sales', 'sales_executive', 'branch_sales'])) {
            $employeeId = $user->employee ? $user->employee->id : null;
            $query->where('employee_id_sales', $employeeId);
        }

        $uniqueDatesQuery = ClientOrder::where('order_source', 'sales');
        if ($tab === 'cancelled') {
            $uniqueDatesQuery->where('status', 'rejected');
        } elseif ($tab === 'draft') {
            $uniqueDatesQuery->where('status', 'draft');
            $isAdminOrManager = $user->hasRole(['administrator', 'executive_admin', 'general_manager', 'operations_manager', 'branch_manager']) || $user->can('approve-client-orders');
            if (!$isAdminOrManager) {
                $employeeId = $user->employee ? $user->employee->id : null;
                $uniqueDatesQuery->where('employee_id_sales', $employeeId);
            }
        } else {
            $uniqueDatesQuery->whereNotIn('status', ['rejected', 'draft']);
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

        $isDraft = $request->boolean('is_draft');

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'order_date' => 'required|date',
            'sales_id' => 'nullable|exists:employees,id',
            'notes' => 'nullable|string',
            'subtotal' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'apply_disc_fee' => 'nullable|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'nullable|boolean',
            'rounding_discount_amount' => 'nullable|numeric',
            'use_custom_dpp_factor' => 'nullable|boolean',
            'custom_dpp_factor' => 'nullable|numeric',
            'taxable_amount' => 'nullable|numeric|min:0',
            'dpp' => 'nullable|numeric|min:0',
            'ppn' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'products' => $isDraft ? 'nullable|array' : 'required|array|min:1', 
            'products.*.product_id' => 'required_with:products|exists:products,product_id',
            'products.*.quantity' => 'required_with:products|numeric|min:0.01', 
            'products.*.selling_price' => 'required_with:products|numeric|min:0',
            'products.*.discounts' => 'nullable|array',
            'products.*.discounts.*.type' => 'nullable|string',
            'products.*.discounts.*.value' => 'nullable|numeric',
            'products.*.subtotal' => 'required_with:products|numeric',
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
            
            $order->status = $isDraft ? 'draft' : 'pending';
            $order->order_source = 'sales';
            
            $order->subtotal = $validated['subtotal'] ?? 0;
            $order->discount_percentage = $validated['discount_percentage'] ?? 0;
            $order->discount_amount = $validated['discount_amount'] ?? 0;
            $order->apply_disc_fee = $validated['apply_disc_fee'] ?? false;
            $order->disc_fee_percent = $validated['disc_fee_percent'] ?? null;
            $order->disc_fee_amount = $validated['disc_fee_amount'] ?? null;
            $order->apply_rounding_discount = $validated['apply_rounding_discount'] ?? false;
            $order->rounding_discount_amount = $validated['rounding_discount_amount'] ?? null;
            $order->use_custom_dpp_factor = $validated['use_custom_dpp_factor'] ?? false;
            $order->custom_dpp_factor = $validated['custom_dpp_factor'] ?? null;
            $order->taxable_amount = $validated['taxable_amount'] ?? null;
            $order->dpp = $validated['dpp'] ?? null;
            $order->ppn = $validated['ppn'] ?? null;
            
            $order->total_amount = $validated['total_amount'] ?? 0;
            
            $order->save();

            $totalAmount = $order->total_amount;

            if (!empty($validated['products'])) {
                foreach ($validated['products'] as $itemData) {
                    ClientOrderItem::create([
                        'order_id' => $order->order_id,
                        'product_id' => $itemData['product_id'],
                        'quantity' => $itemData['quantity'],
                        'price_per_unit' => $itemData['selling_price'],
                        'discounts' => $itemData['discounts'] ?? null,
                        'subtotal' => $itemData['subtotal'],
                    ]);
                }
            }

            // Credit Limit Check only if NOT draft
            if (!$isDraft) {
                $client = Client::where('client_id', $validated['client_id'])->lockForUpdate()->first();
                if ($client && $client->has_credit_limit && $client->credit_limit > 0) {
                    $exposure = $client->getCreditExposure();
                    if (($exposure + $totalAmount) > $client->credit_limit) {
                        $order->status = 'pending_review';
                        $order->notes = ($order->notes ? $order->notes . "\n\n" : "") . "[Sistem: Pesanan DIBLOKIR otomatis karena estimasi eksposur kredit (Rp " . number_format($exposure + $totalAmount, 2, ',', '.') . ") melebihi Limit Kredit (Rp " . number_format($client->credit_limit, 2, ',', '.') . "). Menunggu Persetujuan Manajer.]";
                    }
                }
            }

            $order->update([
                'total_amount' => $totalAmount,
                'status' => $order->status,
                'notes' => $order->notes
            ]);

            DB::commit();

            $message = $isDraft 
                ? 'Draf Pesanan Penjualan berhasil disimpan.' 
                : 'Pesanan Penjualan berhasil dibuat.';

            return redirect()
                ->route('admin.client-orders.show', $order->order_id)
                ->with('success', $message);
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

        // Isolasi draf: hanya pembuat (Sales terkait), pengguna role manajemen/admin, atau yang punya hak approve yang bisa melihat draf
        if ($order->status === 'draft') {
            $user = Auth::user();
            $isAdminOrManager = $user->hasRole(['administrator', 'executive_admin', 'general_manager', 'operations_manager', 'branch_manager']) || $user->can('approve-client-orders');
            if (!$isAdminOrManager) {
                $employeeId = $user->employee ? $user->employee->id : null;
                if ($order->employee_id_sales !== $employeeId) {
                    abort(403, 'Anda tidak diizinkan melihat draf milik pengguna lain.');
                }
            }
        }

        $order->load(['client', 'salesperson', 'items.product.unit', 'activities.user', 'changeRequests.items.product.unit', 'changeRequests.processor']); 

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
        
        if (!in_array($order->status, ['draft', 'pending', 'pending_review'])) {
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
        
        if (!in_array($order->status, ['draft', 'pending', 'pending_review'])) {
            return back()->with('error', 'Pesanan yang sudah diproses tidak dapat diedit.');
        }

        $isDraft = $request->boolean('is_draft');

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'order_date' => 'required|date',
            'sales_id' => 'nullable|exists:employees,id',
            'notes' => 'nullable|string',
            'subtotal' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'apply_disc_fee' => 'nullable|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'nullable|boolean',
            'rounding_discount_amount' => 'nullable|numeric',
            'use_custom_dpp_factor' => 'nullable|boolean',
            'custom_dpp_factor' => 'nullable|numeric',
            'taxable_amount' => 'nullable|numeric|min:0',
            'dpp' => 'nullable|numeric|min:0',
            'ppn' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'products' => $isDraft ? 'nullable|array' : 'required|array|min:1', 
            'products.*.product_id' => 'required_with:products|exists:products,product_id',
            'products.*.quantity' => 'required_with:products|numeric|min:0.01', 
            'products.*.selling_price' => 'required_with:products|numeric|min:0',
            'products.*.discounts' => 'nullable|array',
            'products.*.discounts.*.type' => 'nullable|string',
            'products.*.discounts.*.value' => 'nullable|numeric',
            'products.*.subtotal' => 'required_with:products|numeric',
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
                'subtotal' => $validated['subtotal'] ?? 0,
                'discount_percentage' => $validated['discount_percentage'] ?? 0,
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'apply_disc_fee' => $validated['apply_disc_fee'] ?? false,
                'disc_fee_percent' => $validated['disc_fee_percent'] ?? null,
                'disc_fee_amount' => $validated['disc_fee_amount'] ?? null,
                'apply_rounding_discount' => $validated['apply_rounding_discount'] ?? false,
                'rounding_discount_amount' => $validated['rounding_discount_amount'] ?? null,
                'use_custom_dpp_factor' => $validated['use_custom_dpp_factor'] ?? false,
                'custom_dpp_factor' => $validated['custom_dpp_factor'] ?? null,
                'taxable_amount' => $validated['taxable_amount'] ?? null,
                'dpp' => $validated['dpp'] ?? null,
                'ppn' => $validated['ppn'] ?? null,
                'total_amount' => $validated['total_amount'] ?? 0,
            ];

            $order->update($updateData);
            $order->items()->delete();
            
            if (!empty($validated['products'])) {
                foreach ($validated['products'] as $itemData) {
                    $product = Product::find($itemData['product_id']);
                    $price = $itemData['selling_price']; 
                    $subtotal = $itemData['subtotal'];

                    ClientOrderItem::create([
                        'order_id' => $order->order_id,
                        'product_id' => $itemData['product_id'],
                        'quantity' => $itemData['quantity'],
                        'price_per_unit' => $price,
                        'discounts' => $itemData['discounts'] ?? null,
                        'subtotal' => $subtotal,
                    ]);
                }
            }

            $calculatedTotal = $validated['total_amount'] ?? 0;
            $finalStatus = $isDraft ? 'draft' : 'pending';
            $finalNotesStr = $finalNotes;
            
            if (!$isDraft) {
                $client = Client::where('client_id', $validated['client_id'])->lockForUpdate()->first();
                if ($client && $client->has_credit_limit && $client->credit_limit > 0) {
                    $oldAmount = $order->total_amount;
                    $exposure = $client->getCreditExposure() - $oldAmount;
                    
                    if (($exposure + $calculatedTotal) > $client->credit_limit) {
                        $finalStatus = 'pending_review';
                        $finalNotesStr = ($finalNotes ? $finalNotes . "\n\n" : "") . "[Sistem: Pesanan DIBLOKIR otomatis karena estimasi eksposur kredit (Rp " . number_format($exposure + $calculatedTotal, 2, ',', '.') . ") melebihi Limit Kredit (Rp " . number_format($client->credit_limit, 2, ',', '.') . "). Menunggu Persetujuan Manajer.]";
                    }
                }
            }

            $order->update([
                'total_amount' => $calculatedTotal,
                'status' => $finalStatus,
                'notes' => $finalNotesStr
            ]);
            DB::commit();

            $message = $isDraft 
                ? 'Draf Pesanan Penjualan berhasil diperbarui.' 
                : 'Pesanan Penjualan berhasil diperbarui.';

            return redirect()
                ->route('admin.client-orders.show', $order->order_id)
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()
                ->with('error', 'Gagal mengupdate pesanan: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function submitOrder(ClientOrder $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        if ($order->status !== 'draft') {
            return back()->with('error', 'Hanya order berstatus Draf yang dapat diajukan.');
        }

        $order->update([
            'status' => 'pending',
            'notes' => trim(($order->notes ? $order->notes . "\n\n" : "") . "[Sistem: Order diajukan ke kantor oleh " . Auth::user()->full_name . " pada " . now()->format('d/m/Y H:i') . "]")
        ]);

        return back()->with('success', 'Order berhasil diajukan ke kantor.');
    }

    public function approve(ClientOrder $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        if (!in_array($order->status, ['draft', 'pending', 'pending_review'])) {
            return back()->with('error', 'Pesanan ini tidak dalam status yang dapat disetujui.');
        }

        $order->update([
            'status' => 'approved',
            'notes'  => trim(($order->notes ? $order->notes . "\n\n" : "") . "[Sistem: Disetujui oleh " . Auth::user()->full_name . " pada " . now()->format('d/m/Y H:i') . "]")
        ]);

        return back()->with('success', "Pesanan Penjualan {$order->order_number} berhasil disetujui.");
    }

    public function unapprove(ClientOrder $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        if ($order->status !== 'approved') {
            return back()->with('error', 'Hanya pesanan berstatus Disetujui (Approved) yang dapat dibatalkan persetujuannya.');
        }

        if ($order->status === 'invoiced' || $order->invoice_id) {
            return back()->with('error', 'Pesanan ini telah diterbitkan Nota Invoice. Batalkan Nota Invoice terlebih dahulu untuk membatalkan persetujuan.');
        }

        $order->update([
            'status' => 'pending',
            'notes'  => trim(($order->notes ? $order->notes . "\n\n" : "") . "[Sistem: Persetujuan dibatalkan (Unapproved) oleh " . Auth::user()->full_name . " pada " . now()->format('d/m/Y H:i') . "]")
        ]);

        return back()->with('success', "Persetujuan Pesanan Penjualan {$order->order_number} berhasil dibatalkan. Status kembali ke Pending.");
    }

    public function cancel(Request $request, ClientOrder $order): RedirectResponse
    {
        Gate::authorize('update', $order);
        
        if (!in_array($order->status, ['draft', 'pending', 'pending_review', 'approved'])) {
            return back()->with('error', 'Hanya pesanan berstatus Draf, Pending, atau Disetujui yang dapat dibatalkan.');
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

    public function printOrder(ClientOrder $order)
    {
        Gate::authorize('view', $order);

        $order->load(['client', 'salesperson', 'items.product.unit']);

        $html = view('admin.client-orders.print', compact('order'))->render();

        // Continuous form 9.5" x 5.5" (241.3mm x 139.7mm)
        $pdf = new \TCPDF('L', 'mm', [139.7, 241.3], true, 'UTF-8', false);
        $pdf->SetCreator('Veloxa ERP');
        $pdf->SetAuthor('Sistem ERP Veloxa');
        $pdf->SetTitle('Sales Order - ' . $order->order_number);
        $pdf->SetMargins(10, 8, 10);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetAutoPageBreak(TRUE, 8);
        $pdf->AddPage();
        $pdf->writeHTML($html, true, false, true, false, '');

        return response($pdf->Output('SO-' . $order->order_number . '.pdf', 'I'))
            ->header('Content-Type', 'application/pdf');
    }
}
