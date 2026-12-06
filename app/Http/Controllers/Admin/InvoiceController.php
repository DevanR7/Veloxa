<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ClientOrder; // Disesuaikan dengan penamaan model Order Anda
use App\Models\Tax;
use App\Models\PaymentMethod;
use App\Models\CompanyBankAccount;
use App\Models\User;
use App\Models\Employee;
use App\Models\InvoiceReturn;
use App\Models\InvoiceAdjustment;
use App\Models\ClientLedger;
use App\Models\GeneralLedger;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\InvoiceMail;

use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use App\Http\Requests\StoreInvoiceRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

// IMPORT INERTIA
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod;

    protected $accountingService;
    protected $accountingSettings;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-invoices', only: ['index', 'show', 'getTab', 'downloadPDF', 'downloadSuratJalan']),
            new Middleware('can:create-invoices', only: ['create', 'store', 'createFromOrder']),
            new Middleware('can:edit-invoices', only: ['edit', 'update', 'updateColy', 'confirm', 'requestApproval', 'rejectApproval']),
            new Middleware('can:cancel-invoices', only: ['cancel']),
            new Middleware('can:edit-invoices', only: ['processRefund', 'cancelRefund']),
            new Middleware('stock.freeze', only: ['store', 'update', 'confirm', 'cancel', 'processRefund', 'cancelRefund']),
        ];
    }

    public function __construct(AccountingService $accountingService, AccountingSettingService $accountingSettingService) 
    {
        $this->accountingService = $accountingService;
        $this->accountingSettings = $accountingSettingService;
    }

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Invoice::class);
        
        $tab = $request->input('tab', 'all');
        $invoices = null;
        $bulkPayments = null;

        if ($tab === 'payments') {
            if (!Auth::user()->can('view-bulk-payments')) {
                abort(403, 'Anda tidak memiliki wewenang untuk melihat riwayat pembayaran.');
            }

            $bpQuery = \App\Models\BulkInvoicePayment::with(['client', 'paymentMethod', 'processedByUser'])
                ->latest();

            if (!Auth::user()->isGlobal()) {
                $bpQuery->where('branch_id', Auth::user()->branch_id);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $bpQuery->where(function ($q) use ($search) {
                    $q->where('payment_number', 'like', "%{$search}%")
                      ->orWhere('reference_number', 'like', "%{$search}%")
                      ->orWhereHas('client', function ($c) use ($search) {
                          $c->where('client_name', 'like', "%{$search}%");
                      });
                });
            }

            if ($request->filled('start_date')) $bpQuery->whereDate('payment_date', '>=', $request->start_date);
            if ($request->filled('end_date')) $bpQuery->whereDate('payment_date', '<=', $request->end_date);
            if ($request->filled('status')) $bpQuery->where('status', $request->status);

            $bulkPayments = $bpQuery->paginate(request('per_page', 15))->withQueryString();
        } else {
            // Optimize query by eager loading relationships used in the list
            $query = Invoice::with(['client', 'salesperson', 'returns', 'items.product', 'adjustments', 'deductingReturns', 'payments']);

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('invoice_number', 'like', "%{$search}%")
                      ->orWhereHas('client', fn($q) => $q->where('client_name', 'like', "%{$search}%"));
                });
            }

            match ($tab) {
                'active'    => $query->whereNotIn('status', ['draft', 'cancelled', 'pending_approval']),
                'draft'     => $query->whereIn('status', ['draft', 'pending_approval']),
                'cancelled' => $query->where('status', 'cancelled'),
                default     => null,
            };

            if ($request->filled('start_date')) $query->whereDate('order_date', '>=', $request->start_date);
            if ($request->filled('end_date')) $query->whereDate('order_date', '<=', $request->end_date);
            
            if ($request->filled('status')) {
                if ($request->status === 'overdue') {
                    $query->whereNotIn('status', ['paid', 'cancelled', 'draft', 'pending_approval'])
                          ->whereDate('due_date', '<', now());
                } else {
                    $query->where('status', $request->status);
                }
            }

            $sort = $request->get('sort', 'terbaru');
            switch ($sort) {
                case 'terlama':
                    $query->orderBy('order_date', 'asc');
                    break;
                case 'klien_az':
                    $query->join('clients', 'invoices.client_id', '=', 'clients.client_id')->orderBy('clients.client_name', 'asc')->select('invoices.*');
                    break;
                case 'klien_za':
                    $query->join('clients', 'invoices.client_id', '=', 'clients.client_id')->orderBy('clients.client_name', 'desc')->select('invoices.*');
                    break;
                default:
                    $query->orderBy('order_date', 'desc')->orderBy('invoice_id', 'desc');
                    break;
            }

            $invoices = $query->paginate(request('per_page', 15))->appends($request->query());
        }

        $unpaidInvoices = Invoice::whereIn('status', ['unpaid', 'partially_paid'])
                            ->with(['adjustments', 'deductingReturns', 'payments'])
                            ->get();

        $stats = [
            'revenue_paid' => Invoice::where('status', 'paid')->sum('amount_paid'),
            'unpaid_amount' => $unpaidInvoices->sum(fn($inv) => $inv->real_remaining_balance),
            'unpaid_count' => $unpaidInvoices->count(),
            'draft_count' => Invoice::whereIn('status', ['draft', 'pending_approval'])->count(),
            'overdue_count' => Invoice::whereNotIn('status', ['paid', 'cancelled', 'draft', 'pending_approval'])->whereDate('due_date', '<', now())->count()
        ];

        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('name')->get();
        $companyBankAccounts = CompanyBankAccount::getAvailableBanks()->where('show_in_invoice', true)->load('branch');

        return Inertia::render('Invoices/Index', [
            'invoices' => $invoices,
            'bulkPayments' => $bulkPayments,
            'stats' => $stats,
            'paymentMethods' => $paymentMethods,
            'companyBankAccounts' => $companyBankAccounts,
            'filters' => $request->only(['search', 'start_date', 'end_date', 'status', 'sort', 'tab'])
        ]);
    }

    public function predictNumber(Request $request)
    {
        Gate::authorize('create', Invoice::class);

        $orderDate = $request->query('order_date', now()->format('Y-m-d'));
        $salesUserId = $request->query('employee_id_sales');
        $clientId = $request->query('client_id');
        $hasTax = $request->boolean('has_tax', false);
        $orderSource = $request->query('order_source', 'sales');

        $predicted = Invoice::generateInvoiceNumber($orderDate, $salesUserId, $orderSource, $hasTax, null, $clientId);

        return response()->json(['predicted_number' => $predicted]);
    }

    // FIX: Ubah ke JSON API untuk Tab Lazy Load di Halaman Show.vue
    public function getTab(Invoice $invoice, $tab)
    {
        Gate::authorize('view', $invoice);

        switch ($tab) {
            case 'history':
                $data = $invoice->payments()->with(['receivedBy', 'paymentMethod', 'bulkPayment', 'companyBankAccount'])->latest('payment_date')->get();
                return response()->json($data);
            case 'returns':
                $data = $invoice->returns()->withTrashed()->with('items.product')->latest('return_date')->get();
                return response()->json($data);
            case 'adjustments':
                $data = $invoice->adjustments()->with('user')->latest('adjustment_date')->get();
                return response()->json($data);
            default:
                return response()->json(['error' => 'Tab tidak ditemukan'], 404);
        }
    }

    public function show(Invoice $invoice): Response
    {
        Gate::authorize('view', $invoice);
        
        $invoice->load([
            'client', 'salesperson', 'servingSalesperson', 'payments.receivedBy', 'payments.paymentMethod', 'payments.bulkPayment', 'payments.companyBankAccount',
            'items.product' => fn($query) => $query->withTrashed(),
            'tax', 'adjustments', 'returns' => fn($query) => $query->withTrashed()->with('items.product'), 'additionalCosts',
            'deliveryOrder', 'deliveryOrders' => fn($q) => $q->orderBy('delivery_order_id', 'desc')
        ]);

        if ($invoice->is_cancelled) {
            $invoice->load('cancellationLog.user');
        }

        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('name')->get();
        $companyBankAccounts = CompanyBankAccount::getAvailableBanks()->where('show_in_invoice', true)->load('branch');
        $gatewayMethod = PaymentMethod::where('is_active', true)->where('type', 'gateway')->first();

        // Ambil riwayat refund dari Jurnal Umum secara presisi
        $refunds = \App\Models\GeneralLedger::where('reference_type', Invoice::class)
            ->where('reference_id', $invoice->invoice_id)
            ->where('journal_group_id', 'LIKE', 'REFUND-INV-%')
            ->where('debit', '>', 0)
            ->get()
            ->map(function ($item) {
                return [
                    'journal_group_id' => $item->journal_group_id,
                    'encoded_journal_id' => base64_encode($item->journal_group_id),
                    'transaction_date' => $item->transaction_date ? \Carbon\Carbon::parse($item->transaction_date)->format('Y-m-d') : null,
                    'amount' => (float)$item->debit,
                    'description' => $item->description,
                ];
            })->values();

        $cancelledPayments = \App\Models\AuditLog::with('user')->where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->invoice_id)
            ->where('action', 'deleted')
            ->where('description', 'LIKE', 'Menghapus pembayaran%')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($log) {
                return [
                    'id' => $log->id,
                    'created_at' => $log->created_at ? \Carbon\Carbon::parse($log->created_at)->format('Y-m-d H:i:s') : null,
                    'description' => $log->description,
                    'user_name' => $log->user ? ($log->user_type === 'client' ? $log->user->client_name : $log->user->full_name) : 'System',
                ];
            })->values();

        $creatorLog = \App\Models\AuditLog::with('user')
            ->where('subject_type', Invoice::class)
            ->where('subject_id', $invoice->invoice_id)
            ->where('action', 'created')
            ->first();
            
        $creatorName = $creatorLog && $creatorLog->user ? $creatorLog->user->full_name : 'Sistem';

        $settings = \App\Models\Setting::getAllSettings();
        $defaultDocumentTitle = $settings['default_invoice_document_title'] ?? 'INVOICE';

        return Inertia::render('Invoices/Show', [
            'invoice' => $invoice,
            'paymentMethods' => $paymentMethods,
            'companyBankAccounts' => $companyBankAccounts,
            'gatewayMethod' => $gatewayMethod,
            'refunds' => $refunds,
            'cancelledPayments' => $cancelledPayments,
            'creatorName' => $creatorName,
            'defaultDocumentTitle' => $defaultDocumentTitle,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Invoice::class);
        
        $clients = Client::where('is_active', true)->orderBy('client_name')->get();
        $products = Product::with('unit')->where('is_active', true)->orderBy('product_name')->get()->each->append(['selling_price']);
        $taxes = Tax::where('is_active', true)->get();
        $salesUsers = Employee::getAvailableSales();
        // $currencies = \App\Models\Currency::where('is_active', true)->get();
        $currencies = [];
        $projects = \App\Models\Project::where('status', 'active')->orderBy('name')->get(['project_id', 'project_number', 'name']);
        
        return Inertia::render('Invoices/Create', [
            'clients' => $clients,
            'products' => $products,
            'taxes' => $taxes,
            'salesUsers' => $salesUsers,
            'currencies' => $currencies,
            'projects' => $projects,
            'order' => null
        ]);
    }

    public function createFromOrder(ClientOrder $order): Response
    {
        Gate::authorize('create', Invoice::class);
        
        $order->load('items.product');
        $clients = Client::where('is_active', true)->orderBy('client_name')->get();
        $products = Product::with('unit')->where('is_active', true)->orderBy('product_name')->get()->each->append(['selling_price']);
        $taxes = Tax::where('is_active', true)->get();
        $salesUsers = Employee::getAvailableSales();
        $projects = \App\Models\Project::where('status', 'active')->orderBy('name')->get(['project_id', 'project_number', 'name']);
        
        return Inertia::render('Invoices/Create', [
            'clients' => $clients,
            'products' => $products,
            'taxes' => $taxes,
            'salesUsers' => $salesUsers,
            'projects' => $projects,
            'order' => $order
        ]);
    }

    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($this->isDateClosed($validated['order_date'])) {
            return back()->with('error', 'Gagal: Tanggal invoice berada di periode akuntansi yang sudah ditutup.')->withInput();
        }

        try {
            DB::beginTransaction();

            $originOrder = isset($validated['client_order_id']) ? ClientOrder::find($validated['client_order_id']) : null;
            $subtotalProducts = 0;
            $productsToSave = [];

            foreach ($validated['products'] as $productData) {
                $product = Product::find($productData['product_id']);
                $stockRecord = getStockRecord($product->product_id, true, Auth::user()->branch_id);

                $price = round((float) $productData['custom_price'], 2);
                $quantity = (float) $productData['quantity'];
                
                $itemFinalPrice = $price;
                $discounts = [];
                if (!empty($productData['discounts']) && is_array($productData['discounts'])) {
                    foreach ($productData['discounts'] as $disc) {
                        $discVal = floatval($disc);
                        if ($discVal > 0) {
                            $itemFinalPrice *= (1 - $discVal / 100);
                            $discounts[] = $discVal;
                        }
                    }
                }

                $subtotalItem = round($quantity * $itemFinalPrice, 2);
                $subtotalProducts = round($subtotalProducts + $subtotalItem, 2);

                if (!empty($productData['update_master_price']) && $stockRecord) {
                    $stockRecord->update(['selling_price' => $price]);
                }

                $productsToSave[] = [
                    'product_id' => $product->product_id,
                    'quantity' => $quantity,
                    'price_per_unit' => $price,
                    'hpp' => $stockRecord ? $stockRecord->average_cost : 0, 
                    'discounts' => empty($discounts) ? null : $discounts,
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

            $applyDiscFee = $validated['apply_disc_fee'] ?? false;
            $discFeePercent = $validated['disc_fee_percent'] ?? null;

            $calcOptions = [
                'subtotal' => $subtotalProducts,
                'discount_percentage' => $validated['discount_percentage'] ?? null,
                'discount_amount' => $validated['discount_amount'] ?? null,
                'apply_disc_fee' => $applyDiscFee,
                'disc_fee_percent' => $discFeePercent,
                'disc_fee_amount' => $validated['disc_fee_amount'] ?? null,
                'apply_rounding_discount' => $validated['apply_rounding_discount'] ?? false,
                'rounding_discount_amount' => $validated['rounding_discount_amount'] ?? null,
                'use_custom_dpp_factor' => $validated['use_custom_dpp_factor'] ?? false,
                'custom_dpp_factor' => $validated['custom_dpp_factor'] ?? null,
                'tax_ids' => !empty($validated['tax_id']) ? [$validated['tax_id']] : [],
                'additional_costs_total' => $totalAdditionalCosts,
                'currency_code' => $validated['currency_code'] ?? 'IDR',
            ];

            $calcResult = \App\Services\InvoiceCalculator::calculate($calcOptions);

            $salesUserId = $validated['employee_id_sales'] ?? null;
            $orderSource = 'sales';
            
            if ($originOrder) {
                $orderSource = $originOrder->order_source;
                if (!array_key_exists('employee_id_sales', $validated) && $originOrder->employee_id_sales) {
                    $salesUserId = $originOrder->employee_id_sales;
                }
            }

            $hasTax = !empty($validated['tax_id']) || !empty($validated['taxes']);
            $action = $request->input('action', 'submit');
            $status = $action === 'draft' ? 'draft' : 'pending_approval';

            $targetBranchId = null;
            if ($salesUserId) {
                $salesEmp = Employee::find($salesUserId);
                if ($salesEmp && $salesEmp->branch_id) {
                    $targetBranchId = $salesEmp->branch_id;
                }
            }
            if (!$targetBranchId && !empty($validated['client_id'])) {
                $clientObj = Client::find($validated['client_id']);
                if ($clientObj && $clientObj->branch_id) {
                    $targetBranchId = $clientObj->branch_id;
                }
            }
            if (!$targetBranchId) {
                $targetBranchId = Auth::user()->branch_id;
            }

            if ($status === 'draft') {
                $invoiceNumber = 'PROFORMA-INV-' . time() . '-' . rand(100, 999);
            } else {
                $invoiceNumber = Invoice::generateInvoiceNumber($validated['order_date'], $salesUserId, $orderSource, $hasTax, $targetBranchId, $validated['client_id']);
            }

            $withholdingTaxAmount = 0;
            if (!empty($validated['withholding_tax_id'])) {
                $wht = \App\Models\Tax::find($validated['withholding_tax_id']);
                if ($wht && $wht->is_withholding) {
                    $withholdingTaxAmount = round($calcResult['dpp'] * ($wht->rate / 100), 2);
                }
            }

            $invoice = Invoice::create([
                'branch_id' => $targetBranchId,
                'invoice_number' => $invoiceNumber,
                'client_id' => $validated['client_id'],
                'employee_id_sales' => $salesUserId,
                'project_id' => $validated['project_id'] ?? null,
                'tax_id' => $validated['tax_id'] ?? null,
                'withholding_tax_id' => $validated['withholding_tax_id'] ?? null,
                'withholding_tax_amount' => $withholdingTaxAmount,
                'efaktur_number' => $validated['efaktur_number'] ?? null,
                'order_date' => $validated['order_date'],
                'due_date' => $validated['due_date'],
                'total_coly' => $request->input('total_coly', 1), 
                'subtotal' => $calcResult['subtotal'],
                'discount_percentage' => $validated['discount_percentage'] ?? 0, 
                'discount_amount' => $calcResult['global_discount_amount'] ?? 0,
                'apply_disc_fee' => $applyDiscFee,
                'disc_fee_percent' => $discFeePercent,
                'disc_fee_amount' => $calcResult['disc_fee_amount'],
                'apply_rounding_discount' => $validated['apply_rounding_discount'] ?? false,
                'rounding_discount_amount' => $calcResult['rounding_discount_amount'],
                'use_custom_dpp_factor' => $validated['use_custom_dpp_factor'] ?? false,
                'custom_dpp_factor' => $calcResult['dpp_factor'],
                'taxable_amount' => $calcResult['taxable_base'],
                'dpp' => $calcResult['dpp'],
                'ppn' => $calcResult['ppn'],
                'total_amount' => $calcResult['grand_total'],
                'delivery_status' => $validated['delivery_status'] ?? 'pending',
                'status' => $status,
                'employee_id_sales' => $salesUserId,
                'serving_employee_id' => $validated['serving_employee_id'] ?? null,
                'primary_commission_percentage' => $validated['primary_commission_percentage'] ?? 100.00,
                'serving_commission_percentage' => $validated['serving_commission_percentage'] ?? 0.00,
                'amount_paid' => 0,
                'notes' => $validated['notes'] ?? null,
                'currency_code' => $validated['currency_code'] ?? 'IDR',
                'exchange_rate' => $validated['exchange_rate'] ?? 1.0,
            ]);

            // Pivot table has been removed in favor of single tax_id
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
            $msg = $status === 'draft' ? 'Invoice berhasil disimpan sebagai Draf.' : 'Invoice berhasil diajukan untuk persetujuan (Menunggu Persetujuan).';
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Invoice store error: ' . $e->getMessage(), ['exception' => $e]);

            return back()->withInput()->with('error', 'Gagal menyimpan invoice. Silakan periksa data dan coba lagi.');
        }
    }

    public function edit(Invoice $invoice): Response|RedirectResponse
    {
        Gate::authorize('update', $invoice);

        if (!in_array($invoice->status, ['draft', 'pending_approval'])) {
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)
                ->with('error', 'Hanya dokumen Draft dan Menunggu Persetujuan yang bisa diubah.');
        }

        $invoice->load(['items.product', 'tax', 'additionalCosts']);
        $clients = Client::where('is_active', true)->orderBy('client_name')->get();
        $products = Product::with('unit')->where('is_active', true)->orderBy('product_name')->get()->each->append(['selling_price']);
        $taxes = Tax::where('is_active', true)->get();
        $salesUsers = Employee::getAvailableSales();
        // $currencies = \App\Models\Currency::where('is_active', true)->get();
        $currencies = [];
        $projects = \App\Models\Project::where('status', 'active')->orderBy('name')->get(['project_id', 'project_number', 'name']);

        return Inertia::render('Invoices/Edit', [
            'invoice' => $invoice,
            'clients' => $clients,
            'products' => $products,
            'taxes' => $taxes,
            'salesUsers' => $salesUsers,
            'currencies' => $currencies,
            'projects' => $projects
        ]);
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        if (!in_array($invoice->status, ['draft', 'pending_approval'])) {
            return back()->with('error', 'Gagal: Hanya invoice berstatus Draft atau Menunggu Persetujuan yang bisa diubah.');
        }

        if ($error = $this->checkTransactionLock($invoice->order_date)) {
            return back()->with('error', "Gagal Update: " . $error);
        }

        $validated = $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'employee_id_sales' => 'nullable|exists:employees,id',
            'serving_employee_id' => 'nullable|exists:employees,id',
            'primary_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'serving_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'order_date' => 'required|date',
            'due_date' => 'required|date',
            'total_coly' => 'nullable|integer|min:0',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.item_id' => 'nullable|exists:invoice_items,item_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'products.*.custom_price' => 'required|numeric|min:0',
            'products.*.update_master_price' => 'nullable|boolean',
            'products.*.discounts' => 'nullable|array',
            'products.*.discounts.*' => 'numeric|min:0|max:100',
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string|max:255',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'apply_disc_fee' => 'nullable|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'nullable|boolean',
            'rounding_discount_amount' => 'nullable|numeric',
            'use_custom_dpp_factor' => 'nullable|boolean',
            'custom_dpp_factor' => 'nullable|numeric|min:0',
            'currency_code' => 'nullable|string|max:3',
            'exchange_rate' => 'nullable|numeric|min:0.000001',
            'tax_id' => 'nullable|exists:taxes,id',
            'withholding_tax_id' => 'nullable|exists:taxes,id',
            'notes' => 'nullable|string',
            'project_id' => 'nullable|exists:projects,project_id',
            'efaktur_number' => 'nullable|string|max:19',
        ]);

        if ($this->isDateClosed($request->order_date)) {
            return back()->with('error', 'Gagal Update: Tanggal baru berada dalam periode yang ditutup.')->withInput();
        }

        try {
            DB::beginTransaction();

            // =======================================================================
            // FIX BUG 1062: GENERATE ULANG NOMOR FAKTUR JIKA SALES BERUBAH ATAU MENJADI SUBMIT
            // =======================================================================
            $newSalesId = $validated['employee_id_sales'] ?? null;
            $oldSalesId = $invoice->employee_id_sales;

            $oldOrderDate = \Carbon\Carbon::parse($invoice->order_date);
            $newOrderDate = \Carbon\Carbon::parse($validated['order_date']);

            $oldHasTax = !empty($invoice->tax_id);
            $newHasTax = !empty($validated['tax_id']);

            $action = $request->input('action', 'submit');
            $newStatus = $action === 'draft' ? 'draft' : 'pending_approval';

            $targetBranchId = $invoice->branch_id;
            if ($newSalesId) {
                $salesEmp = Employee::find($newSalesId);
                if ($salesEmp && $salesEmp->branch_id) {
                    $targetBranchId = $salesEmp->branch_id;
                }
            }
            if (!$targetBranchId && !empty($validated['client_id'])) {
                $clientObj = Client::find($validated['client_id']);
                if ($clientObj && $clientObj->branch_id) {
                    $targetBranchId = $clientObj->branch_id;
                }
            }

            // Regenerate invoice number if specific attributes changed on official invoice
            if (!str_starts_with($invoice->invoice_number, 'PROFORMA-') && ($newSalesId != $oldSalesId || $oldOrderDate->format('Ym') != $newOrderDate->format('Ym') || $oldHasTax != $newHasTax)) {
                // Official invoice changed critical fields, regenerate number
                $orderSource = str_contains($invoice->invoice_number, '/OL') ? 'client' : 'sales';
                $newInvoiceNumber = Invoice::generateInvoiceNumber($validated['order_date'], $newSalesId, $orderSource, $newHasTax, $targetBranchId, $validated['client_id'] ?? $invoice->client_id);
                
                // Tambahkan -CANC- ke nomor lama supaya bisa di-reuse oleh Gap Finder
                DB::table('invoices')->where('invoice_id', $invoice->invoice_id)->update([
                    'invoice_number' => $invoice->invoice_number . '-CANC-' . substr(uniqid(), -4)
                ]);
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
                $stockRecord = getStockRecord($product->product_id, true, $invoice->branch_id);

                $price = round((float) $productData['custom_price'], 2);
                $quantity = (float) $productData['quantity'];
                
                $itemFinalPrice = $price;
                $discounts = [];
                if (!empty($productData['discounts']) && is_array($productData['discounts'])) {
                    foreach ($productData['discounts'] as $disc) {
                        $discVal = floatval($disc);
                        if ($discVal > 0) {
                            $itemFinalPrice *= (1 - $discVal / 100);
                            $discounts[] = $discVal;
                        }
                    }
                }

                $itemSubtotal = round($quantity * $itemFinalPrice, 2);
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
                            'discounts' => empty($discounts) ? null : $discounts,
                            'hpp' => $currentHpp 
                        ]);
                    } else {
                        $invoice->items()->create([
                            'product_id' => $product->product_id,
                            'quantity' => $quantity,
                            'price_per_unit' => $price,
                            'subtotal' => $itemSubtotal,
                            'discounts' => empty($discounts) ? null : $discounts,
                            'hpp' => $currentHpp 
                        ]);
                    }
                } else {
                    $invoice->items()->create([
                        'product_id' => $product->product_id,
                        'quantity' => $quantity,
                        'price_per_unit' => $price,
                        'subtotal' => $itemSubtotal,
                        'discounts' => empty($discounts) ? null : $discounts,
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

            $applyDiscFee = $validated['apply_disc_fee'] ?? false;
            $discFeePercent = $validated['disc_fee_percent'] ?? null;

            $calcOptions = [
                'subtotal' => $subtotalProducts,
                'discount_percentage' => $validated['discount_percentage'] ?? null,
                'discount_amount' => $validated['discount_amount'] ?? null,
                'apply_disc_fee' => $applyDiscFee,
                'disc_fee_percent' => $discFeePercent,
                'disc_fee_amount' => $validated['disc_fee_amount'] ?? null,
                'apply_rounding_discount' => $validated['apply_rounding_discount'] ?? false,
                'rounding_discount_amount' => $validated['rounding_discount_amount'] ?? null,
                'use_custom_dpp_factor' => $validated['use_custom_dpp_factor'] ?? false,
                'custom_dpp_factor' => $validated['custom_dpp_factor'] ?? null,
                'tax_ids' => !empty($validated['tax_id']) ? [$validated['tax_id']] : [],
                'additional_costs_total' => $totalAdditionalCosts,
                'currency_code' => $validated['currency_code'] ?? 'IDR',
            ];

            $calcResult = \App\Services\InvoiceCalculator::calculate($calcOptions);

            $finalNotes = $validated['notes'] ?? null;

            $withholdingTaxAmount = 0;
            if (!empty($validated['withholding_tax_id'])) {
                $wht = \App\Models\Tax::find($validated['withholding_tax_id']);
                if ($wht && $wht->is_withholding) {
                    $withholdingTaxAmount = round($calcResult['dpp'] * ($wht->rate / 100), 2);
                }
            }

            $invoice->update([
                'invoice_number' => $newInvoiceNumber,
                'client_id' => $validated['client_id'],
                'project_id' => $validated['project_id'] ?? null,
                'tax_id' => $validated['tax_id'] ?? null,
                'withholding_tax_id' => $validated['withholding_tax_id'] ?? null,
                'withholding_tax_amount' => $withholdingTaxAmount,
                'efaktur_number' => $validated['efaktur_number'] ?? null,
                'order_date' => $validated['order_date'],
                'due_date' => $validated['due_date'],
                'total_coly' => $request->input('total_coly', 1), 
                'subtotal' => $calcResult['subtotal'],
                'discount_percentage' => $validated['discount_percentage'] ?? 0, 
                'discount_amount' => $calcResult['global_discount_amount'] ?? 0,
                'apply_disc_fee' => $applyDiscFee,
                'disc_fee_percent' => $discFeePercent,
                'disc_fee_amount' => $calcResult['disc_fee_amount'],
                'apply_rounding_discount' => $validated['apply_rounding_discount'] ?? false,
                'rounding_discount_amount' => $calcResult['rounding_discount_amount'],
                'use_custom_dpp_factor' => $validated['use_custom_dpp_factor'] ?? false,
                'custom_dpp_factor' => $calcResult['dpp_factor'],
                'taxable_amount' => $calcResult['taxable_base'],
                'dpp' => $calcResult['dpp'],
                'ppn' => $calcResult['ppn'],
                'total_amount' => $calcResult['grand_total'],
                'delivery_status' => $validated['delivery_status'] ?? $invoice->delivery_status,
                'employee_id_sales' => $newSalesId,
                'serving_employee_id' => $validated['serving_employee_id'] ?? $invoice->serving_employee_id,
                'primary_commission_percentage' => $validated['primary_commission_percentage'] ?? $invoice->primary_commission_percentage,
                'serving_commission_percentage' => $validated['serving_commission_percentage'] ?? $invoice->serving_commission_percentage,
                'notes' => $finalNotes,
                'currency_code' => $validated['currency_code'] ?? $invoice->currency_code,
                'exchange_rate' => $validated['exchange_rate'] ?? $invoice->exchange_rate,
                'status' => $newStatus,
            ]);

            // taxes()->sync has been removed as we use single tax_id

            DB::commit();
            $msg = $newStatus === 'draft' && $invoice->status === 'pending_approval' ? 'Invoice diubah dan status dikembalikan menjadi DRAFT.' : 'Invoice berhasil diperbarui.';
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal update: ' . $e->getMessage())->withInput();
        }
    }

    public function updateColy(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $request->validate([
            'total_coly' => 'required|integer|min:0'
        ]);

        $invoice->update(['total_coly' => $request->total_coly]);

        return back()->with('success', 'Jumlah Koli berhasil disimpan. Silakan cetak PDF.');
    }

    public function updateDeliveryStatus(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);

        $validated = $request->validate([
            'delivery_status' => 'required|string|in:pending,processing,packing,shipping,delivered,returned'
        ]);

        $invoice->update([
            'delivery_status' => $validated['delivery_status']
        ]);

        return back()->with('success', 'Status pengiriman berhasil diperbarui menjadi ' . strtoupper($validated['delivery_status']) . '.');
    }

    // =========================================================================
    // FITUR BARU: MULTI-TIER AUTHORIZATION (Draft -> Pending -> Confirm)
    // =========================================================================
    public function requestApproval(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('requestApproval', $invoice);

        if ($invoice->status !== 'draft') {
            return back()->with('error', 'Hanya invoice Draft yang bisa diajukan persetujuan.');
        }

        $invoice->update(['status' => 'pending_approval']);
        return back()->with('success', 'Faktur berhasil diajukan untuk ditinjau oleh Manajer.');
    }

    public function rejectApproval(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('confirm', $invoice); // Usually only someone who can post can reject

        if ($invoice->status !== 'pending_approval') {
            return back()->with('error', 'Hanya invoice berstatus Menunggu Persetujuan yang bisa ditolak.');
        }

        $request->validate(['reject_notes' => 'required|string|max:500']);
        $notes = $request->input('reject_notes');

        $invoice->update([
            'status' => 'draft',
            'system_notes' => trim($invoice->system_notes . "\n\n[ " . now()->format('d/m/Y H:i') . " ] Ajuan Posting Ditolak (Oleh: " . Auth::user()->full_name . ")\n- Alasan: {$notes}")
        ]);

        return back()->with('success', 'Faktur dikembalikan ke pembuat (Status: Draft) untuk direvisi.');
    }

    // =========================================================================

    public function cancelApproval(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('cancelApproval', $invoice);

        if ($invoice->status !== 'pending_approval') {
            return back()->with('error', 'Hanya invoice berstatus Menunggu Persetujuan yang bisa dibatalkan pengajuannya.');
        }

        $invoice->update(['status' => 'draft']);
        
        return back()->with('success', 'Pengajuan faktur berhasil dibatalkan. Status kembali menjadi Draft.');
    }

    public function confirm(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('confirm', $invoice);

        if (!in_array($invoice->status, ['draft', 'pending_approval'])) {
            return back()->with('error', 'Hanya invoice berstatus DRAFT atau PENDING APPROVAL yang bisa dikonfirmasi.');
        }

        if ($this->isDateClosed($invoice->order_date)) {
             return back()->with('error', 'Gagal: Tanggal invoice berada di periode akuntansi yang sudah ditutup.');
        }

        // IMPLEMENTASI LATE NUMBERING: Generate nomor Invoice resmi saat dikonfirmasi (masuk jurnal)
        if (str_starts_with($invoice->invoice_number, 'PROFORMA-')) {
            $hasTax = !empty($invoice->tax_id);
            $orderSource = str_contains($invoice->invoice_number, '/OL') ? 'client' : 'sales'; // Not super reliable if it's PROFORMA-, wait, let's just use sales as default or from origin order.
            $orderSource = 'sales';
            if ($invoice->clientOrder) {
                $orderSource = $invoice->clientOrder->order_source;
            }
            $invoice->invoice_number = Invoice::generateInvoiceNumber(
                $invoice->order_date, 
                $invoice->employee_id_sales, 
                $orderSource, 
                $hasTax, 
                $invoice->branch_id, 
                $invoice->client_id
            );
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
        $vatOutAccountId = $this->accountingSettings->getVatOutId();
        $otherIncomeAccountId = $this->accountingSettings->getOtherIncomeId();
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

                // [NEW] Record stock movement (Sales)
                \App\Services\InventoryService::recordMovement(
                    $item->product_id,
                    $invoice->branch_id,
                    'invoice',
                    $invoice->invoice_id,
                    $invoice->invoice_number,
                    'Penjualan Invoice',
                    0,
                    $item->quantity,
                    $stockRecord->average_cost,
                    Auth::id(),
                    $invoice->order_date
                );

                $currentHpp = $stockRecord->average_cost;
                $item->update(['hpp' => $currentHpp]);

                $itemHppTotal = round($item->quantity * $currentHpp, 2);
                $totalHpp = round($totalHpp + $itemHppTotal, 2);
            }
            $invoice->update([
                'status' => 'unpaid',
                'invoice_number' => $invoice->invoice_number
            ]);
            $journalGroupId = "INV-" . $invoice->invoice_number;
            $description = "Penjualan Invoice #" . $invoice->invoice_number . " (" . $invoice->client->client_name . ")";

            $totalAdditionalCosts = $invoice->additionalCosts()->sum('amount');
            $totalTaxJournal = $invoice->ppn ?? 0;
            $revenueFromProducts = round($invoice->total_amount - $totalAdditionalCosts - $totalTaxJournal, 2);
            
            // CONVERT TO BASE CURRENCY
            $exchangeRate = $invoice->exchange_rate ?: 1.0;
            $baseTotalAmount = round($invoice->total_amount * $exchangeRate, 2);
            $baseAdditionalCosts = round($totalAdditionalCosts * $exchangeRate, 2);
            $baseTax = round($totalTaxJournal * $exchangeRate, 2);
            $baseRevenue = round($revenueFromProducts * $exchangeRate, 2);

            $debitEntries = [
                [$arAccountId, $baseTotalAmount, "Piutang atas " . $invoice->client->client_name . ($invoice->currency_code !== 'IDR' ? " (Curr: {$invoice->currency_code})" : "")],
                [$cogsAccountId, $totalHpp, "HPP Invoice #" . $invoice->invoice_number]
            ];
            $creditEntries = [
                [$salesRevenueAccountId, $baseRevenue, "Pendapatan Penjualan"],
                [$inventoryAccountId, $totalHpp, "Pengurangan Stok (COGS)"]
            ];
            if ($totalAdditionalCosts > 0) {
                 if (!$otherIncomeAccountId) {
                     throw new \Exception("Gagal: Akun Pendapatan Lain-lain (untuk biaya tambahan) belum diatur di Pengaturan Akuntansi.");
                 }
                 $creditEntries[] = [$otherIncomeAccountId, $baseAdditionalCosts, "Pendapatan Biaya Tambahan"];
            }
            if ($totalTaxJournal > 0) {
                 if (!$vatOutAccountId) {
                     throw new \Exception("Gagal: Akun PPN Keluaran belum diatur di Pengaturan Akuntansi.");
                 }
                 $creditEntries[] = [$vatOutAccountId, $baseTax, "Hutang Pajak Keluaran (PPN)"];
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
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request, Invoice $invoice): RedirectResponse
    {
        Gate::authorize('cancel', $invoice);

        $validated = $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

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

        try {
            DB::beginTransaction();

            $relatedOrders = ClientOrder::where('invoice_id', $invoice->invoice_id)->get();
            foreach ($relatedOrders as $order) {
                $order->update([
                    'status' => 'approved',
                    'invoice_id' => null
                ]);
            }

            if (!in_array($invoice->status, ['draft', 'pending_approval'])) {
                // Buat Reversal Journal alih-alih menghapus data GL
                $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
                if ($originalEntries->isNotEmpty()) {
                    $debitEntries = []; $creditEntries = [];
                    foreach ($originalEntries as $entry) {
                        if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal: " . $entry->description];
                        if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal: " . $entry->description];
                    }
                    
                    $this->accountingService->postJournal(
                        $journalGroupId . "-REV", now(), 
                        "Reversal Penjualan Invoice #" . $invoice->invoice_number, 
                        $debitEntries, $creditEntries, $invoice, Auth::id()
                    );
                }

                $invoice->load('items');
                foreach ($invoice->items as $item) {
                    $stockRecord = getStockRecord($item->product_id, true, $invoice->branch_id);
                    if ($stockRecord) {
                        $stockRecord->increment('stock_quantity', $item->quantity);

                        // [NEW] Record stock movement (Cancel Sales)
                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $invoice->branch_id,
                            'invoice',
                            $invoice->invoice_id,
                            $invoice->invoice_number,
                            'Batal Penjualan',
                            $item->quantity,
                            0,
                            $stockRecord->average_cost,
                            Auth::id(),
                            now()
                        );
                    }
                }
            }

            // Batalkan dokumen dengan mengubah nomornya menjadi suffix -CANC
            $invoice->cancelDocument($invoice, 'invoice_number', $validated['cancel_reason']);
            $invoice->update([
                'status' => 'cancelled',
                'system_notes' => trim($invoice->system_notes . "\n\n[ " . now()->format('d/m/Y H:i') . " ] Faktur Dibatalkan (Oleh: " . Auth::user()->full_name . ")\n- Alasan: {$validated['cancel_reason']}")
            ]);

            DB::commit();

            return redirect()->route('admin.invoices.index')->with('success', 'Invoice berhasil dibatalkan. Nomor dilepaskan dan tersedia kembali.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Invoice cancel error: ' . $e->getMessage(), [
                'invoice_id' => $invoice->invoice_id,
                'exception' => $e,
            ]);

            return back()->with('error', 'Gagal membatalkan invoice. Silakan coba lagi.');
        }
    }

    public function forceDestroy(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('cancel', $invoice);

        if ($invoice->status !== 'cancelled' || !str_contains($invoice->invoice_number, '-CANC')) {
            return back()->with('error', "Hanya invoice berstatus Batal (Canceled) yang dapat dihapus permanen.");
        }

        DB::beginTransaction();
        try {
            $invoiceNumberBase = preg_replace('/-CANC-[a-z0-9]+$/i', '', $invoice->invoice_number);
            
            // Hapus log pembatalan
            \App\Models\DocumentCancellationLog::where('document_type', Invoice::class)
                ->where('document_id', $invoice->invoice_id)
                ->delete();

            // Hapus semua GL entries yang terkait (original & reversal journal)
            GeneralLedger::where('reference_type', Invoice::class)
                ->where('reference_id', $invoice->invoice_id)
                ->delete();
            
            // Hapus juga berdasarkan journal_group_id (original INV-xxx dan INV-xxx-REV)
            GeneralLedger::where('journal_group_id', 'INV-' . $invoiceNumberBase)
                ->orWhere('journal_group_id', 'INV-' . $invoiceNumberBase . '-REV')
                ->delete();

            // Hapus items & biaya tambahan
            $invoice->items()->delete();
            $invoice->additionalCosts()->delete();
            $invoice->delete();
            
            DB::commit();
            return redirect()->route('admin.invoices.index')->with('success', 'Sampah invoice dan seluruh jurnal terkait berhasil dihapus permanen.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }

    public function getSnapToken(Request $request, Invoice $invoice)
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

            // Simpan / Timpa token ke database invoice (termasuk order_id untuk keperluan sinkronisasi)
            $invoice->update([
                'pending_snap_token' => $snapToken,
                'pending_snap_order_id' => $customOrderId,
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

    public function resetToken(Invoice $invoice): RedirectResponse
    {
        Gate::authorize('update', $invoice);
        
        $invoice->update([
            'pending_snap_token' => null,
            'pending_snap_expires_at' => null
        ]);

        return back()->with('success', 'Sesi Gateway lama berhasil dibatalkan. Silakan input nominal pembayaran yang baru.');
    }

    public function processRefund(Request $request, Invoice $invoice): \Illuminate\Http\RedirectResponse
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
                'invoice_id' => $invoice->invoice_id,
                'reference_type' => Invoice::class,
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

    public function cancelRefund(Request $request, Invoice $invoice, $encodedJournalId): \Illuminate\Http\RedirectResponse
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

            \App\Models\ClientLedger::where('reference_type', Invoice::class)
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

    public function downloadPDF(Invoice $invoice, Request $request)
    {
        Gate::authorize('view', $invoice);
        
        $invoice->load(['client', 'items.product.unit', 'tax', 'salesperson', 'additionalCosts']);

        $settings = \App\Models\Setting::getAllSettings();
        $bankAccounts = \App\Models\CompanyBankAccount::where('is_active', true)->where('show_in_pdf', true)->get();
        $defaultTitle = $settings['default_invoice_document_title'] ?? 'INVOICE';
        $documentTitle = $request->query('title', $defaultTitle);
        $paperSize = $request->query('paper_size', 'faktur_half');

        $pdfService = app(\App\Services\ReportPdfService::class);
        $pdf = $pdfService->generateInvoicePdf($invoice, $settings, $bankAccounts, $documentTitle, $paperSize);
        
        $cleanInvoiceNumber = str_replace('/', '-', $invoice->invoice_number);
        $fileName = $documentTitle . '-' . $cleanInvoiceNumber . '.pdf';

        $pdf->Output($fileName, 'I'); 
    }

    public function downloadSuratJalan(Invoice $invoice, Request $request)
    {
        Gate::authorize('view', $invoice);
        
        $invoice->load(['client', 'items.product.unit', 'salesperson']);

        $settings = \App\Models\Setting::getAllSettings();
        $paperSize = $request->query('paper_size', 'faktur_half');

        $pdfService = app(\App\Services\ReportPdfService::class);
        $pdf = $pdfService->generateSuratJalanPdf($invoice, $settings, $paperSize);
        
        $cleanInvoiceNumber = str_replace('/', '-', $invoice->invoice_number);
        $fileName = 'Surat-Jalan-' . $cleanInvoiceNumber . '.pdf';

        $pdf->Output($fileName, 'I'); 
    }

    public function sendEmail(Invoice $invoice, Request $request)
    {
        Gate::authorize('view', $invoice);

        if (!$invoice->client->email) {
            return redirect()->back()->with('error', 'Klien belum memiliki alamat email yang terdaftar.');
        }

        $invoice->load(['client', 'items.product.unit', 'tax', 'salesperson', 'additionalCosts']);

        $settings = \App\Models\Setting::getAllSettings();
        $bankAccounts = \App\Models\CompanyBankAccount::where('is_active', true)->where('show_in_pdf', true)->get();
        $defaultTitle = $settings['default_invoice_document_title'] ?? 'INVOICE';
        $documentTitle = $request->query('title', $defaultTitle);

        $pdfService = app(\App\Services\ReportPdfService::class);
        $pdf = $pdfService->generateInvoicePdf($invoice, $settings, $bankAccounts, $documentTitle);
        
        // Return as string
        $pdfOutput = $pdf->Output('', 'S'); 

        Mail::to($invoice->client->email)->queue(new InvoiceMail($invoice, $settings, $pdfOutput));

        return redirect()->back()->with('success', 'Email Invoice sedang dikirim ke Klien (via antrean).');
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

    public function reorganizeNumbers(Request $request)
    {
        $scope = $request->input('scope', 'drafts_only');

        DB::beginTransaction();
        try {
            $query = Invoice::query()->where('invoice_number', 'NOT LIKE', '%-CANC%');
            if ($scope === 'drafts_only') {
                $query->whereIn('status', ['draft', 'pending_approval', 'unpaid']);
            }
            
            $invoices = $query->orderBy('order_date', 'asc')->orderBy('invoice_id', 'asc')->get();

            // Store original numbers to know the source (/OL or not)
            $originalNumbers = [];
            foreach ($invoices as $invoice) {
                $originalNumbers[$invoice->invoice_id] = $invoice->invoice_number;
            }

            // Step 1: Temporarily wipe invoice numbers to free up the sequence and prevent collision
            foreach ($invoices as $invoice) {
                DB::table('invoices')->where('invoice_id', $invoice->invoice_id)->update([
                    'invoice_number' => 'TEMP-REORG-' . $invoice->invoice_id
                ]);
            }

            // Step 2: Regenerate numbers. They will automatically fill the lowest available gaps.
            foreach ($invoices as $invoice) {
                $origNumber = $originalNumbers[$invoice->invoice_id] ?? '';
                $orderSource = str_contains($origNumber, '/OL') ? 'client' : 'sales';
                
                $newInvoiceNumber = Invoice::generateInvoiceNumber(
                    $invoice->order_date, 
                    $invoice->employee_id_sales, 
                    $orderSource, 
                    !empty($invoice->tax_id), 
                    $invoice->branch_id, 
                    $invoice->client_id
                );
                
                DB::table('invoices')->where('invoice_id', $invoice->invoice_id)->update([
                    'invoice_number' => $newInvoiceNumber
                ]);
            }

            DB::commit();
            return back()->with('success', 'Penomoran urut (Gap Organizer) berhasil dijalankan untuk ' . $invoices->count() . ' invoice.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat mengatur ulang nomor: ' . $e->getMessage());
        }
    }

    public function bulkDownloadPdf(Request $request)
    {
        $invoiceIds = $request->input('invoice_ids', []);
        if (empty($invoiceIds)) {
            return back()->with('error', 'Tidak ada invoice yang dipilih.');
        }

        $invoices = Invoice::with(['client', 'items.product.unit', 'branch', 'picEmployee', 'tax'])
            ->whereIn('invoice_id', $invoiceIds)
            ->orderBy('order_date', 'asc')
            ->get();

        if ($invoices->isEmpty()) {
            return back()->with('error', 'Invoice tidak ditemukan.');
        }

        $settings = \App\Models\Setting::getAllSettings();
        $bankAccounts = \App\Models\CompanyBankAccount::where('is_active', true)->where('show_in_pdf', true)->get();
        
        $pdfService = app(\App\Services\ReportPdfService::class);
        $pdf = $pdfService->generateBulkInvoicePdf($invoices, $settings, $bankAccounts);

        $fileName = 'Bulk-Invoices-' . date('YmdHis') . '.pdf';
        $pdf->Output($fileName, 'D'); 
    }
}
