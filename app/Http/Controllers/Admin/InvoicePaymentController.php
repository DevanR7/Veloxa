<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\ClientLedger;
use App\Models\PaymentMethod;
use App\Models\CompanyBankAccount;
use App\Models\Client;
use App\Models\GeneralLedger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Admin\PaymentClearanceController;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use Midtrans\Snap;
use Midtrans\Config;
use Exception;

class InvoicePaymentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:create-single-payments', only: ['store']),
            new Middleware('can:create-single-payments', only: ['processRefund', 'cancelRefund', 'approve']),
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

    public function store(Request $request, Invoice $invoice): RedirectResponse
    {
        $request->merge(['use_credit' => $request->boolean('use_credit')]);
        
        $inputAmount = $request->input('amount'); 
        $useCredit = $request->input('use_credit');

        $rules = [
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0',
            'payment_method_id' => [
                Rule::requiredIf(fn() => $inputAmount > 0),
                'nullable', 'exists:payment_methods,payment_method_id',
            ],
            'company_bank_account_id' => [
                Rule::requiredIf(fn() => $inputAmount > 0),
                'nullable', 'exists:company_bank_accounts,company_bank_account_id',
            ],
            'exchange_rate' => 'nullable|numeric|min:0.000001',
            'notes' => 'nullable|string',
        ];

        if ($inputAmount > 0 && $request->filled('payment_method_id')) {
            $paymentMethod = PaymentMethod::find($request->input('payment_method_id'));
            $config = $paymentMethod->internal_input_config ?? 'none';
            
            $rules['proof_of_payment'] = in_array($config, ['proof_only', 'proof_and_reference']) 
                ? 'required|image|mimes:jpeg,png,jpg|max:2048' : 'nullable|image|mimes:jpeg,png,jpg|max:2048';
            $rules['reference_number'] = in_array($config, ['reference_only', 'proof_and_reference']) 
                ? 'required|string|max:255' : 'nullable|string|max:255';
        }

        $validated = $request->validate($rules);

        if ($this->isDateClosed($request->payment_date)) {
            return back()->with('error', 'Gagal: Tanggal masuk periode tutup buku.')->withInput();
        }

        DB::beginTransaction();
        try {
            $invoiceLocked = Invoice::lockForUpdate()->find($invoice->invoice_id);
            $client = Client::lockForUpdate()->find($invoiceLocked->client_id);
            $sisaTagihan = $invoiceLocked->real_remaining_balance; 

            if ($sisaTagihan <= 0) throw new \Exception("Invoice sudah lunas.");

            $creditUsed = 0;
            if ($useCredit && $client->balance > 0) {
                $creditUsed = min($client->balance, $sisaTagihan);
            }
            
            $cashUsed = 0;
            $depositOverpay = 0;
            if ($inputAmount > 0) {
                $remainingAfterCredit = max(0, $sisaTagihan - $creditUsed);
                
                if ($inputAmount >= $remainingAfterCredit) {
                    $cashUsed = $remainingAfterCredit;
                    $depositOverpay = $inputAmount - $remainingAfterCredit;
                } else {
                    $cashUsed = $inputAmount;
                }
            }

            if ($creditUsed <= 0 && $cashUsed <= 0 && $depositOverpay <= 0) {
                throw new \Exception("Tidak ada nominal pembayaran yang valid.");
            }

            if ($creditUsed > 0) {
                $this->processDepositPayment($invoiceLocked, $client, $creditUsed, $validated['payment_date']);
            }

            if ($cashUsed > 0 || $depositOverpay > 0) {
                $this->processCashPayment(
                    $invoiceLocked, 
                    $client, 
                    $cashUsed, 
                    $depositOverpay, 
                    $validated, 
                    $request->file('proof_of_payment')
                );
            }

            $invoiceLocked->updatePaymentStatus();
            DB::commit();

            // Kirim Email Kuitansi jika email klien tersedia dan pembayaran selesai (bukan pending)
            $lastPayment = $invoiceLocked->payments()->latest('payment_id')->first();
            if ($lastPayment && $lastPayment->status === 'completed' && $invoiceLocked->client->email) {
                $settings = \App\Models\Setting::getAllSettings();
                $pdfService = app(\App\Services\ReportPdfService::class);
                $pdf = $pdfService->generateReceiptPdf($lastPayment, $settings, 'single');
                $pdfOutput = $pdf->Output('', 'S');
                \Illuminate\Support\Facades\Mail::to($invoiceLocked->client->email)->queue(new \App\Mail\PaymentReceivedNotification($lastPayment, 'single', $pdfOutput));
            }

            return back()->with('success', 'Pembayaran berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment Error: ' . $e->getMessage());
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    private function processDepositPayment(Invoice $invoice, Client $client, $amount, $date)
    {
        $payment = $invoice->payments()->create([
            'payment_number' => Payment::generateReceiptNumber($date, $invoice->branch_id),
            'branch_id' => $invoice->branch_id, // SUNTIKAN BRANCH_ID
            'amount' => $amount,
            'payment_date' => $date,
            'payment_method_id' => null, 
            'status' => 'completed',
            'notes' => 'Pembayaran via Saldo Deposit',
            'received_by_user_id' => Auth::id(),
        ]);

        ClientLedger::create([
            'client_id' => $client->client_id,
            'reference_type' => Payment::class,
            'reference_id' => $payment->payment_id,
            'transaction_date' => $date,
            'type' => 'debit',
            'amount' => -$amount,
            'status' => 'available',
            'description' => 'Potong Deposit Inv #' . $invoice->invoice_number,
            'user_id' => Auth::id(),
        ]);

        $arAcc = $this->accountingSettings->getAccountsReceivableId();
        $depAcc = $this->accountingSettings->getClientDepositId();

        if ($arAcc && $depAcc) {
            $this->accountingService->postJournal(
                "PAY-DEP-" . $payment->payment_id,
                $date,
                "Bayar Deposit Inv #" . $invoice->invoice_number,
                [[ $depAcc, $amount, "Potong Deposit" ]], 
                [[ $arAcc, $amount, "Pelunasan Piutang" ]], 
                $payment,
                Auth::id()
            );
        }
    }

    private function processCashPayment(Invoice $invoice, Client $client, $cashUsed, $overpay, $data, $file)
    {
        $totalInput = $cashUsed + $overpay;
        if ($totalInput <= 0) return;

        $path = $file ? $file->store('payment_proofs', \App\Support\PrivateStorage::DISK) : null;

        $pm = PaymentMethod::find($data['payment_method_id']);
        $status = ($pm && $pm->internal_status_default == 'pending_verification') ? 'pending_verification' : 'completed';

        $payment = $invoice->payments()->create([
            'payment_number' => Payment::generateReceiptNumber($data['payment_date'], $invoice->branch_id),
            'branch_id' => $invoice->branch_id, // SUNTIKAN BRANCH_ID
            'amount' => $totalInput, 
            'payment_date' => $data['payment_date'],
            'payment_method_id' => $data['payment_method_id'],
            'company_bank_account_id' => $data['company_bank_account_id'],
            'status' => $status,
            'notes' => $data['notes'] . ($overpay > 0 ? " (Inc. Overpay ".number_format($overpay).")" : ""),
            'received_by_user_id' => Auth::id(),
            'proof_of_payment_path' => $path,
            'reference_number' => $data['reference_number'] ?? null,
            'exchange_rate' => $data['exchange_rate'] ?? 1.0,
        ]);

        if ($overpay > 0) {
            ClientLedger::create([
                'client_id' => $client->client_id,
                'reference_type' => Payment::class,
                'reference_id' => $payment->payment_id,
                'transaction_date' => $data['payment_date'],
                'type' => 'credit',
                'amount' => $overpay,
                'status' => ($status == 'completed' ? 'available' : 'pending'),
                'description' => 'Overpayment Inv #' . $invoice->invoice_number,
                'user_id' => Auth::id(),
            ]);
        }

        if ($status == 'completed') {
            $arAcc = $this->accountingSettings->getAccountsReceivableId();
            $bankAcc = CompanyBankAccount::find($data['company_bank_account_id']);
            $depAcc = $this->accountingSettings->getClientDepositId();
            $forexAcc = $this->accountingSettings->getForexGainLossId();

            if ($bankAcc && $bankAcc->chart_of_account_id && $arAcc) {
                // Konversi ke IDR berdasarkan Exchange Rate pembayaran
                $paymentExchangeRate = $data['exchange_rate'] ?? 1.0;
                $invoiceExchangeRate = $invoice->exchange_rate ?? 1.0;
                
                $totalInputIDR = $totalInput * $paymentExchangeRate;
                $cashUsedIDRBank = $cashUsed * $paymentExchangeRate;
                $cashUsedIDRAR = $cashUsed * $invoiceExchangeRate;
                $overpayIDR = $overpay * $paymentExchangeRate;
                
                // Selisih kurs = (Nilai Uang Diterima di Bank untuk pelunasan) - (Nilai Piutang yang dihapus)
                $forexGainLoss = $cashUsedIDRBank - $cashUsedIDRAR;

                $debits = [[ $bankAcc->chart_of_account_id, $totalInputIDR, "Masuk Bank (Tukar ke Base)" ]];
                $credits = [];
                
                if ($cashUsed > 0) {
                    $credits[] = [$arAcc, $cashUsedIDRAR, "Pelunasan Inv (Kurs Awal)"];
                }
                if ($overpay > 0 && $depAcc) {
                    $credits[] = [$depAcc, $overpayIDR, "Deposit Overpay (Kurs Bayar)"];
                }
                
                // Jurnal Selisih Kurs
                if ($forexGainLoss > 0 && $forexAcc) {
                    $credits[] = [$forexAcc, abs($forexGainLoss), "Laba Selisih Kurs"];
                } elseif ($forexGainLoss < 0 && $forexAcc) {
                    $debits[] = [$forexAcc, abs($forexGainLoss), "Rugi Selisih Kurs"];
                }

                $this->accountingService->postJournal(
                    "PAY-" . $payment->payment_id,
                    $data['payment_date'],
                    "Pembayaran Inv #" . $invoice->invoice_number,
                    $debits,
                    $credits,
                    $payment,
                    Auth::id()
                );
            }
        }
    }

    public function generateGatewayLink(Request $request, Invoice $invoice)
    {
        // Cek token yang masih aktif (DIHAPUS untuk menghindari bug 'Payment Successful' akibat webhook telat/gagal masuk)

        $request->validate([
            'use_credit' => 'boolean',
            'payment_method_id' => 'required|exists:payment_methods,payment_method_id',
            'custom_amount' => 'nullable|numeric|min:0'
        ]);
        
        $paymentMethod = PaymentMethod::find($request->payment_method_id);
        $useCredit = $request->boolean('use_credit');
        
        $sisaTagihan = $invoice->real_remaining_balance;
        $clientBalance = $invoice->client->balance;
        
        $creditToUse = 0;
        if ($useCredit && $clientBalance > 0) {
            $creditToUse = min($clientBalance, $sisaTagihan);
        }

        $maxGrossAmount = round($sisaTagihan - $creditToUse);
        $customAmount = $request->input('custom_amount');
        
        if ($customAmount !== null && $customAmount > 0) {
            $grossAmount = min(round($customAmount), $maxGrossAmount);
        } else {
            $grossAmount = $maxGrossAmount;
        }

        if ($grossAmount <= 0) {
            return response()->json(['status' => 'full_credit', 'message' => 'Tagihan lunas dengan deposit. Silakan gunakan pembayaran manual.']);
        }
        if ($grossAmount < 1000) {
            return response()->json(['status' => 'error', 'message' => 'Sisa tagihan kurang dari Rp 1.000, tidak bisa via Gateway.'], 422);
        }

        try {
            $gateway = \App\Services\PaymentGatewayFactory::make($paymentMethod->gateway_provider);
            $response = $gateway->createTransaction($invoice, $grossAmount, $creditToUse);

            return response()->json($response);

        } catch (Exception $e) {
            Log::error("Gateway Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Gateway Error: ' . $e->getMessage()], 500);
        }
    }

    public function processRefund(Request $request, Invoice $invoice): \Illuminate\Http\RedirectResponse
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

        $availableToRefund = $invoice->available_overpayment; 
        
        if ($availableToRefund <= 0.01) {
            return back()->with('error', 'Tidak ada kelebihan bayar yang tersedia untuk direfund.');
        }

        if ($request->refund_amount > $availableToRefund) {
            return back()->with('error', 'Nominal refund melebihi batas sisa uang yang bisa dikembalikan.');
        }

        $clientDepositAccountId = $this->accountingSettings->getClientDepositId();
        $bankAccount = \App\Models\CompanyBankAccount::find($request->company_bank_account_id);

        if (!$clientDepositAccountId || !$bankAccount->chart_of_account_id) {
            return back()->with('error', 'Konfigurasi Akun COA (Deposit Klien/Bank) belum lengkap di Pengaturan.');
        }

        DB::beginTransaction();
        try {
            $invoice->increment('total_refunded', $request->refund_amount);
            
            $journalGroupId = "REFUND-INV-" . $invoice->invoice_number . "-" . time();
            
            $debitEntries = [[$clientDepositAccountId, $request->refund_amount, "Pencairan Deposit dari Inv #" . $invoice->invoice_number]];
            $creditEntries = [[$bankAccount->chart_of_account_id, $request->refund_amount, "Pengeluaran Uang Refund ke Klien"]];

            $this->accountingService->postJournal(
                $journalGroupId,
                $request->refund_date,
                "Pencairan Refund Tunai Inv #" . $invoice->invoice_number,
                $debitEntries,
                $creditEntries,
                $invoice,
                Auth::id()
            );

            \App\Models\ClientLedger::create([
                'client_id' => $invoice->client_id,
                'invoice_id' => $invoice->invoice_id,
                'reference_type' => Invoice::class,
                'reference_id' => $invoice->invoice_id,
                'transaction_date' => $request->refund_date,
                'type' => 'debit', 
                'amount' => -$request->refund_amount,
                'status' => 'available',
                'description' => 'Pencairan Tunai Refund Inv #' . $invoice->invoice_number,
                'user_id' => Auth::id(),
            ]);

            $invoice->updatePaymentStatus();

            DB::commit();
            return back()->with('success', 'Refund tunai berhasil diproses. Uang keluar dari kas perusahaan dan Saldo Klien telah terpotong.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal refund: ' . $e->getMessage());
        }
    }

    public function cancelRefund(Request $request, Invoice $invoice, $encodedJournalId): \Illuminate\Http\RedirectResponse
    {
        \Illuminate\Support\Facades\Gate::authorize('update', $invoice);
        
        $journalGroupId = base64_decode($encodedJournalId);

        if ($error = $this->checkTransactionLock(now(), $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        DB::beginTransaction();
        try {
            $refundEntry = GeneralLedger::where('journal_group_id', $journalGroupId)
                ->where('credit', '>', 0) 
                ->first();

            if (!$refundEntry) {
                throw new \Exception("Data refund tidak ditemukan. (" . $journalGroupId . ")");
            }

            $refundAmount = $refundEntry->credit;

            $this->reverseAndClearJournal($journalGroupId, "Reversal Refund Inv #" . $invoice->invoice_number, $invoice);

            \App\Models\ClientLedger::where('reference_type', Invoice::class)
                ->where('reference_id', $invoice->invoice_id)
                ->where('type', 'debit')
                ->where('description', 'like', '%Pencairan Tunai Refund%')
                ->delete();

            $invoice->decrement('total_refunded', $refundAmount);

            $invoice->updatePaymentStatus();

            DB::commit();
            return back()->with('success', 'Refund tunai berhasil dibatalkan. Uang dan Saldo Klien dikembalikan secara sistem.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan refund: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->paymentMethod && $payment->paymentMethod->type === 'gateway') {
            return back()->with('error', 'GAGAL: Pembayaran melalui Payment Gateway (Online) tidak dapat dihapus secara manual dari sistem.');
        }
        if ($payment->bulk_invoice_payment_id) {
            $bulkPayment = \App\Models\BulkInvoicePayment::find($payment->bulk_invoice_payment_id);
            if ($bulkPayment) {
                return app(BulkInvoicePaymentController::class)->destroy($request, $bulkPayment);
            }
        }
        
        $invoice = $payment->invoice;
        if ($invoice) {
            if ($invoice->total_refunded > 0) {
                return back()->with('error', 'GAGAL: Pembayaran tidak dapat dihapus karena Invoice ini sudah pernah dicairkan melalui Refund Tunai. Batalkan Refund terlebih dahulu.');
            }

            $paymentDeposit = ClientLedger::where('reference_type', Payment::class)
                ->where('reference_id', $payment->payment_id)
                ->where('type', 'credit')
                ->sum('amount');

            if ($paymentDeposit > 0.01 && $invoice->client->balance < $paymentDeposit) {
                return back()->with('error', 'GAGAL: Pembayaran ini tidak bisa dihapus karena uang kelebihan bayar (Deposit) dari transaksi ini sudah terpakai atau dicairkan. Saldo Klien saat ini tidak mencukupi untuk ditarik kembali.');
            }
        }

        $journalGroupId = "PAY-" . $payment->payment_id;

        if ($error = $this->checkTransactionLock($payment->payment_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }

        DB::beginTransaction();
        try {
            $cancelReason = $request->input('cancel_reason', 'Tidak ada alasan diberikan');
            $paymentAmount = $payment->amount;

            ClientLedger::where('reference_type', Payment::class)
                        ->where('reference_id', $payment->payment_id)
                        ->delete();

            if ($payment->status == 'completed') {
                $this->reverseAndClearJournal($journalGroupId, $payment);
            }

            $payment->delete();
            
            if ($invoice) {
                \App\Models\AuditLog::create([
                    'user_type'    => Auth::guard('web')->check() ? 'admin' : (Auth::guard('client')->check() ? 'client' : null),
                    'user_id'      => Auth::id(),
                    'action'       => 'deleted',
                    'subject_type' => Invoice::class,
                    'subject_id'   => $invoice->invoice_id,
                    'description'  => "Menghapus pembayaran sebesar Rp " . number_format($paymentAmount, 0, ',', '.') . ". Alasan: " . $cancelReason,
                    'ip_address'   => request()->ip(),
                ]);

                $invoice->updatePaymentStatus();
                $this->revalidateAutoDeposits($invoice); 
                $invoice->updatePaymentStatus(); 
            }

            DB::commit();
            return back()->with('success', 'Pembayaran berhasil dihapus. Saldo dan Tagihan telah disesuaikan ulang secara otomatis.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }

    private function revalidateAutoDeposits(Invoice $invoice)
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

        if (abs($delta) <= 0.01) return;

        $client = $invoice->client;
        if (!$client) return;

        $arId = $this->accountingSettings->getAccountsReceivableId();
        $depId = $this->accountingSettings->getClientDepositId();

        if ($delta < 0) {
            $reduceAmt = abs($delta);
            $ledger = ClientLedger::create([
                'client_id' => $client->client_id,
                'invoice_id' => $invoice->invoice_id,
                'reference_type' => Invoice::class,
                'reference_id' => $invoice->invoice_id,
                'transaction_date' => now(),
                'type' => 'debit', 
                'amount' => -$reduceAmt,
                'status' => 'available',
                'description' => 'System: Penarikan kembali overpayment (Imbas Hapus Pembayaran)',
                'user_id' => Auth::id()
            ]);

            $autoAdj = \App\Models\InvoiceAdjustment::create([
                'invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'adjustment_date' => now(),
                'type' => 'credit_note', 
                'amount' => $reduceAmt,
                'is_calculation_adjustment' => true, 
                'reason' => 'System: Pindah overpayment ke Deposit (Ledger ID: '.$ledger->ledger_id.')'
            ]);

            $this->accountingService->postJournal(
                "INV-ADJ-DEP-" . $autoAdj->adjustment_id, now(), "System: Reversal Overpayment",
                [[$depId, $reduceAmt, "Tarik Deposit Klien"]], [[$arId, $reduceAmt, "Kembali ke Piutang"]], $autoAdj, Auth::id()
            );
        } elseif ($delta > 0) {
             $ledger = ClientLedger::create([
                'client_id' => $client->client_id,
                'invoice_id' => $invoice->invoice_id,
                'reference_type' => Invoice::class, 
                'reference_id' => $invoice->invoice_id,
                'transaction_date' => now(),
                'type' => 'credit', 
                'amount' => $delta,
                'status' => 'available',
                'description' => 'System: Kelebihan bayar (Imbas Hapus Pembayaran)',
                'user_id' => Auth::id()
            ]);

            $autoAdj = \App\Models\InvoiceAdjustment::create([
                'invoice_id' => $invoice->invoice_id,
                'user_id' => Auth::id(),
                'adjustment_date' => now(),
                'type' => 'debit_note', 
                'amount' => $delta,
                'is_calculation_adjustment' => true, 
                'reason' => 'System: Pindah overpayment ke Deposit (Ledger ID: '.$ledger->ledger_id.')'
            ]);

            $this->accountingService->postJournal(
                "INV-ADJ-DEP-" . $autoAdj->adjustment_id, now(), "System: Overpayment to Deposit",
                [[$arId, $delta, "Pindah Piutang ke Deposit"]], [[$depId, $delta, "Deposit Klien"]], $autoAdj, Auth::id()
            );
        }
    }
    
    public function approve(Payment $payment): RedirectResponse
    {
        return app(PaymentClearanceController::class)->approveInvoicePayment($payment);
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        return app(PaymentClearanceController::class)->rejectInvoicePayment($request, $payment);
    }

    private function reverseAndClearJournal($journalGroupId, $paymentOrDescription, $referenceModel = null)
    {
        $entries = GeneralLedger::where('journal_group_id', $journalGroupId)->get();
        if ($entries->isEmpty()) return;

        $debitEntries = [];
        $creditEntries = [];

        foreach ($entries as $entry) {
            if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal"];
            if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal"];
        }

        if (!empty($debitEntries)) {
            if (is_string($paymentOrDescription) && $referenceModel) {
                // 3 arguments version (used in Refund Reversal)
                $description = $paymentOrDescription;
                $reference = $referenceModel;
                $journalPrefix = "REV-REF-";
                $id = $reference->invoice_id ?? $reference->id ?? rand(1000, 9999);
            } else {
                // 2 arguments version (used in Payment Reversal)
                $description = "Reversal Pembayaran";
                $reference = $paymentOrDescription;
                $journalPrefix = "PAY-REV-";
                $id = $reference->payment_id ?? $reference->id ?? rand(1000, 9999);
            }

            $this->accountingService->postJournal($journalPrefix . $id, now(), $description, $debitEntries, $creditEntries, $reference, Auth::id());
        }
    }
}
