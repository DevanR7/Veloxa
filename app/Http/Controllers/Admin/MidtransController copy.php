<?php

namespace App\Http\Controllers\Admin;

use App\Mail\PaymentReceivedNotification;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\SalesInvoice;
use App\Models\PaymentGatewayCallback;
use App\Models\ClientLedger;
use App\Models\BulkSalesPayment;
use App\Models\PaymentMethod;
use App\Models\CompanyBankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Notification;
use Exception;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;

class MidtransController extends Controller
{
    public function __construct()
    {
        // Konfigurasi Midtrans Global
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = config('midtrans.is_sanitized');
        Config::$is3ds = config('midtrans.is_3ds');
    }

    /**
     * PUBLIC WEBHOOK: Menerima notifikasi otomatis dari Server Midtrans.
     * Endpoint ini dipanggil oleh Midtrans, bukan oleh User.
     */
    public function callback(Request $request)
{
    // 1. Ambil data mentah dari request, bukan lewat class Notification()
    $data = $request->all();
    
    // Pastikan field utama ada
    if (!isset($data['order_id']) || !isset($data['status_code']) || !isset($data['gross_amount']) || !isset($data['signature_key'])) {
        Log::error('Midtrans Callback: Missing parameters');
        return response()->json(['message' => 'Missing parameters'], 400);
    }

    // 2. Verifikasi Signature secara manual (Sangat Penting untuk Keamanan)
    $serverKey = config('midtrans.server_key');
    $input = $data['order_id'] . $data['status_code'] . $data['gross_amount'] . $serverKey;
    $signature = hash("sha512", $input);

    if ($signature !== $data['signature_key']) {
        Log::warning("Invalid Signature for Order ID: " . $data['order_id']);
        return response()->json(['message' => 'Invalid Signature'], 403);
    }

    // 3. Masukkan data ke variabel standar agar kode bawahnya tidak perlu banyak berubah
    // Kita buat object palsu agar method di bawah tetap bekerja atau ubah kodenya
    $notification = (object) $data;

    $rawOrderId = $notification->order_id;

    if (str_starts_with($rawOrderId, 'BULK-')) {
        $this->handleBulkCallback($notification);
    } else {
        $this->handleSingleCallback($notification);
    }

    return response()->json(['message' => 'OK']);
}

