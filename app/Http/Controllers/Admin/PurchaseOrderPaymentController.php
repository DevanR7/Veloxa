<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderPayment;
use App\Models\PaymentMethod;
use App\Models\SupplierLedger;
use App\Models\GeneralLedger;
use App\Models\CompanyBankAccount;
use App\Models\PurchaseOrderAdjustment;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;

class PurchaseOrderPaymentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:create-single-payments', only: ['store']),
            new Middleware('can:delete-single-payments', only: ['destroy']),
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

    public function store(Request $request, PurchaseOrder $purchaseOrder): \Illuminate\Http\RedirectResponse
    {
        $rules = [
            'amount' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'payment_method_id' => [
                Rule::requiredIf(fn () => $request->input('amount', 0) > 0),
                'nullable',
                'exists:payment_methods,payment_method_id',
            ],
            'company_bank_account_id' => [
                Rule::requiredIf(fn () => $request->input('amount', 0) > 0),
                'nullable',
                'exists:company_bank_accounts,company_bank_account_id',
            ],
            'notes' => 'nullable|string',
            'use_debit_balance' => 'nullable|boolean',
        ];

        $paymentMethod = null;
        if ($request->filled('payment_method_id')) {
            $paymentMethod = PaymentMethod::find($request->input('payment_method_id'));
        }

        if ($paymentMethod && $request->input('amount', 0) > 0) {
            $config = $paymentMethod->internal_input_config;
            $rules['proof_of_payment'] = in_array($config, ['proof_only', 'proof_and_reference']) 
                ? 'required|image|mimes:jpeg,png,jpg|max:2048' 
                : 'nullable|image|mimes:jpeg,png,jpg|max:2048';
            $rules['reference_number'] = in_array($config, ['reference_only', 'proof_and_reference']) 
                ? 'required|string|max:255' 
                : 'nullable|string|max:255';
        } else {
            $rules['proof_of_payment'] = 'nullable|image|mimes:jpeg,png,jpg|max:2048';
            $rules['reference_number'] = 'nullable|string|max:255';
        }

        $validated = $request->validate($rules);

        if ($this->isDateClosed($request->payment_date)) {
            return back()->with('error', 'Gagal: Tanggal pembayaran masuk periode tutup buku.')->withInput();
        }

        DB::beginTransaction();
        try {
            $poLocked = PurchaseOrder::lockForUpdate()->find($purchaseOrder->po_id);
            $sisaHutang = $poLocked->real_remaining_balance;

            if ($sisaHutang <= 0) {
                throw new \Exception("PO sudah lunas.");
            }

            $supplier = $poLocked->supplier;
            $danaDariInput = (float) ($validated['amount'] ?? 0);
            $pakaiDeposit = (bool) ($validated['use_debit_balance'] ?? false);
            $depositAwalSupplier = $supplier->balance;

            if ($pakaiDeposit && $depositAwalSupplier <= 0.01) {
                $pakaiDeposit = false; 
            }

            $depositAkanDigunakan = 0;
            $danaInputAkanDigunakan = 0;
            $sisaDanaInput = 0; 

            if ($pakaiDeposit) {
                $depositAkanDigunakan = min($depositAwalSupplier, $sisaHutang);
            }

            $sisaHutangSetelahDeposit = max(0, $sisaHutang - $depositAkanDigunakan);

            if ($danaDariInput > 0) {
                if ($danaDariInput >= $sisaHutangSetelahDeposit) {
                    $danaInputAkanDigunakan = $sisaHutangSetelahDeposit;
                    $sisaDanaInput = $danaDariInput - $sisaHutangSetelahDeposit;
                } else {
                    $danaInputAkanDigunakan = $danaDariInput;
                }
            }

            $totalPembayaranAllocated = $depositAkanDigunakan + $danaInputAkanDigunakan;

            if ($totalPembayaranAllocated <= 0.01 && $sisaDanaInput <= 0.01) {
                throw new \Exception("Jumlah pembayaran 0 atau tidak ada alokasi dana.");
            }

            $apAccountId = $this->accountingSettings->getAccountsPayableId();
            $supplierDepositAccountId = $this->accountingSettings->getSupplierDepositId();
            
            if (!$apAccountId || !$supplierDepositAccountId) {
                throw new \Exception("Akun Hutang (AP) atau Deposit Supplier belum diatur di Pengaturan.");
            }

            $cashBankAccountId = null;
            $cashBankAccount = null;
            if ($danaDariInput > 0) {
                $cashBankAccount = CompanyBankAccount::find($validated['company_bank_account_id']);
                if (!$cashBankAccount || !$cashBankAccount->chart_of_account_id) {
                    throw new \Exception("Akun Bank tidak valid atau belum terhubung ke COA.");
                }
                $cashBankAccountId = $cashBankAccount->chart_of_account_id;
            }

            $proofPath = null;
            if ($request->hasFile('proof_of_payment')) {
                $proofPath = $request->file('proof_of_payment')->store('payment_proofs', 'public');
            }

            $catatanLog = $validated['notes'] ?? '';
            if ($depositAkanDigunakan > 0) $catatanLog .= " | Potong Deposit: " . number_format($depositAkanDigunakan);
            if ($sisaDanaInput > 0) $catatanLog .= " | Kelebihan Bayar -> Deposit: " . number_format($sisaDanaInput);

            $newPaymentStatus = $paymentMethod ? $paymentMethod->internal_status_default : 'completed';

            if ($newPaymentStatus === 'pending_verification') {
                $newPaymentStatus = 'pending_clearance';
            }

            $payment = $poLocked->payments()->create([
                'branch_id' => $poLocked->branch_id,
                'payment_date' => $validated['payment_date'],
                'amount' => $totalPembayaranAllocated, 
                'payment_method_id' => $validated['payment_method_id'] ?? null,
                'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                'status' => $newPaymentStatus,
                'notes' => $catatanLog,
                'received_by_user_id' => Auth::id(), 
                'reference_number' => $validated['reference_number'] ?? null,
                'proof_of_payment_path' => $proofPath,
            ]);

            if ($depositAkanDigunakan > 0) {
                SupplierLedger::create([
                    'supplier_id' => $supplier->supplier_id,
                    'reference_type' => PurchaseOrderPayment::class,
                    'reference_id' => $payment->id,
                    'transaction_date' => $validated['payment_date'],
                    'type' => 'debit', 
                    'amount' => -$depositAkanDigunakan, 
                    'status' => 'available',
                    'description' => 'Digunakan untuk melunasi PO #' . $poLocked->po_number,
                    'user_id' => Auth::id(),
                ]);
            }

            if ($sisaDanaInput > 0.01) {
                SupplierLedger::create([
                    'supplier_id' => $supplier->supplier_id,
                    'reference_type' => PurchaseOrderPayment::class,
                    'reference_id' => $payment->id,
                    'transaction_date' => $validated['payment_date'],
                    'type' => 'credit', 
                    'amount' => $sisaDanaInput,
                    'status' => 'available',
                    'description' => 'Kelebihan bayar PO #' . $poLocked->po_number,
                    'user_id' => Auth::id(),
                ]);
            }

            if ($newPaymentStatus == 'completed') {
                $journalGroupId = "PO-PAY-" . $payment->id;
                $description = "Pembayaran PO #" . $poLocked->po_number;
                
                $debitEntries = [];
                $creditEntries = [];

                if ($totalPembayaranAllocated > 0) {
                    $debitEntries[] = [$apAccountId, $totalPembayaranAllocated, "Pelunasan hutang PO #" . $poLocked->po_number];
                }
                if ($sisaDanaInput > 0) {
                    $debitEntries[] = [$supplierDepositAccountId, $sisaDanaInput, "Kelebihan bayar (Masuk Deposit)"];
                }
                if ($danaDariInput > 0 && $cashBankAccountId) {
                    $creditEntries[] = [$cashBankAccountId, $danaDariInput, "Keluar dari " . $cashBankAccount->account_name];
                }
                if ($depositAkanDigunakan > 0) {
                    $creditEntries[] = [$supplierDepositAccountId, $depositAkanDigunakan, "Potong deposit lama"];
                }

                $this->accountingService->postJournal(
                    $journalGroupId,
                    $validated['payment_date'],
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $payment,
                    Auth::id()
                );
            }

            $poLocked->updatePaymentStatus();

            DB::commit();

            $msgParts = [];
            if ($newPaymentStatus === 'pending_clearance') {
                $msgParts[] = 'Pembayaran PO disubmit dan masuk status PENDING (Menunggu Kliring)';
            } else {
                $msgParts[] = 'Pembayaran PO berhasil';
            }
            
            if ($totalPembayaranAllocated > 0) $msgParts[] = 'Dialokasikan ke hutang: Rp ' . number_format($totalPembayaranAllocated);
            if ($depositAkanDigunakan > 0) $msgParts[] = 'Dipotong dari Deposit: Rp ' . number_format($depositAkanDigunakan);
            if ($sisaDanaInput > 0) $msgParts[] = 'Masuk Deposit Supplier: Rp ' . number_format($sisaDanaInput);

            return back()->with('success', implode('. ', $msgParts) . '.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal mencatat pembayaran PO: ' . $e->getMessage());
            return back()->with('error', 'Gagal mencatat pembayaran: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(PurchaseOrderPayment $payment): \Illuminate\Http\RedirectResponse
    {
        $journalGroupId = "PO-PAY-" . $payment->id;

        if ($error = $this->checkTransactionLock($payment->payment_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus Pembayaran: " . $error);
        }

        $purchaseOrder = $payment->purchaseOrder;

        if ($purchaseOrder) {
            if ($purchaseOrder->total_refunded > 0) {
                return back()->with('error', 'GAGAL MENGHAPUS: PO ini sudah memiliki riwayat Pencairan Refund Tunai. Batalkan Refund di Detail PO terlebih dahulu!');
            }

            $paymentDeposit = SupplierLedger::where('reference_type', PurchaseOrderPayment::class)
                ->where('reference_id', $payment->id)
                ->where('type', 'credit')
                ->sum('amount');

            if ($paymentDeposit > 0.01 && $purchaseOrder->supplier->balance < $paymentDeposit) {
                return back()->with('error', 'GAGAL: Pembayaran ini tidak bisa dihapus karena uang kelebihan bayar (Deposit) dari transaksi ini sudah terpakai atau dicairkan. Saldo Supplier saat ini tidak mencukupi untuk ditarik kembali.');
            }
        }

        DB::beginTransaction();
        try {
            SupplierLedger::where('reference_type', PurchaseOrderPayment::class)
                          ->where('reference_id', $payment->id)
                          ->delete();

            if ($payment->status == 'completed') {
                $originalEntries = GeneralLedger::where('journal_group_id', $journalGroupId)->get();
                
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

                if (!empty($debitEntries)) {
                    $this->accountingService->postJournal(
                        "PO-PAY-REV-" . $payment->id,
                        now(),
                        "Reversal Pembayaran PO #" . ($purchaseOrder->po_number ?? '-'),
                        $debitEntries,
                        $creditEntries,
                        $payment,
                        Auth::id()
                    );
                }
            }

            $payment->delete();

            if ($purchaseOrder) {
                $purchaseOrder->updatePaymentStatus();
                $this->revalidateAutoDeposits($purchaseOrder); 
                $purchaseOrder->updatePaymentStatus(); 
            }

            DB::commit();
            return back()->with('success', 'Pembayaran berhasil dibatalkan. Saldo dan Tagihan telah disesuaikan ulang secara otomatis.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal hapus pembayaran: ' . $e->getMessage());
            return back()->with('error', 'Gagal membatalkan pembayaran: ' . $e->getMessage());
        }
    }

    private function revalidateAutoDeposits(PurchaseOrder $purchaseOrder)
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

        if ($delta > 0) {
            $ledgerEntry = \App\Models\SupplierLedger::create([
                'supplier_id' => $supplier->supplier_id,
                'purchase_order_id' => $purchaseOrder->po_id,
                'reference_type' => PurchaseOrder::class, 
                'reference_id' => $purchaseOrder->po_id,
                'transaction_date' => now(),
                'type' => 'credit', 
                'amount' => $delta,
                'status' => 'available',
                'description' => 'System: Kelebihan bayar PO (Imbas Hapus Pembayaran)',
                'user_id' => Auth::id(),
            ]);

            $autoDebitNote = PurchaseOrderAdjustment::create([
                'purchase_order_id' => $purchaseOrder->po_id,
                'user_id' => Auth::id(),
                'adjustment_date' => now(),
                'type' => 'debit_note', 
                'amount' => $delta,
                'is_calculation_adjustment' => true,
                'reason' => 'System: Pindah overpayment ke Deposit (Ledger #' . $ledgerEntry->ledger_id . ')',
            ]);
            
            $this->accountingService->postJournal(
                "PO-ADJ-DEP-" . $autoDebitNote->adjustment_id, now(),
                "System: Overpayment to Deposit PO",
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
                'transaction_date' => now(),
                'type' => 'debit', 
                'amount' => -$reduceAmt,
                'status' => 'available',
                'description' => 'System: Penarikan kembali overpayment (Imbas Hapus Pembayaran)',
                'user_id' => Auth::id(),
            ]);

            $autoCreditNote = PurchaseOrderAdjustment::create([
                'purchase_order_id' => $purchaseOrder->po_id,
                'user_id' => Auth::id(),
                'adjustment_date' => now(),
                'type' => 'credit_note', 
                'amount' => $reduceAmt,
                'is_calculation_adjustment' => true,
                'reason' => 'System: Pindah overpayment ke Deposit (Ledger #' . $ledgerEntry->ledger_id . ')',
            ]);
            
            $this->accountingService->postJournal(
                "PO-ADJ-DEP-" . $autoCreditNote->adjustment_id, now(),
                "System: Reversal Overpayment PO",
                [[$apAccountId, $reduceAmt, "Kembali ke Hutang"]],
                [[$supplierDepositAccountId, $reduceAmt, "Tarik Deposit Supplier"]],
                $autoCreditNote, Auth::id() 
            );
        }
    }
}