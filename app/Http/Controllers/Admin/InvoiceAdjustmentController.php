<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvoiceAdjustment;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Tax;
use App\Models\ClientLedger;
use App\Models\InvoiceItem;
use App\Models\InvoiceAdditionalCost;
use App\Models\Client;
use App\Models\Employee;
use App\Models\User;
use App\Services\InvoiceCalculator;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model; 
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;

class InvoiceAdjustmentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
{
    return [
        new Middleware('can:view-invoice-adjustments', only: ['index']),
        // Perbaikan: Tambahkan middleware ini untuk melindungi fungsi pembuatan (Create/Store)
        new Middleware('can:create-invoice-adjustments', only: ['createManual', 'storeManual', 'createAuto', 'storeAuto']),
        new Middleware('can:delete-invoice-adjustments', only: ['destroy']),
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
        $query = InvoiceAdjustment::with(['invoice.client', 'user']);

        $isCancelledTab = $request->get('status') === 'cancelled';
        if ($isCancelledTab) {
            $query->onlyTrashed();
        }

        if ($request->filled('filter_method')) {
            if ($request->filter_method === 'manual') {
                $query->where('is_calculation_adjustment', true);
            } elseif ($request->filter_method === 'auto') {
                $query->where('is_calculation_adjustment', false);
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('invoice', function($subQ) use ($search) {
                    $subQ->where('invoice_number', 'like', "%{$search}%")
                         ->orWhereHas('client', fn($c) => $c->where('client_name', 'like', "%{$search}%"));
                })->orWhere('reason', 'like', "%{$search}%");
            });
        }

        $adjustments = $query->latest('adjustment_date')
                             ->latest('adjustment_id')
                             ->paginate(request('per_page', 15))
                             ->appends($request->query());

        $invoices = Invoice::where('status', '!=', 'cancelled')
            ->where('status', '!=', 'draft') 
            ->orderBy('order_date', 'desc')
            ->get();

