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

        $user = Auth::user();
        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        $tab = $request->query('tab', 'all');

        if ($tab === 'draft') {
            $query->where('status', 'draft');
        } elseif ($tab === 'pending_approval') {
            $query->where('status', 'pending_approval');
        } elseif ($tab === 'approved') {
            $query->where('status', 'approved');
        } elseif ($tab === 'posted') {
            $query->where('status', 'posted');
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        } elseif ($tab === 'trashed') {
            $query->onlyTrashed();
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
                              ->paginate(request('per_page', 15))
                              ->appends($request->query());

        $clients = \App\Models\Client::orderBy('client_name')->get(['client_id', 'client_name']);

        return Inertia::render('InvoiceReturns/Index', [
            'invoiceReturns' => $invoiceReturns,
            'clients' => $clients,
            'filters' => $request->only(['search', 'return_date', 'client_id', 'return_handling_type']),
            'tab' => $tab,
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
                'branch_id' => $invoice->branch_id,
                'return_number' => InvoiceReturn::generateDraftNumber(),
                'status' => 'draft',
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
                
                $itemSubtotalForReturnedQty = ($originalItem->subtotal / $originalItem->quantity) * $itemData['quantity'];
                $proportionalRatio = $invoice->subtotal > 0 ? ($itemSubtotalForReturnedQty / $invoice->subtotal) : 0;
                
                $proportionalTaxable = round($invoice->taxable_amount * $proportionalRatio, 2);
                $proportionalPpn = round($invoice->ppn * $proportionalRatio, 2);
                
                $subtotalReturn = $proportionalTaxable + $proportionalPpn;
                $totalReturnValue += $subtotalReturn;

                $netPricePerUnit = round($subtotalReturn / $itemData['quantity'], 2);

                $invoiceReturn->items()->create([
                    'product_id' => $originalItem->product_id,
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $netPricePerUnit, 
                    'subtotal' => $subtotalReturn,
                ]);

                $hppPerUnit = $originalItem->hpp; 
                $subtotalHpp = round($itemData['quantity'] * $hppPerUnit, 2);
                $totalHppValue += $subtotalHpp;
            }

            if (!$hasReturnedItems) {
                throw new \Exception("Tidak ada item valid untuk diretur.");
            }

            $invoiceReturn->update([
                'total_amount' => $totalReturnValue,
                'total_hpp_amount' => $totalHppValue
            ]);

            DB::commit();
            return redirect()->route('admin.invoice-returns.show', $invoiceReturn)
                ->with('success', 'Retur penjualan berhasil disimpan sebagai Draft.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal simpan draft retur penjualan: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan draft retur: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(InvoiceReturn $invoiceReturn): Response
    {
        Gate::authorize('update', $invoiceReturn);

        if ($invoiceReturn->status !== 'draft') {
            abort(403, 'Hanya Draft yang dapat diubah.');
        }

        $invoiceReturn->load('items.product.unit', 'invoice.items.product');

        $query = Invoice::where('status', '!=', 'draft')
            ->where('status', '!=', 'cancelled')
            ->orderBy('order_date', 'desc');

        $user = Auth::user();
        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }
        $invoices = $query->with('client')->get();

        return Inertia::render('InvoiceReturns/Edit', [
            'invoiceReturn' => $invoiceReturn,
            'invoices' => $invoices
        ]);
    }

    public function update(Request $request, InvoiceReturn $invoiceReturn): RedirectResponse
    {
        Gate::authorize('update', $invoiceReturn);

        if ($invoiceReturn->status !== 'draft') {
            return back()->with('error', 'Hanya Draft yang dapat diubah.');
        }

        $validated = $request->validate([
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

        DB::beginTransaction();
        try {
            $invoice = Invoice::lockForUpdate()->with('items.product')->find($invoiceReturn->invoice_id);

            $totalReturnValue = 0;
            $totalHppValue = 0;
            $hasReturnedItems = false;
            
            // Delete old items
            $invoiceReturn->items()->delete();

            foreach ($validated['items'] as $itemData) {
                if (empty($itemData['quantity']) || $itemData['quantity'] <= 0) continue;

                $originalItem = $invoice->items()->where('item_id', $itemData['item_id'])->first();
                if (!$originalItem) continue;

                $maxQty = $originalItem->quantity - $originalItem->quantity_returned;
                if ($itemData['quantity'] > ($maxQty + 0.01)) {
                    throw new \Exception("Jumlah retur melebihi batas untuk produk " . ($originalItem->product->product_name ?? 'Item'));
                }

                $hasReturnedItems = true;
                
                $itemSubtotalForReturnedQty = ($originalItem->subtotal / $originalItem->quantity) * $itemData['quantity'];
                $proportionalRatio = $invoice->subtotal > 0 ? ($itemSubtotalForReturnedQty / $invoice->subtotal) : 0;
                
                $proportionalTaxable = round($invoice->taxable_amount * $proportionalRatio, 2);
                $proportionalPpn = round($invoice->ppn * $proportionalRatio, 2);
                
                $subtotalReturn = $proportionalTaxable + $proportionalPpn;
                $totalReturnValue += $subtotalReturn;

                $netPricePerUnit = round($subtotalReturn / $itemData['quantity'], 2);

                $invoiceReturn->items()->create([
                    'product_id' => $originalItem->product_id,
                    'quantity' => $itemData['quantity'],
                    'price_per_unit' => $netPricePerUnit, 
                    'subtotal' => $subtotalReturn,
                ]);

                $hppPerUnit = $originalItem->hpp; 
                $subtotalHpp = round($itemData['quantity'] * $hppPerUnit, 2);
                $totalHppValue += $subtotalHpp;
            }

            if (!$hasReturnedItems) {
                throw new \Exception("Tidak ada item valid untuk diretur.");
            }

            $invoiceReturn->update([
                'return_date' => $validated['return_date'],
                'return_handling_type' => $validated['return_handling_type'],
                'notes' => $validated['notes'],
                'total_amount' => $totalReturnValue,
                'total_hpp_amount' => $totalHppValue
            ]);

            DB::commit();
            return redirect()->route('admin.invoice-returns.show', $invoiceReturn)
                ->with('success', 'Draft retur penjualan berhasil diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal update draft retur penjualan: ' . $e->getMessage());
            return back()->with('error', 'Gagal memperbarui draft retur: ' . $e->getMessage())->withInput();
        }
    }

    public function requestApproval(InvoiceReturn $invoiceReturn): RedirectResponse
    {
        Gate::authorize('requestApproval', $invoiceReturn);
        
        if ($invoiceReturn->status !== 'draft') {
            return back()->with('error', 'Hanya Draft yang dapat diajukan persetujuannya.');
        }

        $invoiceReturn->update([
            'status' => 'pending_approval',
            'reject_reason' => null
        ]);
        return back()->with('success', 'Retur diajukan untuk disetujui.');
    }

    public function approve(InvoiceReturn $invoiceReturn): RedirectResponse
    {
        Gate::authorize('approve', $invoiceReturn);
        
        if ($invoiceReturn->status !== 'pending_approval') {
            return back()->with('error', 'Hanya retur yang Menunggu Persetujuan yang dapat disetujui.');
        }

        $invoiceReturn->update(['status' => 'approved']);
        return back()->with('success', 'Retur disetujui, siap untuk di-posting.');
    }

    public function deny(Request $request, InvoiceReturn $invoiceReturn): RedirectResponse
    {
        Gate::authorize('deny', $invoiceReturn);
        
        if ($invoiceReturn->status !== 'pending_approval') {
            return back()->with('error', 'Hanya retur yang Menunggu Persetujuan yang dapat ditolak.');
        }
        
        $request->validate([
            'notes' => 'required|string|max:1000'
        ]);

        $invoiceReturn->update([
            'status' => 'draft',
            'reject_reason' => $request->notes
        ]);
        
        return back()->with('success', 'Persetujuan ditolak, dikembalikan menjadi Draft.');
    }

    public function revokeApproval(InvoiceReturn $invoiceReturn): RedirectResponse
    {
        Gate::authorize('approve', $invoiceReturn);
        
        if ($invoiceReturn->status !== 'approved' && $invoiceReturn->status !== 'pending_approval') {
            return back()->with('error', 'Hanya Retur yang Disetujui/Menunggu Persetujuan yang dapat dibatalkan persetujuannya.');
        }

        $invoiceReturn->update(['status' => 'draft']);
        return back()->with('success', 'Persetujuan ditarik, Retur kembali menjadi Draft.');
    }

    public function post(Request $request, InvoiceReturn $invoiceReturn): RedirectResponse
    {
        Gate::authorize('create', InvoiceReturn::class);

        if ($invoiceReturn->status !== 'approved') {
            return back()->with('error', 'Hanya Retur yang telah Disetujui yang dapat di-posting.');
        }

        if ($this->isDateClosed($invoiceReturn->return_date)) {
            return back()->with('error', 'Gagal: Tanggal retur masuk periode tutup buku.');
        }

        DB::beginTransaction();
        try {
            $invoice = Invoice::lockForUpdate()->with('items.product')->find($invoiceReturn->invoice_id);
            $invoiceReturn->load('items');

            $invoiceReturn->update([
                'return_number' => InvoiceReturn::generateReturnNumber($invoiceReturn->return_date, $invoiceReturn->branch_id),
            ]);

            $totalTaxableRetur = 0;
            $totalPpnRetur = 0;

            foreach ($invoiceReturn->items as $returnItem) {
                $originalItem = $invoice->items()->where('product_id', $returnItem->product_id)->first();
                if (!$originalItem) continue;

                $originalItem->increment('quantity_returned', $returnItem->quantity);

                $itemSubtotalForReturnedQty = ($originalItem->subtotal / $originalItem->quantity) * $returnItem->quantity;
                $proportionalRatio = $invoice->subtotal > 0 ? ($itemSubtotalForReturnedQty / $invoice->subtotal) : 0;
                $proportionalTaxable = round($invoice->taxable_amount * $proportionalRatio, 2);
                $proportionalPpn = round($invoice->ppn * $proportionalRatio, 2);

                $totalTaxableRetur += $proportionalTaxable;
                $totalPpnRetur += $proportionalPpn;

                $stockRecord = getStockRecord($returnItem->product_id, true, $invoice->branch_id);
                if ($stockRecord) {
                    $currentStock = $stockRecord->stock_quantity;
                    $currentCost  = $stockRecord->average_cost;
                    $qtyReturned = $returnItem->quantity;
                    $costReturned = $originalItem->hpp;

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

                    \App\Services\InventoryService::recordMovement(
                        $returnItem->product_id,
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

            $arAccountId            = $this->accountingSettings->getAccountsReceivableId();
            $invoiceReturnAccountId = $this->accountingSettings->getInvoiceReturnId();
            $inventoryAccountId     = $this->accountingSettings->getInventoryId();
            $cogsAccountId          = $this->accountingSettings->getCogsId();
            $clientDepositAccountId = $this->accountingSettings->getClientDepositId();
            $vatOutAccountId        = $this->accountingSettings->getVatOutId(); 

            $journalGroupId = "SAL-RET-" . $invoiceReturn->return_number;
            $description    = "Retur Penjualan #" . $invoiceReturn->return_number . " (Inv #" . $invoice->invoice_number . ")";

            $ppnRetur = 0;
            $totalReturnNetto = $invoiceReturn->total_amount; 
            if ($vatOutAccountId && $invoice->ppn > 0 && $invoice->total_amount > 0) {
                $ppnRetur = $totalPpnRetur;
                $totalReturnNetto = $totalTaxableRetur;
                $diff = $invoiceReturn->total_amount - ($ppnRetur + $totalReturnNetto);
                if (abs($diff) > 0.01) {
                    $totalReturnNetto += $diff;
                }
            }

            $exchangeRate = $invoice->exchange_rate ?? 1.0;
            $baseReturnNetto = round($totalReturnNetto * $exchangeRate, 2);
            $basePpnRetur = round($ppnRetur * $exchangeRate, 2);
            $baseTotalReturnValue = round($invoiceReturn->total_amount * $exchangeRate, 2);
            $totalHppValue = $invoiceReturn->total_hpp_amount;

            $debitEntries = [
                [$invoiceReturnAccountId, $baseReturnNetto, "Retur Penjualan Inv #" . $invoice->invoice_number],
                [$inventoryAccountId, $totalHppValue, "Persediaan Masuk (Retur)"],
            ];

            if ($basePpnRetur > 0.01 && $vatOutAccountId) {
                $debitEntries[] = [$vatOutAccountId, $basePpnRetur, "Koreksi PPN Keluaran atas Retur #" . $invoiceReturn->return_number];
            }

            $creditEntries = [
                [$arAccountId, $baseTotalReturnValue, "Potong Piutang Retur"],
                [$cogsAccountId, $totalHppValue, "Reversal HPP Retur"],
            ];

            $this->accountingService->postJournal(
                $journalGroupId,
                $invoiceReturn->return_date,
                $description,
                $debitEntries,
                $creditEntries,
                $invoiceReturn,
                Auth::id()
            );

            if ($invoiceReturn->return_handling_type === 'store_as_credit') {
                $isInvoicePaid = ($invoice->status === 'paid');
                $ledgerStatus = $isInvoicePaid ? 'available' : 'pending';
                
                $descLedger = "Deposit dari Retur Penjualan #{$invoiceReturn->return_number}";
                if (!$isInvoicePaid) {
                    $descLedger .= " (Tertahan: Menunggu Pelunasan Invoice)";
                }

                $clientLedger = \App\Models\ClientLedger::create([
                    'client_id' => $invoice->client_id,
                    'invoice_id' => $invoice->invoice_id,
                    'reference_type' => InvoiceReturn::class,
                    'reference_id' => $invoiceReturn->return_id,
                    'transaction_date' => $invoiceReturn->return_date,
                    'type' => 'credit', 
                    'amount' => $baseTotalReturnValue, 
                    'status' => $ledgerStatus, 
                    'description' => $descLedger,
                    'user_id' => Auth::id(),
                ]);

                $depGroupId = "CLI-DEP-" . $clientLedger->ledger_id;
                $depDebit = [[$arAccountId, $baseTotalReturnValue, "Pindah Retur ke Deposit"]];
                $depCredit = [[$clientDepositAccountId, $baseTotalReturnValue, "Deposit Klien (Retur)"]];

                $this->accountingService->postJournal(
                    $depGroupId,
                    $invoiceReturn->return_date,
                    "Deposit Retur Penjualan #" . $invoiceReturn->return_number,
                    $depDebit,
                    $depCredit,
                    $clientLedger,
                    Auth::id()
                );
            } else {
                $invoiceReturn->update(['status' => 'posted']);
                $totalReturDipotong = $invoice->returns()
                    ->where('return_handling_type', 'deduct_invoice')
                    ->where('status', 'posted')
                    ->sum('total_amount');
                $invoice->update(['total_returned' => $totalReturDipotong]);
                $this->handleOverpayment($invoice, $invoiceReturn);
            }

            if($invoiceReturn->status !== 'posted') {
                $invoiceReturn->update(['status' => 'posted']);
            }
            $invoice->updatePaymentStatus();

            DB::commit();
            return redirect()->route('admin.invoice-returns.show', $invoiceReturn)
                ->with('success', 'Retur penjualan berhasil di-posting.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal posting retur penjualan: ' . $e->getMessage());
            return back()->with('error', 'Gagal mem-posting retur: ' . $e->getMessage());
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

        if ($invoiceReturn->status === 'draft') {
            $invoiceReturn->delete();
            return back()->with('success', 'Draft Retur dipindah ke Tong Sampah.');
        }

        if ($invoiceReturn->status === 'cancelled') {
            $invoiceReturn->delete();
            return back()->with('success', 'Retur yang batal dipindah ke Tong Sampah.');
        }

        if ($invoiceReturn->status === 'approved') {
            $invoiceReturn->delete();
            return back()->with('success', 'Retur yang disetujui dipindah ke Tong Sampah.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        if ($invoiceReturn->invoice && $invoiceReturn->invoice->total_refunded > 0) {
            return back()->with('error', 'GAGAL MEMBATALKAN: Invoice ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund di Detail Invoice terlebih dahulu!');
        }

        if ($invoiceReturn->return_handling_type === 'store_as_credit') {
            $ledger = \App\Models\ClientLedger::where('reference_type', InvoiceReturn::class)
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
            $systemDepositNet = \App\Models\ClientLedger::where('reference_type', Invoice::class)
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
                $ledger = \App\Models\ClientLedger::where('reference_type', InvoiceReturn::class)
                    ->where('reference_id', $invoiceReturn->return_id)
                    ->first();
                
                if ($ledger) {
                    $this->reverseAndClearJournal("CLI-DEP-" . $ledger->ledger_id, "Reversal Deposit Retur Jual", $ledger);
                    $ledger->delete();
                }
            }

            foreach ($invoiceReturn->items as $item) {
                $branchIdToUse = $invoiceReturn->invoice ? $invoiceReturn->invoice->branch_id : $invoiceReturn->branch_id;
                
                $stockRecord = getStockRecord($item->product_id, true, $branchIdToUse);
                if ($stockRecord) {
                    $stockRecord->decrement('stock_quantity', $item->quantity); 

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
            
            InvoiceReturn::cancelDocument($invoiceReturn, 'return_number', $request->cancel_reason);
            $invoiceReturn->update(['status' => 'cancelled']);

            if ($invoice) {
                if ($isDeductInvoice) {
                    $totalReturDipotong = $invoice->returns()
                        ->where('status', 'posted')
                        ->where('return_handling_type', 'deduct_invoice')
                        ->sum('total_amount');

                    $invoice->update(['total_returned' => $totalReturDipotong]);
                }
                
                $invoice->refresh();
                $this->handleOverpayment($invoice, null);
                $invoice->updatePaymentStatus();
            }

            DB::commit();
            return back()->with('success', 'Retur penjualan berhasil dibatalkan (Void). Stok dikembalikan (dikurangi kembali).');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal batal retur penjualan: ' . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    public function restore($id): RedirectResponse
    {
        $invoiceReturn = InvoiceReturn::withTrashed()->findOrFail($id);
        Gate::authorize('delete', $invoiceReturn);

        if (!$invoiceReturn->trashed()) {
            return back()->with('error', 'Item ini tidak ada di Tong Sampah.');
        }

        $invoiceReturn->restore();
        return back()->with('success', 'Retur berhasil dipulihkan.');
    }

    public function forceDestroy($id): RedirectResponse
    {
        $invoiceReturn = InvoiceReturn::withTrashed()->findOrFail($id);
        Gate::authorize('delete', $invoiceReturn);

        if ($invoiceReturn->status === 'posted' && !$invoiceReturn->trashed()) {
            return back()->with('error', 'Retur yang sedang diposting tidak bisa dihapus permanen. Batalkan terlebih dahulu.');
        }

        DB::beginTransaction();
        try {
            if ($invoiceReturn->status === 'cancelled') {
                InvoiceReturn::forceDestroyDocument($invoiceReturn, 'return_number');
            }
            $invoiceReturn->items()->forceDelete();
            $invoiceReturn->forceDelete();

            DB::commit();
            return redirect()->route('admin.invoice-returns.index')->with('success', 'Retur Penjualan dihapus sepenuhnya dari Database.');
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
