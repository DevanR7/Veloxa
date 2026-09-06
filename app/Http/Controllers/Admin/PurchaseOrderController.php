<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\User;
use App\Models\Employee;
use App\Models\Setting;
use App\Models\PaymentMethod;
use App\Models\CompanyBankAccount;
use App\Services\PurchaseOrderCalculator;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod; 

    protected $accountingService;
    protected $accountingSettings;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-purchase-orders', only: ['index', 'show', 'downloadPDF', 'printPO']),
            new Middleware('can:create-purchase-orders', only: ['create', 'store']),
            new Middleware('can:edit-purchase-orders', only: ['edit', 'update', 'addSupplierInvoice', 'markAsOrdered']),
            new Middleware('can:receive-purchase-orders', only: ['receive']),
            new Middleware('can:cancel-purchase-orders', only: ['cancel']),
            new Middleware('can:delete-purchase-orders', only: ['destroy']),
            new Middleware('can:create-single-payments', only: ['markAsPaid']),
            new Middleware('can:edit-purchase-orders', only: ['processRefund', 'cancelRefund']),
            new Middleware('stock.freeze', only: ['store', 'update', 'receive', 'cancel', 'destroy', 'processRefund', 'cancelRefund']),
        ];
    }

    public function __construct(
        AccountingService $accountingService,
        AccountingSettingService $accountingSettingService
    ) {
        $this->accountingService = $accountingService;
        $this->accountingSettings = $accountingSettingService;
    }

    public function index(Request $request): Response
    {
        $tab = $request->input('tab', 'all');
        $purchaseOrders = null;
        $bulkPayments = null;

        if ($tab === 'payments') {
            if (!Auth::user()->can('view-bulk-payments')) {
                abort(403, 'Anda tidak memiliki wewenang untuk melihat riwayat pembayaran.');
            }

            $bpQuery = \App\Models\BulkPurchasePayment::with(['supplier', 'paymentMethod', 'processor'])
                ->latest();

            if (!Auth::user()->isGlobal()) {
                $bpQuery->where('branch_id', Auth::user()->branch_id);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $bpQuery->where(function ($q) use ($search) {
                    $q->where('payment_number', 'like', "%{$search}%")
                      ->orWhere('reference_number', 'like', "%{$search}%")
                      ->orWhereHas('supplier', function ($s) use ($search) {
                          $s->where('supplier_name', 'like', "%{$search}%");
                      });
                });
            }

            if ($request->filled('supplier_id')) {
                $bpQuery->where('supplier_id', $request->supplier_id);
            }

            if ($request->filled('start_date')) $bpQuery->whereDate('payment_date', '>=', $request->start_date);
            if ($request->filled('end_date')) $bpQuery->whereDate('payment_date', '<=', $request->end_date);

            $bulkPayments = $bpQuery->paginate(request('per_page', 15))->withQueryString();
        } else {
            $query = PurchaseOrder::with(['supplier', 'requester', 'items', 'tax']);

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('po_number', 'like', "%{$search}%")
                      ->orWhere('supplier_invoice_number', 'like', "%{$search}%")
                      ->orWhereHas('supplier', function ($qSupplier) use ($search) {
                          $qSupplier->where('supplier_name', 'like', "%{$search}%");
                      });
                });
            }

            match ($tab) {
                'active'    => $query->whereIn('status', ['ordered', 'completed']),
                'draft'     => $query->where('status', 'draft'),
                'cancelled' => $query->where('status', 'cancelled'),
                default     => null, // 'all' — tidak filter status
            };

            if ($request->filled('supplier_id')) $query->where('supplier_id', $request->supplier_id);
            if ($request->filled('payment_status')) $query->where('payment_status', $request->payment_status);
            if ($request->filled('start_date')) $query->whereDate('order_date', '>=', $request->start_date);
            if ($request->filled('end_date')) $query->whereDate('order_date', '<=', $request->end_date);

            $sort = $request->get('sort', 'terbaru');
            switch ($sort) {
                case 'terlama':
                    $query->orderBy('order_date', 'asc');
                    break;
                case 'supplier_az':
                    $query->join('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.supplier_id')
                          ->orderBy('suppliers.supplier_name', 'asc')
                          ->select('purchase_orders.*');
                    break;
                case 'supplier_za':
                    $query->join('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.supplier_id')
                          ->orderBy('suppliers.supplier_name', 'desc')
                          ->select('purchase_orders.*');
                    break;
                default:
                    $query->orderBy('order_date', 'desc')->orderBy('po_id', 'desc');
                    break;
            }

            $purchaseOrders = $query->paginate(request('per_page', 15))->withQueryString();
        }

        // Kirim data dropdown filter ke Vue
        $suppliers = Supplier::orderBy('supplier_name')->get(['supplier_id', 'supplier_name', 'supplier_code']);

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('is_available_for_admin', true) 
            ->whereIn('type', ['direct', 'pending'])
            ->orderBy('name')->get();

        $companyBankAccounts = CompanyBankAccount::getAvailableBanks();

        $unpaidPOs = PurchaseOrder::whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->whereNotIn('status', ['draft', 'cancelled'])
            ->with(['adjustments', 'deductingReturns', 'payments'])
            ->get();

        $stats = [
            'purchase_paid' => PurchaseOrder::where('status', 'completed')->where('payment_status', 'paid')->sum('amount_paid'),
            'unpaid_amount' => $unpaidPOs->sum(fn($po) => $po->real_remaining_balance),
            'unpaid_count' => $unpaidPOs->count(),
            'draft_count' => PurchaseOrder::where('status', 'draft')->count(),
            'overdue_count' => PurchaseOrder::whereNotIn('payment_status', ['paid'])
                ->whereNotIn('status', ['draft', 'cancelled'])
                ->whereDate('due_date', '<', now())
                ->count()
        ];

        return Inertia::render('PurchaseOrders/Index', [
            'purchaseOrders'      => $purchaseOrders,
            'bulkPayments'        => $bulkPayments,
            'suppliers'           => $suppliers,
            'filters'             => $request->only(['search', 'supplier_id', 'tab', 'payment_status', 'start_date', 'end_date', 'sort']),
            'paymentMethods'      => $paymentMethods,
            'companyBankAccounts' => $companyBankAccounts,
            'stats'               => $stats
        ]);
    }


    public function create(): Response
    {
        $suppliers  = Supplier::orderBy('supplier_name')->get();
        $products   = Product::with(['stocks', 'supplierLinks'])
            ->where('is_active', true)
            ->orderBy('product_name')
            ->get();
        $employees  = Employee::where('status', 'active')->orderBy('first_name')->get();
        $taxes      = \App\Models\Tax::where('is_active', true)->get();
        // $currencies = \App\Models\Currency::where('is_active', true)->orderBy('code')->get();
        $currencies = [];
        $projects = \App\Models\Project::where('status', 'active')->orderBy('name')->get(['project_id', 'project_number', 'name']);
        
        return Inertia::render('PurchaseOrders/Create', compact('suppliers', 'products', 'employees', 'taxes', 'currencies', 'projects'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->isDateClosed($request->order_date)) {
            return back()->with('error', 'Gagal: Tanggal pesanan berada dalam periode tahun buku yang sudah ditutup.')->withInput();
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,supplier_id',
            'order_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:order_date',
            'supplier_invoice_number' => 'nullable|string|max:100',
            'requester_employee_id' => 'nullable|exists:employees,id',
            'notes' => 'nullable|string',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'products.*.price_per_unit' => 'required|numeric|min:0',
            'products.*.discounts' => 'nullable|array',
            'products.*.update_master_price' => 'nullable|boolean',
            'apply_disc_fee' => 'sometimes|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'sometimes|boolean',
            'rounding_discount_amount' => 'nullable|numeric|min:0',
            'use_custom_dpp_factor' => 'sometimes|boolean',
            'custom_dpp_factor' => 'nullable|numeric|min:0',
            'tax_id' => 'nullable|exists:taxes,id',
            'withholding_tax_id' => 'nullable|exists:taxes,id',
            'efaktur_number' => 'nullable|string|max:19',
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string|max:255',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric|min:0',
            'currency_code' => 'nullable|string|max:3',
            'exchange_rate' => 'nullable|numeric|min:0.000001',
            'project_id' => 'nullable|exists:projects,project_id',
        ]);

        DB::beginTransaction();
        try {
            $itemSubtotal = 0.0;
            foreach ($validated['products'] as $p) {
                $finalPrice = round((float) $p['price_per_unit'], 2);
                if (!empty($p['discounts']) && is_array($p['discounts'])) {
                    foreach ($p['discounts'] as $d) {
                        if (is_numeric($d)) $finalPrice *= (1 - ((float) $d / 100));
                    }
                }
                $finalPrice = round($finalPrice, 2);
                $rowTotal = round(((float) $p['quantity']) * $finalPrice, 2);
                $itemSubtotal = round($itemSubtotal + $rowTotal, 2);
            }

            $totalAdditionalCosts = 0;
            $additionalCostsToSave = [];
            if (!empty($validated['additional_costs'])) {
                foreach ($validated['additional_costs'] as $cost) {
                    $amount = round((float) $cost['amount'], 2);
                    $totalAdditionalCosts += $amount;
                    $additionalCostsToSave[] = [
                        'description' => $cost['description'],
                        'amount' => $amount
                    ];
                }
            }

            $options = $request->all();
            $options['subtotal'] = $itemSubtotal;
            $options['additional_costs_total'] = $totalAdditionalCosts; 
            $calc = PurchaseOrderCalculator::calculate($options);

            $withholdingTaxAmount = 0;
            if (!empty($validated['withholding_tax_id'])) {
                $wht = \App\Models\Tax::find($validated['withholding_tax_id']);
                if ($wht && $wht->is_withholding) {
                    $withholdingTaxAmount = round($calc['dpp'] * ($wht->rate / 100), 2);
                }
            }

            $po = PurchaseOrder::create([
                'branch_id' => Auth::user()->branch_id,
                'po_number' => 'DRAFT-PO-' . time() . '-' . rand(100, 999),
                'supplier_id' => $validated['supplier_id'],
                'supplier_invoice_number' => $request->input('supplier_invoice_number'),
                'order_date' => $validated['order_date'],
                'due_date' => $request->input('due_date'),
                'requester_employee_id' => $request->input('requester_employee_id'),
                'project_id' => $validated['project_id'] ?? null,
                'user_id_admin' => Auth::id(),
                'notes' => $request->input('notes'),
                'status' => 'draft',
                'payment_status' => 'unpaid',
                'subtotal' => $calc['subtotal'],
                'tax_id' => $request->input('tax_id'),
                'withholding_tax_id' => $validated['withholding_tax_id'] ?? null,
                'withholding_tax_amount' => $withholdingTaxAmount,
                'efaktur_number' => $validated['efaktur_number'] ?? null,
                'apply_disc_fee' => $request->boolean('apply_disc_fee'),
                'disc_fee_percent' => $request->input('disc_fee_percent'),
                'disc_fee_amount' => $calc['disc_fee_amount'],
                'apply_rounding_discount' => $request->boolean('apply_rounding_discount'),
                'rounding_discount_amount' => $calc['rounding_discount_amount'],
                'use_custom_dpp_factor' => $request->boolean('use_custom_dpp_factor'),
                'custom_dpp_factor' => $request->input('custom_dpp_factor'),
                'taxable_amount' => $calc['taxable_base'],
                'dpp' => $calc['dpp'],
                'ppn' => $calc['ppn'],
                'total_amount' => $calc['grand_total'],
                'grand_total' => $calc['grand_total'],
                'currency_code' => $validated['currency_code'] ?? 'IDR',
                'exchange_rate' => $validated['exchange_rate'] ?? 1.0,
            ]);

            if (!empty($additionalCostsToSave)) {
                $po->additionalCosts()->createMany($additionalCostsToSave);
            }

            foreach ($validated['products'] as $p) {
                $finalPrice = round((float) $p['price_per_unit'], 2);
                if (!empty($p['discounts']) && is_array($p['discounts'])) {
                    foreach ($p['discounts'] as $d) {
                        if (is_numeric($d)) $finalPrice *= (1 - ((float) $d / 100));
                    }
                }
                $finalPrice = round($finalPrice, 2);
                $subtotalItem = round(((float) $p['quantity']) * $finalPrice, 2);

                $item = $po->items()->create([
                    'product_id' => $p['product_id'],
                    'quantity' => $p['quantity'],
                    'price_per_unit' => $p['price_per_unit'], 
                    'subtotal' => $subtotalItem, 
                ]);

                if (!empty($p['discounts']) && is_array($p['discounts'])) {
                    foreach ($p['discounts'] as $d) {
                        if (is_numeric($d)) $item->discounts()->create(['percentage' => (float) $d]);
                    }
                }

                if (!empty($p['update_master_price'])) {
                    $targetBranchId = Auth::user()->branch_id;
                    if (!$targetBranchId) {
                        $hq = \App\Models\Branch::where('is_hq', true)->first() ?? \App\Models\Branch::first();
                        $targetBranchId = $hq ? $hq->getKey() : null;
                    }

                    if ($targetBranchId) {
                        $stockRecord = \App\Models\ProductStock::firstOrCreate(
                            ['product_id' => $p['product_id'], 'branch_id' => $targetBranchId],
                            ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                        );
                        $stockRecord->update(['purchase_price' => $p['price_per_unit']]);
                    }
                }
            }

            DB::commit();
            return redirect()
                ->route('admin.purchase-orders.show', $po->po_id)
                ->with('success', 'Pesanan berhasil dibuat: ' . $po->po_number);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function show(PurchaseOrder $purchaseOrder): Response
    {
        $purchaseOrder->load([
            'supplier', 'requester', 'items.product.unit', 'items.discounts',
            'adjustments.user', 'returns.items.product.unit', 'payments.receivedBy', 'payments.paymentMethod', 'payments.companyBankAccount', 'payments.bulkPurchasePayment', 'tax',
            'additionalCosts'
        ]);

        if ($purchaseOrder->is_cancelled) {
            $purchaseOrder->load('cancellationLog.user');
        }
        
        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('is_available_for_admin', true) 
            ->whereIn('type', ['direct', 'pending'])
            ->orderBy('name')->get();

        $companyBankAccounts = CompanyBankAccount::getAvailableBanks();

        // Ambil riwayat refund dari Jurnal Umum secara presisi
        $refunds = \App\Models\GeneralLedger::where('reference_type', PurchaseOrder::class)
            ->where('reference_id', $purchaseOrder->po_id)
            ->where('journal_group_id', 'LIKE', 'REFUND-PO-%')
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

        $cancelledPayments = \App\Models\AuditLog::with('user')->where('subject_type', PurchaseOrder::class)
            ->where('subject_id', $purchaseOrder->po_id)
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

        $vatInConfigured = !is_null($this->accountingSettings->getVatInId());

        return Inertia::render('PurchaseOrders/Show', compact('purchaseOrder', 'paymentMethods', 'companyBankAccounts', 'refunds', 'cancelledPayments', 'vatInConfigured'));
    }

    public function processRefund(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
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

        $availableToRefund = $purchaseOrder->available_overpayment; 
        
        if ($availableToRefund <= 0.01) return back()->with('error', 'Tidak ada kelebihan bayar yang tersedia untuk direfund.');
        if ($request->refund_amount > $availableToRefund) return back()->with('error', 'Nominal refund melebihi batas sisa uang yang bisa dikembalikan.');

        $supplierDepositAccountId = $this->accountingSettings->getSupplierDepositId();
        $bankAccount = \App\Models\CompanyBankAccount::find($request->company_bank_account_id);

        if (!$supplierDepositAccountId || !$bankAccount->chart_of_account_id) {
            return back()->with('error', 'Konfigurasi Akun COA (Deposit Supplier/Bank) belum lengkap.');
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->increment('total_refunded', $request->refund_amount);
            
            $journalGroupId = "REFUND-PO-" . $purchaseOrder->po_number . "-" . time();
            $debitEntries = [[$bankAccount->chart_of_account_id, $request->refund_amount, "Penerimaan Uang Refund dari Supplier"]];
            $creditEntries = [[$supplierDepositAccountId, $request->refund_amount, "Pencairan Deposit dari PO #" . $purchaseOrder->po_number]];

            $this->accountingService->postJournal(
                $journalGroupId, \Carbon\Carbon::parse($request->refund_date)->format('Y-m-d'), "Pencairan Refund Tunai PO #" . $purchaseOrder->po_number,
                $debitEntries, $creditEntries, $purchaseOrder, Auth::id()
            );

            \App\Models\SupplierLedger::create([
                'supplier_id' => $purchaseOrder->supplier_id,
                'purchase_order_id' => $purchaseOrder->po_id,
                'reference_type' => PurchaseOrder::class,
                'reference_id' => $purchaseOrder->po_id,
                'transaction_date' => $request->refund_date,
                'type' => 'debit', 
                'amount' => -$request->refund_amount,
                'status' => 'available',
                'description' => 'Pencairan Tunai Refund PO #' . $purchaseOrder->po_number,
                'user_id' => Auth::id(),
            ]);

            $purchaseOrder->updatePaymentStatus();
            DB::commit();

            return back()->with('success', 'Refund tunai berhasil diproses. Uang masuk ke kas perusahaan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal refund: ' . $e->getMessage());
        }
    }

    public function cancelRefund(Request $request, PurchaseOrder $purchaseOrder, $encodedJournalId): RedirectResponse
    {
        Gate::authorize('update', $purchaseOrder);
        
        $journalGroupId = base64_decode($encodedJournalId);
        if ($error = $this->checkTransactionLock(now(), $journalGroupId)) return back()->with('error', "Gagal Batal: " . $error);

        DB::beginTransaction();
        try {
            $refundEntry = \App\Models\GeneralLedger::where('journal_group_id', $journalGroupId)->where('debit', '>', 0)->first();
            if (!$refundEntry) throw new \Exception("Data refund tidak ditemukan.");

            $refundAmount = $refundEntry->debit;
            
            $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
            $debitEntries = []; $creditEntries = [];
            foreach ($originalEntries as $entry) {
                if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal Refund"];
                if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal Refund"];
            }
            if (!empty($debitEntries)) {
                $this->accountingService->postJournal($journalGroupId . "-REV", now(), "Reversal Refund PO #" . $purchaseOrder->po_number, $debitEntries, $creditEntries, $purchaseOrder, Auth::id());
            }
            $this->reverseAndClearJournal($journalGroupId);

            \App\Models\SupplierLedger::where('reference_type', PurchaseOrder::class)
                ->where('reference_id', $purchaseOrder->po_id)
                ->where('type', 'debit')
                ->where('description', 'like', '%Pencairan Tunai Refund%')
                ->delete();

            $purchaseOrder->decrement('total_refunded', $refundAmount);
            $purchaseOrder->updatePaymentStatus();

            DB::commit();
            return back()->with('success', 'Pencairan Refund dibatalkan. Saldo dikembalikan ke Deposit sistem.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan refund: ' . $e->getMessage());
        }
    }

    public function edit(PurchaseOrder $purchaseOrder): Response|RedirectResponse
    {
        if (!in_array($purchaseOrder->status, ['draft', 'ordered'])) {
            return redirect()
                ->route('admin.purchase-orders.show', $purchaseOrder)
                ->with('error', 'PO dengan status ' . ucfirst($purchaseOrder->status) . ' tidak dapat diedit langsung. Gunakan Modul Penyesuaian/Koreksi.');
        }

        $purchaseOrder->load('items.product.unit', 'items.discounts', 'additionalCosts'); 
        $suppliers  = Supplier::orderBy('supplier_name')->get();
        $products   = Product::with(['stocks', 'supplierLinks'])
            ->where('is_active', true)
            ->orderBy('product_name')
            ->get();
        $employees  = Employee::where('status', 'active')->orderBy('first_name')->get();
        $taxes      = \App\Models\Tax::where('is_active', true)->get();
        // $currencies = \App\Models\Currency::where('is_active', true)->orderBy('code')->get();
        $currencies = [];
        $projects = \App\Models\Project::where('status', 'active')->orderBy('name')->get(['project_id', 'project_number', 'name']);

        return Inertia::render('PurchaseOrders/Edit', compact('purchaseOrder', 'suppliers', 'products', 'employees', 'taxes', 'currencies', 'projects'));
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $journalGroupId = ($purchaseOrder->status === 'completed') ? "PO-" . $purchaseOrder->po_number : null;

        if ($error = $this->checkTransactionLock($purchaseOrder->order_date, $journalGroupId)) {
            return back()->with('error', "Gagal Update: " . $error);
        }

        if ($request->filled('order_date') && $this->isDateClosed($request->order_date)) {
            return back()->with('error', 'Gagal Update: Tanggal baru berada dalam periode tahun buku yang sudah ditutup.')->withInput();
        }

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,supplier_id',
            'order_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:order_date',
            'supplier_invoice_number' => 'nullable|string|max:100',
            'requester_employee_id' => 'nullable|exists:employees,id',
            'notes' => 'nullable|string',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.item_id' => 'nullable|exists:purchase_order_items,item_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'products.*.price_per_unit' => 'required|numeric|min:0',
            'products.*.discounts' => 'nullable|array',
            'products.*.update_master_price' => 'nullable|boolean',
            'apply_disc_fee' => 'sometimes|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'sometimes|boolean',
            'rounding_discount_amount' => 'nullable|numeric|min:0',
            'use_custom_dpp_factor' => 'sometimes|boolean',
            'custom_dpp_factor' => 'nullable|numeric|min:0',
            'tax_id' => 'nullable|exists:taxes,id',
            'withholding_tax_id' => 'nullable|exists:taxes,id',
            'efaktur_number' => 'nullable|string|max:19',
            'additional_costs' => 'nullable|array',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric|min:0',
            'currency_code' => 'nullable|string|max:3',
            'exchange_rate' => 'nullable|numeric|min:0.000001',
            'project_id' => 'nullable|exists:projects,project_id',
        ]);

        DB::beginTransaction();
        try {
            $oldDate = \Carbon\Carbon::parse($purchaseOrder->order_date);
            $newDate = \Carbon\Carbon::parse($validated['order_date']);
            
            $newPoNumber = $purchaseOrder->po_number;

            $itemSubtotal = 0.0;
            $submittedItemIds = collect($validated['products'])->pluck('item_id')->filter()->toArray();

            $itemsToDelete = $purchaseOrder->items()->whereNotIn('item_id', $submittedItemIds)->get();
            foreach ($itemsToDelete as $delItem) {
                $delItem->discounts()->delete(); 
                $delItem->delete();
            }

            foreach ($validated['products'] as $p) {
                $finalPrice = round((float) $p['price_per_unit'], 2);
                if (!empty($p['discounts']) && is_array($p['discounts'])) {
                    foreach ($p['discounts'] as $d) {
                        if (is_numeric($d)) $finalPrice *= (1 - ((float) $d / 100));
                    }
                }
                $finalPrice = round($finalPrice, 2);
                $subtotalItem = round(((float) $p['quantity']) * $finalPrice, 2);
                $itemSubtotal = round($itemSubtotal + $subtotalItem, 2);

                if (isset($p['item_id']) && $p['item_id']) {
                    $existingItem = $purchaseOrder->items()->where('item_id', $p['item_id'])->first();
                    if ($existingItem) {
                        $existingItem->update([
                            'product_id' => $p['product_id'],
                            'quantity' => $p['quantity'],
                            'price_per_unit' => $p['price_per_unit'],
                            'subtotal' => $subtotalItem,
                        ]);
                        $currentItem = $existingItem;
                    } else {
                        $currentItem = $purchaseOrder->items()->create([
                            'product_id' => $p['product_id'],
                            'quantity' => $p['quantity'],
                            'price_per_unit' => $p['price_per_unit'],
                            'subtotal' => $subtotalItem,
                        ]);
                    }
                } else {
                    $currentItem = $purchaseOrder->items()->create([
                        'product_id' => $p['product_id'],
                        'quantity' => $p['quantity'],
                        'price_per_unit' => $p['price_per_unit'],
                        'subtotal' => $subtotalItem,
                    ]);
                }

                $currentItem->discounts()->delete();
                if (!empty($p['discounts']) && is_array($p['discounts'])) {
                    foreach ($p['discounts'] as $d) {
                        if (is_numeric($d)) $currentItem->discounts()->create(['percentage' => (float) $d]);
                    }
                }

                if (!empty($p['update_master_price'])) {
                    $targetBranchId = Auth::user()->branch_id;
                    if (!$targetBranchId) {
                        $hq = \App\Models\Branch::where('is_hq', true)->first() ?? \App\Models\Branch::first();
                        $targetBranchId = $hq ? $hq->getKey() : null;
                    }

                    if ($targetBranchId) {
                        $stockRecord = \App\Models\ProductStock::firstOrCreate(
                            ['product_id' => $p['product_id'], 'branch_id' => $targetBranchId],
                            ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                        );
                        $stockRecord->update(['purchase_price' => $p['price_per_unit']]);
                    }
                }
            }

            $purchaseOrder->additionalCosts()->delete(); 
            $totalAdditionalCosts = 0;
            $additionalCostsToSave = [];

            if (!empty($validated['additional_costs'])) {
                foreach ($validated['additional_costs'] as $cost) {
                    $amount = round((float) $cost['amount'], 2);
                    $totalAdditionalCosts += $amount;
                    $additionalCostsToSave[] = [
                        'description' => $cost['description'],
                        'amount' => $amount
                    ];
                }
                $purchaseOrder->additionalCosts()->createMany($additionalCostsToSave);
            }

            $options = $request->all();
            $options['subtotal'] = $itemSubtotal;
            $options['additional_costs_total'] = $totalAdditionalCosts; 
            $calc = PurchaseOrderCalculator::calculate($options);

            $withholdingTaxAmount = 0;
            if (!empty($validated['withholding_tax_id'])) {
                $wht = \App\Models\Tax::find($validated['withholding_tax_id']);
                if ($wht && $wht->is_withholding) {
                    $withholdingTaxAmount = round($calc['dpp'] * ($wht->rate / 100), 2);
                }
            }

            $purchaseOrder->update([
                'po_number' => $newPoNumber, 
                'supplier_id' => $validated['supplier_id'],
                'supplier_invoice_number' => $request->input('supplier_invoice_number'),
                'order_date' => $validated['order_date'],
                'due_date' => $request->input('due_date'),
                'requester_employee_id' => $request->input('requester_employee_id'),
                'project_id' => $validated['project_id'] ?? null,
                'notes' => $request->input('notes'),
                'tax_id' => $request->input('tax_id'),
                'withholding_tax_id' => $validated['withholding_tax_id'] ?? null,
                'withholding_tax_amount' => $withholdingTaxAmount,
                'efaktur_number' => $validated['efaktur_number'] ?? null,
                'subtotal' => $calc['subtotal'],
                'apply_disc_fee' => $request->boolean('apply_disc_fee'),
                'disc_fee_percent' => $request->input('disc_fee_percent'),
                'disc_fee_amount' => $calc['disc_fee_amount'],
                'apply_rounding_discount' => $request->boolean('apply_rounding_discount'),
                'rounding_discount_amount' => $calc['rounding_discount_amount'],
                'use_custom_dpp_factor' => $request->boolean('use_custom_dpp_factor'),
                'custom_dpp_factor' => $request->input('custom_dpp_factor'),
                'taxable_amount' => $calc['taxable_base'],
                'dpp' => $calc['dpp'],
                'ppn' => $calc['ppn'],
                'total_amount' => $calc['grand_total'],
                'grand_total' => $calc['grand_total'],
                'currency_code' => $validated['currency_code'] ?? $purchaseOrder->currency_code,
                'exchange_rate' => $validated['exchange_rate'] ?? $purchaseOrder->exchange_rate,
            ]);

            DB::commit();
            return redirect()
                ->route('admin.purchase-orders.show', $purchaseOrder->po_id)
                ->with('success', 'Pesanan Pembelian berhasil diperbarui dengan Nomor: ' . $newPoNumber);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function receive(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        Gate::authorize('receive', $purchaseOrder);

        if (!in_array($purchaseOrder->status, ['draft', 'ordered'])) {
            return back()->with('error', 'Gagal: Pesanan ini sudah diproses atau dibatalkan sebelumnya.');
        }

        if ($this->isDateClosed($purchaseOrder->order_date)) {
             return back()->with('error', 'Gagal Terima Barang: Tanggal PO berada di periode akuntansi yang sudah ditutup.');
        }

        $inventoryAccountId = $this->accountingSettings->getInventoryId();
        $apAccountId = $this->accountingSettings->getAccountsPayableId();
        // --- [PKP UPDATE]: Tarik ID Akun PPN Masukan ---
        $vatInAccountId = $this->accountingSettings->getVatInId();

        if (!$inventoryAccountId || !$apAccountId) {
            return back()->with('error', 'Gagal: Akun default Persediaan (Inventory) atau Hutang Dagang (AP) belum diatur di menu Pengaturan.');
        }

        // Validasi ekstra jika PO memiliki PPN, akun PPN Masukan wajib ada
        if ($purchaseOrder->ppn > 0 && !$vatInAccountId) {
            return back()->with('error', 'Gagal: PO ini dikenakan PPN, namun Akun PPN Masukan belum diatur di menu Pengaturan Akuntansi.');
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->load('items.product');

            // --- [PKP UPDATE]: Landed Cost Ratio MENGABAIKAN PPN jika PKP ---
            $exchangeRate = $purchaseOrder->exchange_rate ?? 1.0;
            $inventoryTotalValue = ($vatInAccountId && $purchaseOrder->ppn > 0) ? ($purchaseOrder->grand_total - $purchaseOrder->ppn) : $purchaseOrder->grand_total;
            
            $inventoryTotalValueIDR = $inventoryTotalValue * $exchangeRate;
            $ppnIDR = $purchaseOrder->ppn * $exchangeRate;
            $grandTotalIDR = $purchaseOrder->grand_total * $exchangeRate;

            $landedCostRatio = $purchaseOrder->subtotal > 0 ? ($inventoryTotalValue / $purchaseOrder->subtotal) : 1;

            foreach ($purchaseOrder->items as $item) {
                $product = Product::find($item->product_id);
                if (! $product) continue;

                $qtyReceived = (float) $item->quantity;
                if ($qtyReceived <= 0) continue;

                // FIX: Logika Cerdas Pencarian Gudang (Fallback ke HQ jika null)
                $targetBranchId = $purchaseOrder->branch_id;
                if (!$targetBranchId) {
                    // Cari cabang utama (HQ) atau ambil cabang pertama yang ada di DB
                    $hq = \App\Models\Branch::where('is_hq', true)->first() ?? \App\Models\Branch::first();
                    if (!$hq) throw new \Exception("Sistem membutuhkan minimal 1 Cabang/Gudang untuk menyimpan stok fisik.");
                    
                    // Gunakan primary key dari branch (bisa ->id atau ->branch_id tergantung setup Anda)
                    $targetBranchId = $hq->getKey(); 
                }

                // FIX: Penggunaan firstOrCreate yang 100% aman
                $stockRecord = \App\Models\ProductStock::firstOrCreate(
                    ['product_id' => $item->product_id, 'branch_id' => $targetBranchId],
                    ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                );

                $netItemPrice = $item->subtotal / $qtyReceived;
                $netItemPriceIDR = $netItemPrice * $exchangeRate;
                $pricePerUnit = $netItemPriceIDR * $landedCostRatio; 
                
                $oldStock = (float) $stockRecord->stock_quantity;
                $oldAvgCost = (float) $stockRecord->average_cost;

                $totalNewStock = $oldStock + $qtyReceived;
                $newAvgCost = $oldAvgCost;

                if ($totalNewStock > 0) {
                    if ($oldStock < 0) {
                        $newAvgCost = $pricePerUnit;
                    } else {
                        $totalOldValue = $oldStock * $oldAvgCost;
                        $totalNewValue = $qtyReceived * $pricePerUnit;
                        $newAvgCost = ($totalOldValue + $totalNewValue) / $totalNewStock;
                    }
                } else {
                    $newAvgCost = $pricePerUnit; 
                }

                $stockRecord->stock_quantity = $totalNewStock;
                $stockRecord->average_cost = round($newAvgCost, 4);
                $stockRecord->save();

                // [NEW] Record stock movement
                \App\Services\InventoryService::recordMovement(
                    $item->product_id,
                    $targetBranchId,
                    'purchase_order',
                    $purchaseOrder->po_id,
                    $purchaseOrder->po_number,
                    'Pembelian Barang',
                    $qtyReceived,
                    0,
                    $pricePerUnit,
                    Auth::id(),
                    $purchaseOrder->order_date
                );
            }

            $purchaseOrder->status = 'completed';
            $purchaseOrder->save();

            // --- [PKP UPDATE]: Pemecahan Jurnal Akuntansi ---
            $journalGroupId = "PO-" . $purchaseOrder->po_number;
            $description = "Penerimaan barang PO #" . $purchaseOrder->po_number . " (" . $purchaseOrder->supplier->supplier_name . ")";
            
            $debitEntries = [];
            
            // 1. Debit: Persediaan Barang (Hanya senilai barang netto + biaya tambahan jika PKP)
            if ($inventoryTotalValueIDR > 0) {
                $debitEntries[] = [$inventoryAccountId, $inventoryTotalValueIDR, "Persediaan Masuk PO #" . $purchaseOrder->po_number];
            }
            
            // 2. Debit: PPN Masukan (Jika PKP & ada pajak)
            if ($vatInAccountId && $ppnIDR > 0) {
                $debitEntries[] = [$vatInAccountId, $ppnIDR, "PPN Masukan PO #" . $purchaseOrder->po_number];
            }

            // 3. Kredit: Hutang Dagang (Seluruh total yang harus dibayar ke Supplier)
            $creditEntries = [
                [$apAccountId, $grandTotalIDR, "Hutang Dagang PO #" . $purchaseOrder->po_number]
            ];

            $this->accountingService->postJournal(
                $journalGroupId,
                \Carbon\Carbon::parse($purchaseOrder->order_date)->format('Y-m-d'),
                $description,
                $debitEntries,
                $creditEntries,
                $purchaseOrder,
                Auth::id()
            );

            DB::commit();
            return redirect()->route('admin.purchase-orders.show', $purchaseOrder->po_id)
                ->with('success', 'Barang berhasil diterima. Stok dan HPP telah diperbarui otomatis dengan perhitungan Landed Cost.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Gagal receive PO #{$purchaseOrder->po_number}: " . $e->getMessage());
            return back()->with('error', 'Gagal memproses penerimaan barang: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        Gate::authorize('cancel', $purchaseOrder);

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        $journalGroupId = ($purchaseOrder->status === 'completed') ? "PO-" . $purchaseOrder->po_number : null;
        if ($error = $this->checkTransactionLock($purchaseOrder->order_date, $journalGroupId)) return back()->with('error', $error);

        if ($purchaseOrder->payments()->exists() || $purchaseOrder->returns()->exists() || $purchaseOrder->adjustments()->exists()) {
            return back()->with('error', 'GAGAL: Purchase Order ini sudah memiliki riwayat Pembayaran, Retur, atau Penyesuaian (Adjustment).');
        }

        $wasCompleted = ($purchaseOrder->status === 'completed');

        DB::beginTransaction();
        try {
            if ($wasCompleted) {
                // Kembalikan Stok jika sudah diterima
                foreach ($purchaseOrder->items as $item) {
                    $stockRecord = \App\Models\ProductStock::where('product_id', $item->product_id)->where('branch_id', $purchaseOrder->branch_id)->first();
                    if ($stockRecord) {
                        $stockRecord->decrement('stock_quantity', $item->quantity);
                        
                        // [NEW] Record stock movement (Pembatalan Penerimaan)
                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $purchaseOrder->branch_id,
                            'purchase_order',
                            $purchaseOrder->po_id,
                            $purchaseOrder->po_number,
                            'Batal Terima Pembelian',
                            0,
                            $item->quantity,
                            $stockRecord->average_cost,
                            Auth::id(),
                            now()
                        );
                    }
                }

                // Hapus Jurnal Penerimaan Barang 
                \App\Models\GeneralLedger::where('journal_group_id', "PO-" . $purchaseOrder->po_number)->delete();
            }

            // Gunakan trait HasDocumentNumbering untuk membatalkan dan mencatat alasan
            PurchaseOrder::cancelDocument($purchaseOrder, 'po_number', $request->cancel_reason);
            $purchaseOrder->update(['status' => 'cancelled']);

            DB::commit();
            return redirect()->route('admin.purchase-orders.index')->with('success', 'Pesanan Pembelian berhasil dibatalkan. Nomor pesanan dilepaskan dan tersedia kembali.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    public function forceDestroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        // Hanya Draft atau yang sudah di-CANCEL yang bisa di Force Delete
        if ($purchaseOrder->status !== 'draft' && !$purchaseOrder->is_cancelled) {
            return back()->with('error', 'Hanya PO Draft atau yang sudah Dibatalkan yang bisa dihapus permanen.');
        }

        if ($error = $this->checkTransactionLock($purchaseOrder->order_date)) return back()->with('error', $error);
        if ($purchaseOrder->payments()->exists() || $purchaseOrder->returns()->exists()) return back()->with('error', 'PO memiliki data pembayaran/retur yang masih terkait.');

        DB::beginTransaction();
        try {
            PurchaseOrder::forceDestroyDocument($purchaseOrder);
            
            foreach ($purchaseOrder->items as $item) {
                $item->discounts()->delete();
                $item->delete();
            }
            $purchaseOrder->additionalCosts()->delete(); 
            $purchaseOrder->adjustments()->delete();
            $purchaseOrder->delete();
            
            DB::commit();
            return redirect()->route('admin.purchase-orders.index')->with('success', 'PO dihapus sepenuhnya dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus: ' . $e->getMessage());
        }
    }

    public function markAsPaid(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        Gate::authorize('pay', $purchaseOrder);
        if ($purchaseOrder->payment_status === 'paid') return back()->with('info', 'Pesanan ini sudah lunas.');

        $purchaseOrder->update(['payment_status' => 'paid']);
        return redirect()->route('admin.purchase-orders.show', $purchaseOrder->po_id)->with('success', 'Pesanan ditandai LUNAS.');
    }

    public function downloadPDF(PurchaseOrder $purchaseOrder)
    {
        Gate::authorize('view', $purchaseOrder);
        $purchaseOrder->load(['supplier', 'items.product.unit', 'items.discounts', 'tax', 'requester', 'additionalCosts']);
        $settings = \App\Models\Setting::getAllSettings();

        $pdf = Pdf::loadView('admin.purchase_orders.pdf_template', compact('purchaseOrder', 'settings'))
                  ->setPaper('a4', 'portrait');
        
        $cleanPoNumber = str_replace('/', '-', $purchaseOrder->po_number);
        return $pdf->stream('PO-' . $cleanPoNumber . '.pdf');
    }

    public function printPO(PurchaseOrder $purchaseOrder)
    {
        Gate::authorize('view', $purchaseOrder);
        
        // Muat relasi yang dibutuhkan
        $purchaseOrder->load(['supplier', 'items.product.unit', 'items.discounts', 'tax', 'requester', 'additionalCosts']);
        
        $settings = \App\Models\Setting::getAllSettings();

        // Kembalikan ke view blade khusus print
        return view('admin.purchase_orders.print', compact('purchaseOrder', 'settings'));
    }

    public function addSupplierInvoice(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $request->validate(['supplier_invoice_number' => 'required|string|max:255']);
        $purchaseOrder->update(['supplier_invoice_number' => $request->supplier_invoice_number]);
        return back()->with('success', 'Nomor Faktur Supplier berhasil disimpan.');
    }

    public function markAsOrdered(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') return back()->with('error', 'Pesanan tidak dapat diproses karena status bukan Draft.');
        if ($purchaseOrder->items()->count() === 0) return back()->with('error', 'Harap tambahkan item barang terlebih dahulu sebelum memproses pesanan.');

        // IMPLEMENTASI LATE NUMBERING: Generate nomor hanya saat di-Approve (dikunci)
        if (str_starts_with($purchaseOrder->po_number, 'DRAFT-')) {
            $purchaseOrder->po_number = PurchaseOrder::generatePoNumber($purchaseOrder->supplier_id, $purchaseOrder->order_date);
        }

        $purchaseOrder->status = 'ordered';
        $purchaseOrder->save();

        return back()->with('success', 'Pesanan berhasil dikunci (Status: Ordered) dengan nomor: ' . $purchaseOrder->po_number . '. Menunggu barang datang.');
    }

    private function reverseAndClearJournal($journalGroupId)
    {
        $entries = \App\Models\GeneralLedger::where('journal_group_id', $journalGroupId)->get();
        if ($entries->isEmpty()) return;
        \App\Models\GeneralLedger::where('journal_group_id', $journalGroupId)->delete();
    }
}
