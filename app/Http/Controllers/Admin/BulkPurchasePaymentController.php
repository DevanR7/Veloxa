<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\PurchaseOrder;
use App\Models\BulkPurchasePayment;
use App\Models\PaymentMethod;
use App\Models\CompanyBankAccount;
use App\Models\SupplierLedger;
use App\Models\GeneralLedger;
use App\Models\PurchaseOrderPayment; 
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use Illuminate\Support\Facades\Log;
use App\Traits\ValidatesAccountingPeriod;
use Illuminate\Validation\Rule;

class BulkPurchasePaymentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-bulk-payments', only: ['index', 'show']),
            new Middleware('can:create-bulk-payments', only: ['create', 'store']),
            new Middleware('can:delete-bulk-payments', only: ['destroy']),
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

    public function index(Request $request): RedirectResponse
    {
        return redirect('/velx/purchase-orders?tab=payments');
    }

    public function show(BulkPurchasePayment $bulkPayment): RedirectResponse
    {
        return redirect('/velx/purchase-orders?tab=payments');
    }

    public function create(): RedirectResponse
    {
        return redirect('/velx/purchase-orders?tab=payments');
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'supplier_id' => 'required|exists:suppliers,supplier_id',
            'payment_date' => 'required|date',
            'total_amount' => 'required|numeric|min:0', 
            'payment_method_id' => [
                Rule::requiredIf(fn() => $request->input('total_amount', 0) > 0),
                'nullable',
                'exists:payment_methods,payment_method_id',
            ],
            'company_bank_account_id' => [
                Rule::requiredIf(fn() => $request->input('total_amount', 0) > 0),
                'nullable',
                'exists:company_bank_accounts,company_bank_account_id',
            ],
            'notes' => 'nullable|string|max:1000',
            'po_ids' => 'required|array|min:1',
            'po_ids.*' => 'required|exists:purchase_orders,po_id',
            'use_debit_balance' => 'nullable|boolean', 
        ];

        $paymentMethod = null;
        if ($request->input('total_amount', 0) > 0 && $request->filled('payment_method_id')) {
            $paymentMethod = PaymentMethod::find($request->payment_method_id);
            if ($paymentMethod) {
                $config = $paymentMethod->internal_input_config;
                $rules['proof_of_payment'] = in_array($config, ['proof_only', 'proof_and_reference']) 
                    ? 'required|image|mimes:jpeg,png,jpg|max:2048' 
                    : 'nullable|image|mimes:jpeg,png,jpg|max:2048';
                $rules['reference_number'] = in_array($config, ['reference_only', 'proof_and_reference']) 
                    ? 'required|string|max:255' 
                    : 'nullable|string|max:255';
            }
        } else {
            $rules['proof_of_payment'] = 'nullable';
            $rules['reference_number'] = 'nullable';
        }

        $validated = $request->validate($rules);

        if ($this->isDateClosed($request->payment_date)) {
            return back()->with('error', 'Gagal: Tanggal pembayaran masuk periode tutup buku.')->withInput();
        }

        DB::beginTransaction();
        try {
            $supplier = Supplier::lockForUpdate()->findOrFail($validated['supplier_id']);
            
            $danaCashInput = round((float)($validated['total_amount'] ?? 0), 2);
            $pakaiDeposit = $request->boolean('use_debit_balance');
            $saldoDepositTersedia = $supplier->balance; 

            if ($pakaiDeposit && $saldoDepositTersedia <= 0.01) {
                $pakaiDeposit = false; 
            }

            $posDipilih = PurchaseOrder::whereIn('po_id', $validated['po_ids'])
                ->lockForUpdate() 
                ->orderBy('po_id', 'asc') 
                ->get();

            $posValidData = [];
            $totalTagihanValid = 0;
            
            foreach ($posDipilih as $po) {
                $kewajiban = $po->grand_total - $po->total_returned;
                $sudahBayar = $po->payments()->where('status', 'completed')->sum('amount');
                $sisa = max(0, round($kewajiban - $sudahBayar, 2));
                
                if ($sisa > 0.01) {
                    $posValidData[] = [
                        'model' => $po,
                        'sisa_tagihan' => $sisa
                    ];
                    $totalTagihanValid += $sisa;
                }
            }

            if (empty($posValidData)) {
                throw new \Exception("Semua PO yang dipilih sudah lunas (mungkin baru saja dibayar user lain).");
            }

            $apAccountId = $this->accountingSettings->getAccountsPayableId();
            $supplierDepositAccountId = $this->accountingSettings->getSupplierDepositId();
            
            if (!$apAccountId || !$supplierDepositAccountId) throw new \Exception("Akun AP atau Deposit belum diatur di Pengaturan.");
            
            $cashBankAccountId = null;
            $cashBankAccount = null;
            if ($danaCashInput > 0) {
                $cashBankAccount = CompanyBankAccount::find($validated['company_bank_account_id']);
                if (!$cashBankAccount || !$cashBankAccount->chart_of_account_id) throw new \Exception("Akun Bank tidak valid.");
                $cashBankAccountId = $cashBankAccount->chart_of_account_id;
            }

            $proofPath = $request->hasFile('proof_of_payment')
                ? $request->file('proof_of_payment')->store('payment_proofs', 'public')
                : null;

            $newStatus = 'completed';
            if ($paymentMethod) {
                $newStatus = $paymentMethod->internal_status_default === 'pending_verification' 
                    ? 'pending_clearance' 
                    : $paymentMethod->internal_status_default;
            }

            // =========================================================================
            // PERCABANGAN PINTAR: SINGLE PAYMENT vs BULK PAYMENT
            // =========================================================================
            if (count($posValidData) === 1) {
                // ---------------------------------------------------------------------
                // JALUR SINGLE PAYMENT (Pembayaran 1 PO murni tanpa wrapper Bulk)
                // ---------------------------------------------------------------------
                $poLocked = $posValidData[0]['model'];
                $sisaHutang = $posValidData[0]['sisa_tagihan'];

                $depositAkanDigunakan = $pakaiDeposit ? min($saldoDepositTersedia, $sisaHutang) : 0;
                $sisaHutangSetelahDeposit = max(0, $sisaHutang - $depositAkanDigunakan);

                $danaInputAkanDigunakan = min($danaCashInput, $sisaHutangSetelahDeposit);
                $sisaDanaInput = max(0, $danaCashInput - $sisaHutangSetelahDeposit); // OVERPAYMENT

                // FIX SUPER PENTING: Amount payment adalah FULL DANA CASH + DEPOSIT
                // Ini akan memaksa saldo PO menjadi Minus dan memunculkan tombol REFUND!
                $totalPaymentRecordAmount = $depositAkanDigunakan + $danaCashInput; 

                if ($totalPaymentRecordAmount <= 0.01) {
                    throw new \Exception("Jumlah pembayaran 0 atau tidak ada alokasi dana.");
                }

                $catatanLog = $validated['notes'] ?? '';
                if ($depositAkanDigunakan > 0) $catatanLog .= " | Potong Deposit: " . number_format($depositAkanDigunakan);
                if ($sisaDanaInput > 0) $catatanLog .= " | Kelebihan Bayar: " . number_format($sisaDanaInput);

                $payment = $poLocked->payments()->create([
                    'payment_number' => \App\Models\PurchaseOrderPayment::generateReceiptNumber($validated['payment_date'], $poLocked->branch_id),
                    'branch_id' => $poLocked->branch_id,
                    'payment_date' => $validated['payment_date'],
                    'amount' => $totalPaymentRecordAmount, 
                    'payment_method_id' => $validated['payment_method_id'] ?? null,
                    'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                    'status' => $newStatus,
                    'notes' => $catatanLog,
                    'received_by_user_id' => Auth::id(), 
                    'reference_number' => $validated['reference_number'] ?? null,
                    'proof_of_payment_path' => $proofPath,
                ]);

                if ($newStatus == 'completed') {
                    // Jurnal & Ledger Khusus Single Payment
                    if ($depositAkanDigunakan > 0) {
                        SupplierLedger::create([
                            'supplier_id' => $supplier->supplier_id,
                            'reference_type' => PurchaseOrderPayment::class,
                            'reference_id' => $payment->id,
                            'transaction_date' => $validated['payment_date'],
                            'type' => 'debit', 
                            'amount' => -$depositAkanDigunakan, 
                            'status' => 'available',
                            'description' => 'Potong deposit bayar PO #' . $poLocked->po_number,
                            'user_id' => Auth::id(),
                        ]);
                    }

                    // --- [PERBAIKAN BUG OVERPAYMENT] ---
                    if ($sisaDanaInput > 0.01) {
                        SupplierLedger::create([
                            'supplier_id' => $supplier->supplier_id,
                            'purchase_order_id' => $poLocked->po_id, // Kunci ke PO
                            'reference_type' => PurchaseOrderPayment::class,
                            'reference_id' => $payment->id,
                            'transaction_date' => $validated['payment_date'],
                            'type' => 'credit', 
                            'amount' => $sisaDanaInput,
                            'status' => 'available',
                            'description' => 'Kelebihan bayar PO #' . $poLocked->po_number,
                            'user_id' => Auth::id(),
                        ]);

                        // Tinggalkan Marker/Jejak untuk Delta Engine di Modul Retur
                        \App\Models\PurchaseOrderAdjustment::create([
                            'purchase_order_id' => $poLocked->po_id,
                            'user_id' => Auth::id(),
                            'adjustment_date' => $validated['payment_date'],
                            'type' => 'debit_note', 
                            'amount' => $sisaDanaInput,
                            'is_calculation_adjustment' => true,
                            'reason' => 'System: Pindah overpayment via Pembayaran Pay-ID:' . $payment->id,
                        ]);
                    }

                    $debitEntries = [];
                    $creditEntries = [];

                    $totalHutangLunas = $depositAkanDigunakan + $danaInputAkanDigunakan;
                    if ($totalHutangLunas > 0) {
                        $debitEntries[] = [$apAccountId, $totalHutangLunas, "Pelunasan hutang PO #" . $poLocked->po_number];
                    }
                    if ($sisaDanaInput > 0) {
                        $debitEntries[] = [$supplierDepositAccountId, $sisaDanaInput, "Kelebihan bayar (Deposit) PO #" . $poLocked->po_number];
                    }
                    if ($danaCashInput > 0 && $cashBankAccountId) {
                        $creditEntries[] = [$cashBankAccountId, $danaCashInput, "Keluar dari " . $cashBankAccount->account_name];
                    }
                    if ($depositAkanDigunakan > 0) {
                        $creditEntries[] = [$supplierDepositAccountId, $depositAkanDigunakan, "Potong deposit lama"];
                    }

                    $this->accountingService->postJournal(
                        "PO-PAY-" . $payment->id,
                        $validated['payment_date'],
                        "Pembayaran PO #" . $poLocked->po_number,
                        $debitEntries,
                        $creditEntries,
                        $payment,
                        Auth::id()
                    );
                }

                $poLocked->updatePaymentStatus();

                DB::commit();
                
                $msg = $newStatus === 'completed' ? 'Pembayaran PO berhasil dicatat.' : 'Pembayaran PO disubmit (Menunggu Kliring).';
                return redirect()->route('admin.purchase-orders.show', $poLocked->po_id)->with('success', $msg);

            } else {
                // ---------------------------------------------------------------------
                // JALUR BULK PAYMENT (Untuk 2 PO atau lebih)
                // ---------------------------------------------------------------------
                $nominalDepositDipakai = 0;
                if ($pakaiDeposit && $saldoDepositTersedia > 0) {
                    $nominalDepositDipakai = min($saldoDepositTersedia, $totalTagihanValid);
                }
                
                $sisaTagihan = max(0, $totalTagihanValid - $nominalDepositDipakai);
                $nominalCashTerpakai = min($danaCashInput, $sisaTagihan);
                $sisaCashOverpayment = max(0, $danaCashInput - $nominalCashTerpakai);
                $totalAlokasiKeHutang = $nominalDepositDipakai + $nominalCashTerpakai;

                if ($totalAlokasiKeHutang <= 0.01 && $sisaCashOverpayment <= 0.01) {
                    throw new \Exception("Tidak ada dana yang diproses (Deposit 0 & Cash 0).");
                }

                $bulkPayment = BulkPurchasePayment::create([
                    'branch_id' => Auth::user()->branch_id,
                    'payment_number' => BulkPurchasePayment::generateNumber($validated['payment_date']),
                    'supplier_id' => $supplier->supplier_id,
                    'processed_by_user_id' => Auth::id(),
                    'payment_date' => $validated['payment_date'],
                    'total_amount' => $danaCashInput,
                    'payment_method_id' => $validated['payment_method_id'] ?? null,
                    'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                    'status' => $newStatus,
                    'notes' => $validated['notes'] ?? null,
                    'reference_number' => $validated['reference_number'] ?? null,
                    'proof_of_payment_path' => $proofPath,
                ]);

                if ($newStatus == 'completed') {
                    if ($nominalDepositDipakai > 0) {
                        SupplierLedger::create([
                            'supplier_id' => $supplier->supplier_id,
                            'reference_type' => BulkPurchasePayment::class,
                            'reference_id' => $bulkPayment->bulk_purchase_payment_id,
                            'transaction_date' => $validated['payment_date'],
                            'type' => 'debit', 
                            'amount' => -$nominalDepositDipakai,
                            'status' => 'available',
                            'description' => 'Digunakan untuk Bulk Payment #' . $bulkPayment->payment_number,
                            'user_id' => Auth::id(),
                        ]);
                    }

                    if ($sisaCashOverpayment > 0) {
                        SupplierLedger::create([
                            'supplier_id' => $supplier->supplier_id,
                            'reference_type' => BulkPurchasePayment::class,
                            'reference_id' => $bulkPayment->bulk_purchase_payment_id,
                            'transaction_date' => $validated['payment_date'],
                            'type' => 'credit',
                            'amount' => $sisaCashOverpayment,
                            'status' => 'available',
                            'description' => 'Kelebihan bayar Bulk Payment #' . $bulkPayment->payment_number,
                            'user_id' => Auth::id(),
                        ]);
                    }

                    $poolDeposit = $nominalDepositDipakai;
                    $poolCash = $nominalCashTerpakai;
                    $alokasiLog = [];

                    foreach ($posValidData as $item) {
                        $po = $item['model'];
                        $tagihanPO = $item['sisa_tagihan'];

                        if (($poolDeposit + $poolCash) <= 0.01) break;

                        $bayarDariDeposit = min($tagihanPO, $poolDeposit);
                        $poolDeposit -= $bayarDariDeposit;
                        $tagihanPO -= $bayarDariDeposit;

                        $bayarDariCash = min($tagihanPO, $poolCash);
                        $poolCash -= $bayarDariCash;

                        $totalBayarPO = round($bayarDariDeposit + $bayarDariCash, 2);

                        if ($totalBayarPO > 0) {
                            $po->payments()->create([
                                'payment_number' => \App\Models\PurchaseOrderPayment::generateReceiptNumber($validated['payment_date'], $po->branch_id),
                                'branch_id' => $po->branch_id,
                                'bulk_purchase_payment_id' => $bulkPayment->bulk_purchase_payment_id,
                                'payment_date' => $validated['payment_date'],
                                'amount' => $totalBayarPO, // Dipotong paksa (Capped) karena Overpayment masuk ke Bulk Header
                                'payment_method_id' => $validated['payment_method_id'] ?? null,
                                'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                                'status' => 'completed',
                                'received_by_user_id' => Auth::id(),
                                'reference_number' => $validated['reference_number'] ?? null,
                                'notes' => 'Bulk #' . $bulkPayment->payment_number . " (Dep: " . number_format($bayarDariDeposit) . ", Cash: " . number_format($bayarDariCash) . ")",
                            ]);

                            $po->updatePaymentStatus();
                            $alokasiLog[] = $po->po_number;
                        }
                    }

                    $debitEntries = [];
                    $creditEntries = [];

                    if ($totalAlokasiKeHutang > 0) {
                        $debitEntries[] = [$apAccountId, $totalAlokasiKeHutang, "Pelunasan Hutang Bulk"];
                    }
                    if ($sisaCashOverpayment > 0) {
                        $debitEntries[] = [$supplierDepositAccountId, $sisaCashOverpayment, "Kelebihan Bayar (Masuk Deposit)"];
                    }
                    if ($danaCashInput > 0 && $cashBankAccountId) {
                        $creditEntries[] = [$cashBankAccountId, $danaCashInput, "Keluar dari " . $cashBankAccount->account_name];
                    }
                    if ($nominalDepositDipakai > 0) {
                        $creditEntries[] = [$supplierDepositAccountId, $nominalDepositDipakai, "Potong Deposit Lama"];
                    }

                    $this->accountingService->postJournal(
                        "BLK-PO-" . $bulkPayment->bulk_purchase_payment_id,
                        $validated['payment_date'],
                        "Pembayaran Massal ke " . $supplier->supplier_name,
                        $debitEntries,
                        $creditEntries,
                        $bulkPayment,
                        Auth::id()
                    );
                }

                DB::commit();
                
                $msg = ($newStatus == 'completed') 
                    ? 'Pembayaran Massal Berhasil! ' . count($alokasiLog) . ' PO terbayar.' 
                    : 'Pembayaran Massal disimpan (Menunggu Verifikasi).';

                return redirect()->route('admin.purchase-orders.index')->with('success', $msg);
            }

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal Bulk Purchase: ' . $e->getMessage());
            return back()->with('error', 'Gagal: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Get bulk payment details dynamically as JSON.
     */
    public function getDetailsApi(BulkPurchasePayment $bulkPayment): JsonResponse
    {
        if (!Auth::user()->can('view-bulk-payments')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $bulkPayment->load([
            'supplier', 
            'paymentMethod', 
            'processor', 
            'payments.purchaseOrder', 
            'companyBankAccount'
        ]);

        $bulkPayment->proof_of_payment_url = $bulkPayment->proof_of_payment_path 
            ? asset('storage/' . $bulkPayment->proof_of_payment_path) 
            : null;

        return response()->json($bulkPayment);
    }

    public function destroy(Request $request, BulkPurchasePayment $bulkPayment): RedirectResponse
    {
        if ($bulkPayment->status === 'cancelled') {
            return back()->with('error', 'Pembayaran massal ini sudah dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        $journalGroupId = "BLK-PO-" . $bulkPayment->bulk_purchase_payment_id;
        
        if ($error = $this->checkTransactionLock($bulkPayment->payment_date, $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        $paymentDeposit = SupplierLedger::where('reference_type', BulkPurchasePayment::class)
            ->where('reference_id', $bulkPayment->bulk_purchase_payment_id)
            ->where('type', 'credit')
            ->sum('amount');

        if ($paymentDeposit > 0.01 && $bulkPayment->supplier->balance < $paymentDeposit) {
            return back()->with('error', 'GAGAL: Pembayaran massal ini tidak bisa dibatalkan karena telah memicu Deposit (Kelebihan Bayar) yang sudah terpakai. Saldo Supplier saat ini tidak mencukupi untuk ditarik kembali.');
        }

        DB::beginTransaction();
        try {
            $cancelReason = $request->input('cancel_reason', 'Tidak ada alasan diberikan');

            SupplierLedger::where('reference_type', BulkPurchasePayment::class)
                          ->where('reference_id', $bulkPayment->bulk_purchase_payment_id)
                          ->delete();

            foreach ($bulkPayment->payments as $payment) {
                $po = $payment->purchaseOrder;
                $payment->update(['status' => 'cancelled']);
                if ($po) {
                    \App\Models\AuditLog::create([
                        'user_type'    => Auth::guard('web')->check() ? 'admin' : (Auth::guard('client')->check() ? 'client' : null),
                        'user_id'      => Auth::id(),
                        'action'       => 'cancelled',
                        'subject_type' => \App\Models\PurchaseOrder::class,
                        'subject_id'   => $po->po_id,
                        'description'  => "Membatalkan pembayaran massal (Bulk #" . $bulkPayment->payment_number . "). Alasan: " . $cancelReason,
                        'ip_address'   => request()->ip(),
                    ]);
                    $po->updatePaymentStatus();
                }
            }

            $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
            if ($originalEntries->isNotEmpty()) {
                $debitEntries = []; $creditEntries = [];
                foreach ($originalEntries as $entry) {
                    if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal Bulk PO: " . $entry->description];
                    if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal Bulk PO: " . $entry->description];
                }
                $this->accountingService->postJournal($journalGroupId . "-REV", now(), "Reversal Bulk Purchase #" . $bulkPayment->payment_number, $debitEntries, $creditEntries, $bulkPayment, Auth::id());
            }
            
            BulkPurchasePayment::cancelDocument($bulkPayment, 'payment_number', $cancelReason);
            $bulkPayment->update(['status' => 'cancelled']);

            DB::commit();

            $referer = request()->header('referer');
            if ($referer && preg_match('/purchase-orders\/\d+/', $referer)) {
                return back()->with('success', 'Pembayaran berhasil dibatalkan (Void) dan jurnal direversal.');
            }

            return redirect('/velx/purchase-orders?tab=payments')
                ->with('success', 'Bulk pembayaran berhasil dibatalkan (Void) dan jurnal direversal.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan bulk: ' . $e->getMessage());
        }
    }

    public function forceDestroy(BulkPurchasePayment $bulkPayment): RedirectResponse
    {
        Gate::authorize('delete', $bulkPayment);

        if ($bulkPayment->status !== 'cancelled') {
            return back()->with('error', 'Hanya pembayaran yang sudah Dibatalkan yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            BulkPurchasePayment::forceDestroyDocument($bulkPayment, 'payment_number');
            $bulkPayment->payments()->delete();
            $bulkPayment->delete();

            DB::commit();
            return redirect('/velx/purchase-orders?tab=payments')
                ->with('success', 'Pembayaran massal dihapus sepenuhnya dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus permanen: ' . $e->getMessage());
        }
    }
}
