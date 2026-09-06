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

class SalesOrderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-sales-orders', only: ['index', 'show', 'printOrder']),
            new Middleware('can:create-sales-orders', only: ['create', 'store']),
            new Middleware('can:edit-sales-orders', only: ['edit', 'update', 'cancel', 'submitOrder', 'revertToDraft']),
            new Middleware('can:approve-sales-orders', only: ['approve', 'unapprove']),
        ];
    }
    
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', ClientOrder::class);
        $user = Auth::user();
        $employeeId = $user->employee ? $user->employee->id : null;
        $isSalesRole = $user->hasRole(['sales', 'sales_executive', 'branch_sales']);
        $isAdminOrManager = $user->hasRole(['administrator', 'executive_admin', 'general_manager', 'operations_manager', 'branch_manager']) || $user->can('approve-sales-orders');

        $baseScope = function ($q) use ($employeeId, $isSalesRole) {
            $q->where('order_source', 'sales');
            if ($isSalesRole) {
                $q->where('employee_id_sales', $employeeId);
            }
        };

        $tab = $request->get('tab', 'all');
        $query = ClientOrder::with(['client', 'salesperson']);
        $baseScope($query);

        if ($tab === 'cancelled') {
            $query->where('status', 'rejected');
        } elseif ($tab === 'draft') {
            $query->where('status', 'draft');
            if (!$isAdminOrManager && !$isSalesRole) {
                $query->where('employee_id_sales', $employeeId);
            }
        } elseif ($tab === 'active') {
            $query->whereNotIn('status', ['rejected', 'draft']);
        } else {
            // tab === 'all': tampilkan semua status dokumen
            if (!$isAdminOrManager && !$isSalesRole) {
                $query->where(function ($q) use ($employeeId) {
                    $q->where('status', '!=', 'draft')
                      ->orWhere('employee_id_sales', $employeeId);
                });
            }
        }

        // Kalkulasi jumlah per tab untuk TabSwitcher badge counter
        $countQuery = function ($statusCondition = null) use ($baseScope, $isAdminOrManager, $isSalesRole, $employeeId) {
            $q = ClientOrder::query();
            $baseScope($q);
            if ($statusCondition === 'active') {
                $q->whereNotIn('status', ['rejected', 'draft']);
            } elseif ($statusCondition === 'draft') {
                $q->where('status', 'draft');
                if (!$isAdminOrManager && !$isSalesRole) {
                    $q->where('employee_id_sales', $employeeId);
                }
            } elseif ($statusCondition === 'cancelled') {
                $q->where('status', 'rejected');
            } elseif ($statusCondition === 'all') {
                if (!$isAdminOrManager && !$isSalesRole) {
                    $q->where(function ($sq) use ($employeeId) {
                        $sq->where('status', '!=', 'draft')
                          ->orWhere('employee_id_sales', $employeeId);
                    });
                }
            }
            return $q->count();
        };

        $counts = [
            'all' => $countQuery('all'),
            'active' => $countQuery('active'),
            'draft' => $countQuery('draft'),
            'cancelled' => $countQuery('cancelled'),
        ];

        // Summary Metric Cards (ERP Analytics)
        $metricScope = function ($q) use ($baseScope, $isAdminOrManager, $isSalesRole, $employeeId) {
            $baseScope($q);
            if (!$isAdminOrManager && !$isSalesRole) {
                $q->where(function ($sq) use ($employeeId) {
                    $sq->where('status', '!=', 'draft')
                      ->orWhere('employee_id_sales', $employeeId);
                });
            }
        };

        $baseMetricQuery = function () use ($metricScope) {
            $q = ClientOrder::query();
            $metricScope($q);
            return $q;
        };

        $metrics = [
            'totalOrders' => $baseMetricQuery()->count(),
            'totalAmount' => (float) $baseMetricQuery()->sum('total_amount'),
            'draftOrders' => $baseMetricQuery()->where('status', 'draft')->count(),
            'pendingOrders' => $baseMetricQuery()->whereIn('status', ['pending', 'pending_review'])->count(),
            'approvedOrders' => $baseMetricQuery()->whereIn('status', ['approved', 'invoiced'])->count(),
            'approvedAmount' => (float) $baseMetricQuery()->whereIn('status', ['approved', 'invoiced'])->sum('total_amount'),
        ];

        $uniqueDatesQuery = ClientOrder::query();
        $baseScope($uniqueDatesQuery);
        if ($tab === 'cancelled') {
            $uniqueDatesQuery->where('status', 'rejected');
        } elseif ($tab === 'draft') {
            $uniqueDatesQuery->where('status', 'draft');
            if (!$isAdminOrManager && !$isSalesRole) {
                $uniqueDatesQuery->where('employee_id_sales', $employeeId);
            }
        } elseif ($tab === 'active') {
            $uniqueDatesQuery->whereNotIn('status', ['rejected', 'draft']);
        } else {
            if (!$isAdminOrManager && !$isSalesRole) {
                $uniqueDatesQuery->where(function ($q) use ($employeeId) {
                    $q->where('status', '!=', 'draft')
                      ->orWhere('employee_id_sales', $employeeId);
                });
            }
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

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('date')) {
            try {
                $date = Carbon::createFromFormat('Y-m', $request->date);
                $query->whereYear('order_date', $date->year)
                      ->whereMonth('order_date', $date->month);
            } catch (\Exception $e) {}
        }

        if ($request->filled('status_filter')) {
            if ($tab === 'cancelled') {
                $query->where('status', 'rejected');
            } elseif ($tab === 'draft') {
                $query->where('status', 'draft');
            } else {
                $query->where('status', $request->status_filter);
            }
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

        $orders = $query->paginate(request('per_page', 15))->appends($request->query());
        $clients = Client::select('client_id', 'client_name')->where('is_active', true)->orderBy('client_name')->get();

        return Inertia::render('SalesOrders/Index', [
            'orders' => $orders,
            'uniqueDates' => $uniqueDates,
            'tab' => $tab,
            'counts' => $counts,
            'metrics' => $metrics,
            'clients' => $clients,
            'filters' => $request->only(['search', 'date', 'status_filter', 'sort', 'client_id', 'tab'])
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', ClientOrder::class);
        $clients = Client::where('is_active', true)->orderBy('client_name')->get();
        $products = Product::with(['unit'])->where('is_active', true)->orderBy('product_name')->get()->each->append(['selling_price']); 
        $salesUsers = Employee::getAvailableSales();

        return Inertia::render('SalesOrders/Create', [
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
        $clientId = $request->get('client_id');
        $branchId = Auth::user()->branch_id;

        if (!$branchId && $clientId) {
            $client = Client::find($clientId);
            $branchId = $client?->branch_id;
        }

        $predictedNumber = ClientOrder::generateOrderNumber(
            salesUserId: $salesId, 
            orderDate: $date, 
            orderSource: 'sales', 
            branchId: $branchId, 
            clientId: $clientId
        );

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
            'due_date' => 'nullable|date',
            'sales_id' => 'nullable|exists:employees,id',
            'serving_employee_id' => 'nullable|exists:employees,id',
            'primary_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'serving_commission_percentage' => 'nullable|numeric|min:0|max:100',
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
            $order->due_date = $validated['due_date'] ?? null;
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
                $client = Client::find($order->client_id);
                $order->branch_id = $client ? $client->branch_id : null;
            }

            $order->order_number = ClientOrder::generateOrderNumber(
                salesUserId: $order->employee_id_sales, 
                orderDate: $order->order_date, 
                orderSource: 'sales', 
                branchId: $order->branch_id, 
                clientId: $order->client_id
            );
            
            // Per request: all new sales orders must start as draft
            $order->status = 'draft';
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
            
            $order->serving_employee_id = $validated['serving_employee_id'] ?? null;
            $order->primary_commission_percentage = $validated['primary_commission_percentage'] ?? 100.00;
            $order->serving_commission_percentage = $validated['serving_commission_percentage'] ?? 0.00;
            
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
                ->route('admin.sales-orders.show', $order->order_id)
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
            $isAdminOrManager = $user->hasRole(['administrator', 'executive_admin', 'general_manager', 'operations_manager', 'branch_manager']) || $user->can('approve-sales-orders');
            if (!$isAdminOrManager) {
                $employeeId = $user->employee ? $user->employee->id : null;
                if ($order->employee_id_sales !== $employeeId) {
                    abort(403, 'Anda tidak diizinkan melihat draf milik pengguna lain.');
                }
            }
        }

        $order->load(['client', 'salesperson', 'servingSalesperson', 'items.product.unit', 'activities.user', 'changeRequests.items.product.unit', 'changeRequests.processor']); 

        if ($order->status === 'rejected') {
            $order->load('cancellationLog.user');
        }

        return Inertia::render('SalesOrders/Show', [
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
        
        return Inertia::render('SalesOrders/Edit', [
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
            'due_date' => 'nullable|date',
            'sales_id' => 'nullable|exists:employees,id',
            'serving_employee_id' => 'nullable|exists:employees,id',
            'primary_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'serving_commission_percentage' => 'nullable|numeric|min:0|max:100',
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
                'serving_employee_id' => $validated['serving_employee_id'] ?? $order->serving_employee_id,
                'primary_commission_percentage' => $validated['primary_commission_percentage'] ?? $order->primary_commission_percentage,
                'serving_commission_percentage' => $validated['serving_commission_percentage'] ?? $order->serving_commission_percentage,
                'order_date' => $validated['order_date'],
                'due_date' => $validated['due_date'] ?? null,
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
                ->route('admin.sales-orders.show', $order->order_id)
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

    public function revertToDraft(ClientOrder $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        if (!in_array($order->status, ['pending', 'pending_review'])) {
            return back()->with('error', 'Hanya order berstatus Pending atau Menunggu Review yang dapat ditarik kembali ke Draf.');
        }

        $order->update([
            'status' => 'draft',
            'notes' => trim(($order->notes ? $order->notes . "\n\n" : "") . "[Sistem: Pengajuan order dibatalkan (Tarik ke Draf) oleh " . Auth::user()->full_name . " pada " . now()->format('d/m/Y H:i') . "]")
        ]);

        return back()->with('success', "Order {$order->order_number} berhasil ditarik kembali ke status Draf.");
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
            return redirect()->route('admin.sales-orders.show', $order->order_id)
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
            return redirect()->route('admin.sales-orders.index')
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

        $html = view('admin.sales-orders.print', compact('order'))->render();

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
