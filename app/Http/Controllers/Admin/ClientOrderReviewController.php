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
            new Middleware('can:approve-client-orders', only: ['approve']),
            new Middleware('can:reject-client-orders', only: ['reject']),
        ];
    }

    public function index(Request $request): Response
    {
        Gate::authorize('view-client-orders');
        $viewTab = $request->input('view', 'pending');
        
        $query = ClientOrder::withoutGlobalScopes()->whereNull('deleted_at')->with(['client']);

        if ($viewTab === 'pending') {
            $query->where('status', 'pending_review')->where('order_source', 'client');
        } elseif ($viewTab === 'credit_limit_block') {
            $query->where('status', 'pending_review')->where('order_source', 'sales');
        } else {
            $query->where('status', '!=', 'pending_review')->where('order_source', 'client');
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

        if ($viewTab === 'history' && $request->filled('status_filter') && in_array($request->status_filter, ['approved', 'rejected', 'invoiced'])) {
            $query->where('status', $request->status_filter);
        }

        $sort = $request->get('sort', 'terbaru');
        if ($sort === 'terlama') {
            $query->orderBy('order_date', 'asc')->orderBy('order_id', 'asc');
        } else {
            $query->orderBy('order_date', 'desc')->orderBy('order_id', 'desc');
        }

        $clientOrders = $query->paginate(15)->appends($request->query());

        $uniqueDatesQuery = ClientOrder::withoutGlobalScopes()->whereNull('deleted_at');
        if ($viewTab === 'pending') {
            $uniqueDatesQuery->where('status', 'pending_review')->where('order_source', 'client');
        } elseif ($viewTab === 'credit_limit_block') {
            $uniqueDatesQuery->where('status', 'pending_review')->where('order_source', 'sales');
        } else {
            $uniqueDatesQuery->where('status', '!=', 'pending_review')->where('order_source', 'client');
        }

        $uniqueDates = $uniqueDatesQuery
            ->select(DB::raw("DATE_FORMAT(order_date, '%Y-%m') as ym"))
            ->distinct()
            ->orderBy('ym', 'desc')
            ->get()
            ->mapWithKeys(fn($item) => [
                $item->ym => Carbon::createFromFormat('Y-m', $item->ym)->isoFormat('MMMM YYYY')
            ]);

        return Inertia::render('ClientOrderReviews/Index', [
            'clientOrders' => $clientOrders,
            'viewTab' => $viewTab,
            'uniqueDates' => $uniqueDates,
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

        $order->load(['client', 'items.product.unit']);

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

        if ($order->order_source === 'sales') {
            $order->update([
                'status' => 'pending',
                'notes' => $order->notes . "\n\n[Sistem: Blokir Limit Kredit telah disetujui oleh " . \Illuminate\Support\Facades\Auth::user()->name . ".]"
            ]);
            return redirect()->route('admin.client-order-reviews.index', ['view' => 'credit_limit_block'])
                ->with('success', "Blokir limit kredit untuk Pesanan {$order->order_number} berhasil disetujui.");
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
            $totalHpp = 0;
            $invoiceItemsToSave = [];

            foreach ($order->items as $item) {
                $product = Product::find($item->product_id);
                $stockRecord = getStockRecord($item->product_id, true, $order->branch_id);

                if (!$product) throw new \Exception("Produk '{$item->product_id}' tidak ditemukan.");
                if (!$product->is_active) throw new \Exception("Produk '{$product->product_name}' sedang tidak aktif.");

                if (!$stockRecord || $stockRecord->stock_quantity < $item->quantity) {
                    $sisaStok = $stockRecord ? $stockRecord->stock_quantity : 0;
                    throw new \Exception("Stok produk '{$product->product_name}' tidak mencukupi. Sisa: {$sisaStok}");
                }

                $stockRecord->decrement('stock_quantity', $item->quantity);

                $price = $item->price_per_unit;
                $quantity = $item->quantity;
                $itemSubtotal = $quantity * $price;
                $subtotalInvoice += $itemSubtotal;

                $currentHpp = $stockRecord->average_cost ?? 0;
                $totalHpp += round($quantity * $currentHpp, 2);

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
                'invoice_number' => Invoice::generateInvoiceNumber($order->order_date, null, $order->order_source, false),
                'order_date' => $order->order_date,
                'due_date' => $order->order_date->addDays(30), 
                'subtotal' => $subtotalInvoice,
                'discount_percentage' => $discountPercentage,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmountInvoice,
                'status' => 'unpaid',
                'salesperson_employee_id' => null,
                'amount_paid' => 0,
                'notes' => $order->notes
                    ? "Berdasarkan Pesanan Klien #{$order->order_number}:\n{$order->notes}"
                    : "Berdasarkan Pesanan Klien #{$order->order_number}",
            ]);

            $invoice->items()->createMany($invoiceItemsToSave);

            $journalGroupId = "INV-" . $invoice->invoice_number;
            $description = "Penjualan via Portal Klien #" . $invoice->invoice_number . " (" . $order->client->client_name . ")";

            $debitEntries = [
                [$arAccountId, $invoice->total_amount, "Piutang atas " . $order->client->client_name],
                [$cogsAccountId, $totalHpp, "HPP Invoice #" . $invoice->invoice_number]
            ];

            $creditEntries = [
                [$salesRevenueAccountId, $invoice->total_amount, "Pendapatan Penjualan"],
                [$inventoryAccountId, $totalHpp, "Pengurangan Stok (COGS)"]
            ];

            $this->accountingService->postJournal(
                $journalGroupId,
                $invoice->order_date,
                $description,
                $debitEntries,
                $creditEntries,
                $invoice,
                \Illuminate\Support\Facades\Auth::id()
            );

            $order->update([
                'status' => 'invoiced',
                'invoice_id' => $invoice->invoice_id,
            ]);

            DB::commit();

            return redirect()->route('admin.invoices.show', $invoice->invoice_id)
                ->with('success', "Pesanan {$order->order_number} berhasil disetujui. Invoice #{$invoice->invoice_number} telah dibuat, stok dikurangi, dan jurnal dicatat.");
                
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyetujui pesanan: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, $id): RedirectResponse
    {
        Gate::authorize('reject-client-orders');
        
        $order = ClientOrder::withoutGlobalScopes()->where('order_id', $id)->firstOrFail();

        if (!in_array($order->order_source, ['client', 'sales']) || $order->status !== 'pending_review') {
            return back()->with('error', 'Pesanan ini tidak dapat ditolak.');
        }

        $validated = $request->validate(['rejection_notes' => 'nullable|string|max:500']);

        try {
            DB::beginTransaction();

            $order->status = 'rejected';
            
            if ($request->filled('rejection_notes')) {
                $order->notes = ($order->notes ? $order->notes . "\n\n" : '') .
                    "[Sistem: Pesanan DITOLAK Admin. Alasan: " . $validated['rejection_notes'] . "]";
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
}
