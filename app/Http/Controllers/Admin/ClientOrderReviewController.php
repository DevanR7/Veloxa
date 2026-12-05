<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientOrder;
use App\Models\Product;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use App\Http\Requests\Admin\ClientOrderReview\RejectClientOrderRequest;
use App\Http\Requests\Admin\ClientOrderReview\RequestRevisionClientOrderRequest;
use App\Http\Requests\Admin\ClientOrderReview\UpdateClientOrderRequest;

class ClientOrderReviewController extends Controller implements HasMiddleware
{   
    protected $accountingService;
    protected $accountingSettings;

    public function __construct(
        \App\Services\AccountingService $accountingService,
        \App\Services\AccountingSettingService $accountingSettings
    ) {
        $this->accountingService = $accountingService;
        $this->accountingSettings = $accountingSettings;
    }

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-client-orders', only: ['index', 'show']),
            new Middleware('can:approve-client-orders', only: ['approve', 'processToInvoice']),
            new Middleware('can:reject-client-orders', only: ['reject', 'requestRevision', 'edit', 'update']),
        ];
    }

    public function index(Request $request): Response
    {
        Gate::authorize('view-client-orders');
        $viewTab = $request->input('view', 'pending');
        
        $query = ClientOrder::withoutGlobalScopes()->whereNull('deleted_at')->with(['client']);

        if ($viewTab === 'pending') {
            $query->where('status', 'pending_review')->where('order_source', 'client');
        } elseif ($viewTab === 'approved') {
            $query->where('status', 'approved');
        } elseif ($viewTab === 'revision_requested') {
            $query->where('status', 'revision_requested');
        } elseif ($viewTab === 'credit_limit_block') {
            $query->where('status', 'pending_review')->where('order_source', 'sales');
        } else {
            $query->whereIn('status', ['invoiced', 'rejected', 'cancelled'])->where('order_source', 'client');
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('client', function ($subQ) use ($search) {
                      $subQ->where('client_name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('date_filter')) {
            try {
                $date = Carbon::createFromFormat('Y-m', $request->date_filter);
                $query->whereYear('order_date', $date->year)
                      ->whereMonth('order_date', $date->month);
            } catch (\Exception $e) {}
        }

        if ($viewTab === 'history' && $request->filled('status_filter') && in_array($request->status_filter, ['invoiced', 'rejected', 'cancelled'])) {
            $query->where('status', $request->status_filter);
        }

        $sort = $request->get('sort', 'terbaru');
        if ($sort === 'terlama') {
            $query->orderBy('order_date', 'asc')->orderBy('order_id', 'asc');
        } else {
            $query->orderBy('order_date', 'desc')->orderBy('order_id', 'desc');
        }

        $clientOrders = $query->paginate(request('per_page', 15))->appends($request->query());

        $uniqueDatesQuery = ClientOrder::withoutGlobalScopes()->whereNull('deleted_at');
        if ($viewTab === 'pending') {
            $uniqueDatesQuery->where('status', 'pending_review')->where('order_source', 'client');
        } elseif ($viewTab === 'approved') {
            $uniqueDatesQuery->where('status', 'approved');
        } elseif ($viewTab === 'revision_requested') {
            $uniqueDatesQuery->where('status', 'revision_requested');
        } elseif ($viewTab === 'credit_limit_block') {
            $uniqueDatesQuery->where('status', 'pending_review')->where('order_source', 'sales');
        } else {
            $uniqueDatesQuery->whereIn('status', ['invoiced', 'rejected', 'cancelled'])->where('order_source', 'client');
        }

        $uniqueDates = $uniqueDatesQuery
            ->select(DB::raw("DATE_FORMAT(order_date, '%Y-%m') as ym"))
            ->distinct()
            ->orderBy('ym', 'desc')
            ->get()
            ->mapWithKeys(fn($item) => [
                $item->ym => Carbon::createFromFormat('Y-m', $item->ym)->isoFormat('MMMM YYYY')
            ]);

        $countsAgg = ClientOrder::withoutGlobalScopes()
            ->whereNull('deleted_at')
            ->selectRaw("
                COUNT(CASE WHEN status = 'pending_review' AND order_source = 'client' THEN 1 END) as pending_count,
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_count,
                COUNT(CASE WHEN status = 'revision_requested' THEN 1 END) as revision_requested_count,
                COUNT(CASE WHEN status = 'pending_review' AND order_source = 'sales' THEN 1 END) as credit_limit_block_count,
                COUNT(CASE WHEN status IN ('invoiced', 'rejected', 'cancelled') AND order_source = 'client' THEN 1 END) as history_count,
                COUNT(CASE WHEN order_source = 'client' THEN 1 END) as total_client_orders
            ")
            ->first();

        $counts = [
            'pending' => (int) ($countsAgg->pending_count ?? 0),
            'approved' => (int) ($countsAgg->approved_count ?? 0),
            'revision_requested' => (int) ($countsAgg->revision_requested_count ?? 0),
            'credit_limit_block' => (int) ($countsAgg->credit_limit_block_count ?? 0),
            'history' => (int) ($countsAgg->history_count ?? 0),
        ];

        $metrics = [
            'total' => (int) ($countsAgg->total_client_orders ?? 0),
            'pending' => (int) ($countsAgg->pending_count ?? 0),
            'approved' => (int) ($countsAgg->approved_count ?? 0),
            'action_needed' => (int) (($countsAgg->revision_requested_count ?? 0) + ($countsAgg->credit_limit_block_count ?? 0)),
        ];

        return Inertia::render('ClientOrderReviews/Index', [
            'clientOrders' => $clientOrders,
            'viewTab' => $viewTab,
            'uniqueDates' => $uniqueDates,
            'counts' => $counts,
            'metrics' => $metrics,
            'filters' => $request->only(['search', 'date_filter', 'status_filter', 'sort'])
        ]);
    }

    public function show($id): Response|RedirectResponse
    {
        Gate::authorize('view-client-orders');
        
        $order = ClientOrder::withoutGlobalScopes()->where('order_id', $id)->firstOrFail();

        if (!in_array($order->order_source, ['client', 'sales'])) {
            return redirect()->route('admin.client-order-reviews.index')
                ->with('error', 'Pesanan ini tidak valid.');
        }

        $order->load(['client', 'items.product.unit', 'changeRequests.items.product.unit', 'changeRequests.processor']);

        return Inertia::render('ClientOrderReviews/Show', [
            'order' => $order
        ]);
    }

    public function approve($id): RedirectResponse
    {
        Gate::authorize('approve-client-orders');
        
        $order = ClientOrder::withoutGlobalScopes()->where('order_id', $id)->firstOrFail();

        if (!in_array($order->order_source, ['client', 'sales']) || $order->status !== 'pending_review') {
            return back()->with('error', 'Pesanan ini tidak dapat disetujui.');
        }

        $order->status = 'approved';
        $order->appendSystemLog("Pesanan telah DISETUJUI oleh " . \Illuminate\Support\Facades\Auth::user()->name . " pada " . now()->format('d/m/Y H:i') . ".");
        $order->save();

        $viewRoute = $order->order_source === 'sales' ? 'credit_limit_block' : 'pending';
        return redirect()->route('admin.client-order-reviews.index', ['view' => $viewRoute])
            ->with('success', "Pesanan {$order->order_number} berhasil disetujui.");
    }

    public function processToInvoice($id): RedirectResponse
    {
        Gate::authorize('approve-client-orders');
        
        $order = ClientOrder::withoutGlobalScopes()->where('order_id', $id)->firstOrFail();

        if ($order->status !== 'approved') {
            return back()->with('error', 'Pesanan belum disetujui atau sudah diproses ke invoice.');
        }

        $arAccountId = $this->accountingSettings->getAccountsReceivableId();
        $salesRevenueAccountId = $this->accountingSettings->getSalesRevenueId();
        $cogsAccountId = $this->accountingSettings->getCogsId();
        $inventoryAccountId = $this->accountingSettings->getInventoryId();

        if (!$arAccountId || !$salesRevenueAccountId || !$cogsAccountId || !$inventoryAccountId) {
            return back()->with('error', 'Gagal: Akun default (Piutang, Pendapatan, HPP, Persediaan) belum diatur di Pengaturan Sistem.');
        }

        try {
            DB::beginTransaction();

            $order->load('items');
            
            $subtotalInvoice = 0;
            $invoiceItemsToSave = [];

            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                $stockRecord = getStockRecord($item->product_id, true, $order->branch_id);

                if (!$product) throw new \Exception("Produk '{$item->product_id}' tidak ditemukan.");
                if (!$product->is_active) throw new \Exception("Produk '{$product->product_name}' sedang tidak aktif.");

                $price = $item->price_per_unit;
                $quantity = $item->quantity;
                $itemSubtotal = $quantity * $price;
                $subtotalInvoice += $itemSubtotal;

                $currentHpp = $stockRecord ? $stockRecord->average_cost : 0;

                $invoiceItemsToSave[] = [
                    'product_id' => $item->product_id,
                    'quantity' => $quantity,
                    'price_per_unit' => $price,
                    'subtotal' => $itemSubtotal,
                    'hpp' => $currentHpp,
                ];
            }

            $discountPercentage = 0;
            $discountAmount = 0;
            $subtotalAfterDiscount = $subtotalInvoice;
            $totalTaxAmount = 0;
            $totalAmountInvoice = $subtotalAfterDiscount + $totalTaxAmount;

            $invoice = Invoice::create([
                'client_id' => $order->client_id,
                'branch_id' => $order->branch_id,
                'invoice_number' => Invoice::generateInvoiceNumber(
                    orderDate: $order->order_date, 
                    salesUserId: null, 
                    orderSource: $order->order_source, 
                    hasTax: false, 
                    branchId: $order->branch_id, 
                    clientId: $order->client_id
                ),
                'order_date' => $order->order_date,
                'due_date' => $order->order_date->addDays(30), 
                'subtotal' => $subtotalInvoice,
                'discount_percentage' => $discountPercentage,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmountInvoice,
                'status' => 'draft',
                'employee_id_sales' => $order->employee_id_sales ?? ($order->client ? $order->client->employee_id_sales : null),
                'amount_paid' => 0,
                'notes' => ($cleanNotes = trim(preg_replace('/\[Sistem:.*?\]/s', '', $order->notes ?? '')))
                    ? "Berdasarkan Pesanan Klien #{$order->order_number}:\n{$cleanNotes}"
                    : "Berdasarkan Pesanan Klien #{$order->order_number}",
            ]);

            $invoice->items()->createMany($invoiceItemsToSave);

            $order->update([
                'status' => 'invoiced',
                'invoice_id' => $invoice->invoice_id,
            ]);

            DB::commit();

            return redirect()->route('admin.invoices.show', $invoice->invoice_id)
                ->with('success', "Pesanan {$order->order_number} berhasil diproses. Draft Invoice #{$invoice->invoice_number} telah dibuat dan siap ditinjau.");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses pesanan ke invoice: ' . $e->getMessage());
        }
    }

    public function reject(RejectClientOrderRequest $request, $id): RedirectResponse
    {
        Gate::authorize('reject-client-orders');
        
        $order = ClientOrder::withoutGlobalScopes()->where('order_id', $id)->firstOrFail();

        if (!in_array($order->order_source, ['client', 'sales']) || $order->status !== 'pending_review') {
            return back()->with('error', 'Pesanan ini tidak dapat ditolak.');
        }

        $validated = $request->validated();

        try {
            DB::beginTransaction();

            $order->status = 'rejected';
            
            if ($request->filled('rejection_notes')) {
                $order->appendSystemLog("Pesanan DITOLAK Admin pada " . now()->format('d/m/Y H:i') . ". Alasan: " . $validated['rejection_notes']);
            }

            $order->save();

            DB::commit();

            return redirect()->route('admin.client-order-reviews.index')
                ->with('success', "Pesanan {$order->order_number} berhasil ditolak.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menolak pesanan: ' . $e->getMessage());
        }
    }

    public function edit($id): Response|RedirectResponse
    {
        Gate::authorize('reject-client-orders');
        
        $order = ClientOrder::withoutGlobalScopes()->where('order_id', $id)->firstOrFail();

        if (!in_array($order->order_source, ['client', 'sales']) || $order->status !== 'pending_review') {
            return redirect()->route('admin.client-order-reviews.index')->with('error', 'Pesanan tidak dapat diedit saat ini.');
        }

        $order->load(['items.product.unit', 'client']);

        $hqBranch = \App\Models\Branch::where('is_hq', true)->first();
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
            
        return Inertia::render('ClientOrderReviews/Edit', [
            'products' => $products,
            'order' => $order
        ]);
    }

    public function update(UpdateClientOrderRequest $request, $id): RedirectResponse
    {
        Gate::authorize('reject-client-orders');
        
        $order = ClientOrder::withoutGlobalScopes()->where('order_id', $id)->firstOrFail();

        if (!in_array($order->order_source, ['client', 'sales']) || $order->status !== 'pending_review') {
            return redirect()->route('admin.client-order-reviews.index')->with('error', 'Pesanan tidak valid untuk diedit.');
        }

        $validated = $request->validated();

        $hqBranchId = $order->branch_id;

        try {
            DB::beginTransaction();
            
            // Simpan snapshot item asli jika belum ada
            if (empty($order->original_items_snapshot)) {
                $snapshot = $order->items->map(function($i) {
                    return [
                        'product_id' => $i->product_id,
                        'product_name' => $i->product->product_name ?? 'Produk',
                        'product_code' => $i->product->product_code ?? '',
                        'unit_name' => $i->product->unit->name ?? 'Unit',
                        'quantity' => (float) $i->quantity,
                        'price_per_unit' => (float) $i->price_per_unit,
                        'subtotal' => (float) $i->subtotal,
                    ];
                })->toArray();
                $order->original_items_snapshot = $snapshot;
            }

            // Hapus items lama
            $order->items()->delete();
            
            $totalAmount = 0;
            $itemsDataForOrder = [];

            foreach ($validated['products'] as $productData) {
                $product = Product::find($productData['product_id']);
                if (!$product) throw new \Exception("Produk tidak valid.");

                $stockRecord = \App\Models\ProductStock::where('product_id', $product->product_id)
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

            $order->status = 'revision_requested';
            $order->total_amount = $totalAmount;
            
            // Re-construct notes by appending the old system logs (if any exist in the notes column instead of system_notes)
            // Wait, we can just replace the clean text and keep the system logs.
            $oldSystemLogs = '';
            if (preg_match_all('/\[Sistem:.*?\]/s', $order->notes ?? '', $matches)) {
                $oldSystemLogs = implode("\n\n", $matches[0]);
            }
            
            $newDocumentNotes = trim($validated['document_notes'] ?? '');
            if ($oldSystemLogs) {
                $order->notes = $newDocumentNotes ? $newDocumentNotes . "\n\n" . $oldSystemLogs : $oldSystemLogs;
            } else {
                $order->notes = $newDocumentNotes;
            }
            
            $revisionMsg = trim($validated['revision_notes'] ?? '');
            $order->appendSystemLog("Admin MERUBAH ITEM PESANAN dan MEMINTA REVISI pada " . now()->format('d/m/Y H:i') . ". Catatan: " . ($revisionMsg ?: 'Telah disesuaikan oleh admin.'));

            $order->save();
            $order->items()->createMany($itemsDataForOrder);

            DB::commit();

            return redirect()->route('admin.client-order-reviews.index')
                ->with('success', "Pesanan {$order->order_number} berhasil diedit dan diajukan revisi ke Klien.");

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui pesanan: ' . $e->getMessage())->withInput();
        }
    }

    public function requestRevision(RequestRevisionClientOrderRequest $request, $id): RedirectResponse
    {
        Gate::authorize('reject-client-orders');
        
        $order = ClientOrder::withoutGlobalScopes()->where('order_id', $id)->firstOrFail();

        if (!in_array($order->order_source, ['client', 'sales']) || $order->status !== 'pending_review') {
            return back()->with('error', 'Pesanan ini tidak dapat diajukan revisi.');
        }

        $validated = $request->validated();

        try {
            DB::beginTransaction();

            $order->status = 'revision_requested';
            $order->appendSystemLog("Admin MEMINTA REVISI pada " . now()->format('d/m/Y H:i') . ". Catatan: " . $validated['revision_notes']);
            $order->save();

            DB::commit();

            return redirect()->route('admin.client-order-reviews.index')
                ->with('success', "Permintaan revisi untuk Pesanan {$order->order_number} berhasil dikirim ke Klien.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengajukan revisi: ' . $e->getMessage());
        }
    }
}
