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

    public function destroy(Request $request, PurchaseOrderPayment $payment): \Illuminate\Http\RedirectResponse
    {
        if ($payment->bulk_purchase_payment_id) {
            $bulkPayment = \App\Models\BulkPurchasePayment::find($payment->bulk_purchase_payment_id);
            if ($bulkPayment) {
                return app(BulkPurchasePaymentController::class)->destroy($request, $bulkPayment);
            }
        }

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
            $cancelReason = $request->input('cancel_reason', 'Tidak ada alasan diberikan');
            $paymentAmount = $payment->amount;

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

            // --- [PERBAIKAN BUG OVERPAYMENT]: Hapus Marker Tracker ---
            if ($purchaseOrder) {
                PurchaseOrderAdjustment::where('purchase_order_id', $purchaseOrder->po_id)
                    ->where('reason', 'System: Pindah overpayment via Pembayaran Pay-ID:' . $payment->id)
                    ->delete();
            }

            $payment->delete();

            if ($purchaseOrder) {
                \App\Models\AuditLog::create([
                    'user_type'    => Auth::guard('web')->check() ? 'admin' : (Auth::guard('client')->check() ? 'client' : null),
                    'user_id'      => Auth::id(),
                    'action'       => 'deleted',
                    'subject_type' => PurchaseOrder::class,
                    'subject_id'   => $purchaseOrder->po_id,
                    'description'  => "Menghapus pembayaran sebesar Rp " . number_format($paymentAmount, 0, ',', '.') . ". Alasan: " . $cancelReason,
                    'ip_address'   => request()->ip(),
                ]);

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