        return Inertia::render('InvoiceAdjustments/Index', [
            'adjustments' => $adjustments,
            'invoices' => $invoices,
            'isCancelledTab' => $isCancelledTab
        ]);
    }

    public function createManual(Invoice $invoice): Response|RedirectResponse
    {
        if ($invoice->status == 'cancelled') {
             return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('error', 'Invoice yang sudah dibatalkan tidak dapat disesuaikan.');
        }

        $invoice->load('client');

        // $currencies = \App\Models\Currency::where('is_active', true)->get();
        $currencies = [];

        return Inertia::render('InvoiceAdjustments/CreateManual', [
            'invoice' => $invoice,
            'currencies' => $currencies
        ]);
    }

    public function storeManual(Request $request)
    {
        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,invoice_id',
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

        // 🔒 PROTEKSI LOCK UNTUK MENCEGAH RACE CONDITION
        $invoice = Invoice::lockForUpdate()->findOrFail($validated['invoice_id']);
        
        // 🔒 PROTEKSI DOKUMEN: CEK REFUND
        if ($invoice->total_refunded > 0) {
            return back()->withInput()->with('error', 'GAGAL: Invoice ini sudah pernah dicairkan (Refund Tunai). Batalkan Refund terlebih dahulu di Detail Invoice sebelum melakukan koreksi tagihan.');
        }
        
        if ($validated['type'] === 'credit_note') {
            $existingCredit = $invoice->adjustments()
                ->where('type', 'credit_note')
                ->where('is_calculation_adjustment', true)
                ->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')
                ->sum('amount');

            if (($validated['amount'] + $existingCredit) > $invoice->total_amount) {
                return back()->withInput()->with('error', 'GAGAL: Akumulasi potongan (Credit Note) tidak logis karena melebihi Total Tagihan Keseluruhan Invoice.');
            }
        }

        DB::beginTransaction();
        try {
            $adjustment = InvoiceAdjustment::create([
                'invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'adjustment_date' => $validated['adjustment_date'],
                'type' => $validated['type'],
                'currency_code' => $validated['currency_code'],
                'amount' => $validated['amount'],
                'exchange_rate' => $validated['exchange_rate'],
                'reason' => $validated['reason'],
                'is_calculation_adjustment' => true, 
            ]);

            $this->postAdjustmentJournal($adjustment, $invoice, "Manual");
            
            $invoice->updatePaymentStatus();
            $this->handleOverpayment($invoice, $adjustment);
            
            DB::commit();
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('success', 'Penyesuaian manual disimpan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage());
        }
    }

    public function createAuto(Invoice $invoice): Response|RedirectResponse
    {
        if ($invoice->status == 'cancelled') {
             return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('error', 'Invoice batal tidak bisa diedit.');
        }

        $invoice->load('items.product', 'tax');
        $products = Product::with('unit')->where('is_active', true)->orderBy('product_name')->get()->each->append(['selling_price']);
        $taxes = Tax::where('is_active', true)->get();
        $clients = Client::orderBy('client_name')->get();
        $salesUsers = Employee::getAvailableSales();
        // $currencies = \App\Models\Currency::where('is_active', true)->get();
        $currencies = [];

        return Inertia::render('InvoiceAdjustments/CreateAuto', [
            'invoice' => $invoice,
            'products' => $products,
            'taxes' => $taxes,
            'clients' => $clients,
            'salesUsers' => $salesUsers,
            'currencies' => $currencies
        ]);
    }

    public function storeAuto(Request $request, Invoice $invoice): \Illuminate\Http\RedirectResponse
    {
        $invoice = Invoice::lockForUpdate()->findOrFail($invoice->invoice_id);

        if ($invoice->status == 'cancelled') return back()->with('error', 'Invoice batal tidak bisa diedit.');
        if ($this->isDateClosed(now())) return back()->with('error', 'Periode akuntansi tutup.');
        
        if ($invoice->total_refunded > 0) {
            return back()->withInput()->with('error', 'GAGAL: Invoice ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund terlebih dahulu di Detail Invoice sebelum merubah rincian barang.');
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
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0', 
            'products.*.price_per_unit' => 'nullable|numeric',
            'products.*.discounts' => 'nullable|array',
            'products.*.discounts.*' => 'numeric|min:0|max:100',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'apply_disc_fee' => 'nullable|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'nullable|boolean',
            'rounding_discount_amount' => 'nullable|numeric|min:0',
            'use_custom_dpp_factor' => 'nullable|boolean',
            'custom_dpp_factor' => 'nullable|numeric|min:0',
            'tax_id' => 'nullable|exists:taxes,id',
            'taxes' => 'nullable|array',
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric',
            'currency_code' => 'nullable|string|max:3',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'notes' => 'required|string|min:5',
            'document_notes' => 'nullable|string|max:1000',
        ]);

        DB::beginTransaction();
        try {
            $invoice->load('items');
            
            $oldHeaderSnapshot = [
                'client_id' => $invoice->client_id,
                'employee_id_sales' => $invoice->employee_id_sales,
                'order_date' => $invoice->order_date,
                'due_date' => $invoice->due_date,
                'total_coly' => $invoice->total_coly,
                'subtotal' => (float)$invoice->subtotal,
                'discount_percentage' => (float)$invoice->discount_percentage,
                'discount_amount' => (float)$invoice->discount_amount,
                'apply_disc_fee' => $invoice->apply_disc_fee,
                'disc_fee_percent' => (float)$invoice->disc_fee_percent,
                'disc_fee_amount' => (float)$invoice->disc_fee_amount,
                'apply_rounding_discount' => $invoice->apply_rounding_discount,
                'rounding_discount_amount' => (float)$invoice->rounding_discount_amount,
                'use_custom_dpp_factor' => $invoice->use_custom_dpp_factor,
                'custom_dpp_factor' => (float)$invoice->custom_dpp_factor,
                'taxable_amount' => (float)$invoice->taxable_amount,
                'dpp' => (float)$invoice->dpp,
                'ppn' => (float)$invoice->ppn,
                'total_amount' => (float)$invoice->total_amount,
                'tax_id' => $invoice->tax_id,
                'notes' => $invoice->notes
            ];

            $oldItemsSnapshot = $invoice->items->map(function($item) {
                return [
                    'product_id' => $item->product_id,
                    'quantity' => (float) $item->quantity,
                    'price_per_unit' => (float) $item->price_per_unit, 
                    'hpp' => (float) $item->hpp,
                    'subtotal' => (float) $item->subtotal
                ];
            })->toArray();

            $oldItemsMap = $invoice->items->keyBy('product_id');
            $changeLogs = [];
            $itemsToCreate = [];
            $subtotalProducts = 0; 

            foreach ($validated['products'] as $newItem) {
                $prodId = $newItem['product_id'];
                $newQty = (float) $newItem['quantity'];
                
                $product = Product::find($prodId);
                $stockRecord = getStockRecord($prodId, $invoice->status !== 'draft', $invoice->branch_id);
                
                $baseSellingPrice = $stockRecord ? $stockRecord->selling_price : ($product->selling_price ?? 0);
                $price = isset($newItem['price_per_unit']) ? (float)$newItem['price_per_unit'] : $baseSellingPrice;

                // Hitung diskon bertingkat sequential
                $itemFinalPrice = $price;
                $discounts = [];
                if (!empty($newItem['discounts']) && is_array($newItem['discounts'])) {
                    foreach ($newItem['discounts'] as $disc) {
                        $discVal = floatval($disc);
                        if ($discVal > 0) {
                            $itemFinalPrice *= (1 - $discVal / 100);
                            $discounts[] = $discVal;
                        }
                    }
                }

                if ($invoice->status !== 'draft') {
                    $oldItem = $oldItemsMap->get($prodId);
                    $oldQty = $oldItem ? (float)$oldItem->quantity : 0;
                    
                    $diffQty = $newQty - $oldQty; 
                    
                    if (abs($diffQty) > 0.001) {
                        if (!$stockRecord) throw new \Exception("Record stok tidak ditemukan untuk produk '{$product->product_name}'.");

                        if ($diffQty > 0) { 
                            if ($stockRecord->stock_quantity < $diffQty) throw new \Exception("Stok kurang: " . $product->product_name);
                            $stockRecord->decrement('stock_quantity', $diffQty);
                        } else { 
                            $stockRecord->increment('stock_quantity', abs($diffQty));
                        }
                        
                        $action = ($newQty == 0) ? "Dihapus" : "Qty Ubah";
                        $changeLogs[] = "{$product->product_name}: {$oldQty} -> {$newQty} ({$action})";
                    }
                }

                if ($newQty > 0) {
                    $subtotalItem = round($newQty * $itemFinalPrice, 2);
                    $subtotalProducts = round($subtotalProducts + $subtotalItem, 2);
                    
                    $itemsToCreate[] = [
                        'product_id' => $prodId,
                        'quantity' => $newQty,
                        'price_per_unit' => $price, 
                        'hpp' => $stockRecord ? $stockRecord->average_cost : 0, 
                        'subtotal' => $subtotalItem,
                        'discounts' => empty($discounts) ? null : $discounts
                    ];
                }
            }

            // Track item price / discount / additions / removals for changeLogs
            foreach ($validated['products'] as $newItem) {
                $prodId = $newItem['product_id'];
                $oldItem = $oldItemsMap->get($prodId);
                $product = Product::find($prodId);
                $productName = $product ? $product->product_name : "ID #{$prodId}";

                if ($oldItem) {
                    $oldPrice = (float)$oldItem->price_per_unit;
                    $newPrice = isset($newItem['price_per_unit']) ? (float)$newItem['price_per_unit'] : $oldPrice;
                    if (abs($newPrice - $oldPrice) > 0.01) {
                        $changeLogs[] = "{$productName}: Harga Rp " . number_format($oldPrice, 0, ',', '.') . " -> Rp " . number_format($newPrice, 0, ',', '.');
                    }
                    $oldDiscounts = $oldItem->discounts ? (array)$oldItem->discounts : [];
                    $newDiscounts = !empty($newItem['discounts']) ? (array)$newItem['discounts'] : [];
                    if ($oldDiscounts != $newDiscounts) {
                        $changeLogs[] = "{$productName}: Diskon diubah";
                    }
                } else {
                    $changeLogs[] = "{$productName}: Item baru ditambahkan";
                }
            }

            foreach ($oldItemsMap as $oldProdId => $oldItem) {
                $stillExists = collect($validated['products'])->pluck('product_id')->map(fn($id) => (string)$id)->contains((string)$oldProdId);
                if (!$stillExists) {
                    $oldProd = Product::find($oldProdId);
                    $prodName = $oldProd ? $oldProd->product_name : "ID #{$oldProdId}";
                    $changeLogs[] = "{$prodName}: Item Dihapus dari Faktur";
                }
            }

            if ($invoice->client_id != $validated['client_id']) $changeLogs[] = "Pelanggan diubah";
            if ($invoice->employee_id_sales != ($validated['employee_id_sales'] ?? null)) $changeLogs[] = "Sales Utama diubah";
            if ($invoice->serving_employee_id != ($validated['serving_employee_id'] ?? null)) $changeLogs[] = "Sales Melayani diubah";
            if ($invoice->primary_commission_percentage != ($validated['primary_commission_percentage'] ?? 100)) $changeLogs[] = "Persentase Komisi diubah";
            if ($invoice->serving_commission_percentage != ($validated['serving_commission_percentage'] ?? 0)) $changeLogs[] = "Persentase Komisi Melayani diubah";
            if (\Carbon\Carbon::parse($invoice->order_date)->format('Y-m-d') != \Carbon\Carbon::parse($validated['order_date'])->format('Y-m-d')) $changeLogs[] = "Tanggal Faktur diubah";
            if (\Carbon\Carbon::parse($invoice->due_date)->format('Y-m-d') != \Carbon\Carbon::parse($validated['due_date'])->format('Y-m-d')) $changeLogs[] = "Jatuh Tempo diubah";
            if ((int)($invoice->total_coly ?? 1) != (int)($validated['total_coly'] ?? 1)) $changeLogs[] = "Jumlah Koli diubah";
            if (trim((string)$invoice->notes) !== trim((string)($validated['document_notes'] ?? ''))) $changeLogs[] = "Catatan Dokumen diubah";

            $applyDiscFee = $validated['apply_disc_fee'] ?? false;
            $discFeePercent = $validated['disc_fee_percent'] ?? null;
            if (!$applyDiscFee && !empty($validated['discount_percentage'])) {
                $applyDiscFee = true;
                $discFeePercent = $validated['discount_percentage'];
            }

            $taxId = $validated['tax_id'] ?? (!empty($validated['taxes']) ? $validated['taxes'][0] : null);

            $totalAdditionalCosts = 0;
            if (!empty($validated['additional_costs'])) {
                foreach ($validated['additional_costs'] as $cost) {
                    $totalAdditionalCosts += (float) $cost['amount'];
                }
            }

            $calcOptions = [
                'subtotal' => $subtotalProducts,
                'apply_disc_fee' => $applyDiscFee,
                'disc_fee_percent' => $discFeePercent,
                'disc_fee_amount' => $validated['disc_fee_amount'] ?? null,
                'apply_rounding_discount' => $validated['apply_rounding_discount'] ?? false,
                'rounding_discount_amount' => $validated['rounding_discount_amount'] ?? null,
                'use_custom_dpp_factor' => $validated['use_custom_dpp_factor'] ?? false,
                'custom_dpp_factor' => $validated['custom_dpp_factor'] ?? null,
                'tax_ids' => $taxId ? [$taxId] : [],
                'additional_costs_total' => $totalAdditionalCosts,
            ];

            $calcResult = InvoiceCalculator::calculate($calcOptions);

            $oldExchangeRate = $invoice->exchange_rate ?? 1.0;
            $newExchangeRate = $validated['exchange_rate'];
            
            $oldBaseGrandTotal = round($invoice->total_amount * $oldExchangeRate, 2);
            $newBaseGrandTotal = round($calcResult['grand_total'] * $newExchangeRate, 2);
            $baseDiffAmount = $oldBaseGrandTotal - $newBaseGrandTotal;
            $diffAmountForeign = round($baseDiffAmount / $newExchangeRate, 2);

            if (abs($baseDiffAmount) <= 0.01 && empty($changeLogs)) {
                DB::rollBack();
                return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('info', 'Tidak ada perubahan.');
            }

            $invoice->items()->delete();
            $invoice->additionalCosts()->delete();
            
            if (count($itemsToCreate) > 0) {
                $invoice->items()->createMany($itemsToCreate);
            }
            if (!empty($validated['additional_costs'])) {
                foreach ($validated['additional_costs'] as $cost) {
                    $invoice->additionalCosts()->create(['description' => $cost['description'], 'amount' => $cost['amount']]);
                }
            }

            // Generate new invoice number if order_date or sales or tax changed
            $newInvoiceNumber = $invoice->invoice_number;
            $hasTax = !empty($taxId);
            $oldHasTax = !empty($invoice->tax_id);
            if (\Carbon\Carbon::parse($invoice->order_date)->format('Y-m-d') != \Carbon\Carbon::parse($validated['order_date'])->format('Y-m-d') ||
                $invoice->employee_id_sales != ($validated['employee_id_sales'] ?? null) ||
                $oldHasTax != $hasTax ||
                $invoice->client_id != $validated['client_id']
            ) {
                $orderSource = 'sales';
                
                $tempNumber = Invoice::generateInvoiceNumber(
                    $validated['order_date'], 
                    $validated['employee_id_sales'] ?? null, 
                    $orderSource, 
                    $hasTax, 
                    $invoice->branch_id, 
                    $validated['client_id']
                );

                // Extract old sequence (e.g. 0006)
                if (preg_match('/\/(\d{4})(?:\/|$)/', $invoice->invoice_number, $matches)) {
                    $oldSeq = $matches[1];
                    $newInvoiceNumber = preg_replace('/\/(\d{4})(\/|$)/', "/{$oldSeq}$2", $tempNumber, 1);
                } else {
                    $newInvoiceNumber = $tempNumber;
                }

                if ($invoice->invoice_number !== $newInvoiceNumber) {
                    $changeLogs[] = "Nomor Faktur: {$invoice->invoice_number} -> {$newInvoiceNumber}";
                }
            }

            $invoice->update([
                'invoice_number' => $newInvoiceNumber,
                'client_id' => $validated['client_id'],
                'employee_id_sales' => $validated['employee_id_sales'] ?? null,
                'serving_employee_id' => $validated['serving_employee_id'] ?? null,
                'primary_commission_percentage' => $validated['primary_commission_percentage'] ?? 100,
                'serving_commission_percentage' => $validated['serving_commission_percentage'] ?? 0,
                'order_date' => $validated['order_date'],
                'due_date' => $validated['due_date'],
                'total_coly' => $validated['total_coly'] ?? 1,
                'notes' => $validated['document_notes'] ?? null,
                
                'subtotal' => $calcResult['subtotal'],
                'discount_percentage' => $request->input('discount_percentage', $calcResult['disc_fee_amount'] > 0 ? 1 : 0), 
                'discount_amount' => $calcResult['disc_fee_amount'],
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
                'tax_id' => $taxId,
            ]);

            $adjustmentType = $baseDiffAmount > 0 ? 'credit_note' : 'debit_note';
            
            // --- GENERATE DIFF SUMMARY UNTUK AUDIT DETAIL ---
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
                ['key_old' => 'total_amount', 'key_new' => 'grand_total', 'label' => 'Total Tagihan', 'type' => 'currency'],
                ['key_old' => 'discount_amount', 'key_new' => 'disc_fee_amount', 'label' => 'Nominal Diskon/Fee', 'type' => 'currency'],
                ['key_old' => 'rounding_discount_amount', 'key_new' => 'rounding_discount_amount', 'label' => 'Diskon Pembulatan', 'type' => 'currency'],
            ];

            foreach ($compareFields as $cf) {
                $oldVal = round((float)($oldHeaderSnapshot[$cf['key_old']] ?? 0), 2);
                $newVal = round((float)($calcResult[$cf['key_new']] ?? 0), 2);
                if (abs($oldVal - $newVal) > 0.01) {
                    $diffSummary['header'][] = [
                        'label' => $cf['label'],
                        'old' => $oldVal,
                        'new' => $newVal,
                        'type' => $cf['type']
                    ];
                }
            }

            if (($oldHeaderSnapshot['tax_id'] ?? null) != $taxId) {
                $diffSummary['header'][] = [
                    'label' => 'Status Pengenaan Pajak',
                    'old' => ($oldHeaderSnapshot['tax_id'] ?? null) ? 'Kena Pajak' : 'Tanpa Pajak',
                    'new' => $taxId ? 'Kena Pajak' : 'Tanpa Pajak',
                    'type' => 'text'
                ];
            }

            if (round((float)($oldHeaderSnapshot['custom_dpp_factor'] ?? 1), 4) != round((float)($calcResult['dpp_factor'] ?? 1), 4)) {
                $diffSummary['header'][] = [
                    'label' => 'Faktor Pengali DPP',
                    'old' => $oldHeaderSnapshot['custom_dpp_factor'] ?? 1,
                    'new' => $calcResult['dpp_factor'] ?? 1,
                    'type' => 'text'
                ];
            }

            $adjustment = InvoiceAdjustment::create([
                'invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'adjustment_date' => now(),
                'type' => $adjustmentType,
                'currency_code' => $validated['currency_code'],
                'amount' => abs($diffAmountForeign),
                'exchange_rate' => $validated['exchange_rate'],
                'is_calculation_adjustment' => false, 
                'reason' => $validated['notes'] . (count($changeLogs) > 0 ? " (" . implode(", ", $changeLogs) . ")" : ""),
                'details' => [
                    'old_items_snapshot' => $oldItemsSnapshot, 
                    'old_header_snapshot' => $oldHeaderSnapshot, 
                    'change_logs' => $changeLogs,
                    'diff' => $diffAmountForeign,
                    'base_diff' => $baseDiffAmount,
                    'diff_summary' => $diffSummary
                ]
            ]);

            $this->postAdjustmentJournal($adjustment, $invoice, "Otomatis");
            
            $invoice->updatePaymentStatus();
            $this->handleOverpayment($invoice, $adjustment);

            DB::commit();
            return redirect()->route('admin.invoices.show', $invoice->invoice_id)->with('success', 'Koreksi berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Auto Adj Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(InvoiceAdjustment $invoiceAdjustment): \Illuminate\Http\RedirectResponse
    {
        $journalGroupId = "INV-ADJ-" . $invoiceAdjustment->adjustment_id;
        
        if ($error = $this->checkTransactionLock($invoiceAdjustment->adjustment_date, $journalGroupId)) {
            return back()->with('error', $error);
        }

        if (str_contains($invoiceAdjustment->reason, 'System: Pindah overpayment')) {
            return back()->with('error', 'Gagal: Ini adalah penyesuaian sistem otomatis. Silakan hapus Nota Penyesuaian manual aslinya.');
        }

        // 🔒 PROTEKSI DOKUMEN SAAT DELETE
        $invoice = $invoiceAdjustment->invoice;
        if ($invoice) {
            if ($invoice->total_refunded > 0) {
                return back()->with('error', 'GAGAL MENGHAPUS: Invoice ini sudah memiliki riwayat Pencairan Refund. Batalkan riwayat Refund terlebih dahulu!');
            }
        }
        
        DB::beginTransaction();
        try {
            $this->reverseAndClearJournal($journalGroupId, "Undo Koreksi", $invoiceAdjustment);

            if (!$invoiceAdjustment->is_calculation_adjustment && isset($invoiceAdjustment->details['old_items_snapshot'])) {
                
                $oldItemsSnapshot = $invoiceAdjustment->details['old_items_snapshot'];
                $oldHeaderSnapshot = $invoiceAdjustment->details['old_header_snapshot'] ?? null;

                if ($invoice->status !== 'draft') {
                    foreach ($invoice->items as $currentItem) {
                        $stockRecord = getStockRecord($currentItem->product_id, true, $invoice->branch_id);
                        if ($stockRecord) {
                            $stockRecord->increment('stock_quantity', $currentItem->quantity);
                        }
                    }
                    foreach ($oldItemsSnapshot as $oldItem) {
                        $stockRecord = getStockRecord($oldItem['product_id'], true, $invoice->branch_id);
                        if ($stockRecord) {
                            $stockRecord->decrement('stock_quantity', (float)$oldItem['quantity']);
                        }
                    }
                }

                $invoice->items()->delete();
                foreach ($oldItemsSnapshot as $snap) {
                    $invoice->items()->create([
                        'product_id' => $snap['product_id'],
                        'quantity' => $snap['quantity'],
                        'price_per_unit' => $snap['price_per_unit'],
                        'hpp' => $snap['hpp'],
                        'subtotal' => $snap['subtotal']
                    ]);
                }

                if ($oldHeaderSnapshot) {
                    $restoreFields = [
                        'subtotal'                  => $oldHeaderSnapshot['subtotal'],
                        'discount_percentage'       => $oldHeaderSnapshot['discount_percentage'],
                        'discount_amount'           => $oldHeaderSnapshot['discount_amount'],
                        'total_amount'              => $oldHeaderSnapshot['total_amount'],
                        'notes'                     => $oldHeaderSnapshot['notes'] ?? null,
                    ];

                    // Pulihkan field pajak PKP jika ada di snapshot (snapshot baru mencakup semua field ini)
                    if (isset($oldHeaderSnapshot['tax_id'])) {
                        $restoreFields['tax_id']                   = $oldHeaderSnapshot['tax_id'];
                        $restoreFields['taxable_amount']           = $oldHeaderSnapshot['taxable_amount'] ?? null;
                        $restoreFields['dpp']                      = $oldHeaderSnapshot['dpp'] ?? null;
                        $restoreFields['ppn']                      = $oldHeaderSnapshot['ppn'] ?? null;
                        $restoreFields['apply_disc_fee']           = $oldHeaderSnapshot['apply_disc_fee'] ?? false;
                        $restoreFields['disc_fee_percent']         = $oldHeaderSnapshot['disc_fee_percent'] ?? null;
                        $restoreFields['disc_fee_amount']          = $oldHeaderSnapshot['disc_fee_amount'] ?? null;
                        $restoreFields['apply_rounding_discount']  = $oldHeaderSnapshot['apply_rounding_discount'] ?? false;
                        $restoreFields['rounding_discount_amount'] = $oldHeaderSnapshot['rounding_discount_amount'] ?? null;
                        $restoreFields['use_custom_dpp_factor']    = $oldHeaderSnapshot['use_custom_dpp_factor'] ?? false;
                        $restoreFields['custom_dpp_factor']        = $oldHeaderSnapshot['custom_dpp_factor'] ?? null;
                    }

                    if (isset($oldHeaderSnapshot['client_id'])) {
                        $restoreFields['client_id']      = $oldHeaderSnapshot['client_id'];
                        $restoreFields['salesperson_employee_id']  = $oldHeaderSnapshot['salesperson_employee_id'] ?? null;
                        $restoreFields['order_date']     = $oldHeaderSnapshot['order_date'] ?? null;
                        $restoreFields['due_date']       = $oldHeaderSnapshot['due_date'] ?? null;
                        $restoreFields['total_coly']     = $oldHeaderSnapshot['total_coly'] ?? null;
                    }

                    $invoice->update($restoreFields);
                }
            }

            $invoiceAdjustment->delete();

            if ($invoice) {
                $invoice->refresh(); 
                $this->handleOverpayment($invoice, null); 
                $invoice->updatePaymentStatus(); 
            }

            DB::commit();
            return back()->with('success', 'Koreksi dibatalkan. Data dikembalikan ke kondisi awal.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Undo Koreksi Failed: " . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    private function postAdjustmentJournal($adjustment, $invoice, $typeStr) 
    {
        $arId  = $this->accountingSettings->getAccountsReceivableId();
        $retId = $this->accountingSettings->getInvoiceReturnId();
        $revId = $this->accountingSettings->getSalesRevenueId();
        $vatOutId = $this->accountingSettings->getVatOutId();

        $journalGroupId = "INV-ADJ-" . $adjustment->adjustment_id;
        $description    = "$typeStr Adj Inv #" . $invoice->invoice_number;

        $debitEntries = []; $creditEntries = [];

        // === Hitung konversi kurs terlebih dahulu ===
        if (!$adjustment->is_calculation_adjustment && isset($adjustment->details['base_diff'])) {
            $baseAdjustmentAmount = abs($adjustment->details['base_diff']);
        } else {
            $baseAdjustmentAmount = round($adjustment->amount * ($adjustment->exchange_rate ?? 1), 2);
        }

        // === Hitung proporsi PPN dari selisih (untuk transaksi PKP) ===
        $ppnAdj = 0;
        $netAdj = $baseAdjustmentAmount;
        if ($vatOutId && $invoice->ppn > 0 && $invoice->total_amount > 0) {
            $ppnRatio = $invoice->ppn / $invoice->total_amount;
            $ppnAdj   = round($baseAdjustmentAmount * $ppnRatio, 2);
            $netAdj   = round($baseAdjustmentAmount - $ppnAdj, 2);
        }

        if ($adjustment->type === 'credit_note') {
            // AR berkurang (Kredit) = seluruh selisih
            $creditEntries[] = [$arId, $baseAdjustmentAmount, "Potongan Piutang"];
            // Retur Penjualan (Netto tanpa PPN)
            $debitEntries[]  = [$retId, $netAdj, $adjustment->reason];
            // PPN Keluaran dikurangi (Debit → kurangi kewajiban pajak)
            if ($ppnAdj > 0.01 && $vatOutId) {
                $debitEntries[] = [$vatOutId, $ppnAdj, "Koreksi PPN Keluaran atas Credit Note Inv #" . $invoice->invoice_number];
            }
        } else {
            // AR bertambah (Debit) = seluruh selisih
            $debitEntries[]   = [$arId, $baseAdjustmentAmount, "Tambahan Piutang"];
            // Pendapatan Penjualan tambah (Netto tanpa PPN)
            $creditEntries[]  = [$revId, $netAdj, $adjustment->reason];
            // PPN Keluaran bertambah (Kredit → tambah kewajiban pajak)
            if ($ppnAdj > 0.01 && $vatOutId) {
                $creditEntries[] = [$vatOutId, $ppnAdj, "Tambahan PPN Keluaran atas Debit Note Inv #" . $invoice->invoice_number];
            }
        }

        $this->accountingService->postJournal(
            $journalGroupId,
            $adjustment->adjustment_date,
            $description,
            $debitEntries,
            $creditEntries,
            $adjustment,
            Auth::id()
        );
    }

    private function handleOverpayment(Invoice $invoice, $originalReference) 
    {
        $invoice->refresh();
        
        $realRemainingBalance = $invoice->remaining_balance; 
        
        $existingAutoAdjsNet = $invoice->adjustments()
            ->where('is_calculation_adjustment', true)
            ->where('reason', 'LIKE', 'System: Pindah overpayment%')
            ->get()
            ->reduce(function ($carry, $adj) {
                return $carry + ($adj->type === 'debit_note' ? $adj->amount : -$adj->amount);
            }, 0);

        $targetOverpayment = $realRemainingBalance < -0.01 ? abs($realRemainingBalance) : 0;
        $delta = round($targetOverpayment - $existingAutoAdjsNet, 2);

        if (abs($delta) <= 0.01) {
            return;
        }

        $client = $invoice->client;
        if (!$client) return;

        $arId = $this->accountingSettings->getAccountsReceivableId();
        $depId = $this->accountingSettings->getClientDepositId();

        $transDate = now();
        if ($originalReference && isset($originalReference->adjustment_date)) {
            $transDate = $originalReference->adjustment_date;
        } elseif ($originalReference && isset($originalReference->return_date)) {
            $transDate = $originalReference->return_date;
        }

        if ($delta > 0) {
            $ledger = ClientLedger::create([
                'client_id' => $client->client_id,
                'invoice_id' => $invoice->invoice_id,
                'reference_type' => Invoice::class, 
                'reference_id' => $invoice->invoice_id,
                'transaction_date' => $transDate,
                'type' => 'credit', 
                'amount' => $delta,
                'status' => 'available',
                'description' => 'System: Kelebihan bayar Inv #' . $invoice->invoice_number,
                'user_id' => Auth::id()
            ]);

            $autoAdj = InvoiceAdjustment::create([
                'invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'adjustment_date' => $transDate,
                'type' => 'debit_note', 
                'amount' => $delta,
                'is_calculation_adjustment' => true, 
                'reason' => 'System: Pindah overpayment ke Deposit (Ledger ID: '.$ledger->ledger_id.')'
            ]);

            $this->accountingService->postJournal(
                "INV-ADJ-DEP-" . $autoAdj->adjustment_id, $transDate, "System: Overpayment to Deposit",
                [[$arId, $delta, "Pindah Piutang ke Deposit"]], [[$depId, $delta, "Deposit Klien"]], $autoAdj, Auth::id()
            );

        } else {
            $reduceAmt = abs($delta);

            $ledger = ClientLedger::create([
                'client_id' => $client->client_id,
                'invoice_id' => $invoice->invoice_id,
                'reference_type' => Invoice::class,
                'reference_id' => $invoice->invoice_id,
                'transaction_date' => $transDate,
                'type' => 'debit', 
                'amount' => -$reduceAmt,
                'status' => 'available',
                'description' => 'System: Penarikan kembali overpayment Inv #' . $invoice->invoice_number,
                'user_id' => Auth::id()
            ]);

            $autoAdj = InvoiceAdjustment::create([
                'invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'adjustment_date' => $transDate,
                'type' => 'credit_note', 
                'amount' => $reduceAmt,
                'is_calculation_adjustment' => true, 
                'reason' => 'System: Pindah overpayment ke Deposit (Ledger ID: '.$ledger->ledger_id.')'
            ]);

            $this->accountingService->postJournal(
                "INV-ADJ-DEP-" . $autoAdj->adjustment_id, $transDate, "System: Reversal Overpayment",
                [[$depId, $reduceAmt, "Tarik Deposit Klien"]], [[$arId, $reduceAmt, "Kembali ke Piutang"]], $autoAdj, Auth::id()
            );
        }
        
        $invoice->updatePaymentStatus();
    }

    private function reverseAndClearJournal($groupId, $desc, $model) {
        $entries = DB::table('general_ledgers')->where('journal_group_id', $groupId)->get();
        if ($entries->isEmpty()) return;

        $debit = []; $credit = [];
        foreach ($entries as $e) {
            if ($e->debit > 0) $credit[] = [$e->chart_of_account_id, $e->debit, "Reversal"];
            if ($e->credit > 0) $debit[] = [$e->chart_of_account_id, $e->credit, "Reversal"];
        }
        if (!empty($debit)) {
            $this->accountingService->postJournal($groupId . "-REV", now(), $desc, $debit, $credit, $model);
        }
    }
}
