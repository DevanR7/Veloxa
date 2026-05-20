<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SalesReturn;
use App\Models\SalesInvoice;
use App\Models\Product;
use App\Models\ClientLedger;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use Illuminate\Support\Facades\Gate;

class SalesReturnController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-sales-returns', only: ['index', 'show']),
            new Middleware('can:create-sales-returns', only: ['create', 'store']),
            new Middleware('can:delete-sales-returns', only: ['destroy']),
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
        Gate::authorize('viewAny', SalesReturn::class);

        $query = SalesReturn::with(['client', 'salesInvoice']);

        // [PERBAIKAN]: Isolasi cabang
        $user = Auth::user();
        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('return_number', 'like', "%{$search}%")
                  ->orWhereHas('client', fn($q) => $q->where('client_name', 'like', "%{$search}%"))
                  ->orWhereHas('salesInvoice', fn($q) => $q->where('invoice_number', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('return_date')) {
            $query->whereDate('return_date', $request->return_date);
        }

        $salesReturns = $query->latest('return_date')
                              ->latest('return_id')
                              ->paginate(15)
                              ->appends($request->query());

        return view('admin.sales_returns.index', compact('salesReturns'));
    }

    public function create(): View
    {
        Gate::authorize('create', SalesReturn::class);
        
        $query = SalesInvoice::where('status', '!=', 'draft')
            ->where('status', '!=', 'cancelled')
            ->orderBy('order_date', 'desc');

        // [PERBAIKAN]: Isolasi cabang untuk combobox
        $user = Auth::user();
        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        $invoices = $query->get();
            
        return view('admin.sales_returns.create', compact('invoices'));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', SalesReturn::class);

        $validated = $request->validate([
            'sales_invoice_id' => 'required|exists:sales_invoices,invoice_id',
            'return_date' => 'required|date',
            'return_handling_type' => 'required|in:deduct_invoice,store_as_credit',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:invoice_items,item_id',
            'items.*.quantity' => 'nullable|numeric|min:0', 
        ]);

        if ($this->isDateClosed($request->return_date)) {
            return back()->with('error', 'Gagal: Tanggal retur masuk periode tutup buku.')->withInput();
        }

        $arAccountId = $this->accountingSettings->getAccountsReceivableId();
        $salesReturnAccountId = $this->accountingSettings->getSalesReturnId();
        $inventoryAccountId = $this->accountingSettings->getInventoryId();
        $cogsAccountId = $this->accountingSettings->getCogsId();
        $clientDepositAccountId = $this->accountingSettings->getClientDepositId();

        $missingAccounts = [];
        if (!$arAccountId) $missingAccounts[] = 'Hutang Dagang (AP)';
        if (!$salesReturnAccountId) $missingAccounts[] = 'Retur Pembelian';
        if (!$inventoryAccountId) $missingAccounts[] = 'Persediaan';
        if (!$clientDepositAccountId) $missingAccounts[] = 'Deposit Supplier';

        if (!empty($missingAccounts)) {
            $msg = 'Gagal: Akun default berikut belum diatur di Pengaturan: ' . implode(', ', $missingAccounts);
            return back()->with('error', $msg)->withInput();
        }

        $invoiceCheck = SalesInvoice::findOrFail($validated['sales_invoice_id']);
        if ($invoiceCheck->total_refunded > 0) {
            return back()->withInput()->with('error', 'GAGAL: Invoice ini sudah pernah dicairkan (Refund Tunai). Batalkan Refund terlebih dahulu di Detail Invoice sebelum memproses Retur.');
        }

        DB::beginTransaction();
        try {
            $invoice = SalesInvoice::lockForUpdate()->with('items.product')->find($validated['sales_invoice_id']);

            $totalReturnValue = 0;
            $totalHppValue = 0;
            $hasReturnedItems = false;
            $handlingType = $validated['return_handling_type'];

            $salesReturn = SalesReturn::create([
                'branch_id' => $invoice->branch_id, // <--- PERBAIKAN TEMUAN 4 (SUNTIKAN BRANCH DARI INVOICE)
                'return_number' => SalesReturn::generateReturnNumber(),
                'client_id' => $invoice->client_id,
                'sales_invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'return_date' => $validated['return_date'],
                'return_handling_type' => $handlingType,
                'notes' => $validated['notes'],
                'total_amount' => 0, 
                'total_hpp_amount' => 0,
            ]);

            foreach ($validated['items'] as $itemData) {
                if (empty($itemData['quantity']) || $itemData['quantity'] <= 0) continue;

                $originalItem = $invoice->items()->where('item_id', $itemData['item_id'])->first();
                if (!$originalItem) continue;

                $maxQty = $originalItem->quantity - $originalItem->quantity_returned;
                if ($itemData['quantity'] > ($maxQty + 0.01)) {
                    throw new \Exception("Jumlah retur melebihi batas untuk produk " . ($originalItem->product->product_name ?? 'Item'));
                }

                $hasReturnedItems = true;
                
                $basePrice = $originalItem->price_per_unit; 
                $globalDisc = $invoice->discount_percentage;
                
                $netPricePerUnit = $basePrice;
                if ($globalDisc > 0) {
                    $netPricePerUnit = $basePrice * (1 - ($globalDisc / 100));
                }
                $netPricePerUnit = round($netPricePerUnit, 2);

                $subtotal = round($itemData['quantity'] * $netPricePerUnit, 2);
                $totalReturnValue += $subtotal;

                $hppPerUnit = $originalItem->hpp; 
                $subtotalHpp = round($itemData['quantity'] * $hppPerUnit, 2);
                $totalHppValue += $subtotalHpp;

                $salesReturn->items()->create([
                    'product_id' => $originalItem->product_id,
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $netPricePerUnit, 
                    'subtotal' => $subtotal,
                ]);

                $originalItem->increment('quantity_returned', $itemData['quantity']);

                // <--- PERBAIKAN TEMUAN 4 (Pastikan pakai $invoice->branch_id)
                $stockRecord = getStockRecord($originalItem->product_id, true, $invoice->branch_id);
                if ($stockRecord) {
                    $currentStock = $stockRecord->stock_quantity;
                    $currentCost  = $stockRecord->average_cost;
                    $qtyReturned = $itemData['quantity'];
                    $costReturned = $hppPerUnit;

                    if ($currentStock < 0) {
                        $newAvgCost = $costReturned;
                        $totalQty = $currentStock + $qtyReturned;
                    } else {
                        $totalValue = ($currentStock * $currentCost) + ($qtyReturned * $costReturned);
                        $totalQty   = $currentStock + $qtyReturned;
                        $newAvgCost = ($totalQty > 0) ? $totalValue / $totalQty : 0;
                    }

                    $stockRecord->stock_quantity = $totalQty;
                    $stockRecord->average_cost   = round($newAvgCost, 4);
                    $stockRecord->save();
                }
            }

            if (!$hasReturnedItems) {
                throw new \Exception("Tidak ada item valid untuk diretur.");
            }

            $salesReturn->update([
                'total_amount' => $totalReturnValue,
                'total_hpp_amount' => $totalHppValue
            ]);

            $journalGroupId = "SAL-RET-" . $salesReturn->return_number;
            $description = "Retur Penjualan #" . $salesReturn->return_number . " (Inv #" . $invoice->invoice_number . ")";

            $debitEntries = [
                [$salesReturnAccountId, $totalReturnValue, "Retur Penjualan Inv #" . $invoice->invoice_number],
                [$inventoryAccountId, $totalHppValue, "Persediaan Masuk (Retur)"]
            ];
            
            $creditEntries = [
                [$arAccountId, $totalReturnValue, "Potong Piutang Retur"],
                [$cogsAccountId, $totalHppValue, "Reversal HPP Retur"]
            ];

            $this->accountingService->postJournal(
                $journalGroupId,
                $validated['return_date'],
                $description,
                $debitEntries,
                $creditEntries,
                $salesReturn,
                Auth::id()
            );

            if ($handlingType === 'store_as_credit') {
                $isInvoicePaid = ($invoice->status === 'paid');
                $ledgerStatus = $isInvoicePaid ? 'available' : 'pending';
                
                $descLedger = "Deposit dari Retur Penjualan #{$salesReturn->return_number}";
                if (!$isInvoicePaid) {
                    $descLedger .= " (Tertahan: Menunggu Pelunasan Invoice)";
                }

                $clientLedger = ClientLedger::create([
                    'client_id' => $invoice->client_id,
                    'sales_invoice_id' => $invoice->invoice_id,
                    'reference_type' => SalesReturn::class,
                    'reference_id' => $salesReturn->return_id,
                    'transaction_date' => $validated['return_date'],
                    'type' => 'credit', 
                    'amount' => $totalReturnValue, 
                    'status' => $ledgerStatus, 
                    'description' => $descLedger,
                    'user_id' => Auth::id(),
                ]);

                $depGroupId = "CLI-DEP-" . $clientLedger->ledger_id;
                $depDebit = [[$arAccountId, $totalReturnValue, "Pindah Retur ke Deposit"]];
                $depCredit = [[$clientDepositAccountId, $totalReturnValue, "Deposit Klien (Retur)"]];

                $this->accountingService->postJournal(
                    $depGroupId,
                    $validated['return_date'],
                    "Deposit Retur Penjualan #" . $salesReturn->return_number,
                    $depDebit,
                    $depCredit,
                    $clientLedger,
                    Auth::id()
                );
            } else {
                $totalReturDipotong = $invoice->returns()->where('return_handling_type', 'deduct_invoice')->sum('total_amount');
                $invoice->update(['total_returned' => $totalReturDipotong]);
                $this->handleOverpayment($invoice, $salesReturn);
            }

            $invoice->updatePaymentStatus();

            DB::commit();
            return redirect()->route('admin.sales-returns.index')
                ->with('success', 'Retur penjualan berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal simpan retur penjualan: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan retur: ' . $e->getMessage())->withInput();
        }
    }

    public function show(SalesReturn $salesReturn): View
    {
        Gate::authorize('view', $salesReturn);
        $salesReturn->load(['client', 'salesInvoice', 'user', 'items.product.unit', 'activities.user']);
        return view('admin.sales_returns.show', compact('salesReturn'));
    }

    public function destroy(SalesReturn $salesReturn): RedirectResponse
    {
        Gate::authorize('delete', $salesReturn);

        if ($salesReturn->salesInvoice && $salesReturn->salesInvoice->total_refunded > 0) {
            return back()->with('error', 'GAGAL MENGHAPUS: Invoice ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund di Detail Invoice terlebih dahulu!');
        }

        if ($salesReturn->return_handling_type === 'store_as_credit') {
            $ledger = ClientLedger::where('reference_type', SalesReturn::class)
                        ->where('reference_id', $salesReturn->return_id)
                        ->first();
            
            if ($ledger && $ledger->status === 'available') {
                $clientBalance = $salesReturn->client->balance;
                if ($clientBalance < $salesReturn->total_amount) {
                    return back()->with('error', 'GAGAL MENGHAPUS: Saldo deposit dari retur ini telah digunakan oleh Klien untuk membayar transaksi lain. Saldo Klien saat ini tidak mencukupi untuk ditarik kembali.');
                }
            }
        }

        if ($salesReturn->return_handling_type === 'deduct_invoice' && $salesReturn->salesInvoice) {
            $invoice = $salesReturn->salesInvoice;
            $systemDepositNet = ClientLedger::where('reference_type', SalesInvoice::class)
                ->where('reference_id', $invoice->invoice_id)
                ->sum(DB::raw("CASE WHEN type = 'credit' THEN amount ELSE -amount END"));

            if ($systemDepositNet > 0.01 && $invoice->client->balance < $systemDepositNet) {
                return back()->with('error', 'GAGAL MENGHAPUS: Retur ini telah memicu Deposit (Kelebihan Bayar) otomatis yang sudah dipakai oleh Klien. Saldo Klien saat ini tidak cukup untuk ditarik kembali.');
            }
        }

        $journalGroupId = "SAL-RET-" . $salesReturn->return_number;

        if ($error = $this->checkTransactionLock($salesReturn->return_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }

        DB::beginTransaction();
        try {
            $this->reverseAndClearJournal($journalGroupId, "Reversal Retur Jual #" . $salesReturn->return_number, $salesReturn);

            if ($salesReturn->return_handling_type === 'store_as_credit') {
                $ledger = ClientLedger::where('reference_type', SalesReturn::class)
                    ->where('reference_id', $salesReturn->return_id)
                    ->first();
                
                if ($ledger) {
                    $this->reverseAndClearJournal("CLI-DEP-" . $ledger->ledger_id, "Reversal Deposit Retur Jual", $ledger);
                    $ledger->delete();
                }
            }

            foreach ($salesReturn->items as $item) {
                // <--- PERBAIKAN TEMUAN 4: Gunakan Invoice Branch ID sebagai Acuan Pasti
                $branchIdToUse = $salesReturn->salesInvoice ? $salesReturn->salesInvoice->branch_id : $salesReturn->branch_id;
                
                $stockRecord = getStockRecord($item->product_id, true, $branchIdToUse);
                if ($stockRecord) {
                    $stockRecord->decrement('stock_quantity', $item->quantity); 
                }

                $invItem = InvoiceItem::where('invoice_id', $salesReturn->sales_invoice_id)
                    ->where('product_id', $item->product_id)
                    ->first();
                
                if ($invItem) {
                    $invItem->decrement('quantity_returned', $item->quantity);
                }
            }

            $invoice = $salesReturn->salesInvoice;
            $isDeductInvoice = $salesReturn->return_handling_type === 'deduct_invoice';
            
            $salesReturn->delete();

            if ($invoice) {
                if ($isDeductInvoice) {
                    $totalReturDipotong = $invoice->returns()
                        ->where('return_handling_type', 'deduct_invoice')
                        ->sum('total_amount');

                    $invoice->update(['total_returned' => $totalReturDipotong]);
                }
                
                $invoice->refresh();
                $this->handleOverpayment($invoice, null);
                $invoice->updatePaymentStatus();
            }

            DB::commit();
            return redirect()->route('admin.sales-returns.index')
                ->with('success', 'Retur penjualan berhasil dibatalkan. Stok dikembalikan (dikurangi kembali).');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal hapus retur penjualan: ' . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    private function reverseAndClearJournal(string $journalGroupId, string $reversalDescription, $referenceModel)
    {
        $originalEntries = DB::table('general_ledgers')
                             ->where('journal_group_id', $journalGroupId)
                             ->get();
        
        if ($originalEntries->isEmpty()) return;

        $debitEntries = [];
        $creditEntries = [];

        foreach ($originalEntries as $entry) {
            if ($entry->debit > 0) {
                $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal: " . $entry->description];
            }
            if ($entry->credit > 0) {
                $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal: " . $entry->description];
            }
        }

        if (!empty($debitEntries) || !empty($creditEntries)) {
            $this->accountingService->postJournal(
                str_replace(['SAL-RET-', 'CLI-DEP-'], ['SAL-RET-REV-', 'CLI-DEP-REV-'], $journalGroupId), 
                now(), 
                $reversalDescription, 
                $debitEntries, 
                $creditEntries, 
                $referenceModel,
                Auth::id()
            );
        }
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

            $autoAdj = \App\Models\InvoiceAdjustment::create([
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

            $autoAdj = \App\Models\InvoiceAdjustment::create([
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
}