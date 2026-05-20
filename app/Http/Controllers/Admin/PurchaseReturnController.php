<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseReturn;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PurchaseOrderAdjustment;
use App\Models\Product;
use App\Models\SupplierLedger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;

class PurchaseReturnController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-purchase-returns', only: ['index', 'show']),
            new Middleware('can:create-purchase-returns', only: ['create', 'store']),
            new Middleware('can:delete-purchase-returns', only: ['destroy']),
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
        Gate::authorize('viewAny', PurchaseReturn::class);

        $query = PurchaseReturn::with(['supplier', 'purchaseOrder', 'items.product.unit', 'user']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', fn($q) => $q->where('supplier_name', 'like', "%{$search}%"))
                  ->orWhereHas('purchaseOrder', fn($q) => $q->where('po_number', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('return_date')) {
            $query->whereDate('return_date', $request->return_date);
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('return_handling_type')) {
            $query->where('return_handling_type', $request->return_handling_type);
        }

        $purchaseReturns = $query->latest('return_date')
                                 ->latest('return_id')
                                 ->paginate(15)
                                 ->appends($request->query());

        $suppliers = \App\Models\Supplier::orderBy('supplier_name')->get(['supplier_id', 'supplier_name']);

        return view('admin.purchase_returns.index', compact('purchaseReturns', 'suppliers'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', PurchaseReturn::class);
        
        $purchaseOrders = PurchaseOrder::where('status', 'completed')
            ->with('supplier')
            ->orderBy('order_date', 'desc')
            ->get();

        $preselectedPoId = $request->query('purchase_order_id');
            
        return view('admin.purchase_returns.create', compact('purchaseOrders', 'preselectedPoId'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', PurchaseReturn::class);

        $validated = $request->validate([
            'purchase_order_id' => 'required|exists:purchase_orders,po_id',
            'return_date' => 'required|date',
            'return_handling_type' => 'required|in:deduct_invoice,store_as_deposit',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:purchase_order_items,item_id',
            // [FIX BUG]: Ubah min:0.01 menjadi min:0 agar tidak silent error
            'items.*.quantity' => 'nullable|numeric|min:0', 
        ]);

        if ($this->isDateClosed($request->return_date)) {
            return back()->with('error', 'Gagal: Tanggal retur masuk periode tutup buku.')->withInput();
        }

        $apAccountId = $this->accountingSettings->getAccountsPayableId();
        $purchaseReturnAccountId = $this->accountingSettings->getPurchaseReturnId();
        $inventoryAccountId = $this->accountingSettings->getInventoryId();
        $supplierDepositAccountId = $this->accountingSettings->getSupplierDepositId();

        $missingAccounts = [];
        if (!$apAccountId) $missingAccounts[] = 'Hutang Dagang (AP)';
        if (!$purchaseReturnAccountId) $missingAccounts[] = 'Retur Pembelian';
        if (!$inventoryAccountId) $missingAccounts[] = 'Persediaan';
        if (!$supplierDepositAccountId) $missingAccounts[] = 'Deposit Supplier';

        if (!empty($missingAccounts)) {
            $msg = 'Gagal: Akun default berikut belum diatur di Pengaturan: ' . implode(', ', $missingAccounts);
            return back()->with('error', $msg)->withInput();
        }

        // 🔒 PROTEKSI DOKUMEN DILUAR TRANSACTION
        $poCheck = PurchaseOrder::findOrFail($validated['purchase_order_id']);
        if ($poCheck->total_refunded > 0) {
            return back()->withInput()->with('error', 'GAGAL: PO ini sudah pernah dicairkan (Refund Tunai). Batalkan Refund terlebih dahulu di Detail PO sebelum memproses Retur.');
        }

        DB::beginTransaction();

        try {
            // 🔒 LOCKING DATABASE UNTUK MENCEGAH RACE CONDITION
            $purchaseOrder = PurchaseOrder::lockForUpdate()->with(['tax', 'supplier'])->find($validated['purchase_order_id']);

            $totalReturnValue = 0;
            $hasReturnedItems = false;
            $handlingType = $validated['return_handling_type'];

            $purchaseReturn = PurchaseReturn::create([
                'return_number' => PurchaseReturn::generateReturnNumber(),
                'supplier_id' => $purchaseOrder->supplier_id,
                'purchase_order_id' => $purchaseOrder->po_id,
                'user_id' => Auth::id(),
                'return_date' => $validated['return_date'],
                'return_handling_type' => $handlingType,
                'notes' => $validated['notes'],
                'total_amount' => 0, 
            ]);

            foreach ($validated['items'] as $itemData) {
                if (empty($itemData['quantity']) || $itemData['quantity'] <= 0) continue;

                $originalItem = PurchaseOrderItem::with('discounts')->find($itemData['item_id']);
                $maxQty = $originalItem->quantity - $originalItem->quantity_returned;
                
                if ($itemData['quantity'] > ($maxQty + 0.01)) {
                    throw new \Exception("Jumlah retur melebihi batas untuk {$originalItem->product->product_name}");
                }

                $hasReturnedItems = true;

                $netPricePerUnit = $originalItem->price_per_unit;
                foreach ($originalItem->discounts as $discount) {
                    $netPricePerUnit *= (1 - ($discount->percentage / 100));
                }

                if ($purchaseOrder->tax) {
                    $dppFactor = $purchaseOrder->custom_dpp_factor ?? (1 / 1.11);
                    $taxRate = $purchaseOrder->tax->rate ?? 11;
                    $dpp = round($netPricePerUnit * $dppFactor);
                    $ppn = round($dpp * ($taxRate / 100));
                    $totalValuePerUnit = $netPricePerUnit + $ppn;
                } else {
                    $totalValuePerUnit = $netPricePerUnit;
                }

                $subtotal = $itemData['quantity'] * $totalValuePerUnit;
                $totalReturnValue += $subtotal;

                $purchaseReturn->items()->create([
                    'product_id' => $originalItem->product_id,
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $totalValuePerUnit,
                    'subtotal' => $subtotal,
                ]);

                $originalItem->increment('quantity_returned', $itemData['quantity']);

                $stockRecord = getStockRecord($originalItem->product_id, true, $purchaseReturn->branch_id);
                if ($stockRecord) {
                    $stockRecord->decrement('stock_quantity', $itemData['quantity']);
                }
            }

            if (!$hasReturnedItems) {
                throw new \Exception("Tidak ada item yang dipilih untuk diretur.");
            }

            $purchaseReturn->update(['total_amount' => $totalReturnValue]);

            $journalGroupId = "PUR-RET-" . $purchaseReturn->return_id;
            $description = "Retur Pembelian #" . $purchaseReturn->return_number . " untuk PO #" . $purchaseOrder->po_number;
            
            $debitEntries = [[$apAccountId, $totalReturnValue, "Potongan hutang dari retur PO #" . $purchaseOrder->po_number]];
            $creditEntries = [[$inventoryAccountId, $totalReturnValue, "Pengembalian persediaan dari retur #" . $purchaseReturn->return_number]];

            $this->accountingService->postJournal(
                $journalGroupId, $validated['return_date'], $description,
                $debitEntries, $creditEntries, $purchaseReturn, Auth::id()
            );

            if ($handlingType === 'store_as_deposit') {
                $ledgerStatus = ($purchaseOrder->payment_status === 'paid') ? 'available' : 'pending';
                $descLedger = "Deposit dari Retur Pembelian #{$purchaseReturn->return_number}";
                if ($ledgerStatus === 'pending') $descLedger .= ' (Ditahan)';

                $supplierLedger = SupplierLedger::create([
                    'supplier_id' => $purchaseOrder->supplier_id,
                    'purchase_order_id' => $purchaseOrder->po_id,
                    'reference_type' => PurchaseReturn::class,
                    'reference_id' => $purchaseReturn->return_id,
                    'transaction_date' => $validated['return_date'],
                    'type' => 'credit',
                    'amount' => $totalReturnValue,
                    'status' => $ledgerStatus,
                    'description' => $descLedger,
                    'user_id' => Auth::id(),
                ]);

                if ($ledgerStatus === 'available') {
                    $this->accountingService->postJournal(
                        "SUP-DEP-" . $supplierLedger->ledger_id, $validated['return_date'],
                        "Deposit dari retur pembelian #" . $purchaseReturn->return_number,
                        [[$supplierDepositAccountId, $totalReturnValue, "Deposit dari retur PO #" . $purchaseOrder->po_number]],
                        [[$apAccountId, $totalReturnValue, "Pindah ke deposit supplier"]],
                        $supplierLedger, Auth::id()
                    );
                }
            } else {
                $totalReturDipotong = $purchaseOrder->returns()->where('return_handling_type', 'deduct_invoice')->sum('total_amount');
                $purchaseOrder->update(['total_returned' => $totalReturDipotong]);
                $purchaseOrder->updatePaymentStatus();
                
                $this->handleOverpayment($purchaseOrder, $purchaseReturn, 'dibuat');
            }

            DB::commit();
            return redirect()->route('admin.purchase-returns.index')
                ->with('success', 'Retur pembelian berhasil disimpan. Nomor: ' . $purchaseReturn->return_number);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menyimpan retur pembelian: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan retur: ' . $e->getMessage())->withInput();
        }
    }

    public function show(PurchaseReturn $purchaseReturn): View
    {
        Gate::authorize('view', $purchaseReturn);
        $purchaseReturn->load(['supplier', 'purchaseOrder', 'user', 'items.product.unit', 'activities.user']);
        return view('admin.purchase_returns.show', compact('purchaseReturn'));
    }

    public function destroy(PurchaseReturn $purchaseReturn): RedirectResponse
    {
        Gate::authorize('delete', $purchaseReturn);

        if ($purchaseReturn->purchaseOrder && $purchaseReturn->purchaseOrder->total_refunded > 0) {
            return back()->with('error', 'GAGAL MENGHAPUS: PO ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund di Detail PO terlebih dahulu!');
        }

        // 🔒 SABUK PENGAMAN 1: JIKA RETUR STORE AS DEPOSIT
        if ($purchaseReturn->return_handling_type === 'store_as_deposit') {
            $ledger = SupplierLedger::where('reference_type', PurchaseReturn::class)
                        ->where('reference_id', $purchaseReturn->return_id)
                        ->first();
            
            if ($ledger && $ledger->status === 'available') {
                $supplierBalance = $purchaseReturn->supplier->balance;
                if ($supplierBalance < $purchaseReturn->total_amount) {
                    return back()->with('error', 'GAGAL MENGHAPUS: Saldo deposit dari retur ini telah digunakan untuk transaksi lain. Saldo Supplier saat ini (Rp '.number_format($supplierBalance,0,',','.').') tidak mencukupi untuk ditarik kembali.');
                }
            }
        }

        // 🔒 SABUK PENGAMAN 2 (BARU): JIKA RETUR DEDUCT INVOICE DAN MEMICU DEPOSIT OTOMATIS
        if ($purchaseReturn->return_handling_type === 'deduct_invoice' && $purchaseReturn->purchaseOrder) {
            $po = $purchaseReturn->purchaseOrder;
            // Cek apakah PO ini memiliki sisa deposit otomatis yang tercipta dari overpayment
            $systemDepositNet = SupplierLedger::where('reference_type', PurchaseOrder::class)
                ->where('reference_id', $po->po_id)
                ->sum(DB::raw("CASE WHEN type = 'credit' THEN amount ELSE -amount END"));

            if ($systemDepositNet > 0.01 && $po->supplier->balance < $systemDepositNet) {
                return back()->with('error', 'GAGAL MENGHAPUS: Retur ini telah memicu Deposit (Kelebihan Bayar) otomatis yang sudah terpakai. Saldo Supplier saat ini tidak cukup untuk ditarik kembali.');
            }
        }

        $journalGroupId = "PUR-RET-" . $purchaseReturn->return_id;

        if ($error = $this->checkTransactionLock($purchaseReturn->return_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }

        DB::beginTransaction();
        try {
            $purchaseOrder = $purchaseReturn->purchaseOrder;
            $isDeductInvoice = $purchaseReturn->return_handling_type === 'deduct_invoice';

            $this->reverseAndClearJournal($journalGroupId, "Reversal Retur #" . $purchaseReturn->return_number, $purchaseReturn);

            if ($purchaseReturn->return_handling_type === 'store_as_deposit') {
                $supplierLedger = SupplierLedger::where('reference_type', PurchaseReturn::class)
                    ->where('reference_id', $purchaseReturn->return_id)
                    ->first();
                if ($supplierLedger) {
                    $this->reverseAndClearJournal("SUP-DEP-" . $supplierLedger->ledger_id, "Reversal Deposit dari Retur #" . $purchaseReturn->return_number, $supplierLedger);
                    $supplierLedger->delete();
                }
            }

            foreach ($purchaseReturn->items as $item) {
                $stockRecord = getStockRecord($item->product_id, true, $purchaseReturn->branch_id);
                if ($stockRecord) {
                    $stockRecord->increment('stock_quantity', $item->quantity); // Barang balik dari supplier
                }

                $poItem = PurchaseOrderItem::where('po_id', $purchaseReturn->purchase_order_id)
                    ->where('product_id', $item->product_id)
                    ->first();
                if ($poItem) {
                    $poItem->decrement('quantity_returned', $item->quantity);
                }
            }

            $purchaseReturn->delete();

            if ($purchaseOrder && $isDeductInvoice) {
                $totalReturDipotong = $purchaseOrder->returns()
                    ->where('return_handling_type', 'deduct_invoice')
                    ->sum('total_amount');

                $purchaseOrder->update(['total_returned' => $totalReturDipotong]);
                $this->handleOverpayment($purchaseOrder, null, 'dihapus');
                
                $purchaseOrder->refresh();
                $purchaseOrder->updatePaymentStatus();
            }

            DB::commit();
            return redirect()->route('admin.purchase-returns.index')->with('success', 'Retur pembelian berhasil dibatalkan dan jurnal direversal.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal membatalkan retur pembelian: ' . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan retur: ' . $e->getMessage());
        }
    }

    // ====================================================================
    // MESIN DELTA OVERPAYMENT (PERMANENT FIX FOR SCENARIO 4)
    // ====================================================================
    private function handleOverpayment(PurchaseOrder $purchaseOrder, $originalReference, string $context = 'dibuat')
    {
        $purchaseOrder->refresh();
        
        $realRemainingBalance = $purchaseOrder->remaining_balance; 
        
        $existingAutoAdjsNet = $purchaseOrder->adjustments()
            ->where('is_calculation_adjustment', true)
            ->where('reason', 'LIKE', 'System: Pindah overpayment%')
            ->get()
            ->reduce(function ($carry, $adj) {
                return $carry + ($adj->type === 'debit_note' ? $adj->amount : -$adj->amount);
            }, 0);

        $targetOverpayment = $realRemainingBalance < -0.01 ? abs($realRemainingBalance) : 0;
        $delta = round($targetOverpayment - $existingAutoAdjsNet, 2);

        if (abs($delta) <= 0.01) return;

        $supplier = $purchaseOrder->supplier; 
        if (!$supplier) return;

        $apAccountId = $this->accountingSettings->getAccountsPayableId();
        $supplierDepositAccountId = $this->accountingSettings->getSupplierDepositId();

        $transDate = now();
        if ($originalReference && isset($originalReference->adjustment_date)) {
            $transDate = $originalReference->adjustment_date;
        } elseif ($originalReference && isset($originalReference->return_date)) {
            $transDate = $originalReference->return_date;
        }
        
        if ($delta > 0) {
            $ledgerEntry = \App\Models\SupplierLedger::create([
                'supplier_id' => $supplier->supplier_id,
                'purchase_order_id' => $purchaseOrder->po_id,
                'reference_type' => PurchaseOrder::class, 
                'reference_id' => $purchaseOrder->po_id,
                'transaction_date' => $transDate,
                'type' => 'credit', // Saldo nambah
                'amount' => $delta,
                'status' => 'available',
                'description' => 'System: Kelebihan bayar PO #' . $purchaseOrder->po_number,
                'user_id' => Auth::id(),
            ]);

            $autoDebitNote = PurchaseOrderAdjustment::create([
                'purchase_order_id' => $purchaseOrder->po_id,
                'user_id' => Auth::id(),
                'adjustment_date' => $transDate,
                'type' => 'debit_note', 
                'amount' => $delta,
                'is_calculation_adjustment' => true,
                'reason' => 'System: Pindah overpayment ke Deposit (Ledger #' . $ledgerEntry->ledger_id . ')',
            ]);
            
            $this->accountingService->postJournal(
                "PO-ADJ-DEP-" . $autoDebitNote->adjustment_id, $transDate,
                "System: Overpayment to Deposit PO #" . $purchaseOrder->po_number,
                [[$supplierDepositAccountId, $delta, "Deposit Supplier"]],
                [[$apAccountId, $delta, "Pindah Hutang ke Deposit"]],
                $autoDebitNote, Auth::id() 
            );
        } else {
            $reduceAmt = abs($delta);
            $ledgerEntry = \App\Models\SupplierLedger::create([
                'supplier_id' => $supplier->supplier_id,
                'purchase_order_id' => $purchaseOrder->po_id,
                'reference_type' => PurchaseOrder::class, 
                'reference_id' => $purchaseOrder->po_id,
                'transaction_date' => $transDate,
                'type' => 'debit', // Saldo ditarik
                'amount' => -$reduceAmt,
                'status' => 'available',
                'description' => 'System: Penarikan kembali overpayment PO #' . $purchaseOrder->po_number,
                'user_id' => Auth::id(),
            ]);

            $autoCreditNote = PurchaseOrderAdjustment::create([
                'purchase_order_id' => $purchaseOrder->po_id,
                'user_id' => Auth::id(),
                'adjustment_date' => $transDate,
                'type' => 'credit_note', 
                'amount' => $reduceAmt,
                'is_calculation_adjustment' => true,
                'reason' => 'System: Pindah overpayment ke Deposit (Ledger #' . $ledgerEntry->ledger_id . ')',
            ]);
            
            $this->accountingService->postJournal(
                "PO-ADJ-DEP-" . $autoCreditNote->adjustment_id, $transDate,
                "System: Reversal Overpayment PO #" . $purchaseOrder->po_number,
                [[$apAccountId, $reduceAmt, "Kembali ke Hutang"]],
                [[$supplierDepositAccountId, $reduceAmt, "Tarik Deposit Supplier"]],
                $autoCreditNote, Auth::id() 
            );
        }

        $purchaseOrder->updatePaymentStatus();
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
                str_replace(['PUR-RET-', 'SUP-DEP-', 'PO-ADJ-'], ['PUR-RET-REV-', 'SUP-DEP-REV-', 'PO-ADJ-REV-'], $journalGroupId),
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