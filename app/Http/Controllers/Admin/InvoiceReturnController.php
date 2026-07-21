<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvoiceReturn;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ClientLedger;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use Illuminate\Support\Facades\Gate;

class InvoiceReturnController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-invoice-returns', only: ['index', 'show']),
            new Middleware('can:create-invoice-returns', only: ['create', 'store']),
            new Middleware('can:delete-invoice-returns', only: ['destroy']),
            new Middleware('stock.freeze', only: ['store', 'destroy']),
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
        Gate::authorize('viewAny', InvoiceReturn::class);

        $query = InvoiceReturn::with(['client', 'invoice']);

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
                  ->orWhereHas('invoice', fn($q) => $q->where('invoice_number', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('return_date')) {
            $query->whereDate('return_date', $request->return_date);
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('return_handling_type')) {
            $query->where('return_handling_type', $request->return_handling_type);
        }

        $invoiceReturns = $query->latest('return_date')
                              ->latest('return_id')
                              ->paginate(15)
                              ->appends($request->query());

        $clients = \App\Models\Client::orderBy('client_name')->get(['client_id', 'client_name']);

        return Inertia::render('InvoiceReturns/Index', [
            'invoiceReturns' => $invoiceReturns,
            'clients' => $clients,
            'filters' => $request->only(['search', 'return_date', 'client_id', 'return_handling_type'])
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', InvoiceReturn::class);
        
        $query = Invoice::where('status', '!=', 'draft')
            ->where('status', '!=', 'cancelled')
            ->orderBy('order_date', 'desc');

        // [PERBAIKAN]: Isolasi cabang untuk combobox
        $user = Auth::user();
        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        $invoices = $query->with('client')->get();
            
        return Inertia::render('InvoiceReturns/Create', [
            'invoices' => $invoices
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', InvoiceReturn::class);

        $validated = $request->validate([
            'invoice_id' => 'required|exists:invoices,invoice_id',
            'return_date' => 'required|date',
            'return_handling_type' => 'required|in:deduct_invoice,store_as_credit',
            'notes' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:invoice_items,item_id',
            'items.*.quantity' => 'nullable|numeric|min:0', 
        ]);

        if ($this->isDateClosed($request->return_date)) {
            return back()->with('error', 'Gagal: Tanggal retur masuk periode tutup buku.')->withInput();
        }

        $arAccountId            = $this->accountingSettings->getAccountsReceivableId();
        $invoiceReturnAccountId = $this->accountingSettings->getInvoiceReturnId();
        $inventoryAccountId     = $this->accountingSettings->getInventoryId();
        $cogsAccountId          = $this->accountingSettings->getCogsId();
        $clientDepositAccountId = $this->accountingSettings->getClientDepositId();
        $vatOutAccountId        = $this->accountingSettings->getVatOutId(); // Untuk koreksi PPN Keluaran

        $missingAccounts = [];
        if (!$arAccountId) $missingAccounts[] = 'Piutang Usaha (AR)';
        if (!$invoiceReturnAccountId) $missingAccounts[] = 'Retur Penjualan';
        if (!$inventoryAccountId) $missingAccounts[] = 'Persediaan';
        if (!$clientDepositAccountId) $missingAccounts[] = 'Deposit Klien';
        if (!$cogsAccountId) $missingAccounts[] = 'HPP (COGS)';

        if (!empty($missingAccounts)) {
            $msg = 'Gagal: Akun default berikut belum diatur di Pengaturan: ' . implode(', ', $missingAccounts);
            return back()->with('error', $msg)->withInput();
        }

        $invoiceCheck = Invoice::findOrFail($validated['invoice_id']);
        if ($invoiceCheck->total_refunded > 0) {
            return back()->withInput()->with('error', 'GAGAL: Invoice ini sudah pernah dicairkan (Refund Tunai). Batalkan Refund terlebih dahulu di Detail Invoice sebelum memproses Retur.');
        }

        DB::beginTransaction();
        try {
            $invoice = Invoice::lockForUpdate()->with('items.product')->find($validated['invoice_id']);

            $totalReturnValue = 0;
            $totalHppValue = 0;
            $hasReturnedItems = false;
            $handlingType = $validated['return_handling_type'];

            $invoiceReturn = InvoiceReturn::create([
                'branch_id' => $invoice->branch_id, // <--- PERBAIKAN TEMUAN 4 (SUNTIKAN BRANCH DARI INVOICE)
                'return_number' => InvoiceReturn::generateReturnNumber($validated['return_date']),
                'client_id' => $invoice->client_id,
                'invoice_id' => $invoice->invoice_id,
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

                $invoiceReturn->items()->create([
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

                    // [NEW] Record stock movement (Masuk)
                    \App\Services\InventoryService::recordMovement(
                        $originalItem->product_id,
                        $invoice->branch_id,
                        'invoice_return',
                        $invoiceReturn->return_id,
                        $invoiceReturn->return_number,
                        'Retur Penjualan',
                        $qtyReturned,
                        0,
                        $stockRecord->average_cost,
                        Auth::id(),
                        $invoiceReturn->return_date
                    );
                }
            }

            if (!$hasReturnedItems) {
                throw new \Exception("Tidak ada item valid untuk diretur.");
            }

            $invoiceReturn->update([
                'total_amount' => $totalReturnValue,
                'total_hpp_amount' => $totalHppValue
            ]);

            $journalGroupId = "SAL-RET-" . $invoiceReturn->return_number;
            $description    = "Retur Penjualan #" . $invoiceReturn->return_number . " (Inv #" . $invoice->invoice_number . ")";

            // === Hitung proporsi PPN Keluaran yang harus dikoreksi (untuk invoice PKP) ===
            $ppnRetur = 0;
            $totalReturnNetto = $totalReturnValue; // Nilai retur sebelum PPN
            if ($vatOutAccountId && $invoice->ppn > 0 && $invoice->total_amount > 0) {
                $ppnRatio    = $invoice->ppn / $invoice->total_amount;
                $ppnRetur    = round($totalReturnValue * $ppnRatio, 2);
                // Nilai retur netto (tanpa PPN) untuk akun Retur Penjualan
                $totalReturnNetto = round($totalReturnValue - $ppnRetur, 2);
            }

            $debitEntries = [
                // Retur Penjualan dicatat sebesar NETTO (tanpa PPN) sesuai PSAK
                [$invoiceReturnAccountId, $totalReturnNetto, "Retur Penjualan Inv #" . $invoice->invoice_number],
                // HPP dikembalikan ke akun Persediaan
                [$inventoryAccountId, $totalHppValue, "Persediaan Masuk (Retur)"],
            ];

            // Jika PKP — koreksi juga PPN Keluaran yang sudah diposting saat penjualan
            if ($ppnRetur > 0.01 && $vatOutAccountId) {
                $debitEntries[] = [$vatOutAccountId, $ppnRetur, "Koreksi PPN Keluaran atas Retur #" . $invoiceReturn->return_number];
            }

            $creditEntries = [
                // Piutang dikurangi sebesar TOTAL retur (termasuk PPN) karena tagihan ke klien berkurang
                [$arAccountId, $totalReturnValue, "Potong Piutang Retur"],
                // HPP dibalik dari akun COGS
                [$cogsAccountId, $totalHppValue, "Reversal HPP Retur"],
            ];

            $this->accountingService->postJournal(
                $journalGroupId,
                $validated['return_date'],
                $description,
                $debitEntries,
                $creditEntries,
                $invoiceReturn,
                Auth::id()
            );

            if ($handlingType === 'store_as_credit') {
                $isInvoicePaid = ($invoice->status === 'paid');
                $ledgerStatus = $isInvoicePaid ? 'available' : 'pending';
                
                $descLedger = "Deposit dari Retur Penjualan #{$invoiceReturn->return_number}";
                if (!$isInvoicePaid) {
                    $descLedger .= " (Tertahan: Menunggu Pelunasan Invoice)";
                }

                $clientLedger = ClientLedger::create([
                    'client_id' => $invoice->client_id,
                    'invoice_id' => $invoice->invoice_id,
                    'reference_type' => InvoiceReturn::class,
                    'reference_id' => $invoiceReturn->return_id,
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
                    "Deposit Retur Penjualan #" . $invoiceReturn->return_number,
                    $depDebit,
                    $depCredit,
                    $clientLedger,
                    Auth::id()
                );
            } else {
                $totalReturDipotong = $invoice->returns()->where('return_handling_type', 'deduct_invoice')->sum('total_amount');
                $invoice->update(['total_returned' => $totalReturDipotong]);
                $this->handleOverpayment($invoice, $invoiceReturn);
            }

            $invoice->updatePaymentStatus();

            DB::commit();
            return redirect()->route('admin.invoice-returns.index')
                ->with('success', 'Retur penjualan berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal simpan retur penjualan: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan retur: ' . $e->getMessage())->withInput();
        }
    }

    public function show(InvoiceReturn $invoiceReturn): Response
    {
        Gate::authorize('view', $invoiceReturn);
        $invoiceReturn->load(['client', 'invoice', 'user', 'items.product.unit', 'activities.user']);
        
        if ($invoiceReturn->status === 'cancelled') {
            $invoiceReturn->load('cancellationLog.user');
        }

        return Inertia::render('InvoiceReturns/Show', [
            'invoiceReturn' => $invoiceReturn
        ]);
    }

    public function destroy(Request $request, InvoiceReturn $invoiceReturn): RedirectResponse
    {
        Gate::authorize('delete', $invoiceReturn);

        if ($invoiceReturn->status === 'cancelled') {
            return back()->with('error', 'Retur Penjualan ini sudah dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        if ($invoiceReturn->invoice && $invoiceReturn->invoice->total_refunded > 0) {
            return back()->with('error', 'GAGAL MEMBATALKAN: Invoice ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund di Detail Invoice terlebih dahulu!');
        }

        if ($invoiceReturn->return_handling_type === 'store_as_credit') {
            $ledger = ClientLedger::where('reference_type', InvoiceReturn::class)
                        ->where('reference_id', $invoiceReturn->return_id)
                        ->first();
            
            if ($ledger && $ledger->status === 'available') {
                $clientBalance = $invoiceReturn->client->balance;
                if ($clientBalance < $invoiceReturn->total_amount) {
                    return back()->with('error', 'GAGAL MEMBATALKAN: Saldo deposit dari retur ini telah digunakan oleh Klien untuk membayar transaksi lain. Saldo Klien saat ini tidak mencukupi untuk ditarik kembali.');
                }
            }
        }

        if ($invoiceReturn->return_handling_type === 'deduct_invoice' && $invoiceReturn->invoice) {
            $invoice = $invoiceReturn->invoice;
            $systemDepositNet = ClientLedger::where('reference_type', Invoice::class)
                ->where('reference_id', $invoice->invoice_id)
                ->sum('amount');

            if ($systemDepositNet > 0.01 && $invoice->client->balance < $systemDepositNet) {
                return back()->with('error', 'GAGAL MEMBATALKAN: Retur ini telah memicu Deposit (Kelebihan Bayar) otomatis yang sudah dipakai oleh Klien. Saldo Klien saat ini tidak cukup untuk ditarik kembali.');
            }
        }

        $journalGroupId = "SAL-RET-" . $invoiceReturn->return_number;

        if ($error = $this->checkTransactionLock($invoiceReturn->return_date, $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        DB::beginTransaction();
        try {
            $this->reverseAndClearJournal($journalGroupId, "Reversal Retur Jual #" . $invoiceReturn->return_number, $invoiceReturn);

            if ($invoiceReturn->return_handling_type === 'store_as_credit') {
                $ledger = ClientLedger::where('reference_type', InvoiceReturn::class)
                    ->where('reference_id', $invoiceReturn->return_id)
                    ->first();
                
                if ($ledger) {
                    $this->reverseAndClearJournal("CLI-DEP-" . $ledger->ledger_id, "Reversal Deposit Retur Jual", $ledger);
                    $ledger->delete();
                }
            }

            foreach ($invoiceReturn->items as $item) {
                // <--- PERBAIKAN TEMUAN 4: Gunakan Invoice Branch ID sebagai Acuan Pasti
                $branchIdToUse = $invoiceReturn->invoice ? $invoiceReturn->invoice->branch_id : $invoiceReturn->branch_id;
                
                $stockRecord = getStockRecord($item->product_id, true, $branchIdToUse);
                if ($stockRecord) {
                    $stockRecord->decrement('stock_quantity', $item->quantity); 

                    // [NEW] Record stock movement (Keluar)
                    \App\Services\InventoryService::recordMovement(
                        $item->product_id,
                        $branchIdToUse,
                        'invoice_return',
                        $invoiceReturn->return_id,
                        $invoiceReturn->return_number,
                        'Batal Retur Penjualan',
                        0,
                        $item->quantity,
                        $stockRecord->average_cost,
                        Auth::id(),
                        now()
                    );
                }

                $invItem = InvoiceItem::where('invoice_id', $invoiceReturn->invoice_id)
                    ->where('product_id', $item->product_id)
                    ->first();
                
                if ($invItem) {
                    $invItem->decrement('quantity_returned', $item->quantity);
                }
            }

            $invoice = $invoiceReturn->invoice;
            $isDeductInvoice = $invoiceReturn->return_handling_type === 'deduct_invoice';
            
            // Tandai Batal
            InvoiceReturn::cancelDocument($invoiceReturn, 'return_number', $request->cancel_reason);
            $invoiceReturn->update(['status' => 'cancelled']);

            if ($invoice) {
                if ($isDeductInvoice) {
                    $totalReturDipotong = $invoice->returns()
                        ->where('status', '!=', 'cancelled')
                        ->where('return_handling_type', 'deduct_invoice')
                        ->sum('total_amount');

                    $invoice->update(['total_returned' => $totalReturDipotong]);
                }
                
                $invoice->refresh();
                $this->handleOverpayment($invoice, null);
                $invoice->updatePaymentStatus();
            }

            DB::commit();
            return redirect()->route('admin.invoice-returns.index')
                ->with('success', 'Retur penjualan berhasil dibatalkan (Void). Stok dikembalikan (dikurangi kembali).');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal batal retur penjualan: ' . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    public function forceDestroy(InvoiceReturn $invoiceReturn): RedirectResponse
    {
        Gate::authorize('delete', $invoiceReturn);

        if ($invoiceReturn->status !== 'cancelled') {
            return back()->with('error', 'Hanya Retur Penjualan yang sudah Dibatalkan yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            InvoiceReturn::forceDestroyDocument($invoiceReturn, 'return_number');
            $invoiceReturn->items()->delete();
            $invoiceReturn->delete();

            DB::commit();
            return redirect()->route('admin.invoice-returns.index')
                ->with('success', 'Retur Penjualan dihapus sepenuhnya dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus permanen: ' . $e->getMessage());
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

            $autoAdj = \App\Models\InvoiceAdjustment::create([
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

            $autoAdj = \App\Models\InvoiceAdjustment::create([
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
}
