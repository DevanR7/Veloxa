<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\User;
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
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Gate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Validation\ValidationException;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * ====================================================================================
 * KONTROLER UTAMA: PURCHASE ORDER (PEMBELIAN)
 * Menangani siklus hidup dokumen pembelian mulai dari Draft, Pemesanan, hingga
 * Penerimaan Barang (Landed Cost Engine) dan sinkronisasi ke Buku Besar Akuntansi.
 * ====================================================================================
 */
class PurchaseOrderController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod; // Trait untuk mencegah edit/hapus pada bulan yang sudah Tutup Buku

    protected $accountingService;
    protected $accountingSettings;

    /**
     * Mendaftarkan Rule Hak Akses (RBAC) pada setiap fungsi di Controller ini.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-purchase-orders', only: ['index', 'show', 'downloadPDF']),
            new Middleware('can:create-purchase-orders', only: ['create', 'store']),
            new Middleware('can:edit-purchase-orders', only: ['edit', 'update', 'addSupplierInvoice', 'markAsOrdered']),
            new Middleware('can:receive-purchase-orders', only: ['receive']),
            new Middleware('can:cancel-purchase-orders', only: ['cancel']),
            new Middleware('can:delete-purchase-orders', only: ['destroy']),
            new Middleware('can:create-single-payments', only: ['markAsPaid']),
            new Middleware('can:edit-purchase-orders', only: ['processRefund', 'cancelRefund']),
        ];
    }

    /**
     * Injeksi Dependency: Service untuk mengelola Akun dan Jurnal.
     */
    public function __construct(
        AccountingService $accountingService,
        AccountingSettingService $accountingSettingService
    ) {
        $this->accountingService = $accountingService;
        $this->accountingSettings = $accountingSettingService;
    }

    /**
     * [INDEX]
     * Menampilkan daftar Purchase Order (PO). 
     * Mendukung filter pencarian text, supplier, rentang tanggal, dan status dokumen/pembayaran.
     */
    public function index(Request $request): View
    {
        $query = PurchaseOrder::with(['supplier', 'requester', 'items', 'tax'])
            ->latest('order_date');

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

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }
        if ($request->filled('start_date')) {
            $query->whereDate('order_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('order_date', '<=', $request->end_date);
        }

        $purchaseOrders = $query->paginate(15)->appends($request->query());
        $suppliers = Supplier::orderBy('supplier_name')->get();

        return view('admin.purchase_orders.index', compact('purchaseOrders', 'suppliers'));
    }

    /**
     * [CREATE]
     * Menampilkan halaman formulir pembuatan PO Baru.
     */
    public function create(): View
    {
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $products  = Product::where('is_active', true)->orderBy('product_name')->get();
        $users     = User::orderBy('full_name')->get();
        $taxes     = \App\Models\Tax::where('is_active', true)->get();
        
        return view('admin.purchase_orders.create', compact('suppliers', 'products', 'users', 'taxes'));
    }

    /**
     * [STORE]
     * Menyimpan data PO baru ke database dengan status awal "Draft".
     * Menerapkan validasi ketat, mengkalkulasi PPN/Diskon, dan menggunakan Lock Database
     * agar nomor seri PO (Misal: PO/0001) tidak duplikat saat multi-user mengklik bersamaan.
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Sabuk Pengaman: Cegah input mundur ke bulan yang sudah tutup buku
        if ($this->isDateClosed($request->order_date)) {
            return back()->with('error', 'Gagal: Tanggal pesanan berada dalam periode tahun buku yang sudah ditutup.')->withInput();
        }

        // 2. Validasi input form
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,supplier_id',
            'order_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:order_date',
            'requester_user_id' => 'nullable|exists:users,user_id',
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
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string|max:255',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // 3. Kalkulasi Subtotal Barang Bersih (Setelah Diskon per Item)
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

            // 4. Hitung Total Biaya Tambahan (Ongkir, Asuransi, dll)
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

            // 5. Eksekusi Engine Kalkulator Utama (Hitung DPP, PPN, dan Grand Total)
            $options = $request->all();
            $options['subtotal'] = $itemSubtotal;
            $options['additional_costs_total'] = $totalAdditionalCosts; 
            $calc = PurchaseOrderCalculator::calculate($options);

            // 6. Buat Header PO di Database
            $po = PurchaseOrder::create([
                'branch_id' => Auth::user()->branch_id,
                'po_number' => PurchaseOrder::generatePoNumber($validated['supplier_id']), // Generator ID Unik
                'supplier_id' => $validated['supplier_id'],
                'order_date' => $validated['order_date'],
                'due_date' => $request->input('due_date'),
                'requester_user_id' => $request->input('requester_user_id'),
                'user_id_admin' => Auth::id(),
                'notes' => $request->input('notes'),
                'status' => 'draft', // Selalu draft saat awal dibuat
                'payment_status' => 'unpaid',
                'subtotal' => $calc['subtotal'],
                'tax_id' => $request->input('tax_id'),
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
            ]);

            // 7. Simpan Baris Biaya Tambahan
            if (!empty($additionalCostsToSave)) {
                $po->additionalCosts()->createMany($additionalCostsToSave);
            }

            // 8. Simpan Baris Produk (Items)
            foreach ($validated['products'] as $p) {
                $finalPrice = round((float) $p['price_per_unit'], 2);
                if (!empty($p['discounts']) && is_array($p['discounts'])) {
                    foreach ($p['discounts'] as $d) {
                        if (is_numeric($d)) {
                            $finalPrice *= (1 - ((float) $d / 100));
                        }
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

                // Simpan histori list diskon item
                if (!empty($p['discounts']) && is_array($p['discounts'])) {
                    foreach ($p['discounts'] as $d) {
                        if (is_numeric($d)) {
                            $item->discounts()->create(['percentage' => (float) $d]);
                        }
                    }
                }

                // Opsional: Langsung ubah harga dasar di Katalog Produk
                if (!empty($p['update_master_price'])) {
                    $stockRecord = getStockRecord($p['product_id'], true);
                    if ($stockRecord) {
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

    /**
     * [SHOW]
     * Menampilkan Rincian Detail dari satu Dokumen PO (termasuk tombol-tombol aksi).
     */
    public function show(PurchaseOrder $purchaseOrder): View
    {
        // Eager load semua relasi penting untuk menghindari N+1 Query di view
        $purchaseOrder->load([
            'supplier', 'requester', 'items.product.unit', 'items.discounts',
            'adjustments.user', 'returns', 'payments.receivedBy', 'payments.paymentMethod', 'tax',
            'additionalCosts'
        ]);
        
        // Pilihan Rekening Bank dan Metode Pembayaran untuk Modal "Tambah Pembayaran"
        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('is_available_for_admin', true) 
            ->whereIn('type', ['direct', 'pending'])
            ->orderBy('name')->get();

        $companyBankAccounts = CompanyBankAccount::getAvailableBanks();

        return view('admin.purchase_orders.show', compact('purchaseOrder', 'paymentMethods', 'companyBankAccounts'));
    }

    /**
     * [PROCESS REFUND]
     * Menangani skenario jika Supplier mengembalikan uang tunai ke Kas Perusahaan (Cair Tunai)
     * akibat Retur Pembelian atau Overpayment dari penyesuaian/koreksi invoice.
     */
    public function processRefund(Request $request, PurchaseOrder $purchaseOrder): \Illuminate\Http\RedirectResponse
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

        // Cek berapa banyak sisa uang kita yang masih nyangkut di Supplier (Deposit)
        $availableToRefund = $purchaseOrder->available_overpayment; 
        
        if ($availableToRefund <= 0.01) {
            return back()->with('error', 'Tidak ada kelebihan bayar yang tersedia untuk direfund.');
        }
        if ($request->refund_amount > $availableToRefund) {
            return back()->with('error', 'Nominal refund melebihi batas sisa uang yang bisa dikembalikan.');
        }

        // Validasi ketersediaan Akun Buku Besar (COA)
        $supplierDepositAccountId = $this->accountingSettings->getSupplierDepositId();
        $bankAccount = \App\Models\CompanyBankAccount::find($request->company_bank_account_id);

        if (!$supplierDepositAccountId || !$bankAccount->chart_of_account_id) {
            return back()->with('error', 'Konfigurasi Akun COA (Deposit Supplier/Bank) belum lengkap.');
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->increment('total_refunded', $request->refund_amount);
            
            // JURNAL: Memindahkan uang dari "Deposit Supplier" kembali menjadi "Uang Tunai Bank"
            $journalGroupId = "REFUND-PO-" . $purchaseOrder->po_number . "-" . time();
            $debitEntries = [[$bankAccount->chart_of_account_id, $request->refund_amount, "Penerimaan Uang Refund dari Supplier"]];
            $creditEntries = [[$supplierDepositAccountId, $request->refund_amount, "Pencairan Deposit dari PO #" . $purchaseOrder->po_number]];

            $this->accountingService->postJournal(
                $journalGroupId, $request->refund_date, "Pencairan Refund Tunai PO #" . $purchaseOrder->po_number,
                $debitEntries, $creditEntries, $purchaseOrder, Auth::id()
            );

            // Catat pengeluaran di Buku Tabungan (Ledger) Supplier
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

    /**
     * [CANCEL REFUND]
     * Membatalkan proses Refund Tunai di atas. Uang kas perusahaan dikurangi kembali, 
     * dan saldo dikembalikan ke bentuk Deposit (Titipan) di Supplier.
     */
    public function cancelRefund(Request $request, PurchaseOrder $purchaseOrder, $encodedJournalId): \Illuminate\Http\RedirectResponse
    {
        Gate::authorize('update', $purchaseOrder);
        
        $journalGroupId = base64_decode($encodedJournalId);
        if ($error = $this->checkTransactionLock(now(), $journalGroupId)) return back()->with('error', "Gagal Batal: " . $error);

        DB::beginTransaction();
        try {
            $refundEntry = \App\Models\GeneralLedger::where('journal_group_id', $journalGroupId)->where('debit', '>', 0)->first();
            if (!$refundEntry) throw new \Exception("Data refund tidak ditemukan.");

            $refundAmount = $refundEntry->debit;
            
            // Jurnal Reversal (Pembalikan)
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

            // Bersihkan Ledger Supplier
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

    /**
     * [EDIT]
     * Membuka form edit untuk PO yang masih berstatus Draft atau Ordered.
     */
    public function edit(PurchaseOrder $purchaseOrder): View|RedirectResponse
    {
        if (!in_array($purchaseOrder->status, ['draft', 'ordered'])) {
            return redirect()
                ->route('admin.purchase-orders.show', $purchaseOrder)
                ->with('error', 'PO dengan status ' . ucfirst($purchaseOrder->status) . ' tidak dapat diedit langsung. Gunakan Modul Penyesuaian/Koreksi.');
        }

        $purchaseOrder->load('items.product', 'items.discounts', 'additionalCosts'); 
        $suppliers = Supplier::orderBy('supplier_name')->get();
        $products  = Product::where('is_active', true)->orderBy('product_name')->get();
        $users     = User::orderBy('full_name')->get();
        $taxes     = \App\Models\Tax::where('is_active', true)->get();

        return view('admin.purchase_orders.edit', compact('purchaseOrder', 'suppliers', 'products', 'users', 'taxes'));
    }

    /**
     * [UPDATE]
     * Memperbarui detail PO. Hampir identik dengan store(), namun melakukan overwrite
     * pada data yang ada. Jika Supplier diganti, ia akan meng-generate nomor PO yang baru.
     */
    public function update(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        // 1. Validasi Lock Akuntansi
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
            'requester_user_id' => 'nullable|exists:users,user_id',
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
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string|max:255',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric|min:0',
        ]);

        DB::beginTransaction();
        try {
            // 2. Cek Pergantian Supplier (Ganti Nomor)
            $newSupplierId = $validated['supplier_id'];
            $oldSupplierId = $purchaseOrder->supplier_id;

            if ($newSupplierId != $oldSupplierId) {
                $newPoNumber = PurchaseOrder::generatePoNumber($newSupplierId);
            } else {
                $newPoNumber = $purchaseOrder->po_number;
            }

            // 3. Bersihkan Item Lama yang dihapus di Form
            $itemSubtotal = 0.0;
            $submittedItemIds = collect($validated['products'])->pluck('item_id')->filter()->toArray();

            $itemsToDelete = $purchaseOrder->items()->whereNotIn('item_id', $submittedItemIds)->get();
            foreach ($itemsToDelete as $delItem) {
                $delItem->discounts()->delete(); 
                $delItem->delete();
            }

            // 4. Update / Create Item Baru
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
                        if (is_numeric($d)) {
                            $currentItem->discounts()->create(['percentage' => (float) $d]);
                        }
                    }
                }

                if (!empty($p['update_master_price'])) {
                    $stockRecord = getStockRecord($p['product_id'], true);
                    if ($stockRecord) {
                        $stockRecord->update(['purchase_price' => $p['price_per_unit']]);
                    }
                }
            }

            // 5. Update Biaya Tambahan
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

            // 6. Hitung Ulang Header
            $options = $request->all();
            $options['subtotal'] = $itemSubtotal;
            $options['additional_costs_total'] = $totalAdditionalCosts; 
            $calc = PurchaseOrderCalculator::calculate($options);

            $purchaseOrder->update([
                'po_number' => $newPoNumber, 
                'supplier_id' => $validated['supplier_id'],
                'order_date' => $validated['order_date'],
                'due_date' => $request->input('due_date'),
                'requester_user_id' => $request->input('requester_user_id'),
                'notes' => $request->input('notes'),
                'tax_id' => $request->input('tax_id'),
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

    /**
     * [RECEIVE / TERIMA BARANG] - ENGINE INTI HPP (LANDED COST)
     * Mengubah status PO menjadi Completed.
     * Mengeksekusi injeksi nilai stok baru ke gudang menggunakan metode Moving Average,
     * yang dihitung dari Harga Bersih (Landed Cost) mencakup Pajak dan Biaya Kirim.
     */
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

        if (!$inventoryAccountId || !$apAccountId) {
            return back()->with('error', 'Gagal: Akun default Persediaan (Inventory) atau Hutang Dagang (AP) belum diatur di menu Pengaturan.');
        }

        DB::beginTransaction();
        try {
            $purchaseOrder->load('items.product');

            // =========================================================================
            // ENGINE HPP: LANDED COST (Distribusi PPN & Additional Costs ke tiap unit)
            // =========================================================================
            $landedCostRatio = $purchaseOrder->subtotal > 0 ? ($purchaseOrder->grand_total / $purchaseOrder->subtotal) : 1;

            foreach ($purchaseOrder->items as $item) {
                $product = Product::find($item->product_id);
                
                if (! $product) {
                    Log::warning("Produk ID {$item->product_id} tidak ditemukan saat receive PO #{$purchaseOrder->po_number}");
                    continue;
                }

                $qtyReceived = (float) $item->quantity;
                if ($qtyReceived <= 0) continue;

                $stockRecord = getStockRecord($item->product_id, true, $purchaseOrder->branch_id);

                // =========================================================
                // INJEKSI LANDED COST KE DALAM HARGA BARU SEBELUM DICAMPUR
                // =========================================================
                $netItemPrice = $item->subtotal / $qtyReceived;
                $pricePerUnit = $netItemPrice * $landedCostRatio; 
                
                $oldStock = (float) $stockRecord->stock_quantity;
                $oldAvgCost = (float) $stockRecord->average_cost;

                $totalNewStock = $oldStock + $qtyReceived;
                $newAvgCost = $oldAvgCost;

                // =========================================================
                // MOVING AVERAGE CALCULATOR (Pencampuran Stok Lama + Baru)
                // =========================================================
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

            // Lock status PO menjadi Selesai Diterima
            $purchaseOrder->status = 'completed';
            $purchaseOrder->save();

            // POSTING JURNAL PENGAKUAN PERSEDIAAN & HUTANG
            $journalGroupId = "PO-" . $purchaseOrder->po_number;
            $description = "Penerimaan barang PO #" . $purchaseOrder->po_number . " (" . $purchaseOrder->supplier->supplier_name . ")";
            
            $amount = $purchaseOrder->grand_total;

            $debitEntries = [[$inventoryAccountId, $amount, "Persediaan Masuk PO #" . $purchaseOrder->po_number]];
            $creditEntries = [[$apAccountId, $amount, "Hutang Dagang PO #" . $purchaseOrder->po_number]];

            $this->accountingService->postJournal(
                $journalGroupId,
                $purchaseOrder->order_date,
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

    /**
     * [CANCEL / BATAL]
     * Membatalkan PO utuh. Menarik kembali (mengurangi) fisik stok yang sudah masuk,
     * serta meracik dan memposting Jurnal Pembalik (Reversal) untuk meng-nol-kan hutang & persediaan.
     */
    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        Gate::authorize('cancel', $purchaseOrder);

        $journalGroupId = ($purchaseOrder->status === 'completed') ? "PO-" . $purchaseOrder->po_number : null;
        if ($error = $this->checkTransactionLock($purchaseOrder->order_date, $journalGroupId)) return back()->with('error', $error);

        if ($purchaseOrder->payments()->exists() || $purchaseOrder->returns()->exists() || $purchaseOrder->adjustments()->exists()) {
            return back()->with('error', 'GAGAL: Purchase Order ini sudah memiliki riwayat Pembayaran, Retur, atau Penyesuaian (Adjustment). Anda WAJIB membatalkan dokumen-dokumen turunan tersebut terlebih dahulu sebelum dapat membatalkan PO secara keseluruhan!');
        }

        $wasCompleted = ($purchaseOrder->status === 'completed');

        DB::beginTransaction();
        try {
            $purchaseOrder->update(['status' => 'cancelled']);

            if ($wasCompleted) {
                $inventoryAccountId = $this->accountingSettings->getInventoryId();
                $apAccountId = $this->accountingSettings->getAccountsPayableId();

                if (!$inventoryAccountId || !$apAccountId) throw new \Exception("Akun default belum diatur.");

                // Tarik kembali stok keluar dari gudang
                foreach ($purchaseOrder->items as $item) {
                    $stockRecord = getStockRecord($item->product_id, true, $purchaseOrder->branch_id);
                    if ($stockRecord) {
                        $stockRecord->decrement('stock_quantity', $item->quantity);
                    }
                }

                // Buat Jurnal Reversal (Dibalik posisinya)
                $journalGroupId = "PO-REVERSAL-" . $purchaseOrder->po_number;
                $this->accountingService->postJournal(
                    $journalGroupId,
                    now(),
                    "Reversal PO #".$purchaseOrder->po_number,
                    [[$apAccountId, $purchaseOrder->grand_total]],
                    [[$inventoryAccountId, $purchaseOrder->grand_total]],
                    $purchaseOrder,
                    Auth::id()
                );

                $this->reverseAndClearJournal("PO-" . $purchaseOrder->po_number);
            }

            DB::commit();
            return redirect()->route('admin.purchase-orders.index')->with('success', 'Pesanan Pembelian berhasil dibatalkan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    /**
     * [MARK AS PAID]
     * Fungsi Bypass (Hanya jika dibutuhkan). Menandai dokumen Lunas tanpa melalui kliring.
     */
    public function markAsPaid(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        Gate::authorize('pay', $purchaseOrder);
        if ($purchaseOrder->payment_status === 'paid') return back()->with('info', 'Pesanan ini sudah lunas.');

        $purchaseOrder->update(['payment_status' => 'paid']);
        return redirect()->route('admin.purchase-orders.show', $purchaseOrder->po_id)->with('success', 'Pesanan ditandai LUNAS.');
    }

    /**
     * [DOWNLOAD PDF]
     * Mengkompilasi data PO (Tabel, Header, Diskon) dan me-rendernya ke dalam File PDF A4.
     */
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

    /**
     * [ADD SUPPLIER INVOICE]
     * Menyimpan referensi nomor kwitansi fisik yang diberikan oleh Supplier.
     */
    public function addSupplierInvoice(Request $request, PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $request->validate(['supplier_invoice_number' => 'required|string|max:255']);
        $purchaseOrder->update(['supplier_invoice_number' => $request->supplier_invoice_number]);
        return back()->with('success', 'Nomor Faktur Supplier berhasil disimpan.');
    }

    /**
     * [DESTROY / HARD DELETE]
     * Memusnahkan PO dari sistem secara keseluruhan (Hanya berlaku untuk Draft).
     */
    public function destroy(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        if ($purchaseOrder->status !== 'draft') return back()->with('error', 'Hanya PO DRAFT yang bisa dihapus.');
        if ($error = $this->checkTransactionLock($purchaseOrder->order_date)) return back()->with('error', $error);

        if ($purchaseOrder->payments()->exists() || $purchaseOrder->returns()->exists()) return back()->with('error', 'PO memiliki data pembayaran/retur.');

        try {
            DB::beginTransaction();
            foreach ($purchaseOrder->items as $item) {
                $item->discounts()->delete();
                $item->delete();
            }
            $purchaseOrder->additionalCosts()->delete(); 
            $purchaseOrder->adjustments()->delete();
            $purchaseOrder->delete();
            DB::commit();

            return redirect()->route('admin.purchase-orders.index')->with('success', 'Draft PO dihapus sepenuhnya dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus: ' . $e->getMessage());
        }
    }

    /**
     * [MARK AS ORDERED]
     * Mengunci PO agar tidak lagi menjadi draft dan bersiap menunggu kedatangan barang.
     */
    public function markAsOrdered(PurchaseOrder $purchaseOrder)
    {
        if ($purchaseOrder->status !== 'draft') {
            return back()->with('error', 'Pesanan tidak dapat diproses karena status bukan Draft.');
        }

        if ($purchaseOrder->items()->count() === 0) {
            return back()->with('error', 'Harap tambahkan item barang terlebih dahulu sebelum memproses pesanan.');
        }

        $purchaseOrder->update([
            'status' => 'ordered',
        ]);

        return back()->with('success', 'Pesanan berhasil dikunci (Status: Ordered). Menunggu barang datang.');
    }

    /**
     * PRIVATE HELPER: Membersihkan jejak Jurnal Umum berdasarkan Group ID
     */
    private function reverseAndClearJournal($journalGroupId)
    {
        $entries = GeneralLedger::where('journal_group_id', $journalGroupId)->get();
        if ($entries->isEmpty()) return;

        GeneralLedger::where('journal_group_id', $journalGroupId)->delete();
    }
}