    private function handleSingleCallback($notification)
    {
        $accountingService = app(AccountingService::class);
        $accountingSettings = app(AccountingSettingService::class);

        $transactionStatus = $notification->transaction_status;
        $rawOrderId = $notification->order_id;
        $transactionId = $notification->transaction_id;
        $grossAmount = (float) $notification->gross_amount; 
        $paymentType = $notification->payment_type;

        $invoiceId = 0;
        $creditUsed = 0;
        
        if (preg_match('/^INV-(\d+)-T\d+-C([\d\.]+)$/', $rawOrderId, $matches)) {
            $invoiceId = $matches[1];
            $creditUsed = (float) $matches[2];
        } else {
            $parts = explode('-', $rawOrderId);
            if(count($parts) >= 2 && is_numeric($parts[1])) {
                 $invoiceId = $parts[1];
            }
        }

        $totalPaymentAmount = round($grossAmount + $creditUsed, 2);
        
        $paymentId = null;

        DB::transaction(function () use ($invoiceId, $transactionId, $transactionStatus, $grossAmount, $creditUsed, $totalPaymentAmount, $accountingService, $accountingSettings, $notification, $paymentType, &$paymentId) {
            
            $invoice = SalesInvoice::lockForUpdate()->find($invoiceId);
            
            if (!$invoice) {
                Log::warning("Invoice ID $invoiceId not found via Midtrans Callback.");
                return;
            }

            if (Payment::where('transaction_id', $transactionId)->exists()) {
                return; 
            }

            PaymentGatewayCallback::create([
                'invoice_id' => $invoice->invoice_id,
                'vendor_transaction_id' => $transactionId,
                'status' => $transactionStatus,
                'amount' => $grossAmount,
                'payment_type' => $paymentType,
                'raw_response' => (array) $notification
            ]);

            if (in_array($transactionStatus, ['capture', 'settlement'])) {
                
                $gatewayAccountId = $accountingSettings->getGatewayAccountId();
                $arAccountId = $accountingSettings->getAccountsReceivableId();
                $depositAccountId = $accountingSettings->getClientDepositId();
                
                $gatewayBank = CompanyBankAccount::where('chart_of_account_id', $gatewayAccountId)->first();
                $gatewayMethod = PaymentMethod::where('type', 'gateway')->first();

                if (!$gatewayBank || !$gatewayAccountId) {
                    throw new Exception("Setup Gateway Bank / COA belum benar di sistem Admin.");
                }

                $payment = Payment::create([
                    'branch_id' => $invoice->branch_id, 
                    'invoice_id' => $invoice->invoice_id,
                    'payment_date' => now(),
                    'amount' => $totalPaymentAmount, 
                    'payment_method_id' => $gatewayMethod->payment_method_id ?? null,
                    'company_bank_account_id' => $gatewayBank->company_bank_account_id,
                    'transaction_id' => $transactionId,
                    'status' => 'completed', 
                    'notes' => "Midtrans Auto: Gateway Rp ".number_format($grossAmount)." + Credit Rp ".number_format($creditUsed),
                ]);
                $paymentId = $payment->payment_id;

                if ($creditUsed > 0) {
                    ClientLedger::create([
                        // FIX: 'branch_id' DIHAPUS DARI SINI
                        'client_id' => $invoice->client_id,
                        'sales_invoice_id' => $invoice->invoice_id,
                        'reference_type' => SalesInvoice::class,
                        'reference_id' => $invoice->invoice_id,
                        'transaction_date' => now(),
                        'type' => 'debit',
                        'amount' => -$creditUsed,
                        'status' => 'available',
                        'description' => 'Pembayaran Inv #' . $invoice->invoice_number . ' (Partial Midtrans)',
                        'user_id' => null 
                    ]);
                }

                $journalGroupId = "PAY-" . $payment->payment_id;
                
                $debitEntries = [];
                if ($grossAmount > 0) {
                    $debitEntries[] = [$gatewayAccountId, $grossAmount, "Masuk Gateway (Midtrans)"];
                }
                if ($creditUsed > 0) {
                    $debitEntries[] = [$depositAccountId, $creditUsed, "Potong Deposit Klien"];
                }

                $creditEntries = [[$arAccountId, $totalPaymentAmount, "Pelunasan Inv #" . $invoice->invoice_number]];

                $accountingService->postJournal($journalGroupId, now(), "Pembayaran Midtrans Inv #".$invoice->invoice_number, $debitEntries, $creditEntries, $payment);

                $invoice->updatePaymentStatus();
                $invoice->update(['pending_snap_token' => null]);
            }
            elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'])) {
                $invoice->update(['pending_snap_token' => null]);
            }
        });
        $payment = Payment::find($paymentId);
        if ($payment && $payment->status === 'completed') {
            $invoice = $payment->salesInvoice;
            if ($invoice && $invoice->client && $invoice->client->email) {
                try {
                    Mail::to($invoice->client->email)->queue(new \App\Mail\PaymentReceivedNotification($payment, 'single'));
                } catch (\Exception $e) {
                    Log::error("Gagal kirim email Single Midtrans: " . $e->getMessage());
                }
            }
        }
    }

    private function handleBulkCallback($notification)
    {
        $accountingService = app(AccountingService::class);
        $accountingSettings = app(AccountingSettingService::class);

        $transactionStatus = $notification->transaction_status;
        $rawOrderId = $notification->order_id;
        $transactionId = $notification->transaction_id;
        $grossAmount = (float) $notification->gross_amount;
        $paymentType = $notification->payment_type;

        $bulkId = 0;
        $creditUsed = 0;
        if (preg_match('/^BULK-(\d+)-T\d+-C([\d\.]+)$/', $rawOrderId, $matches)) {
            $bulkId = $matches[1];
            $creditUsed = (float) $matches[2];
        } else {
            return; 
        }

        $totalPaymentAmount = round($grossAmount + $creditUsed, 2);

        DB::transaction(function () use ($bulkId, $transactionId, $transactionStatus, $grossAmount, $creditUsed, $totalPaymentAmount, $accountingService, $accountingSettings, $notification) {
            
            $bulkPayment = BulkSalesPayment::lockForUpdate()->find($bulkId);
            
            if (!$bulkPayment || $bulkPayment->status === 'completed') return;

            PaymentGatewayCallback::create([
                'invoice_id' => null, 
                'vendor_transaction_id' => $transactionId,
                'status' => $transactionStatus,
                'amount' => $grossAmount,
                'payment_type' => $notification->payment_type,
                'raw_response' => (array) $notification
            ]);

            if (in_array($transactionStatus, ['capture', 'settlement'])) {
                
                $gatewayAccountId = $accountingSettings->getGatewayAccountId();
                $arAccountId = $accountingSettings->getAccountsReceivableId();
                $depositAccountId = $accountingSettings->getClientDepositId();
                
                $gatewayBank = CompanyBankAccount::where('chart_of_account_id', $gatewayAccountId)->first();
                $gatewayMethod = PaymentMethod::where('type', 'gateway')->first();

                if (!$gatewayBank || !$gatewayAccountId) throw new Exception("Setup Gateway Bank salah.");

                $bulkPayment->update([
                    'status' => 'completed',
                    'payment_method_id' => $gatewayMethod->payment_method_id ?? null,
                    'company_bank_account_id' => $gatewayBank->company_bank_account_id ?? null,
                    'notes' => $bulkPayment->notes . " | Midtrans TX: $transactionId",
                ]);

                $invoiceIds = $bulkPayment->details['invoice_ids'] ?? [];
                $invoices = SalesInvoice::whereIn('invoice_id', $invoiceIds)
                    ->lockForUpdate()
                    ->orderBy('due_date', 'asc')
                    ->get();

                if ($creditUsed > 0) {
                    ClientLedger::create([
                        // FIX: 'branch_id' DIHAPUS DARI SINI
                        'client_id' => $bulkPayment->client_id,
                        'reference_type' => BulkSalesPayment::class,
                        'reference_id' => $bulkPayment->bulk_sales_payment_id,
                        'transaction_date' => now(),
                        'type' => 'debit',
                        'amount' => -$creditUsed,
                        'status' => 'available',
                        'description' => 'Digunakan untuk Bulk Payment #' . $bulkPayment->payment_number,
                        'user_id' => null
                    ]);
                }

                $danaTersisa = $totalPaymentAmount;
                $totalAllocatedAR = 0;

                foreach ($invoices as $inv) {
                    if ($danaTersisa <= 0.01) break;

                    $sisaTagihan = $inv->remaining_balance;
                    if ($sisaTagihan <= 0.01) continue;

                    $bayarIni = min($sisaTagihan, $danaTersisa);
                    $bayarIni = round($bayarIni, 2);

                    $inv->payments()->create([
                        'branch_id' => $inv->branch_id, 
                        'bulk_sales_payment_id' => $bulkPayment->bulk_sales_payment_id,
                        'payment_date' => now(),
                        'amount' => $bayarIni,
                        'payment_method_id' => $gatewayMethod->payment_method_id ?? null,
                        'company_bank_account_id' => $gatewayBank->company_bank_account_id ?? null,
                        'status' => 'completed',
                        'transaction_id' => $transactionId,
                        'notes' => 'Auto-allocated Bulk #' . $bulkPayment->payment_number,
                    ]);

                    $inv->updatePaymentStatus();
                    $inv->update(['pending_snap_token' => null]); 

                    $danaTersisa -= $bayarIni;
                    $totalAllocatedAR += $bayarIni;
                }

                if ($danaTersisa > 0.01) {
                    ClientLedger::create([
                        // FIX: 'branch_id' DIHAPUS DARI SINI
                        'client_id' => $bulkPayment->client_id,
                        'reference_type' => BulkSalesPayment::class,
                        'reference_id' => $bulkPayment->bulk_sales_payment_id,
                        'transaction_date' => now(),
                        'type' => 'credit',
                        'amount' => $danaTersisa,
                        'status' => 'available',
                        'description' => 'Kelebihan dana Bulk #' . $bulkPayment->payment_number,
                        'user_id' => null
                    ]);
                }

                $journalGroupId = "BULK-" . $bulkPayment->bulk_sales_payment_id;
                $debitEntries = [];
                $creditEntries = [];

                if ($grossAmount > 0) $debitEntries[] = [$gatewayAccountId, $grossAmount, "Masuk Gateway (Bulk)"];
                if ($creditUsed > 0) $debitEntries[] = [$depositAccountId, $creditUsed, "Potong Deposit (Bulk)"];

                if ($totalAllocatedAR > 0) $creditEntries[] = [$arAccountId, $totalAllocatedAR, "Pelunasan AR (Bulk)"];
                if ($danaTersisa > 0) $creditEntries[] = [$depositAccountId, $danaTersisa, "Overpayment (Bulk)"];

                $accountingService->postJournal($journalGroupId, now(), "Pembayaran Midtrans Bulk", $debitEntries, $creditEntries, $bulkPayment);
            }
        });
        // SUNTIKKAN PENGIRIMAN EMAIL DI SINI (SETELAH TRANSAKSI DATABASE SELESAI & AMAN)
        $bulkPayment = BulkSalesPayment::find($bulkId); // Tarik ulang data segar
        if ($bulkPayment && $bulkPayment->status === 'completed') {
            if ($bulkPayment->client && $bulkPayment->client->email) {
                try {
                    Mail::to($bulkPayment->client->email)->queue(new \App\Mail\PaymentReceivedNotification($bulkPayment, 'bulk'));
                } catch (\Exception $e) {
                    Log::error("Gagal kirim email Bulk Midtrans: " . $e->getMessage());
                }
            }
        }
    }
}