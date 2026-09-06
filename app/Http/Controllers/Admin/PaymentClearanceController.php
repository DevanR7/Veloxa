<?php

namespace App\Http\Controllers\Admin;

use App\Mail\PaymentReceivedNotification;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PurchaseOrderPayment;
use App\Models\BulkInvoicePayment;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\CompanyBankAccount;
use App\Models\User;
use App\Models\ClientLedger;
use App\Models\SupplierLedger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use Inertia\Inertia;
use Inertia\Response;

class PaymentClearanceController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-payment-clearance', only: ['index', 'approveInvoicePayment', 'approvePurchasePayment', 'approveBulkPayment']),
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

    public function index(Request $request): Response
    {
        $viewMode = $request->input('view', 'pending');
        $user = Auth::user(); 

        if ($viewMode === 'history') {
            $singleStatuses = ['completed', 'failed'];
            $bulkStatuses = ['approved', 'rejected', 'completed'];
        } else {
            $singleStatuses = ['pending_clearance', 'pending_verification'];
            $bulkStatuses = ['pending_verification', 'pending'];
        }

        $invoiceQuery = Payment::whereIn('status', $singleStatuses)
            ->with(['invoice.client', 'paymentMethod', 'companyBankAccount']);

        $bulkQuery = BulkInvoicePayment::whereIn('status', $bulkStatuses)
            ->with(['client', 'paymentMethod', 'companyBankAccount']);

        $purchaseQuery = PurchaseOrderPayment::whereIn('status', $singleStatuses)
            ->with(['purchaseOrder.supplier', 'paymentMethod', 'companyBankAccount']);

        if (!$user->isGlobal()) {
            $invoiceQuery->where('branch_id', $user->branch_id);
            $bulkQuery->where('branch_id', $user->branch_id);
            $purchaseQuery->whereHas('purchaseOrder', function($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }

        $invoicePayments = $invoiceQuery->orderBy('payment_date', 'desc')->get();
        $bulkPayments = $bulkQuery->orderBy('payment_date', 'desc')->get();
        $purchasePayments = $purchaseQuery->orderBy('payment_date', 'desc')->get();

        $formattedInvoices = $invoicePayments->map(function ($item) {
            return [
                'id' => $item->payment_id,
                'payment_number' => $item->reference_number ?? ('PAY-' . $item->payment_id),
                'date' => $item->payment_date ? $item->payment_date->format('Y-m-d') : null,
                'type' => 'single_invoice',
                'type_label' => 'Piutang (Single)',
                'party_name' => $item->invoice?->client?->client_name ?? '-',
                'amount' => $item->amount,
                'payment_method' => $item->paymentMethod?->name ?? 'Kas/Bank',
                'company_bank_account' => $item->companyBankAccount 
                    ? ($item->companyBankAccount->bank_name . ' - ' . $item->companyBankAccount->account_number . ' (' . $item->companyBankAccount->account_name . ')') 
                    : 'N/A',
                'proof_of_payment_url' => $item->proof_of_payment_path ? asset('storage/' . $item->proof_of_payment_path) : null,
                'reference_number' => $item->reference_number,
                'notes' => $item->notes,
                'status' => $item->status,
                'details' => ['invoice_number' => $item->invoice?->invoice_number],
                'created_at' => $item->created_at ? $item->created_at->toDateTimeString() : null,
            ];
        });

        $formattedBulks = $bulkPayments->map(function ($item) {
            return [
                'id' => $item->bulk_invoice_payment_id,
                'payment_number' => $item->payment_number,
                'date' => $item->payment_date ? $item->payment_date->format('Y-m-d') : null,
                'type' => 'bulk_invoice',
                'type_label' => 'Piutang Massal (Bulk)',
                'party_name' => $item->client?->client_name ?? '-',
                'amount' => $item->total_amount,
                'payment_method' => $item->paymentMethod?->name ?? 'Saldo Deposit',
                'company_bank_account' => $item->companyBankAccount 
                    ? ($item->companyBankAccount->bank_name . ' - ' . $item->companyBankAccount->account_number . ' (' . $item->companyBankAccount->account_name . ')') 
                    : 'N/A',
                'proof_of_payment_url' => $item->proof_of_payment_path ? asset('storage/' . $item->proof_of_payment_path) : null,
                'reference_number' => $item->reference_number,
                'notes' => $item->notes,
                'status' => $item->status,
                'details' => $item->details,
                'created_at' => $item->created_at ? $item->created_at->toDateTimeString() : null,
            ];
        });

        $formattedPurchases = $purchasePayments->map(function ($item) {
            return [
                'id' => $item->id,
                'payment_number' => $item->reference_number ?? ('PO-PAY-' . $item->id),
                'date' => $item->payment_date ? $item->payment_date->format('Y-m-d') : null,
                'type' => 'purchase_order',
                'type_label' => 'Hutang (Purchase)',
                'party_name' => $item->purchaseOrder?->supplier?->supplier_name ?? '-',
                'amount' => $item->amount,
                'payment_method' => $item->paymentMethod?->name ?? 'Kas/Bank',
                'company_bank_account' => $item->companyBankAccount 
                    ? ($item->companyBankAccount->bank_name . ' - ' . $item->companyBankAccount->account_number . ' (' . $item->companyBankAccount->account_name . ')') 
                    : 'N/A',
                'proof_of_payment_url' => $item->proof_of_payment_path ? asset('storage/' . $item->proof_of_payment_path) : null,
                'reference_number' => $item->reference_number,
                'notes' => $item->notes,
                'status' => $item->status,
                'details' => ['po_number' => $item->purchaseOrder?->po_number],
                'created_at' => $item->created_at ? $item->created_at->toDateTimeString() : null,
            ];
        });

        $combined = $formattedInvoices->concat($formattedBulks)->concat($formattedPurchases);
        $pendingPayments = $combined->sortByDesc('created_at')->values()->all();

        $companyBankAccounts = CompanyBankAccount::getAvailableBanks()->map(function($bank) {
            $accNum = $bank->account_number ? ' - ' . $bank->account_number : '';
            return [
                'company_bank_account_id' => $bank->company_bank_account_id,
                'display_label' => $bank->bank_name . $accNum . ' (' . $bank->account_name . ')'
            ];
        })->values()->all();

        return Inertia::render('PaymentClearance/Index', [
            'pendingPayments' => $pendingPayments,
            'viewMode' => $viewMode,
            'companyBankAccounts' => $companyBankAccounts
        ]);
    }

    public function approveInvoicePayment(Payment $payment): RedirectResponse
    {
        if (!in_array($payment->status, ['pending_clearance', 'pending_verification'])) {
            return back()->with('error', 'Status pembayaran ini tidak valid untuk disetujui.');
        }

        try {
            DB::beginTransaction();

            $payment->update(['status' => 'completed']);
            
            $invoice = $payment->invoice;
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

            // Kirim Email Kuitansi ke Klien secara background (queue)
            if ($invoice && $invoice->client->email) {
                try {
                    $settings = \App\Models\Setting::getAllSettings();
                    $pdfService = app(\App\Services\ReportPdfService::class);
                    $pdf = $pdfService->generateReceiptPdf($payment, $settings, 'single');
                    $pdfOutput = $pdf->Output('', 'S');
                    Mail::to($invoice->client->email)->queue(new PaymentReceivedNotification($payment, 'single', $pdfOutput));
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

    public function rejectInvoicePayment(Request $request, Payment $payment): RedirectResponse
    {
        if (!in_array($payment->status, ['pending_clearance', 'pending_verification'])) {
            return back()->with('error', 'Status pembayaran ini tidak valid untuk ditolak.');
        }

        try {
            DB::beginTransaction();

            $reason = $request->input('reason');
            $newNotes = $payment->notes ? $payment->notes . "\n\n" : '';
            $newNotes .= "[DITOLAK ADMIN] Alasan: " . $reason;

            $payment->update([
                'status' => 'failed',
                'notes' => $newNotes,
                'received_by_user_id' => Auth::id()
            ]);
            
            if ($payment->invoice) {
                $payment->invoice->updatePaymentStatus();
            }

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

    public function rejectPurchasePayment(Request $request, PurchaseOrderPayment $purchaseOrderPayment): RedirectResponse
    {
        if (!in_array($purchaseOrderPayment->status, ['pending_clearance', 'pending_verification'])) {
            return back()->with('error', 'Status tidak valid.');
        }
        
        try {
            DB::beginTransaction();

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

    public function approveBulkPayment(Request $request, BulkInvoicePayment $bulkInvoicePayment): RedirectResponse
    {
        if (!in_array($bulkInvoicePayment->status, ['pending_verification', 'pending'])) {
            return back()->with('error', 'Pembayaran massal ini sudah diproses atau status tidak valid.');
        }

        $validated = $request->validate([
            'company_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id'
        ]);

        if ($this->isDateClosed($bulkInvoicePayment->payment_date)) {
            return back()->with('error', 'Gagal: Tanggal pembayaran masuk periode tutup buku.');
        }

        DB::beginTransaction();
        try {
            $client = Client::lockForUpdate()->find($bulkInvoicePayment->client_id);
            
            $details = $bulkInvoicePayment->details ?? [];
            $invoiceIds = $details['invoice_ids'] ?? [];
            
            $invoices = Invoice::whereIn('invoice_id', $invoiceIds)
                ->lockForUpdate()
                ->orderBy('invoice_id', 'asc')
                ->get();

            $danaDariInput = round((float) $bulkInvoicePayment->total_amount, 2);
            $kreditAkanDigunakan = round((float) ($details['credit_amount_to_use'] ?? 0), 2);
            
            if ($kreditAkanDigunakan > 0 && $client->balance < $kreditAkanDigunakan) {
                $kreditAkanDigunakan = round($client->balance, 2);
            }

            $bankAccountId = $validated['company_bank_account_id'];
            $cashBankAccount = CompanyBankAccount::find($bankAccountId);
            
            $arAccountId = $this->accountingSettings->getAccountsReceivableId();
            $clientDepositAccountId = $this->accountingSettings->getClientDepositId();
            if (!$arAccountId || !$clientDepositAccountId) throw new \Exception("Akun AR/Deposit belum diatur.");
            if (!$cashBankAccount || !$cashBankAccount->chart_of_account_id) throw new \Exception("Akun Bank tidak valid.");

            $sisaKredit = $kreditAkanDigunakan;
            $sisaInput = $danaDariInput;
            $totalTerpakaiUntukInvoice = 0;

            $paymentMethodId = $details['payment_method_id'] ?? $bulkInvoicePayment->payment_method_id;

            foreach ($invoices as $invoice) {
                if ($sisaKredit <= 0.01 && $sisaInput <= 0.01) break;

                $paid = $invoice->payments()->where('status', 'completed')->sum('amount');
                $returns = $invoice->deductingReturns()->sum('total_amount');
                
                $invoice->load('adjustments');
                $totalAdj = $invoice->adjustments
                    ->where('is_calculation_adjustment', true)
                    ->reduce(function ($carry, $adj) {
                        return $carry + ($adj->type === 'debit_note' ? $adj->amount : -$adj->amount);
                    }, 0);

                $sisaTagihanInvoice = max(0, round(($invoice->total_amount + $totalAdj) - $paid - $returns, 2));

                if ($sisaTagihanInvoice <= 0.01) continue;

                $bayarDariKredit = min($sisaTagihanInvoice, $sisaKredit);
                $bayarDariKredit = round($bayarDariKredit, 2);
                $sisaTagihanInvoice = round($sisaTagihanInvoice - $bayarDariKredit, 2);

                $bayarDariInput = min($sisaTagihanInvoice, $sisaInput);
                $bayarDariInput = round($bayarDariInput, 2);

                $jumlahBayar = round($bayarDariKredit + $bayarDariInput, 2);

                if ($jumlahBayar <= 0.01) continue;

                $invoice->payments()->create([
                    'payment_number' => \App\Models\Payment::generateReceiptNumber($bulkInvoicePayment->payment_date, $invoice->branch_id),
                    'branch_id' => $invoice->branch_id,
                    'bulk_invoice_payment_id' => $bulkInvoicePayment->bulk_invoice_payment_id,
                    'payment_date' => $bulkInvoicePayment->payment_date,
                    'amount' => $jumlahBayar,
                    'payment_method_id' => $paymentMethodId,
                    'company_bank_account_id' => $bankAccountId,
                    'status' => 'completed', 
                    'received_by_user_id' => Auth::id(),
                    'notes' => 'Disetujui Bulk #' . $bulkInvoicePayment->payment_number,
                    'proof_of_payment_path' => $bulkInvoicePayment->proof_of_payment_path,
                    'reference_number' => $bulkInvoicePayment->reference_number
                ]);

                $invoice->updatePaymentStatus();
                
                $sisaKredit = round($sisaKredit - $bayarDariKredit, 2);
                $sisaInput = round($sisaInput - $bayarDariInput, 2);
                $totalTerpakaiUntukInvoice = round($totalTerpakaiUntukInvoice + $jumlahBayar, 2);
            }

            $depositTerpakai = round($kreditAkanDigunakan - $sisaKredit, 2);
            $sisaInputTotal = round($sisaInput, 2); 
            
            if ($depositTerpakai > 0) {
                ClientLedger::create([
                    'client_id' => $client->client_id,
                    'reference_type' => BulkInvoicePayment::class,
                    'reference_id' => $bulkInvoicePayment->bulk_invoice_payment_id,
                    'transaction_date' => $bulkInvoicePayment->payment_date,
                    'type' => 'debit',
                    'amount' => -$depositTerpakai,
                    'status' => 'available',
                    'description' => 'Digunakan untuk Bulk #' . $bulkInvoicePayment->payment_number . ' (Approved)',
                    'user_id' => Auth::id(),
                ]);
            }

            if ($sisaInputTotal > 0.01) {
                ClientLedger::create([
                    'client_id' => $client->client_id,
                    'reference_type' => BulkInvoicePayment::class,
                    'reference_id' => $bulkInvoicePayment->bulk_invoice_payment_id,
                    'transaction_date' => $bulkInvoicePayment->payment_date,
                    'type' => 'credit',
                    'amount' => $sisaInputTotal,
                    'status' => 'available',
                    'description' => 'Kelebihan dana Bulk #' . $bulkInvoicePayment->payment_number,
                    'user_id' => Auth::id(),
                ]);
            }

            $bulkInvoicePayment->update([
                'status' => 'approved',
                'approved_by_user_id' => Auth::id(),
                'approved_at' => now(),
                'company_bank_account_id' => $bankAccountId,
            ]);

            $journalGroupId = "BULK-" . $bulkInvoicePayment->bulk_invoice_payment_id;
            $description = "Persetujuan Bulk #" . $bulkInvoicePayment->payment_number . " (" . $client->client_name . ")";
            
            $debitEntries = [];
            $creditEntries = [];

            if ($danaDariInput > 0) {
                $debitEntries[] = [$cashBankAccount->chart_of_account_id, $danaDariInput, "Masuk Bank (Verified)"];
            }
            if ($depositTerpakai > 0) {
                $debitEntries[] = [$clientDepositAccountId, $depositTerpakai, "Potong Deposit"];
            }

            if ($totalTerpakaiUntukInvoice > 0) {
                $creditEntries[] = [$arAccountId, $totalTerpakaiUntukInvoice, "Pelunasan AR"];
            }
            if ($sisaInputTotal > 0) {
                $creditEntries[] = [$clientDepositAccountId, $sisaInputTotal, "Overpayment (Deposit)"];
            }
            
            $this->accountingService->postJournal(
                $journalGroupId,
                $bulkInvoicePayment->payment_date,
                $description,
                $debitEntries,
                $creditEntries,
                $bulkInvoicePayment,
                Auth::id()
            );

            DB::commit();

            if ($client->email) {
                try {
                    $settings = \App\Models\Setting::getAllSettings();
                    $pdfService = app(\App\Services\ReportPdfService::class);
                    $pdf = $pdfService->generateReceiptPdf($bulkInvoicePayment, $settings, 'bulk');
                    $pdfOutput = $pdf->Output('', 'S');
                    Mail::to($client->email)->queue(new PaymentReceivedNotification($bulkInvoicePayment, 'bulk', $pdfOutput));
                } catch (\Exception $e) {
                    Log::error("Gagal mengirim email kuitansi (Manual Bulk): " . $e->getMessage());
                }
            }

            return back()->with('success', 'Bulk #' . $bulkInvoicePayment->payment_number . ' berhasil disetujui & Kuitansi dikirim.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menyetujui bulk payment: ' . $e->getMessage() . " on line " . $e->getLine());
            return back()->with('error', 'Gagal menyetujui bulk: ' . $e->getMessage());
        }
    }

    public function rejectBulkPayment(BulkInvoicePayment $bulkInvoicePayment, Request $request): RedirectResponse
    {
        if (!in_array($bulkInvoicePayment->status, ['pending_verification', 'pending'])) {
            return back()->with('error', 'Pembayaran massal ini sudah diproses.');
        }

        $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $bulkInvoicePayment->update([
                'status' => 'rejected',
                'rejected_by_user_id' => Auth::id(),
                'rejected_at' => now(),
                'rejection_reason' => $request->reason,
            ]);

            DB::commit();
            return back()->with('success', 'Bulk #' . $bulkInvoicePayment->payment_number . ' berhasil ditolak.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menolak bulk payment: ' . $e->getMessage());
            return back()->with('error', 'Gagal menolak bulk payment: ' . $e->getMessage());
        }
    }
}
