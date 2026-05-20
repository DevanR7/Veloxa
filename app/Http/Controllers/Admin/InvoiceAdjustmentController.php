<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvoiceAdjustment;
use App\Models\SalesInvoice;
use App\Models\Product;
use App\Models\Tax;
use App\Models\ClientLedger;
use App\Models\InvoiceItem;
use App\Models\InvoiceAdditionalCost;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Model; 
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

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

    public function index(Request $request): View
    {
        $query = InvoiceAdjustment::with(['salesInvoice.client', 'user']);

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
                $q->whereHas('salesInvoice', function($subQ) use ($search) {
                    $subQ->where('invoice_number', 'like', "%{$search}%")
                         ->orWhereHas('client', fn($c) => $c->where('client_name', 'like', "%{$search}%"));
                })->orWhere('reason', 'like', "%{$search}%");
            });
        }

        $adjustments = $query->latest('adjustment_date')
                             ->latest('adjustment_id')
                             ->paginate(15)
                             ->appends($request->query());

        $invoices = SalesInvoice::where('status', '!=', 'cancelled')
            ->where('status', '!=', 'draft') 
            ->orderBy('order_date', 'desc')
            ->get();

        return view('admin.invoice_adjustments.index', compact('adjustments', 'invoices', 'isCancelledTab'));
    }

    public function createManual(SalesInvoice $invoice)
    {
        return view('admin.invoice_adjustments.create_manual', compact('invoice'));
    }

    public function storeManual(Request $request)
    {
        $validated = $request->validate([
            'sales_invoice_id' => 'required|exists:sales_invoices,invoice_id',
            'adjustment_date' => 'required|date',
            'type' => 'required|in:credit_note,debit_note',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'required|string|max:1000',
        ]);

        if ($this->isDateClosed($validated['adjustment_date'])) {
            return back()->with('error', 'Gagal: Tanggal penyesuaian masuk periode tutup buku.');
        }

        // 🔒 PROTEKSI LOCK UNTUK MENCEGAH RACE CONDITION
        $invoice = SalesInvoice::lockForUpdate()->findOrFail($validated['sales_invoice_id']);
        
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
                'sales_invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'adjustment_date' => $validated['adjustment_date'],
                'type' => $validated['type'],
                'amount' => $validated['amount'],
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

    public function createAuto(SalesInvoice $invoice)
    {
        $invoice->load('items.product', 'taxes');
        $products = Product::where('is_active', true)->orderBy('product_name')->get();
        $taxes = Tax::where('is_active', true)->get();
        return view('admin.invoice_adjustments.create_auto', compact('invoice', 'products', 'taxes'));
    }

    public function storeAuto(Request $request, SalesInvoice $invoice): \Illuminate\Http\RedirectResponse
    {
        $invoice = SalesInvoice::lockForUpdate()->findOrFail($invoice->invoice_id);

        if ($invoice->status == 'cancelled') return back()->with('error', 'Invoice batal tidak bisa diedit.');
        if ($this->isDateClosed(now())) return back()->with('error', 'Periode akuntansi tutup.');
        
        if ($invoice->total_refunded > 0) {
            return back()->withInput()->with('error', 'GAGAL: Invoice ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund terlebih dahulu di Detail Invoice sebelum merubah rincian barang.');
        }
        
        $validated = $request->validate([
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0', 
            'products.*.price_per_unit' => 'nullable|numeric',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'taxes' => 'nullable|array',
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric',
            'notes' => 'required|string|min:5',
        ]);

        DB::beginTransaction();
        try {
            $invoice->load('items');
            
            $oldHeaderSnapshot = [
                'subtotal' => (float)$invoice->subtotal,
                'discount_percentage' => (float)$invoice->discount_percentage,
                'discount_amount' => (float)$invoice->discount_amount,
                'total_amount' => (float)$invoice->total_amount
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
                    $subtotalItem = $newQty * $price; 
                    $subtotalProducts += $subtotalItem;
                    
                    $itemsToCreate[] = [
                        'product_id' => $prodId,
                        'quantity' => $newQty,
                        'price_per_unit' => $price, 
                        'hpp' => $stockRecord ? $stockRecord->average_cost : 0, 
                        'subtotal' => $subtotalItem
                    ];
                }
            }

            $discountRate = (float) ($validated['discount_percentage'] ?? 0);
            $discountAmount = $subtotalProducts * ($discountRate / 100);
            $subtotalAfterDiscount = $subtotalProducts - $discountAmount;

            $totalTaxAmount = 0;
            if (!empty($validated['taxes'])) {
                $taxes = Tax::whereIn('id', $validated['taxes'])->get();
                foreach ($taxes as $tax) {
                    $totalTaxAmount += $subtotalAfterDiscount * ($tax->rate / 100);
                }
            }

            $totalAdditionalCosts = 0;
            if (!empty($validated['additional_costs'])) {
                foreach ($validated['additional_costs'] as $cost) {
                    $totalAdditionalCosts += (float) $cost['amount'];
                }
            }

            $newTotalAmount = $subtotalAfterDiscount + $totalTaxAmount + $totalAdditionalCosts;
            $oldTotalAmount = $invoice->total_amount;
            $diffAmount = $oldTotalAmount - $newTotalAmount; 

            if (abs($diffAmount) <= 0.01 && empty($changeLogs)) {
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

            $invoice->update([
                'subtotal' => $subtotalProducts,
                'discount_percentage' => $discountRate,
                'discount_amount' => $discountAmount,
                'total_amount' => $newTotalAmount,
            ]);

            if (!empty($validated['taxes'])) $invoice->taxes()->sync($validated['taxes']);
            else $invoice->taxes()->detach();

            $adjustmentType = $diffAmount > 0 ? 'credit_note' : 'debit_note';
            
            $adjustment = InvoiceAdjustment::create([
                'sales_invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'adjustment_date' => now(),
                'type' => $adjustmentType,
                'amount' => abs($diffAmount),
                'is_calculation_adjustment' => false, 
                'reason' => $validated['notes'] . (count($changeLogs) > 0 ? " (" . implode(", ", $changeLogs) . ")" : ""),
                'details' => [
                    'old_items_snapshot' => $oldItemsSnapshot, 
                    'old_header_snapshot' => $oldHeaderSnapshot, 
                    'change_logs' => $changeLogs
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
        $invoice = $invoiceAdjustment->salesInvoice;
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
                    $invoice->update([
                        'subtotal' => $oldHeaderSnapshot['subtotal'],
                        'discount_percentage' => $oldHeaderSnapshot['discount_percentage'],
                        'discount_amount' => $oldHeaderSnapshot['discount_amount'],
                        'total_amount' => $oldHeaderSnapshot['total_amount']
                    ]);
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
        $arId = $this->accountingSettings->getAccountsReceivableId();
        $retId = $this->accountingSettings->getSalesReturnId();
        $revId = $this->accountingSettings->getSalesRevenueId();

        $journalGroupId = "INV-ADJ-" . $adjustment->adjustment_id;
        $description = "$typeStr Adj Inv #" . $invoice->invoice_number;

        $debitEntries = []; $creditEntries = [];

        if ($adjustment->type === 'credit_note') {
            $debitEntries[] = [$retId, $adjustment->amount, $adjustment->reason];
            $creditEntries[] = [$arId, $adjustment->amount, "Potongan Piutang"];
        } else {
            $debitEntries[] = [$arId, $adjustment->amount, "Tambahan Piutang"];
            $creditEntries[] = [$revId, $adjustment->amount, $adjustment->reason]; 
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

    private function handleOverpayment(SalesInvoice $invoice, $originalReference) 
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
                'sales_invoice_id' => $invoice->invoice_id,
                'reference_type' => SalesInvoice::class, 
                'reference_id' => $invoice->invoice_id,
                'transaction_date' => $transDate,
                'type' => 'credit', 
                'amount' => $delta,
                'status' => 'available',
                'description' => 'System: Kelebihan bayar Inv #' . $invoice->invoice_number,
                'user_id' => Auth::id()
            ]);

            $autoAdj = InvoiceAdjustment::create([
                'sales_invoice_id' => $invoice->invoice_id,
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
                'sales_invoice_id' => $invoice->invoice_id,
                'reference_type' => SalesInvoice::class,
                'reference_id' => $invoice->invoice_id,
                'transaction_date' => $transDate,
                'type' => 'debit', 
                'amount' => -$reduceAmt,
                'status' => 'available',
                'description' => 'System: Penarikan kembali overpayment Inv #' . $invoice->invoice_number,
                'user_id' => Auth::id()
            ]);

            $autoAdj = InvoiceAdjustment::create([
                'sales_invoice_id' => $invoice->invoice_id,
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