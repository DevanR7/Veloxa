<?php

namespace App\Http\Controllers\Admin;

use App\Mail\PaymentReceivedNotification;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PurchaseOrderPayment;
use App\Models\ClientLedger;
use App\Models\SupplierLedger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;

class PaymentClearanceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-payment-clearance', only: ['index', 'approveSalesPayment', 'approvePurchasePayment']),
        ];
    }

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
        $viewMode = $request->input('view', 'pending');
        $user = Auth::user(); 

        if ($viewMode === 'history') {
            $statuses = ['completed', 'failed'];
        } else {
            $statuses = ['pending_clearance', 'pending_verification'];
        }

        $salesQuery = Payment::whereIn('status', $statuses)
            ->with(['salesInvoice.client', 'paymentMethod', 'companyBankAccount']);

        $purchaseQuery = PurchaseOrderPayment::whereIn('status', $statuses)
            ->with(['purchaseOrder.supplier', 'paymentMethod', 'companyBankAccount']);

        if (!$user->isGlobal()) {
            $salesQuery->where('branch_id', $user->branch_id);
            $purchaseQuery->whereHas('purchaseOrder', function($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }

        $salesPayments = $salesQuery->orderBy('payment_date', 'desc')->get();
        $purchasePayments = $purchaseQuery->orderBy('payment_date', 'desc')->get();

        $combined = $salesPayments->map(function ($item) {
            $item->payment_type = 'Piutang (Masuk)';
            return $item;
        })->concat($purchasePayments->map(function ($item) {
            $item->payment_type = 'Hutang (Keluar)';
            return $item;
        }));

        $pendingPayments = $combined->sortByDesc('payment_date');

        return view('admin.payment_clearance.index', compact('pendingPayments', 'viewMode'));
    }

    public function approveSalesPayment(Payment $payment): RedirectResponse
    {
        if (!in_array($payment->status, ['pending_clearance', 'pending_verification'])) {
            return back()->with('error', 'Status pembayaran ini tidak valid untuk disetujui.');
        }

        try {
            DB::beginTransaction();

            $payment->update(['status' => 'completed']);
            
            $invoice = $payment->salesInvoice;
            if ($invoice) {
                $invoice->updatePaymentStatus();
                
                if ($invoice->payment_status === 'paid' || $invoice->status === 'paid') {
                    $duplicatePayments = Payment::where('invoice_id', $invoice->invoice_id)
                        ->where('payment_id', '!=', $payment->payment_id)
                        ->whereIn('status', ['pending_clearance', 'pending_verification'])
                        ->get();

                    foreach ($duplicatePayments as $dup) {
                        $dup->update([
                            'status' => 'failed',
                            'notes' => $dup->notes . ' | Auto-rejected: Invoice lunas oleh pembayaran lain.',
                            'received_by_user_id' => Auth::id()
                        ]);
                        ClientLedger::where('reference_type', Payment::class)
                            ->where('reference_id', $dup->payment_id)
                            ->delete();
                    }
                }
            }

            $arAccountId = $this->accountingSettings->getAccountsReceivableId();
            $clientDepositAccountId = $this->accountingSettings->getClientDepositId();
            $cashBankAccountId = $payment->companyBankAccount?->chart_of_account_id;

            if (!$cashBankAccountId) {
                $cashBankAccountId = $this->accountingSettings->getGatewayAccountId();
            }
            
            if (!$arAccountId || !$clientDepositAccountId) {
                throw new \Exception("Akun AR atau Deposit Klien belum diatur.");
            }
            if (!$cashBankAccountId) {
                 throw new \Exception("Akun Bank Penerima tidak valid/kosong.");
            }

            $ledgerEntries = ClientLedger::where('reference_type', Payment::class)
                                         ->where('reference_id', $payment->payment_id)
                                         ->get();

            $kreditAkanDigunakan = abs($ledgerEntries->where('type', 'debit')->sum('amount'));
            $sisaDanaInput = $ledgerEntries->where('type', 'credit')->sum('amount');
            
            $totalPembayaranAllocated = $payment->amount; 
            $danaDariInput = ($totalPembayaranAllocated - $kreditAkanDigunakan) + $sisaDanaInput;

            $journalGroupId = "PAY-" . $payment->payment_id;
            $description = "Penerimaan Pembayaran Inv #" . ($invoice->invoice_number ?? '-');

            $debitEntries = [];
            $creditEntries = [];

            if ($danaDariInput > 0) {
                $bankName = $payment->companyBankAccount->account_name ?? 'Kas/Gateway';
                $debitEntries[] = [$cashBankAccountId, $danaDariInput, "Penerimaan (Verified) ke " . $bankName];
            }
            if ($kreditAkanDigunakan > 0) {
                $debitEntries[] = [$clientDepositAccountId, $kreditAkanDigunakan, "Potong Deposit Klien"];
            }
            if ($totalPembayaranAllocated > 0) {
                $creditEntries[] = [$arAccountId, $totalPembayaranAllocated, "Pelunasan Piutang"];
            }
            if ($sisaDanaInput > 0) {
                $creditEntries[] = [$clientDepositAccountId, $sisaDanaInput, "Kelebihan bayar (Deposit)"];
            }

            $this->accountingService->postJournal(
                $journalGroupId,
                now(), 
                $description,
                $debitEntries,
                $creditEntries,
                $payment,
                Auth::id()
            );

            DB::commit();

            // KODE BARU: Kirim Email Kuitansi ke Klien secara background (queue)
            if ($invoice && $invoice->client->email) {
                try {
                    Mail::to($invoice->client->email)->queue(new PaymentReceivedNotification($payment, 'single'));
                } catch (\Exception $e) {
                    Log::error("Gagal mengirim email kuitansi (Manual Single): " . $e->getMessage());
                }
            }

            return back()->with('success', 'Pembayaran berhasil disetujui. Jurnal telah diposting & Kuitansi dikirim.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal setujui kliring piutang: '.$e->getMessage());
            return back()->with('error', 'Gagal memproses: '.$e->getMessage());
        }
    }

    /**
     * Tolak Pembayaran Penjualan
     */
    public function rejectSalesPayment(Request $request, Payment $payment): RedirectResponse
    {
        if (!in_array($payment->status, ['pending_clearance', 'pending_verification'])) {
            return back()->with('error', 'Status pembayaran ini tidak valid untuk ditolak.');
        }

        try {
            DB::beginTransaction();

            // Ambil alasan dari input Request
            $reason = $request->input('reason');
            $newNotes = $payment->notes ? $payment->notes . "\n\n" : '';
            $newNotes .= "[DITOLAK ADMIN] Alasan: " . $reason;

            $payment->update([
                'status' => 'failed',
                'notes' => $newNotes,
                'received_by_user_id' => Auth::id()
            ]);
            
            // Update Invoice Status kembali
            if ($payment->salesInvoice) {
                $payment->salesInvoice->updatePaymentStatus();
            }

            // Hapus referensi ledger "pending" jika ada
            ClientLedger::where('reference_type', Payment::class)
                ->where('reference_id', $payment->payment_id)
                ->delete();

            DB::commit();
            return back()->with('success', 'Pembayaran telah ditolak.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal tolak kliring piutang: '.$e->getMessage());
            return back()->with('error', 'Gagal memproses: '.$e->getMessage());
        }
    }

    public function approvePurchasePayment(PurchaseOrderPayment $purchaseOrderPayment): RedirectResponse
    {
        return $this->processPurchaseApproval($purchaseOrderPayment);
    }
    
    private function processPurchaseApproval($payment) {
        if (!in_array($payment->status, ['pending_clearance', 'pending_verification'])) {
            return back()->with('error', 'Status pembayaran ini bukan pending.');
        }

        try {
            DB::beginTransaction();
            $payment->update(['status' => 'completed']);
            $payment->purchaseOrder->updatePaymentStatus();
            
            $apId = $this->accountingSettings->getAccountsPayableId();
            $bankId = $payment->companyBankAccount->chart_of_account_id;
            
            $this->accountingService->postJournal(
                "PO-PAY-" . $payment->id,
                now(),
                "Pembayaran PO (Approved)",
                [[$apId, $payment->amount]],
                [[$bankId, $payment->amount]],
                $payment,
                Auth::id()
            );

            DB::commit();
            return back()->with('success', 'Kliring hutang berhasil disetujui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    /**
     * Tolak Pembayaran Pembelian
     */
    public function rejectPurchasePayment(Request $request, PurchaseOrderPayment $purchaseOrderPayment): RedirectResponse
    {
        if (!in_array($purchaseOrderPayment->status, ['pending_clearance', 'pending_verification'])) {
            return back()->with('error', 'Status tidak valid.');
        }
        
        try {
            DB::beginTransaction();

            // Ambil alasan dari input Request
            $reason = $request->input('reason');
            $newNotes = $purchaseOrderPayment->notes ? $purchaseOrderPayment->notes . "\n\n" : '';
            $newNotes .= "[DITOLAK ADMIN] Alasan: " . $reason;

            $purchaseOrderPayment->update([
                'status' => 'failed',
                'notes' => $newNotes,
                'received_by_user_id' => Auth::id()
            ]);
            
            SupplierLedger::where('reference_type', PurchaseOrderPayment::class)
                ->where('reference_id', $purchaseOrderPayment->id)
                ->delete();
                
            DB::commit();
            return back()->with('success', 'Kliring hutang ditolak.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal tolak kliring hutang: '.$e->getMessage());
            return back()->with('error', 'Gagal memproses: '.$e->getMessage());
        }
    }
}