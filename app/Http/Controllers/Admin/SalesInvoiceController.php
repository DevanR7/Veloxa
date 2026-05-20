<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Tax;
use App\Models\PaymentMethod;
use App\Models\CompanyBankAccount;
use App\Models\User;
use App\Models\ClientLedger;
use App\Models\InvoiceAdditionalCost;
use App\Models\GeneralLedger;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use App\Http\Requests\StoreSalesInvoiceRequest;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * ====================================================================================
 * KONTROLER UTAMA: SALES INVOICE (FAKTUR PENJUALAN)
 * Menangani pembuatan faktur, pengakuan pendapatan, pemotongan stok (HPP), 
 * hingga integrasi otomatis ke Buku Besar Akuntansi.
 * ====================================================================================
 */
class SalesInvoiceController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod; // Proteksi agar tidak bisa manipulasi data pada bulan yang sudah tutup buku

    protected $accountingService;
    protected $accountingSettings;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-invoices', only: ['index', 'show', 'getTab', 'downloadPDF', 'downloadSuratJalan']),
            new Middleware('can:create-invoices', only: ['create', 'store', 'createFromOrder']),
            new Middleware('can:edit-invoices', only: ['edit', 'update', 'updateColy', 'confirm']),
            new Middleware('can:cancel-invoices', only: ['cancel']),
            new Middleware('can:edit-invoices', only: ['processRefund', 'cancelRefund']),
        ];
    }

    public function __construct(
        AccountingService $accountingService,
        AccountingSettingService $accountingSettingService
    ) {
        $this->accountingService = $accountingService;
        $this->accountingSettings = $accountingSettingService;
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SalesInvoice::class);
        
        $query = SalesInvoice::with(['client', 'sales', 'returns', 'items.product', 'adjustments', 'deductingReturns', 'payments']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                  ->orWhereHas('client', fn($q) => $q->where('client_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sort = $request->get('sort', 'terbaru');
        switch ($sort) {
            case 'terlama':
                $query->orderBy('order_date', 'asc');
                break;
            case 'klien_az':
                $query->join('clients', 'sales_invoices.client_id', '=', 'clients.client_id')
                      ->orderBy('clients.client_name', 'asc')
                      ->select('sales_invoices.*');
                break;
            case 'klien_za':
                $query->join('clients', 'sales_invoices.client_id', '=', 'clients.client_id')
                      ->orderBy('clients.client_name', 'desc')
                      ->select('sales_invoices.*');
                break;
            default:
                $query->orderBy('order_date', 'desc')->orderBy('invoice_id', 'desc');
                break;
        }

        $invoices = $query->paginate(15)->appends($request->query());

        $unpaidInvoices = SalesInvoice::whereIn('status', ['unpaid', 'partially_paid'])
                            ->with(['adjustments', 'deductingReturns', 'payments'])
                            ->get();

        $stats = [
            'revenue_paid' => SalesInvoice::where('status', 'paid')->sum('amount_paid'),
            'unpaid_amount' => $unpaidInvoices->sum(function($inv) {
                return $inv->real_remaining_balance; 
            }),
            'unpaid_count' => $unpaidInvoices->count(),
            'draft_count' => SalesInvoice::where('status', 'draft')->count(),
            'overdue_count' => SalesInvoice::where('status', '!=', 'paid')
                ->where('status', '!=', 'cancelled')
                ->where('status', '!=', 'draft')
                ->whereDate('due_date', '<', now())
                ->count()
        ];

        return view('admin.invoices.index', ['invoices' => $invoices, 'stats' => $stats]);
    }

    public function getTab(SalesInvoice $invoice, $tab): View|string
    {
        Gate::authorize('view', $invoice);

        if (!in_array($tab, ['history', 'returns', 'adjustments'])) {
            return '';
        }

        return view('admin.invoices.tabs.' . $tab, compact('invoice'));
    }

    public function show(SalesInvoice $invoice): View
    {
        Gate::authorize('view', $invoice);
        
        $invoice->load([
            'client',
            'sales',
            'payments.receivedBy',
            'payments.paymentMethod',
            'items.product' => function ($query) {
                $query->withTrashed();
            },
            'taxes',
            'adjustments',
            'returns',
            'additionalCosts'
        ]);

        $paymentMethods = PaymentMethod::where('is_active', true)
                                       ->orderBy('name')
                                       ->get();

        $companyBankAccounts = CompanyBankAccount::getAvailableBanks()
                                                 ->where('show_in_invoice', true)
                                                 ->load('branch');
        
        $gatewayMethod = PaymentMethod::where('is_active', true)
            ->where('type', 'gateway')
            ->first();

        return view('admin.invoices.show', compact(
            'invoice',
            'paymentMethods',
            'companyBankAccounts',
            'gatewayMethod'
        ));
    }

    public function create(): View
    {
        Gate::authorize('create', SalesInvoice::class);
        
        $clients = Client::orderBy('client_name')->get();
        $products = Product::where('is_active', true)
                           ->orderBy('product_name')
                           ->get();

        $taxes = Tax::where('is_active', true)->get();
        $salesUsers = User::getAvailableSales();
        
        return view('admin.invoices.create', compact('clients', 'products', 'taxes', 'salesUsers'));
    }

    public function createFromOrder(Order $order): View
    {
        Gate::authorize('create', SalesInvoice::class);
        $order->load('items.product');
        $clients = Client::all();
        $products = Product::where('is_active', true)->orderBy('product_name')->get();
        $taxes = Tax::where('is_active', true)->get();
        $salesUsers = User::getAvailableSales();
        return view('admin.invoices.create', compact('clients', 'products', 'order', 'taxes', 'salesUsers'));
    }

    public function store(StoreSalesInvoiceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($this->isDateClosed($validated['order_date'])) {
            return back()->with('error', 'Gagal: Tanggal invoice berada di periode akuntansi yang sudah ditutup.')->withInput();
        }

        try {
            DB::beginTransaction();

            $originOrder = isset($validated['sales_order_id']) ? Order::find($validated['sales_order_id']) : null;
            $subtotalProducts = 0;
            $productsToSave = [];

            foreach ($validated['products'] as $productData) {
                $product = Product::find($productData['product_id']);
                $stockRecord = getStockRecord($product->product_id, true);

                $price = round((float) $productData['custom_price'], 2);
                $quantity = (float) $productData['quantity'];

                $subtotalItem = round($quantity * $price, 2);
                $subtotalProducts = round($subtotalProducts + $subtotalItem, 2);

                if (!empty($productData['update_master_price']) && $stockRecord) {
                    $stockRecord->update(['selling_price' => $price]);
                }

                $productsToSave[] = [
                    'product_id' => $product->product_id,
                    'quantity' => $quantity,
                    'price_per_unit' => $price,
                    'hpp' => $stockRecord ? $stockRecord->average_cost : 0, 
                    'subtotal' => $subtotalItem,
                ];
            }

            $totalAdditionalCosts = 0;
            $additionalCostsToSave = [];
            if (!empty($validated['additional_costs'])) {
                foreach ($validated['additional_costs'] as $cost) {
                    $amount = round((float) $cost['amount'], 2);
                    $totalAdditionalCosts = round($totalAdditionalCosts + $amount, 2);
                    $additionalCostsToSave[] = [
                        'description' => $cost['description'],
                        'amount' => $amount
                    ];
                }
            }

            $discountPercentage = $validated['discount_percentage'] ?? 0;
            $discountAmount = round($subtotalProducts * ($discountPercentage / 100), 2);
            $subtotalAfterDiscount = round($subtotalProducts - $discountAmount, 2);

            $totalTaxAmount = 0;
            $taxesToAttach = [];
            if (!empty($validated['taxes'])) {
                $selectedTaxes = Tax::find($validated['taxes']);
                foreach ($selectedTaxes as $tax) {
                    $taxAmountForItem = round($subtotalAfterDiscount * ($tax->rate / 100), 2);
                    $totalTaxAmount = round($totalTaxAmount + $taxAmountForItem, 2);

                    $taxesToAttach[$tax->id] = [
                        'name' => $tax->name,
                        'rate' => $tax->rate,
                        'amount' => $taxAmountForItem,
                    ];
                }
            }

            $totalAmount = round($subtotalAfterDiscount + $totalTaxAmount + $totalAdditionalCosts, 2);

            $salesUserId = $request->input('user_id_sales') ?: null;
            $orderSource = 'sales';
            
            if ($originOrder) {
                $orderSource = $originOrder->order_source;
                if (empty($salesUserId) && $originOrder->user_id_sales) {
                    $salesUserId = $originOrder->user_id_sales;
                }
            }

            $invoice = SalesInvoice::create([
                'branch_id' => Auth::user()->branch_id,
                'client_id' => $validated['client_id'],
                'invoice_number' => SalesInvoice::generateInvoiceNumber($salesUserId, $orderSource),
                'order_date' => $validated['order_date'],
                'due_date' => $validated['due_date'],
                'total_coly' => $request->input('total_coly', 1), 
                'subtotal' => $subtotalProducts,
                'discount_percentage' => $discountPercentage,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'status' => 'draft',
                'user_id_sales' => $salesUserId,
                'amount_paid' => 0,
                'notes' => $validated['notes'] ?? null,
            ]);

            $invoice->taxes()->attach($taxesToAttach);
            $invoice->items()->createMany($productsToSave);

            if (!empty($additionalCostsToSave)) {
                $invoice->additionalCosts()->createMany($additionalCostsToSave);
            }

            if ($originOrder) {
                $originOrder->status = 'invoiced';
                $originOrder->invoice_id = $invoice->invoice_id;
                $originOrder->save();
            }

            DB::commit();
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('success', 'Invoice berhasil dibuat (Status: Draft).');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating invoice: ' . $e->getMessage());
            return back()->with('error', 'Gagal membuat invoice: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(SalesInvoice $invoice): View|RedirectResponse
    {
        Gate::authorize('update', $invoice);

        if ($invoice->status !== 'draft') {
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)
                ->with('error', 'Peringatan: Invoice yang sudah dikonfirmasi (Posted) TIDAK DAPAT diedit. Silakan Batalkan (Cancel) lalu buat baru.');
        }

        $invoice->load(['items.product', 'taxes', 'additionalCosts']);
        $clients = Client::all();
        $products = Product::where('is_active', true)->orderBy('product_name')->get();
        $taxes = Tax::where('is_active', true)->get();
        $salesUsers = User::getAvailableSales();

        return view('admin.invoices.edit', compact('invoice', 'clients', 'products', 'taxes', 'salesUsers'));
    }

    public function update(Request $request, SalesInvoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        if ($invoice->status !== 'draft') {
            return back()->with('error', 'Gagal: Hanya invoice berstatus Draft yang bisa diubah.');
        }

        if ($error = $this->checkTransactionLock($invoice->order_date)) {
            return back()->with('error', "Gagal Update: " . $error);
        }

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'user_id_sales' => 'nullable|exists:users,user_id',
            'order_date' => 'required|date',
            'due_date' => 'required|date',
            'total_coly' => 'nullable|integer|min:0',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.item_id' => 'nullable|exists:invoice_items,item_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'products.*.custom_price' => 'required|numeric|min:0',
            'products.*.update_master_price' => 'nullable|boolean',
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string|max:255',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'taxes' => 'nullable|array',
            'notes' => 'nullable|string',
        ]);

        if ($this->isDateClosed($request->order_date)) {
            return back()->with('error', 'Gagal Update: Tanggal baru berada dalam periode yang ditutup.')->withInput();
        }

        try {
            DB::beginTransaction();

            // =======================================================================
            // FIX BUG 1062: GENERATE ULANG NOMOR FAKTUR JIKA SALES BERUBAH
            // =======================================================================
            $newSalesId = $validated['user_id_sales'] ?? null;
            $oldSalesId = $invoice->user_id_sales;

            if ($newSalesId != $oldSalesId) {
                // Berganti grup counter, harus request antrean nomor baru dari database!
                $orderSource = str_contains($invoice->invoice_number, '/OL') ? 'client' : 'sales';
                $newInvoiceNumber = SalesInvoice::generateInvoiceNumber($newSalesId, $orderSource);
            } else {
                $newInvoiceNumber = $invoice->invoice_number;
            }
            // =======================================================================

            $subtotalProducts = 0;

            $submittedItemIds = collect($validated['products'])
                ->pluck('item_id')
                ->filter()
                ->toArray();

            $invoice->items()->whereNotIn('item_id', $submittedItemIds)->delete();

            foreach ($validated['products'] as $productData) {
                $product = Product::find($productData['product_id']);
                $stockRecord = getStockRecord($product->product_id, true);

                $price = round((float) $productData['custom_price'], 2);
                $quantity = (float) $productData['quantity'];
                $itemSubtotal = round($quantity * $price, 2);
                $subtotalProducts = round($subtotalProducts + $itemSubtotal, 2);

                if (!empty($productData['update_master_price']) && $stockRecord) {
                    $stockRecord->update(['selling_price' => $price]);
                }
                
                $currentHpp = $stockRecord ? $stockRecord->average_cost : 0;

                if (isset($productData['item_id']) && $productData['item_id']) {
                    $existingItem = $invoice->items()
                        ->where('item_id', $productData['item_id'])
                        ->where('invoice_id', $invoice->invoice_id)
                        ->first();

                    if ($existingItem) {
                        $existingItem->update([
                            'product_id' => $product->product_id,
                            'quantity' => $quantity,
                            'price_per_unit' => $price,
                            'subtotal' => $itemSubtotal,
                            'hpp' => $currentHpp 
                        ]);
                    }
                } else {
                    $invoice->items()->create([
                        'product_id' => $product->product_id,
                        'quantity' => $quantity,
                        'price_per_unit' => $price,
                        'subtotal' => $itemSubtotal,
                        'hpp' => $currentHpp 
                    ]);
                }
            }

            $totalAdditionalCosts = 0;
            $invoice->additionalCosts()->delete(); 

            if (!empty($validated['additional_costs'])) {
                $costsToSave = [];
                foreach ($validated['additional_costs'] as $cost) {
                    $amount = round((float) $cost['amount'], 2);
                    $totalAdditionalCosts = round($totalAdditionalCosts + $amount, 2);
                    $costsToSave[] = [
                        'description' => $cost['description'],
                        'amount' => $amount
                    ];
                }
                $invoice->additionalCosts()->createMany($costsToSave);
            }

            $discountPercentage = $request->input('discount_percentage', 0);
            $discountAmount = round($subtotalProducts * ($discountPercentage / 100), 2);
            $subtotalAfterDiscount = round($subtotalProducts - $discountAmount, 2);

            $totalTaxAmount = 0;
            $taxesToSync = [];
            if (!empty($validated['taxes'])) {
                $selectedTaxes = Tax::find($validated['taxes']);
                foreach ($selectedTaxes as $tax) {
                    $taxAmountForItem = round($subtotalAfterDiscount * ($tax->rate / 100), 2);
                    $totalTaxAmount = round($totalTaxAmount + $taxAmountForItem, 2);
                    $taxesToSync[$tax->id] = [
                        'name' => $tax->name,
                        'rate' => $tax->rate,
                        'amount' => $taxAmountForItem,
                    ];
                }
            }

            $totalAmount = round($subtotalAfterDiscount + $totalTaxAmount + $totalAdditionalCosts, 2);

            $invoice->update([
                'invoice_number' => $newInvoiceNumber,
                'client_id' => $validated['client_id'],
                'user_id_sales' => $newSalesId, 
                'order_date' => $validated['order_date'],
                'due_date' => $validated['due_date'],
                'total_coly' => $request->input('total_coly', 1),
                'subtotal' => $subtotalProducts,
                'discount_percentage' => $discountPercentage,
                'discount_amount' => $discountAmount,
                'total_amount' => $totalAmount,
                'notes' => $request->input('notes'),
            ]);

            $invoice->taxes()->sync($taxesToSync);

            DB::commit();
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('success', 'Invoice Draft berhasil diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal update: ' . $e->getMessage())->withInput();
        }
    }

    public function updateColy(Request $request, SalesInvoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $request->validate([
            'total_coly' => 'required|integer|min:0'
        ]);

        $invoice->update(['total_coly' => $request->total_coly]);

        return back()->with('success', 'Jumlah Koli berhasil disimpan. Silakan cetak PDF.');
    }

    public function confirm(SalesInvoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        if ($invoice->status !== 'draft') {
            return back()->with('error', 'Hanya invoice berstatus DRAFT yang bisa dikonfirmasi.');
        }

        if ($this->isDateClosed($invoice->order_date)) {
             return back()->with('error', 'Gagal: Tanggal invoice berada di periode akuntansi yang sudah ditutup.');
        }

        // ==============================================================
        // 🔒 SISTEM REM OTOMATIS: PLAFON PIUTANG (CREDIT LIMIT)
        // ==============================================================
        $client = $invoice->client;
        if ($client && $client->has_credit_limit) {
            $piutangLama = $client->getCurrentPiutang();
            $nilaiInvoiceIni = $invoice->total_amount;
            $totalPotensiPiutang = $piutangLama + $nilaiInvoiceIni;

            if ($totalPotensiPiutang > $client->credit_limit) {
                $limitFormatted = 'Rp ' . number_format($client->credit_limit, 0, ',', '.');
                $piutangFormatted = 'Rp ' . number_format($piutangLama, 0, ',', '.');
                $invFormatted = 'Rp ' . number_format($nilaiInvoiceIni, 0, ',', '.');
                $totalFormatted = 'Rp ' . number_format($totalPotensiPiutang, 0, ',', '.');
                
                return back()->with('error', "GAGAL KONFIRMASI: Klien ini memiliki Plafon Piutang Maksimal sebesar {$limitFormatted}. Dengan Piutang berjalan {$piutangFormatted} ditambah Tagihan baru {$invFormatted}, total hutang akan menjadi {$totalFormatted} (MELEBIHI BATAS). Klien harus melakukan pelunasan tagihan lama terlebih dahulu.");
            }
        }
        $arAccountId = $this->accountingSettings->getAccountsReceivableId();
        $salesRevenueAccountId = $this->accountingSettings->getSalesRevenueId();
        $cogsAccountId = $this->accountingSettings->getCogsId();
        $inventoryAccountId = $this->accountingSettings->getInventoryId();
        if (!$arAccountId || !$salesRevenueAccountId || !$cogsAccountId || !$inventoryAccountId) {
            return back()->with('error', 'Gagal: Akun default (Piutang, Pendapatan, HPP, Persediaan) belum diatur.');
        }
        DB::beginTransaction();
        try {
            $invoice->load('items');
            $totalHpp = 0;
            foreach ($invoice->items as $item) {
                $product = Product::find($item->product_id);
                if (!$product) throw new \Exception("Produk ID '{$item->product_id}' tidak ditemukan.");
                if (!$product->is_active) throw new \Exception("Gagal: Produk '{$product->product_name}' sedang dinonaktifkan.");

                $stockRecord = getStockRecord($item->product_id, true, $invoice->branch_id);

                if ($stockRecord->stock_quantity < $item->quantity) {
                    throw new \Exception("Stok '{$product->product_name}' di cabang ini tidak mencukupi. Sisa: {$stockRecord->stock_quantity}, Diminta: {$item->quantity}.");
                }

                $stockRecord->decrement('stock_quantity', $item->quantity);

                $currentHpp = $stockRecord->average_cost;
                $item->update(['hpp' => $currentHpp]);

                $itemHppTotal = round($item->quantity * $currentHpp, 2);
                $totalHpp = round($totalHpp + $itemHppTotal, 2);
            }
            $invoice->update([
                'status' => 'unpaid',
            ]);
            $journalGroupId = "INV-" . $invoice->invoice_number;
            $description = "Penjualan Invoice #" . $invoice->invoice_number . " (" . $invoice->client->client_name . ")";

            $totalAdditionalCosts = $invoice->additionalCosts()->sum('amount');
            $totalTaxJournal = $invoice->taxes()->sum('invoice_tax.amount');
            $revenueFromProducts = round($invoice->total_amount - $totalAdditionalCosts - $totalTaxJournal, 2);
            $debitEntries = [
                [$arAccountId, $invoice->total_amount, "Piutang atas " . $invoice->client->client_name],
                [$cogsAccountId, $totalHpp, "HPP Invoice #" . $invoice->invoice_number]
            ];
            $creditEntries = [
                [$salesRevenueAccountId, $revenueFromProducts, "Pendapatan Penjualan"],
                [$inventoryAccountId, $totalHpp, "Pengurangan Stok (COGS)"]
            ];
            if ($totalAdditionalCosts > 0) {
                 $creditEntries[] = [$salesRevenueAccountId, $totalAdditionalCosts, "Pendapatan Biaya Tambahan"];
            }
            if ($totalTaxJournal > 0) {
                 $creditEntries[] = [$salesRevenueAccountId, $totalTaxJournal, "Hutang Pajak Keluaran (PPN)"];
            }
            $this->accountingService->postJournal(
                $journalGroupId,
                $invoice->order_date,
                $description,
                $debitEntries,
                $creditEntries,
                $invoice,
                Auth::id()
            );

            DB::commit();
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)
                ->with('success', 'Invoice dikonfirmasi. Stok dikurangi & Jurnal diposting.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses: ' . $e->getMessage());
        }
    }

    public function cancel(SalesInvoice $invoice): RedirectResponse
    {
        Gate::authorize('cancel', $invoice);

        $journalGroupId = "INV-" . $invoice->invoice_number;
        if ($error = $this->checkTransactionLock($invoice->order_date, $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        // 🔒 SABUK PENGAMAN 1: CEK PEMBAYARAN
        if ($invoice->amount_paid > 0) {
             return back()->with('error', 'Gagal: Invoice ini memiliki pembayaran yang tercatat. Silakan hapus/batalkan pembayaran terkait terlebih dahulu.');
        }

        // 🔒 SABUK PENGAMAN 2 (BARU): CEK RETUR DAN ADJUSTMENT (MENCEGAH DOUBLE REVERSAL)
        if ($invoice->returns()->exists() || $invoice->adjustments()->exists()) {
            return back()->with('error', 'GAGAL: Invoice ini sudah memiliki riwayat Retur atau Penyesuaian (Adjustment). Anda WAJIB membatalkan/menghapus dokumen Retur dan Koreksi tersebut terlebih dahulu sebelum dapat membatalkan Invoice secara keseluruhan!');
        }

        if ($invoice->status === 'cancelled') {
             return back()->with('error', 'Invoice sudah dibatalkan sebelumnya.');
        }

        if ($invoice->status !== 'draft') {
            $arAccountId = $this->accountingSettings->getAccountsReceivableId();
            $salesRevenueAccountId = $this->accountingSettings->getSalesRevenueId();
            $cogsAccountId = $this->accountingSettings->getCogsId();
            $inventoryAccountId = $this->accountingSettings->getInventoryId();

            if (!$arAccountId || !$salesRevenueAccountId || !$cogsAccountId || !$inventoryAccountId) {
                return back()->with('error', 'Gagal: Akun default belum diatur sepenuhnya di Pengaturan.');
            }
        }

        try {
            DB::beginTransaction();

            $relatedOrders = Order::where('invoice_id', $invoice->invoice_id)->get();
            foreach ($relatedOrders as $order) {
                $order->update([
                    'status' => 'approved',
                    'invoice_id' => null
                ]);
            }

            if ($invoice->status !== 'draft') {
                $invoice->load('items');
                $totalHppReversal = 0;

                foreach ($invoice->items as $item) {
                    $stockRecord = getStockRecord($item->product_id, true, $invoice->branch_id);
                    if ($stockRecord) {
                        $stockRecord->increment('stock_quantity', $item->quantity);
                    }

                    $hppSnapshot = $item->hpp ?? 0;
                    $totalHppReversal += round($item->quantity * $hppSnapshot, 2);
                }

                $journalGroupId = "INV-REV-" . $invoice->invoice_number;
                $description = "Reversal/Pembatalan Invoice #" . $invoice->invoice_number;

                $debitEntries = [
                    [$salesRevenueAccountId, $invoice->total_amount, "Reversal Pendapatan Inv#" . $invoice->invoice_number],
                    [$inventoryAccountId, $totalHppReversal, "Reversal HPP (Stok Kembali)"]
                ];

                $creditEntries = [
                    [$arAccountId, $invoice->total_amount, "Reversal Piutang Inv#" . $invoice->invoice_number],
                    [$cogsAccountId, $totalHppReversal, "Reversal HPP Inv#" . $invoice->invoice_number]
                ];

                $this->accountingService->postJournal(
                    $journalGroupId,
                    now(),
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $invoice,
                    Auth::id()
                );
            }

            $invoice->update([
                'status' => 'cancelled',
                'notes' => $invoice->notes . "\n[Dibatalkan pada " . now()->format('d-m-Y H:i') . " oleh " . Auth::user()->full_name . "]"
            ]);

            DB::commit();

            $msg = ($invoice->status === 'draft')
                ? 'Invoice draft berhasil dibatalkan.'
                : 'Invoice berhasil dibatalkan. Stok dikembalikan dan Jurnal Pembalik dibuat.';

            return redirect()->route('admin.invoices.index')->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Gagal batalkan invoice #{$invoice->invoice_number}: " . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    public function getSnapToken(Request $request, SalesInvoice $invoice)
    {
        $request->validate([
            'use_credit' => 'boolean',
            'payment_method_id' => 'required|exists:payment_methods,payment_method_id',
            'custom_amount' => 'nullable|numeric|min:1000' // Tangkap request nominal kustom
        ]);
        
        $client = $invoice->client;
        $saldoDeposit = $client->balance;
        $sisaTagihan = $invoice->real_remaining_balance; 
        
        if ($sisaTagihan <= 0) {
            return response()->json(['status' => 'error', 'message' => 'Invoice sudah lunas.']);
        }

        $useCredit = filter_var($request->input('use_credit'), FILTER_VALIDATE_BOOLEAN);

        // AMBIL NOMINAL KUSTOM YANG DIKETIK USER
        $amountToProcess = $sisaTagihan;
        if ($request->filled('custom_amount')) {
            $customAmount = (float) $request->input('custom_amount');
            // Pastikan tidak melebihi sisa tagihan
            $amountToProcess = min($customAmount, $sisaTagihan);
        }

        // Kalkulasi Split (Deposit & Cash)
        $creditUsed = 0;
        if ($useCredit && $saldoDeposit > 0) {
            $creditUsed = min($saldoDeposit, $amountToProcess);
        }

        $grossAmount = round($amountToProcess - $creditUsed);

        if ($grossAmount > 0 && $grossAmount < 1000) {
            return response()->json(['status' => 'error', 'message' => 'Nominal sisa untuk dibayar via Midtrans tidak boleh kurang dari Rp 1.000.'], 422);
        }

        if ($grossAmount <= 0) {
            return response()->json([
                'status' => 'full_credit', 
                'message' => 'Saldo deposit mencukupi untuk menutupi nominal cicilan ini. Silakan gunakan tombol Simpan Pembayaran Manual.'
            ]);
        }

        // CEK TOKEN YANG MASIH AKTIF SEBELUM GENERATE BARU
        if ($invoice->pending_snap_token && $invoice->pending_snap_expires_at && now()->lessThan($invoice->pending_snap_expires_at)) {
            return response()->json([
                'status' => 'success',
                'type' => 'snap_token',
                'token' => $invoice->pending_snap_token,
                'amount_to_pay' => $grossAmount,
                'credit_used' => $creditUsed,
                'message' => 'Melanjutkan sesi pembayaran gateway sebelumnya...'
            ]);
        }

        try {
            \Midtrans\Config::$serverKey = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = config('midtrans.is_production');
            \Midtrans\Config::$isSanitized = true;
            \Midtrans\Config::$is3ds = true;

            // Generate Order ID baru setiap kali dipanggil, agar Midtrans membuat token baru
            $customOrderId = "INV-{$invoice->invoice_id}-T" . time() . "-C" . $creditUsed;

            $params = [
                'transaction_details' => [
                    'order_id' => $customOrderId,
                    'gross_amount' => round($grossAmount), 
                ],
                'customer_details' => [
                    'first_name' => $client->client_name,
                    'email' => $client->email,
                    'phone' => $client->phone_number,
                ],
                'item_details' => [
                    [
                        'id' => 'INV-' . $invoice->invoice_number,
                        'price' => round($grossAmount),
                        'quantity' => 1,
                        'name' => "Pembayaran Invoice #{$invoice->invoice_number}" . ($amountToProcess < $sisaTagihan ? " (Cicilan)" : "")
                    ]
                ]
            ];

            $snapToken = \Midtrans\Snap::getSnapToken($params);

            // Simpan / Timpa token ke database invoice
            $invoice->update([
                'pending_snap_token' => $snapToken,
                'pending_snap_expires_at' => now()->addDay()
            ]);

            return response()->json([
                'status' => 'success',
                'type' => 'snap_token',
                'token' => $snapToken,
                'amount_to_pay' => $grossAmount,
                'credit_used' => $creditUsed
            ]);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Midtrans Snap Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function resetToken(SalesInvoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);
        
        $invoice->update([
            'pending_snap_token' => null,
            'pending_snap_expires_at' => null
        ]);

        return back()->with('success', 'Sesi Gateway lama berhasil dibatalkan. Silakan input nominal pembayaran yang baru.');
    }

    public function processRefund(Request $request, SalesInvoice $invoice): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'refund_amount' => 'required|numeric|min:0.01',
            'company_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id',
            'refund_date' => 'required|date',
            'notes' => 'nullable|string'
        ]);

        if ($this->isDateClosed($request->refund_date)) {
            return back()->with('error', 'Gagal: Tanggal refund masuk periode tutup buku.');
        }

        $availableToRefund = $invoice->available_overpayment; 
        
        if ($availableToRefund <= 0.01) {
            return back()->with('error', 'Tidak ada kelebihan bayar yang tersedia untuk direfund.');
        }

        if ($request->refund_amount > $availableToRefund) {
            return back()->with('error', 'Nominal refund melebihi batas sisa uang yang bisa dikembalikan.');
        }

        $clientDepositAccountId = $this->accountingSettings->getClientDepositId();
        $bankAccount = \App\Models\CompanyBankAccount::find($request->company_bank_account_id);

        if (!$clientDepositAccountId || !$bankAccount->chart_of_account_id) {
            return back()->with('error', 'Konfigurasi Akun COA (Deposit Klien/Bank) belum lengkap di Pengaturan.');
        }

        DB::beginTransaction();
        try {
            $invoice->increment('total_refunded', $request->refund_amount);
            
            $journalGroupId = "REFUND-INV-" . $invoice->invoice_number . "-" . time();
            
            $debitEntries = [[$clientDepositAccountId, $request->refund_amount, "Pencairan Deposit dari Inv #" . $invoice->invoice_number]];
            $creditEntries = [[$bankAccount->chart_of_account_id, $request->refund_amount, "Pengeluaran Uang Refund ke Klien"]];

            $this->accountingService->postJournal(
                $journalGroupId,
                $request->refund_date,
                "Pencairan Refund Tunai Inv #" . $invoice->invoice_number,
                $debitEntries,
                $creditEntries,
                $invoice,
                Auth::id()
            );

            \App\Models\ClientLedger::create([
                'client_id' => $invoice->client_id,
                'sales_invoice_id' => $invoice->invoice_id,
                'reference_type' => SalesInvoice::class,
                'reference_id' => $invoice->invoice_id,
                'transaction_date' => $request->refund_date,
                'type' => 'debit', 
                'amount' => -$request->refund_amount,
                'status' => 'available',
                'description' => 'Pencairan Tunai Refund Inv #' . $invoice->invoice_number,
                'user_id' => Auth::id(),
            ]);

            $invoice->updatePaymentStatus();

            DB::commit();
            return back()->with('success', 'Refund tunai berhasil diproses. Uang keluar dari kas perusahaan dan Saldo Klien telah terpotong.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal refund: ' . $e->getMessage());
        }
    }

    public function cancelRefund(Request $request, SalesInvoice $invoice, $encodedJournalId): \Illuminate\Http\RedirectResponse
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $invoice);
        
        $journalGroupId = base64_decode($encodedJournalId);

        if ($error = $this->checkTransactionLock(now(), $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        DB::beginTransaction();
        try {
            $refundEntry = GeneralLedger::where('journal_group_id', $journalGroupId)
                ->where('credit', '>', 0) 
                ->first();

            if (!$refundEntry) {
                throw new \Exception("Data refund tidak ditemukan. (" . $journalGroupId . ")");
            }

            $refundAmount = $refundEntry->credit;

            $this->reverseAndClearJournal($journalGroupId, "Reversal Refund Inv #" . $invoice->invoice_number, $invoice);

            \App\Models\ClientLedger::where('reference_type', SalesInvoice::class)
                ->where('reference_id', $invoice->invoice_id)
                ->where('type', 'debit')
                ->where('description', 'like', '%Pencairan Tunai Refund%')
                ->delete();

            $invoice->decrement('total_refunded', $refundAmount);

            $invoice->updatePaymentStatus();

            DB::commit();
            return back()->with('success', 'Refund tunai berhasil dibatalkan. Uang dan Saldo Klien dikembalikan secara sistem.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan refund: ' . $e->getMessage());
        }
    }

    public function downloadPDF(SalesInvoice $invoice)
    {
        Gate::authorize('view', $invoice);
        
        $invoice->load(['client', 'items.product.unit', 'taxes', 'sales', 'additionalCosts']);

        $settings = \App\Models\Setting::getAllSettings();
        $bankAccounts = \App\Models\CompanyBankAccount::where('is_active', true)->get();

        $customPaper = [0, 0, 684, 396]; 

        $pdf = Pdf::loadView('admin.invoices.pdf_template', compact('invoice', 'settings', 'bankAccounts'));
        $pdf->setPaper($customPaper);
        
        $cleanInvoiceNumber = str_replace('/', '-', $invoice->invoice_number);
        $fileName = 'Faktur-' . $cleanInvoiceNumber . '.pdf';

        return $pdf->stream($fileName); 
    }

    public function downloadSuratJalan(SalesInvoice $invoice)
    {
        Gate::authorize('view', $invoice);
        
        $invoice->load(['client', 'items.product.unit']);

        $settings = \App\Models\Setting::getAllSettings();

        $customPaper = [0, 0, 684, 396]; 

        $pdf = Pdf::loadView('admin.invoices.surat_jalan_pdf', compact('invoice', 'settings'));
        $pdf->setPaper($customPaper);
        
        $cleanInvoiceNumber = str_replace('/', '-', $invoice->invoice_number);
        $fileName = 'Surat-Jalan-' . $cleanInvoiceNumber . '.pdf';

        return $pdf->stream($fileName); 
    }

    private function reverseAndClearJournal(string $journalGroupId, string $reversalDescription, $referenceModel)
    {
        $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
        if ($originalEntries->isEmpty()) return;

        $debitEntries = [];
        $creditEntries = [];

        foreach ($originalEntries as $entry) {
            if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal: " . $entry->description];
            if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal: " . $entry->description];
        }

        if (!empty($debitEntries) || !empty($creditEntries)) {
            $this->accountingService->postJournal(
                $journalGroupId . "-REV", 
                now(), 
                $reversalDescription, 
                $debitEntries, 
                $creditEntries, 
                $referenceModel,
                Auth::id()
            );
        }  
    }
}