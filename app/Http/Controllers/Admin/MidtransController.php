<?php

namespace App\Http\Controllers\Admin;

use App\Mail\PaymentReceivedNotification;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Invoice;
use App\Models\BulkInvoicePayment;
use App\Models\PaymentGatewayCallback;
use App\Models\ClientLedger;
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
        try {
            $notification = new Notification();
        } catch (Exception $e) {
            Log::error('Midtrans Payload Error: ' . $e->getMessage());
            return response()->json(['message' => 'Invalid Payload'], 400);
        }

        $input = $notification->order_id . $notification->status_code . $notification->gross_amount . config('midtrans.server_key');
        $signature = openssl_digest($input, 'sha512');

        if (!is_string($notification->signature_key) || !hash_equals($signature, $notification->signature_key)) {
            Log::warning("Invalid Signature for Order ID: " . $notification->order_id);
            return response()->json(['message' => 'Invalid Signature'], 403);
        }

        $rawOrderId = $notification->order_id;

        if (str_starts_with($rawOrderId, 'BULK-')) {
            $this->handleBulkCallback($notification);
        } else {
            $this->handleSingleCallback($notification);
        }

        return response()->json(['message' => 'OK']);
    }

    /**
     * SINKRONISASI MANUAL: Aktif mengecek status transaksi ke Midtrans API.
     * Dipanggil oleh admin dari UI ketika webhook gagal diterima (misal: di localhost).
     */
    public function syncGatewayStatus(Request $request, Invoice $invoice)
    {
        $orderId = $invoice->pending_snap_order_id ?? null;

        if (!$orderId) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada Order ID Gateway tersimpan. Silakan buat sesi pembayaran baru terlebih dahulu, lalu bayar, kemudian sinkronkan.'
            ], 422);
        }

        try {
            // Query status transaksi langsung ke Midtrans API menggunakan order_id
            $status = \Midtrans\Transaction::status($orderId);

            $transactionStatus = $status->transaction_status ?? null;
            $transactionId     = $status->transaction_id ?? null;
            $grossAmount       = (float) ($status->gross_amount ?? 0);
            $paymentType       = $status->payment_type ?? null;

            Log::info("Midtrans Sync Invoice #{$invoice->invoice_id}: order_id={$orderId}, status={$transactionStatus}");

            if (in_array($transactionStatus, ['settlement', 'capture'])) {
                // Cek apakah sudah pernah diproses
                if (Payment::where('transaction_id', $transactionId)->exists()) {
                    return response()->json([
                        'status' => 'already_processed',
                        'message' => 'Pembayaran ini sudah tercatat sebelumnya. Silakan refresh halaman.'
                    ]);
                }

                // Buat objek notification palsu agar bisa dipakai handleSingleCallback
                // Kita proses manual karena webhook tidak masuk
                $fakeNotification = (object) [
                    'order_id'          => $orderId,
                    'transaction_id'    => $transactionId,
                    'transaction_status'=> $transactionStatus,
                    'gross_amount'      => $grossAmount,
                    'payment_type'      => $paymentType,
                    'status_code'       => $status->status_code ?? '200',
                    'signature_key'     => '', // Tidak perlu validasi karena kita yang query
                ];
                $this->handleSingleCallback($fakeNotification);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Pembayaran berhasil disinkronkan! Status invoice telah diperbarui.',
                ]);

            } elseif ($transactionStatus === 'pending') {
                return response()->json([
                    'status'  => 'pending',
                    'message' => 'Pembayaran masih berstatus Pending di Midtrans. Silakan selesaikan pembayaran terlebih dahulu.'
                ]);

            } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'])) {
                $invoice->update(['pending_snap_token' => null, 'pending_snap_order_id' => null]);
                return response()->json([
                    'status'  => 'expired',
                    'message' => "Transaksi berstatus '{$transactionStatus}'. Sesi pembayaran telah dibersihkan. Silakan buat pembayaran baru."
                ]);

            } else {
                return response()->json([
                    'status'  => 'unknown',
                    'message' => "Status Midtrans: {$transactionStatus}. Tidak ada tindakan yang diperlukan."
                ]);
            }

        } catch (Exception $e) {
            // Midtrans melempar 404 jika transaksi tidak ditemukan
            if (str_contains($e->getMessage(), '404') || str_contains($e->getMessage(), 'Transaction doesn')) {
                return response()->json([
                    'status'  => 'not_found',
                    'message' => 'Transaksi tidak ditemukan di Midtrans. Kemungkinan belum ada pembayaran yang dilakukan untuk sesi ini.'
                ], 404);
            }
            Log::error("Midtrans Sync Error Invoice #{$invoice->invoice_id}: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Gagal menghubungi Midtrans. Silakan coba lagi atau periksa log server.'], 500);
        }
    }

    /**
     * SINKRONISASI MANUAL untuk BULK PAYMENT: Aktif mengecek status transaksi ke Midtrans API.
     */
    public function syncBulkGatewayStatus(Request $request, BulkInvoicePayment $bulkInvoicePayment)
    {
        $details = $bulkInvoicePayment->details ?? [];
        $orderId = $details['snap_order_id'] ?? null;

        if (!$orderId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak ada Order ID Gateway tersimpan untuk bulk payment ini.'
            ], 422);
        }

        if ($bulkInvoicePayment->status === 'completed') {
            return response()->json([
                'status'  => 'already_processed',
                'message' => 'Bulk payment ini sudah berstatus lunas. Silakan refresh halaman.'
            ]);
        }

        try {
            $status = \Midtrans\Transaction::status($orderId);

            $transactionStatus = $status->transaction_status ?? null;
            $transactionId     = $status->transaction_id ?? null;
            $grossAmount       = (float) ($status->gross_amount ?? 0);
            $paymentType       = $status->payment_type ?? null;

            Log::info("Midtrans Sync Bulk #{$bulkInvoicePayment->bulk_invoice_payment_id}: order_id={$orderId}, status={$transactionStatus}");

            if (in_array($transactionStatus, ['settlement', 'capture'])) {
                // Cek apakah sudah pernah diproses (cek di tabel payment_gateway_callbacks)
                if (\App\Models\PaymentGatewayCallback::where('vendor_transaction_id', $transactionId)->exists()) {
                    return response()->json([
                        'status'  => 'already_processed',
                        'message' => 'Pembayaran bulk ini sudah tercatat. Silakan refresh halaman.'
                    ]);
                }

                $fakeNotification = (object) [
                    'order_id'           => $orderId,
                    'transaction_id'     => $transactionId,
                    'transaction_status' => $transactionStatus,
                    'gross_amount'       => $grossAmount,
                    'payment_type'       => $paymentType,
                    'status_code'        => $status->status_code ?? '200',
                    'signature_key'      => '',
                ];
                $this->handleBulkCallback($fakeNotification);

                return response()->json([
                    'status'  => 'success',
                    'message' => 'Pembayaran massal berhasil disinkronkan! Status invoice telah diperbarui.',
                ]);

            } elseif ($transactionStatus === 'pending') {
                return response()->json([
                    'status'  => 'pending',
                    'message' => 'Pembayaran masih berstatus Pending. Silakan selesaikan pembayaran terlebih dahulu.'
                ]);

            } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'])) {
                // Hapus draft bulk payment yang gagal
                $bulkInvoicePayment->delete();
                return response()->json([
                    'status'  => 'expired',
                    'message' => "Transaksi berstatus '{$transactionStatus}'. Sesi pembayaran bulk telah dibersihkan."
                ]);

            } else {
                return response()->json([
                    'status'  => 'unknown',
                    'message' => "Status Midtrans: {$transactionStatus}."
                ]);
            }

        } catch (Exception $e) {
            if (str_contains($e->getMessage(), '404') || str_contains($e->getMessage(), 'Transaction doesn')) {
                return response()->json([
                    'status'  => 'not_found',
                    'message' => 'Transaksi tidak ditemukan di Midtrans. Belum ada pembayaran untuk sesi bulk ini.'
                ], 404);
            }
            Log::error("Midtrans Sync Bulk Error #{$bulkInvoicePayment->bulk_invoice_payment_id}: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => 'Gagal menghubungi Midtrans. Silakan coba lagi atau periksa log server.'], 500);
        }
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
            
            $invoice = Invoice::lockForUpdate()->find($invoiceId);
            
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
                        'invoice_id' => $invoice->invoice_id,
                        'reference_type' => Invoice::class,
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
            $invoice = $payment->invoice;
            if ($invoice && $invoice->client && $invoice->client->email) {
                try {
                    $settings = \App\Models\Setting::getAllSettings();
                    $pdfService = app(\App\Services\ReportPdfService::class);
                    $pdf = $pdfService->generateReceiptPdf($payment, $settings, 'single');
                    $pdfOutput = $pdf->Output('', 'S');
                    Mail::to($invoice->client->email)->queue(new \App\Mail\PaymentReceivedNotification($payment, 'single', $pdfOutput));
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
            
            $bulkPayment = BulkInvoicePayment::lockForUpdate()->find($bulkId);
            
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
                $invoices = Invoice::whereIn('invoice_id', $invoiceIds)
                    ->lockForUpdate()
                    ->orderBy('due_date', 'asc')
                    ->get();

                if ($creditUsed > 0) {
                    ClientLedger::create([
                        // FIX: 'branch_id' DIHAPUS DARI SINI
                        'client_id' => $bulkPayment->client_id,
                        'reference_type' => BulkInvoicePayment::class,
                        'reference_id' => $bulkPayment->bulk_invoice_payment_id,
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
                        'payment_number' => \App\Models\Payment::generateReceiptNumber(now(), $inv->branch_id),
                        'branch_id' => $inv->branch_id, 
                        'bulk_invoice_payment_id' => $bulkPayment->bulk_invoice_payment_id,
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
                        'reference_type' => BulkInvoicePayment::class,
                        'reference_id' => $bulkPayment->bulk_invoice_payment_id,
                        'transaction_date' => now(),
                        'type' => 'credit',
                        'amount' => $danaTersisa,
                        'status' => 'available',
                        'description' => 'Kelebihan dana Bulk #' . $bulkPayment->payment_number,
                        'user_id' => null
                    ]);
                }

                $journalGroupId = "BULK-" . $bulkPayment->bulk_invoice_payment_id;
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
        $bulkPayment = BulkInvoicePayment::find($bulkId); // Tarik ulang data segar
        if ($bulkPayment && $bulkPayment->status === 'completed') {
            if ($bulkPayment->client && $bulkPayment->client->email) {
                try {
                    $settings = \App\Models\Setting::getAllSettings();
                    $pdfService = app(\App\Services\ReportPdfService::class);
                    $pdf = $pdfService->generateReceiptPdf($bulkPayment, $settings, 'bulk');
                    $pdfOutput = $pdf->Output('', 'S');
                    Mail::to($bulkPayment->client->email)->queue(new \App\Mail\PaymentReceivedNotification($bulkPayment, 'bulk', $pdfOutput));
                } catch (\Exception $e) {
                    Log::error("Gagal kirim email Bulk Midtrans: " . $e->getMessage());
                }
            }
        }
    }
}
