<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderAdjustment;
use App\Models\ProductStock;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Tax;
use App\Models\User;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\Database\Eloquent\Model;

use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;

// IMPORT INERTIA
use Inertia\Inertia;
use Inertia\Response;

class PurchaseOrderAdjustmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-purchase-adjustments', only: ['index']),
            new Middleware('can:create-purchase-adjustments', only: ['createManual', 'storeManual', 'createAuto', 'storeAuto']),
            new Middleware('can:delete-purchase-adjustments', only: ['destroy']),
        ];
    }

    use ValidatesAccountingPeriod;

    protected $accountingService;
    protected $accountingSettings;

    public function __construct(
        AccountingService $accountingService, 
        AccountingSettingService $accountingSettingService
    ) {
        $this->accountingService = $accountingService;
        $this->accountingSettings = $accountingSettingService;
    }

    public function index(Request $request): Response
    {
        // FILTER: Sembunyikan jejak tracker otomatis dari Mesin Overpayment
        $query = PurchaseOrderAdjustment::with(['purchaseOrder.supplier', 'user'])
                    ->where('reason', 'NOT LIKE', 'System: Pindah overpayment%');

        $isCancelledTab = $request->get('status') === 'cancelled';
        if ($isCancelledTab) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('purchaseOrder', function($subQ) use ($search) {
                    $subQ->where('po_number', 'like', "%{$search}%")
                         ->orWhereHas('supplier', fn($c) => $c->where('supplier_name', 'like', "%{$search}%"));
                })->orWhere('reason', 'like', "%{$search}%");
            });
        }

        $sortBy = $request->input('sort_by', 'adjustment_date');
        $sortDir = $request->input('sort_dir', 'desc');
        $allowedSorts = ['adjustment_date', 'type', 'amount', 'po_number', 'supplier_name'];

        if (in_array($sortBy, $allowedSorts)) {
            if ($sortBy === 'po_number') {
                $query->join('purchase_orders', 'purchase_order_adjustments.purchase_order_id', '=', 'purchase_orders.po_id')
                      ->select('purchase_order_adjustments.*')
                      ->orderBy('purchase_orders.po_number', $sortDir);
            } elseif ($sortBy === 'supplier_name') {
                $query->join('purchase_orders', 'purchase_order_adjustments.purchase_order_id', '=', 'purchase_orders.po_id')
                      ->join('suppliers', 'purchase_orders.supplier_id', '=', 'suppliers.supplier_id')
                      ->select('purchase_order_adjustments.*')
                      ->orderBy('suppliers.supplier_name', $sortDir);
            } else {
                $query->orderBy('purchase_order_adjustments.' . $sortBy, $sortDir);
            }
        } else {
            $query->latest('adjustment_date')->latest('adjustment_id');
        }

        $adjustments = $query->paginate(request('per_page', 15))
                             ->appends($request->query());

        // Pastikan load relasi 'supplier' agar dropdown di Vue Modal berfungsi dengan baik
        $purchaseOrders = PurchaseOrder::with('supplier')
            ->where('status', '!=', 'cancelled')
            ->where('status', '!=', 'draft') 
            ->orderBy('order_date', 'desc')
            ->get();

        return Inertia::render('PurchaseOrderAdjustments/Index', [
            'adjustments' => $adjustments,
            'purchaseOrders' => $purchaseOrders,
            'filters' => $request->only(['search', 'sort_by', 'sort_dir']),
            'isCancelledTab' => $isCancelledTab,
        ]);
    }

    public function createManual(PurchaseOrder $purchaseOrder): Response|RedirectResponse
    {
        if ($purchaseOrder->status == 'cancelled') {
             return redirect()->route('admin.purchase-orders.show', $purchaseOrder->po_id)->with('error', 'PO yang sudah dibatalkan tidak dapat disesuaikan.');
        }
        
        $purchaseOrder->load('supplier');
        // $currencies = \App\Models\Currency::where('is_active', true)->get();
        $currencies = [];

        return Inertia::render('PurchaseOrderAdjustments/CreateManual', [
            'purchaseOrder' => $purchaseOrder,
            'currencies' => $currencies
        ]);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'purchase_order_id' => 'required|exists:purchase_orders,po_id',
            'adjustment_date' => 'required|date',
            'type' => 'required|in:credit_note,debit_note',
            'currency_code' => 'nullable|string|max:3',
            'amount' => 'required|numeric|min:0.01',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'reason' => 'required|string|max:1000',
        ]);

        if ($this->isDateClosed($validated['adjustment_date'])) {
            return back()->with('error', 'Gagal: Tanggal penyesuaian masuk periode tutup buku.');
        }
        
        $purchaseOrder = PurchaseOrder::lockForUpdate()->findOrFail($validated['purchase_order_id']);
        
        if ($purchaseOrder->status == 'cancelled') {
            return back()->with('error', 'PO yang sudah dibatalkan tidak dapat disesuaikan.');
        }

        if ($purchaseOrder->total_refunded > 0) {
            return back()->withInput()
            ->with('error', 'GAGAL: PO ini sudah pernah dicairkan (Refund Tunai). Batalkan Refund terlebih dahulu.');
        }

        if ($validated['type'] === 'credit_note') {
            $existingCredit = $purchaseOrder->adjustments()
                ->where('type', 'credit_note')
                ->where('is_calculation_adjustment', true)
                ->sum('amount');

            if (($validated['amount'] + $existingCredit) > $purchaseOrder->total_amount) {
                return back()->withInput()->with('error', 'GAGAL: Akumulasi potongan melebihi Total Tagihan Keseluruhan PO.');
            }
        }

        $apAccountId = $this->accountingSettings->getAccountsPayableId();
        $purchaseReturnAccountId = $this->accountingSettings->getPurchaseReturnId();
        $inventoryAccountId = $this->accountingSettings->getInventoryId();

        if (!$apAccountId || !$purchaseReturnAccountId || !$inventoryAccountId) {
            return back()->with('error', 'Gagal: Akun default belum lengkap.')->withInput();
        }

        DB::beginTransaction();
        try {
            $adjustment = PurchaseOrderAdjustment::create([
                'purchase_order_id' => $purchaseOrder->po_id,
                'user_id' => Auth::id(),
                'adjustment_date' => $validated['adjustment_date'],
                'type' => $validated['type'],
                'currency_code' => $validated['currency_code'],
                'amount' => (float) $validated['amount'],
                'exchange_rate' => (float) $validated['exchange_rate'],
                'is_calculation_adjustment' => true,
                'reason' => $validated['reason'],
            ]);
            
            $journalGroupId = "PO-ADJ-" . $adjustment->adjustment_id;
            $description = "Penyesuaian Manual PO #" . $purchaseOrder->po_number;
            
            $debitEntries = [];
            $creditEntries = [];

            $baseAdjustmentAmount = round($validated['amount'] * $validated['exchange_rate'], 2);

            if ($validated['type'] === 'credit_note') {
                $debitEntries[] = [$apAccountId, $baseAdjustmentAmount, "Potongan Hutang PO #" . $purchaseOrder->po_number];
                $creditEntries[] = [$purchaseReturnAccountId, $baseAdjustmentAmount, $validated['reason']]; 
            } else {
                $debitEntries[] = [$inventoryAccountId, $baseAdjustmentAmount, $validated['reason']]; 
                $creditEntries[] = [$apAccountId, $baseAdjustmentAmount, "Tambahan Hutang PO #" . $purchaseOrder->po_number];
            }

            $this->accountingService->postJournal(
                $journalGroupId,
                $validated['adjustment_date'],
                $description,
                $debitEntries,
                $creditEntries,
                $adjustment,
                Auth::id() 
            );

            $purchaseOrder->updatePaymentStatus();
            
            DB::commit();
            return redirect()->route('admin.purchase-orders.show', $purchaseOrder->po_id)
                             ->with('success', 'Penyesuaian manual berhasil disimpan.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal simpan adj manual: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan penyesuaian: ' . $e->getMessage())->withInput();
        }
    }

    public function createAuto(PurchaseOrder $purchaseOrder): Response|RedirectResponse
    {
        if ($purchaseOrder->status == 'cancelled') {
             return redirect()->route('admin.purchase-orders.show', $purchaseOrder->po_id)->with('error', 'PO yang sudah dibatalkan tidak dapat disesuaikan.');
        }
        
        $purchaseOrder->load('items.product', 'items.discounts', 'tax', 'supplier', 'additionalCosts');
        
        $suppliers = Supplier::all(); 
        $products = Product::with(['unit', 'stocks'])->where('is_active', true)->orderBy('product_name')->get();
        $users = User::all();
        $taxes = Tax::where('is_active', true)->get();
        // $currencies = \App\Models\Currency::where('is_active', true)->get();
        $currencies = [];

        return Inertia::render('PurchaseOrderAdjustments/CreateAuto', [
            'purchaseOrder' => $purchaseOrder,
            'suppliers' => $suppliers,
            'products' => $products,
            'taxes' => $taxes,
            'users' => $users,
            'currencies' => $currencies
        ]);
    }

    public function storeAuto(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $purchaseOrder = PurchaseOrder::lockForUpdate()->findOrFail($purchaseOrder->po_id);

        if ($purchaseOrder->status == 'cancelled') return back()->with('error', 'PO batal tidak bisa diedit.');
        if ($this->isDateClosed(now()) || $this->isDateClosed($request->order_date)) {
            return back()->with('error', 'Gagal: Tanggal transaksi masuk periode tutup buku.');
        }
        
        if ($purchaseOrder->total_refunded > 0) {
            return back()->withInput()->with('error', 'GAGAL: PO ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund terlebih dahulu.');
        }

        $validated = $request->validate([
            'supplier_invoice_number' => 'nullable|string|max:255',
            'order_date' => 'required|date',
            'due_date' => 'nullable|date',
            'requester_employee_id' => 'nullable|exists:employees,id',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0',
            'products.*.price_per_unit' => 'required|numeric|min:0',
            'products.*.discounts' => 'nullable|array',
            'products.*.discounts.*' => 'nullable|numeric|min:0|max:100',
            'products.*.update_master_price' => 'nullable|boolean',
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string|max:255',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric',
            'currency_code' => 'nullable|string|max:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'notes' => 'required|string|min:5',
            'document_notes' => 'nullable|string|max:1000',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_disc_fee' => 'sometimes|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'apply_rounding_discount' => 'sometimes|boolean',
            'rounding_discount_amount' => 'nullable|numeric|min:0',
            'use_custom_dpp_factor' => 'sometimes|boolean',
            'custom_dpp_factor' => 'nullable|numeric|min:0',
            'tax_id' => 'nullable|exists:taxes,id',
        ]);

        $apAccountId = $this->accountingSettings->getAccountsPayableId();
        $purchaseReturnAccountId = $this->accountingSettings->getPurchaseReturnId(); 
        $inventoryAccountId = $this->accountingSettings->getInventoryId();

        if (!$apAccountId || !$purchaseReturnAccountId || !$inventoryAccountId) {
            return back()->with('error', 'Gagal: Akun default akuntansi belum lengkap.')->withInput();
        }
        
        DB::beginTransaction();
        try {
            $purchaseOrder->load('items.product', 'items.discounts', 'tax');
            $oldItemsMap = $purchaseOrder->items->keyBy('product_id');

            $targetBranchId = $purchaseOrder->branch_id;
            if (!$targetBranchId) {
                $hq = Branch::where('is_hq', true)->first() ?? Branch::first();
                $targetBranchId = $hq ? $hq->getKey() : null;
            }

            // 1. REVERSAL STOK LAMA
            if ($purchaseOrder->status === 'completed') {
                foreach ($purchaseOrder->items as $oldItem) {
                    if ($targetBranchId) {
                        $stockRecord = ProductStock::where('product_id', $oldItem->product_id)->where('branch_id', $targetBranchId)->first();
                        if ($stockRecord) {
                            $stockRecord->decrement('stock_quantity', $oldItem->quantity);
                        }
                    }
                }
            }

            // 2. PASS 1: KUMPULKAN SUBTOTAL DAN SNAPSHOT
            $itemSubtotal = 0;
            $processedItems = [];
            $productsToUpdatePrice = [];
            $newItemsSnapshot = [];

            foreach ($validated['products'] as $p) {
                $finalPrice = floatval($p['price_per_unit']);
                if (!empty($p['discounts']) && is_array($p['discounts'])) {
                    foreach ($p['discounts'] as $d) {
                        if (is_numeric($d)) $finalPrice *= (1 - (floatval($d) / 100));
                    }
                }
                $finalPrice = round($finalPrice, 2);
                $qty = floatval($p['quantity']);
                $subtotalRow = $qty * $finalPrice;
                $itemSubtotal += $subtotalRow;

                $productRef = Product::find($p['product_id']);
                $oldItemData = $oldItemsMap->get($p['product_id']);
                $oldQty = $oldItemData ? (float)$oldItemData->quantity : 0;
                $oldPrice = $oldItemData ? (float)$oldItemData->price_per_unit : 0;

                $newItemsSnapshot[] = [
                    'product_id'    => $p['product_id'],
                    'product_name'  => $productRef->product_name ?? 'Unknown',
                    'product_code'  => $productRef->product_code ?? '-',
                    'unit_name'     => $productRef->unit->name ?? 'Unit',
                    'quantity'      => $qty,
                    'price'         => $p['price_per_unit'],
                    'discounts'     => $p['discounts'] ?? [],
                    'net_price'     => $finalPrice,
                    'subtotal'      => $subtotalRow,
                    'old_quantity'  => $oldQty,
                    'old_price'     => $oldPrice,
                    'change_logs'   => $this->generateChangeLog($oldQty, $qty, $oldPrice, $p['price_per_unit']),
                ];

                if (!empty($p['update_master_price'])) {
                    $productsToUpdatePrice[$p['product_id']] = $p['price_per_unit'];
                }

                $processedItems[] = [
                    'product_id' => $p['product_id'],
                    'quantity' => $qty,
                    'price_per_unit' => $p['price_per_unit'],
                    'final_net_price' => $finalPrice,
                    'subtotal' => $subtotalRow,
                    'discounts' => $p['discounts'] ?? []
                ];
            }

            // 2.5. SIMPAN BIAYA TAMBAHAN BARU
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

            // 3. KALKULASI HEADER BARU
            $options = $request->all();
            $options['subtotal'] = $itemSubtotal;
            $options['additional_costs_total'] = $totalAdditionalCosts;
            $calc = \App\Services\PurchaseOrderCalculator::calculate($options);
            
            $newTotalAmount = $calc['grand_total'];
            $oldTotalAmount = $purchaseOrder->grand_total; 
            $diffAmount = $oldTotalAmount - $newTotalAmount; 
            
            // --- [PKP UPDATE]: Landed Cost Ratio MENGABAIKAN PPN jika PKP ---
            $vatInAccountId = $this->accountingSettings->getVatInId();
            $newInventoryTotalValue = ($vatInAccountId && $calc['ppn'] > 0) ? ($newTotalAmount - $calc['ppn']) : $newTotalAmount;
            $landedRatio = $itemSubtotal > 0 ? ($newInventoryTotalValue / $itemSubtotal) : 1;

            // 4. SIMPAN SNAPSHOT ADJUSTMENT
            $adjustmentType = $diffAmount > 0 ? 'credit_note' : 'debit_note';

            $oldHeaderSnapshot = [
                'subtotal' => (float)$purchaseOrder->subtotal,
                'taxable_amount' => (float)$purchaseOrder->taxable_amount,
                'dpp' => (float)$purchaseOrder->dpp,
                'ppn' => (float)$purchaseOrder->ppn,
                'total_amount' => (float)$purchaseOrder->total_amount,
                'grand_total' => (float)$purchaseOrder->grand_total,
                'disc_fee_amount' => (float)$purchaseOrder->disc_fee_amount,
                'disc_fee_percent' => (float)$purchaseOrder->disc_fee_percent,
                'apply_disc_fee' => $purchaseOrder->apply_disc_fee,
                'apply_rounding_discount' => $purchaseOrder->apply_rounding_discount,
                'rounding_discount_amount' => (float)$purchaseOrder->rounding_discount_amount,
                'use_custom_dpp_factor' => $purchaseOrder->use_custom_dpp_factor,
                'custom_dpp_factor' => (float)$purchaseOrder->custom_dpp_factor,
                'tax_id' => $purchaseOrder->tax_id,
                'order_date' => $purchaseOrder->order_date,
                'due_date' => $purchaseOrder->due_date,
                'supplier_invoice_number' => $purchaseOrder->supplier_invoice_number,
                'requester_employee_id' => $purchaseOrder->requester_employee_id,
                'po_number' => $purchaseOrder->po_number,
                'notes' => $purchaseOrder->notes,
            ];

            // --- GENERATE DIFF SUMMARY UNTUK AUDIT DETAIL ---
            // Kumpulkan daftar string perubahan item dari snapshot item
            $changeLogs = [];
            foreach ($newItemsSnapshot as $nis) {
                if (!empty($nis['change_logs'])) {
                    $changeLogs[] = $nis['product_name'] . ': ' . implode(', ', $nis['change_logs']);
                }
            }
            if ($purchaseOrder->notes != ($validated['document_notes'] ?? null)) {
                $changeLogs[] = "Catatan Dokumen diubah";
            }

            $diffSummary = [
                'reason' => $validated['notes'],
                'header' => [],
                'items' => $changeLogs
            ];

            $compareFields = [
                ['key_old' => 'subtotal', 'key_new' => 'subtotal', 'label' => 'Subtotal', 'type' => 'currency'],
                ['key_old' => 'taxable_amount', 'key_new' => 'taxable_base', 'label' => 'Dasar Pengenaan Pajak (Taxable)', 'type' => 'currency'],
                ['key_old' => 'dpp', 'key_new' => 'dpp', 'label' => 'DPP Aktif', 'type' => 'currency'],
                ['key_old' => 'ppn', 'key_new' => 'ppn', 'label' => 'Nilai PPN', 'type' => 'currency'],
                ['key_old' => 'grand_total', 'key_new' => 'grand_total', 'label' => 'Total Tagihan', 'type' => 'currency'],
                ['key_old' => 'disc_fee_amount', 'key_new' => 'disc_fee_amount', 'label' => 'Nominal Diskon/Fee', 'type' => 'currency'],
                ['key_old' => 'rounding_discount_amount', 'key_new' => 'rounding_discount_amount', 'label' => 'Diskon Pembulatan', 'type' => 'currency'],
            ];

            $oldExchangeRate = $purchaseOrder->exchange_rate ?? 1.0;
            $newExchangeRate = $validated['exchange_rate'];
            
            $oldBaseGrandTotal = round($purchaseOrder->grand_total * $oldExchangeRate, 2);
            $newBaseGrandTotal = round($calc['grand_total'] * $newExchangeRate, 2);
            $baseDiffAmount = $newBaseGrandTotal - $oldBaseGrandTotal;
            
            $diffAmountForeign = round($baseDiffAmount / $newExchangeRate, 2);
            $adjustmentType = $baseDiffAmount > 0 ? 'debit_note' : 'credit_note';

            foreach ($compareFields as $cf) {
                $oldVal = round((float)($oldHeaderSnapshot[$cf['key_old']] ?? 0), 2);
                $newVal = round((float)($calc[$cf['key_new']] ?? 0), 2);
                if (abs($oldVal - $newVal) > 0.01) {
                    $diffSummary['header'][] = [
                        'label' => $cf['label'],
                        'old' => $oldVal,
                        'new' => $newVal,
                        'type' => $cf['type']
                    ];
                }
            }

            if (($oldHeaderSnapshot['tax_id'] ?? null) != $request->input('tax_id')) {
                $diffSummary['header'][] = [
                    'label' => 'Status Pengenaan Pajak',
                    'old' => ($oldHeaderSnapshot['tax_id'] ?? null) ? 'Kena Pajak' : 'Tanpa Pajak',
                    'new' => $request->input('tax_id') ? 'Kena Pajak' : 'Tanpa Pajak',
                    'type' => 'text'
                ];
            }

            if (round((float)($oldHeaderSnapshot['custom_dpp_factor'] ?? 1), 4) != round((float)($calc['dpp_factor'] ?? 1), 4)) {
                $diffSummary['header'][] = [
                    'label' => 'Faktor Pengali DPP',
                    'old' => $oldHeaderSnapshot['custom_dpp_factor'] ?? 1,
                    'new' => $calc['dpp_factor'] ?? 1,
                    'type' => 'text'
                ];
            }

            $adjustment = PurchaseOrderAdjustment::create([
                'purchase_order_id' => $purchaseOrder->po_id,
                'user_id' => Auth::id(),
                'adjustment_date' => now(), 
                'type' => $adjustmentType,
                'currency_code' => $validated['currency_code'],
                'amount' => abs($diffAmountForeign),
                'exchange_rate' => $validated['exchange_rate'],
                'is_calculation_adjustment' => false,
                'reason' => $validated['notes'] . (count($changeLogs) > 0 ? " (" . implode(", ", $changeLogs) . ")" : ""),
                'details' => [
                    'items' => $newItemsSnapshot, 
                    'calculation' => $calc, 
                    'diff' => $diffAmountForeign,
                    'base_diff' => $baseDiffAmount,
                    'old_header_snapshot' => $oldHeaderSnapshot,
                    'diff_summary' => $diffSummary
                ]
            ]);
            
            $oldDate = \Carbon\Carbon::parse($purchaseOrder->order_date);
            $newDate = \Carbon\Carbon::parse($validated['order_date']);
            
            $newPoNumber = $purchaseOrder->po_number;
            if ($oldDate->format('Y-m') != $newDate->format('Y-m')) {
                $newPoNumber = PurchaseOrder::generatePoNumber($purchaseOrder->supplier_id, $validated['order_date']);
            }

            // 5. UPDATE HEADER PO
            $purchaseOrder->update([
                'po_number' => $newPoNumber,
                'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
                'order_date' => $validated['order_date'],
                'due_date' => $validated['due_date'],
                'requester_employee_id' => $validated['requester_employee_id'],
                'notes' => $validated['document_notes'] ?? null,
                'subtotal' => $calc['subtotal'],
                'disc_fee_amount' => $calc['disc_fee_amount'],
                'rounding_discount_amount' => $calc['rounding_discount_amount'],
                'taxable_amount' => $calc['taxable_base'],
                'ppn' => $calc['ppn'],
                'grand_total' => $calc['grand_total'], 
                'total_amount' => $calc['grand_total'], 
                'apply_disc_fee' => $request->boolean('apply_disc_fee'),
                'disc_fee_percent' => $request->input('disc_fee_percent'),
                'apply_rounding_discount' => $request->boolean('apply_rounding_discount'),
                'use_custom_dpp_factor' => $request->boolean('use_custom_dpp_factor'),
                'custom_dpp_factor' => $request->input('custom_dpp_factor'),
                'tax_id' => $request->input('tax_id'),
            ]);

            // 6. PASS 2: SINKRONISASI ITEMS & STOK
            $purchaseOrder->items()->each(function($item) { $item->discounts()->delete(); $item->delete(); });
            
            foreach ($processedItems as $pi) {
                if ($pi['quantity'] <= 0) continue; 

                $item = $purchaseOrder->items()->create([
                    'product_id' => $pi['product_id'],
                    'quantity' => $pi['quantity'],
                    'price_per_unit' => $pi['price_per_unit'],
                    'subtotal' => $pi['subtotal'] 
                ]);
                
                foreach ($pi['discounts'] as $d) {
                    if (is_numeric($d)) $item->discounts()->create(['percentage' => (float) $d]);
                }

                if ($purchaseOrder->status === 'completed' && $targetBranchId) {
                    $stockRecord = ProductStock::firstOrCreate(
                        ['product_id' => $pi['product_id'], 'branch_id' => $targetBranchId],
                        ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                    );

                    $qtyReceived = $pi['quantity'];
                    $pricePerUnit = $pi['final_net_price'] * $landedRatio; 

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
                }
            }

            foreach ($productsToUpdatePrice as $prodId => $price) {
                if ($targetBranchId) {
                    $stockRecord = ProductStock::where('product_id', $prodId)->where('branch_id', $targetBranchId)->first();
                    if ($stockRecord) $stockRecord->update(['purchase_price' => $price]);
                }
            }

            // 7. JURNAL ADJUSTMENT AUTO
            $baseAdjustmentAmount = abs($baseDiffAmount);
            if ($baseAdjustmentAmount > 0.01) {
                $journalGroupId = "PO-ADJ-" . $adjustment->adjustment_id;
                $description = "Penyesuaian Otomatis PO #" . $purchaseOrder->po_number;
                
                $debitEntries = [];
                $creditEntries = [];

                $vatInAccountId = $this->accountingSettings->getVatInId();
                if ($vatInAccountId && ($purchaseOrder->ppn > 0 || $calc['ppn'] > 0)) {
                    // --- [PKP UPDATE]: Pemecahan Jurnal untuk PKP ---
                    $oldInventoryValue = round(($purchaseOrder->grand_total - $purchaseOrder->ppn) * $oldExchangeRate, 2);
                    $newInventoryValue = round(($calc['grand_total'] - $calc['ppn']) * $newExchangeRate, 2);

                    $inventoryDiff = $newInventoryValue - $oldInventoryValue;
                    
                    $oldPpnValue = round($purchaseOrder->ppn * $oldExchangeRate, 2);
                    $newPpnValue = round($calc['ppn'] * $newExchangeRate, 2);
                    $ppnDiff = $newPpnValue - $oldPpnValue;

                    if ($adjustmentType === 'credit_note') {
                        // AP berkurang (Debit)
                        $debitEntries[] = [$apAccountId, $baseAdjustmentAmount, "Potongan Hutang PO #" . $purchaseOrder->po_number];
                        
                        // Persediaan berkurang (Kredit) atau bertambah (Debit)
                        if ($inventoryDiff < 0) {
                            $creditEntries[] = [$inventoryAccountId, abs($inventoryDiff), "Koreksi Nilai Persediaan (Pengurangan) PO #" . $purchaseOrder->po_number];
                        } elseif ($inventoryDiff > 0) {
                            $debitEntries[] = [$inventoryAccountId, abs($inventoryDiff), "Koreksi Nilai Persediaan (Penambahan) PO #" . $purchaseOrder->po_number];
                        }

                        // PPN berkurang (Kredit) atau bertambah (Debit)
                        if ($ppnDiff < 0) {
                            $creditEntries[] = [$vatInAccountId, abs($ppnDiff), "Koreksi PPN Masukan (Pengurangan) PO #" . $purchaseOrder->po_number];
                        } elseif ($ppnDiff > 0) {
                            $debitEntries[] = [$vatInAccountId, abs($ppnDiff), "Koreksi PPN Masukan (Penambahan) PO #" . $purchaseOrder->po_number];
                        }
                    } else {
                        // AP bertambah (Kredit)
                        $creditEntries[] = [$apAccountId, $baseAdjustmentAmount, "Tambahan Hutang PO #" . $purchaseOrder->po_number];
                        
                        // Persediaan bertambah (Debit) atau berkurang (Kredit)
                        if ($inventoryDiff > 0) {
                            $debitEntries[] = [$inventoryAccountId, abs($inventoryDiff), "Penambahan Nilai Persediaan PO #" . $purchaseOrder->po_number];
                        } elseif ($inventoryDiff < 0) {
                            $creditEntries[] = [$inventoryAccountId, abs($inventoryDiff), "Pengurangan Nilai Persediaan PO #" . $purchaseOrder->po_number];
                        }

                        // PPN bertambah (Debit) atau berkurang (Kredit)
                        if ($ppnDiff > 0) {
                            $debitEntries[] = [$vatInAccountId, abs($ppnDiff), "Penambahan PPN Masukan PO #" . $purchaseOrder->po_number];
                        } elseif ($ppnDiff < 0) {
                            $creditEntries[] = [$vatInAccountId, abs($ppnDiff), "Pengurangan PPN Masukan PO #" . $purchaseOrder->po_number];
                        }
                    }
                } else {
                    // --- Standar Non-PKP ---
                    if ($adjustmentType === 'credit_note') {
                        $debitEntries[] = [$apAccountId, $baseAdjustmentAmount, "Potongan Hutang PO #" . $purchaseOrder->po_number];
                        $creditEntries[] = [$purchaseReturnAccountId, $baseAdjustmentAmount, $adjustment->reason]; 
                    } else {
                        $debitEntries[] = [$inventoryAccountId, $baseAdjustmentAmount, $adjustment->reason]; 
                        $creditEntries[] = [$apAccountId, $baseAdjustmentAmount, "Tambahan Hutang PO #" . $purchaseOrder->po_number];
                    }
                }

                $this->accountingService->postJournal(
                    $journalGroupId, now(), $description, $debitEntries, $creditEntries, $adjustment, Auth::id()
                );
            }

            $purchaseOrder->updatePaymentStatus();

            DB::commit();
            return redirect()->route('admin.purchase-orders.show', $purchaseOrder->po_id)->with('success', 'Koreksi Auto berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal simpan koreksi PO otomatis: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan koreksi otomatis: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(PurchaseOrderAdjustment $purchaseOrderAdjustment): \Illuminate\Http\RedirectResponse
    {
        $journalGroupId = "PO-ADJ-" . $purchaseOrderAdjustment->adjustment_id;
        
        if ($error = $this->checkTransactionLock($purchaseOrderAdjustment->adjustment_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus Penyesuaian: " . $error);
        }

        if ($purchaseOrderAdjustment->is_calculation_adjustment && str_contains($purchaseOrderAdjustment->reason, 'System: Pindah overpayment')) {
            return back()->with('error', 'GAGAL MENGHAPUS: Ini adalah penyesuaian sistem otomatis (Deposit). Silakan hapus Nota Penyesuaian manual aslinya.');
        }

        $po = $purchaseOrderAdjustment->purchaseOrder;
        if ($po && $po->total_refunded > 0) {
            return back()->with('error', 'GAGAL MENGHAPUS: PO ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund di Detail PO terlebih dahulu!');
        }
        
        DB::beginTransaction();
        try {
            $amount = $purchaseOrderAdjustment->amount;
            $type = $purchaseOrderAdjustment->type;

            $this->reverseAndClearJournal($journalGroupId, "Reversal Adj #" . $purchaseOrderAdjustment->adjustment_id, $purchaseOrderAdjustment);

            if (!$purchaseOrderAdjustment->is_calculation_adjustment) {
                
                $itemsSnapshot = $purchaseOrderAdjustment->details['items'] ?? [];
                $targetBranchId = $po->branch_id ?? null;
                if (!$targetBranchId) {
                    $hq = Branch::where('is_hq', true)->first() ?? Branch::first();
                    $targetBranchId = $hq ? $hq->getKey() : null;
                }

                foreach ($itemsSnapshot as $snapItem) {
                    $prodId = $snapItem['product_id'];
                    $targetQty = (float)($snapItem['old_quantity'] ?? 0); 
                    $adjustedQty = (float)($snapItem['quantity'] ?? 0); 
                    $diffQty = $targetQty - $adjustedQty;
                    
                    if ($diffQty != 0) {
                        if ($po->status === 'completed' && $targetBranchId) {
                            $stockRecord = ProductStock::firstOrCreate(
                                ['product_id' => $prodId, 'branch_id' => $targetBranchId],
                                ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                            );

                            if ($diffQty > 0) {
                                $stockRecord->increment('stock_quantity', $diffQty);
                            } else {
                                $stockRecord->decrement('stock_quantity', abs($diffQty));
                            }
                        }

                        $poItem = \App\Models\PurchaseOrderItem::where('po_id', $po->po_id)->where('product_id', $prodId)->first();

                        if ($targetQty > 0) {
                            if ($poItem) {
                                $poItem->update([
                                    'quantity' => $targetQty,
                                    'price_per_unit' => $snapItem['old_price'] ?? $poItem->price_per_unit, 
                                    'subtotal' => $targetQty * ($snapItem['old_price'] ?? $poItem->price_per_unit)
                                ]);
                            } else {
                                \App\Models\PurchaseOrderItem::create([
                                    'po_id' => $po->po_id,
                                    'product_id' => $prodId,
                                    'quantity' => $targetQty,
                                    'price_per_unit' => $snapItem['old_price'] ?? 0,
                                    'subtotal' => $targetQty * ($snapItem['old_price'] ?? 0)
                                ]);
                            }
                        } else {
                            if ($poItem) $poItem->delete();
                        }
                    }
                }

                // Menggunakan snapshot header lama untuk mengembalikan pajak, subtotal, dll dengan akurat
                $oldHeaderSnapshot = $purchaseOrderAdjustment->details['old_header_snapshot'] ?? null;
                
                if ($oldHeaderSnapshot) {
                    $po->update([
                        'subtotal' => $oldHeaderSnapshot['subtotal'] ?? $po->subtotal,
                        'taxable_amount' => $oldHeaderSnapshot['taxable_amount'] ?? $po->taxable_amount,
                        'dpp' => $oldHeaderSnapshot['dpp'] ?? $po->dpp,
                        'ppn' => $oldHeaderSnapshot['ppn'] ?? $po->ppn,
                        'total_amount' => $oldHeaderSnapshot['total_amount'] ?? $po->total_amount,
                        'grand_total' => $oldHeaderSnapshot['grand_total'] ?? $po->grand_total,
                        'disc_fee_amount' => $oldHeaderSnapshot['disc_fee_amount'] ?? $po->disc_fee_amount,
                        'disc_fee_percent' => $oldHeaderSnapshot['disc_fee_percent'] ?? $po->disc_fee_percent,
                        'apply_disc_fee' => $oldHeaderSnapshot['apply_disc_fee'] ?? $po->apply_disc_fee,
                        'apply_rounding_discount' => $oldHeaderSnapshot['apply_rounding_discount'] ?? $po->apply_rounding_discount,
                        'rounding_discount_amount' => $oldHeaderSnapshot['rounding_discount_amount'] ?? $po->rounding_discount_amount,
                        'use_custom_dpp_factor' => $oldHeaderSnapshot['use_custom_dpp_factor'] ?? $po->use_custom_dpp_factor,
                        'custom_dpp_factor' => $oldHeaderSnapshot['custom_dpp_factor'] ?? $po->custom_dpp_factor,
                        'tax_id' => $oldHeaderSnapshot['tax_id'] ?? $po->tax_id,
                        'order_date' => $oldHeaderSnapshot['order_date'] ?? $po->order_date,
                        'due_date' => $oldHeaderSnapshot['due_date'] ?? $po->due_date,
                        'supplier_invoice_number' => $oldHeaderSnapshot['supplier_invoice_number'] ?? $po->supplier_invoice_number,
                        'requester_employee_id' => $oldHeaderSnapshot['requester_employee_id'] ?? $po->requester_employee_id,
                        'po_number' => $oldHeaderSnapshot['po_number'] ?? $po->po_number,
                        'notes' => $oldHeaderSnapshot['notes'] ?? $po->notes,
                    ]);
                } else {
                    // Fallback jika tidak ada snapshot (adjustment lama)
                    if ($type === 'debit_note') {
                        $po->total_amount -= $amount;
                        $po->grand_total -= $amount;
                    } elseif ($type === 'credit_note') {
                        $po->total_amount += $amount;
                        $po->grand_total += $amount;
                    }
                    $po->save();
                }
            }

            $purchaseOrderAdjustment->delete();
            
            if ($po) {
                $po->refresh();
                $po->updatePaymentStatus();
            }
            
            DB::commit();
            return back()->with('success', 'Koreksi dibatalkan. Jurnal, tagihan, dan stok dikembalikan ke kondisi semula.');
                                                              
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Gagal batalkan adj PO: " . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan penyesuaian: ' . $e->getMessage());
        }
    }

    private function generateChangeLog($oldQty, $newQty, $oldPrice, $newPrice) {
        // ... method implementation
        $changes = [];
        if ($newQty == 0 && $oldQty > 0) {
            $changes[] = "Dibatalkan/Dihapus (Qty: $oldQty -> 0)";
        } elseif ($newQty != $oldQty) {
            $changes[] = "Qty berubah: $oldQty -> $newQty";
        } elseif ($oldQty == 0 && $newQty > 0) {
            $changes[] = "Item Baru";
        }

        if ($newPrice != $oldPrice && $newQty > 0) {
            $changes[] = "Harga berubah: " . number_format($oldPrice) . " -> " . number_format($newPrice);
        }
        return $changes;
    }

    private function reverseAndClearJournal(string $journalGroupId, string $reversalDescription, Model $referenceModel)
    {
        $originalJournalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
        if ($originalJournalEntries->isEmpty()) return;

        $debitEntries = [];
        $creditEntries = [];

        foreach ($originalJournalEntries as $entry) {
            if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal: " . $entry->description];
            if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal: " . $entry->description];
        }

        if (!empty($debitEntries) || !empty($creditEntries)) {
            $this->accountingService->postJournal(
                str_replace(['PO-ADJ-', 'PO-ADJ-AUTO-'], 'PO-ADJ-REV-', $journalGroupId), 
                now(), $reversalDescription, $debitEntries, $creditEntries, $referenceModel
            );
        }
    }
}
