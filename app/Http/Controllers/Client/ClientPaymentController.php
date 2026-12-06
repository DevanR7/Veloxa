<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\BulkInvoicePayment;
use App\Models\ClientLedger;
use App\Models\PaymentMethod;
use App\Models\CompanyBankAccount;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Midtrans\Config;
use Midtrans\Snap;
use Exception;

class ClientPaymentController extends Controller
{
    public function __construct()
    {
        // Konfigurasi Midtrans
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = config('midtrans.is_sanitized');
        Config::$is3ds = config('midtrans.is_3ds');
    }

    /**
     * Client melakukan pembayaran Single Invoice via Midtrans
     */
    public function payMidtrans(Request $request, Invoice $invoice)
    {
        $client = Client::findOrFail(session('active_client_id'));
        $clientUser = Auth::guard('client')->user();

        if ($invoice->client_id !== $client->client_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized Access'], 403);
        }

        $request->validate([
            'payment_method_id' => 'required|exists:payment_methods,payment_method_id',
            'custom_amount' => 'nullable|numeric|min:1000',
            'use_credit' => 'boolean'
        ]);

        $sisaTagihan = $invoice->real_remaining_balance;
        $saldoDeposit = $client->balance;

        if ($sisaTagihan <= 0) {
            return response()->json(['status' => 'error', 'message' => 'Invoice sudah lunas.']);
        }

        $useCredit = $request->boolean('use_credit') && $client->allow_deposit_usage;

        // TENTUKAN JUMLAH YANG INGIN DIBAYAR (Ambil dari custom jika ada)
        $amountToProcess = $sisaTagihan;
        if ($request->filled('custom_amount')) {
            $amountToProcess = min((float) $request->input('custom_amount'), $sisaTagihan);
        }

        // Kalkulasi Split (Potong Deposit Dulu)
        $creditUsed = 0;
        if ($useCredit && $saldoDeposit > 0) {
            $creditUsed = min($saldoDeposit, $amountToProcess);
        }

        // Sisa setelah dipotong deposit inilah yang dilempar ke Midtrans
        $grossAmount = round($amountToProcess - $creditUsed);

        if ($grossAmount > 0 && $grossAmount < 1000) {
            return response()->json(['status' => 'error', 'message' => 'Sisa tagihan untuk Gateway minimal Rp 1.000.'], 422);
        }

        if ($grossAmount <= 0) {
            return response()->json([
                'status' => 'full_credit', 
                'message' => 'Saldo deposit mencukupi untuk pelunasan ini. Silakan gunakan tombol Transfer Manual untuk memproses pemotongan deposit.'
            ]);
        }

        // CEK TOKEN YANG MASIH AKTIF SEBELUM GENERATE BARU (DIHAPUS untuk menghindari bug 'Payment Successful')

        try {
            $uniqueOrderId = 'INV-' . $invoice->invoice_id . '-T' . time() . '-C' . $creditUsed;

            $params = [
                'transaction_details' => [
                    'order_id' => $uniqueOrderId,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => [
                    'first_name' => $client->client_name,
                    'email' => $client->email,
                    'phone' => $client->phone_number,
                ],
                'item_details' => [
                    [
                        'id' => $invoice->invoice_number,
                        'price' => $grossAmount,
                        'quantity' => 1,
                        'name' => "Pembayaran Invoice #" . $invoice->invoice_number . ($amountToProcess < $sisaTagihan ? " (Cicilan)" : "")
                    ]
                ]
            ];

            $snapToken = Snap::getSnapToken($params);
            
            // Token tidak disimpan ke database agar user selalu bisa men-generate ulang
            // pembayaran jika terjadi error pada popup atau webhook gagal masuk.

            return response()->json([
                'status' => 'success',
                'type' => 'snap_token',
                'token' => $snapToken
            ]);

        } catch (Exception $e) {
            Log::error('Client Midtrans Error: ' . $e->getMessage());
            $message = \App\Support\SafeErrorMessage::fromException($e, 'Gagal memproses pembayaran. Silakan coba lagi.');
            return response()->json(['status' => 'error', 'message' => $message], 500);
        }
    }

    /**
     * Client melakukan Pembayaran Massal (Bulk) via Midtrans
     */
    public function payBulkMidtrans(Request $request)
    {
        $client = Client::findOrFail(session('active_client_id'));
        $clientUser = Auth::guard('client')->user();
        
        $request->validate([
            'invoice_ids' => 'required|array|min:1',
            'invoice_ids.*' => 'exists:invoices,invoice_id',
            'payment_method_id' => 'required|exists:payment_methods,payment_method_id',
            'custom_amount' => 'nullable|numeric|min:1000',
            'use_credit' => 'boolean'
        ]);

        $invoices = Invoice::whereIn('invoice_id', $request->invoice_ids)
            ->where('client_id', $client->client_id)
            ->get();

        if ($invoices->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'Invoice tidak valid.'], 422);
        }

        // Hitung Total Tagihan Real
        $totalTagihan = 0;
        foreach ($invoices as $inv) {
            $paid = $inv->payments()->where('status', 'completed')->sum('amount');
            $returns = $inv->deductingReturns()->sum('total_amount');
            $inv->load('adjustments');
            $totalAdj = $inv->adjustments->where('is_calculation_adjustment', true)
                ->reduce(fn($c, $a) => $c + ($a->type === 'debit_note' ? $a->amount : -$a->amount), 0);
            
            $totalTagihan += max(0, round(($inv->total_amount + $totalAdj) - $paid - $returns, 2));
        }

        if ($totalTagihan <= 0) {
            return response()->json(['status' => 'error', 'message' => 'Semua invoice yang dipilih sudah lunas.']);
        }

        $useCredit = $request->boolean('use_credit') && $client->allow_deposit_usage;
        $saldoDeposit = $client->balance;

        // TENTUKAN JUMLAH YANG INGIN DIBAYAR
        $amountToProcess = $totalTagihan;
        if ($request->filled('custom_amount')) {
            $amountToProcess = min((float) $request->input('custom_amount'), $totalTagihan);
        }

        // Kalkulasi Split (Potong Deposit Dulu)
        $creditUsed = 0;
        if ($useCredit && $saldoDeposit > 0) {
            $creditUsed = min($saldoDeposit, $amountToProcess);
        }

        $grossAmount = round($amountToProcess - $creditUsed);

        if ($grossAmount > 0 && $grossAmount < 1000) {
            return response()->json(['status' => 'error', 'message' => 'Total pembayaran via Midtrans minimal Rp 1.000.'], 422);
        }

        if ($grossAmount <= 0) {
            return response()->json([
                'status' => 'full_credit', 
                'message' => 'Tagihan massal lunas dengan deposit. Silakan gunakan tombol Transfer Manual.'
            ]);
        }

        DB::beginTransaction();
        try {
            // Buat Record Bulk Payment
            $bulkPayment = BulkInvoicePayment::create([
                'client_id' => $client->client_id,
                'payment_number' => BulkInvoicePayment::generateNumber(),
                'processed_by_user_id' => null, // Null karena dilakukan oleh Client sendiri
                'payment_date' => now(),
                'total_amount' => $grossAmount, 
                'status' => 'pending_gateway', 
                'details' => [
                    'invoice_ids' => $request->invoice_ids,
                    'credit_used_intent' => $creditUsed 
                ],
                'payment_method_id' => $request->payment_method_id, 
            ]);

            $uniqueOrderId = 'BULK-' . $bulkPayment->bulk_invoice_payment_id . '-T' . time() . '-C' . $creditUsed;

            $params = [
                'transaction_details' => [
                    'order_id' => $uniqueOrderId,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => [
                    'first_name' => $client->client_name,
                    'email' => $client->email,
                    'phone' => $client->phone_number,
                ],
                'item_details' => [
                    [
                        'id' => "BULK-" . $bulkPayment->bulk_invoice_payment_id,
                        'price' => $grossAmount,
                        'quantity' => 1,
                        'name' => "Pembayaran Massal #" . $bulkPayment->payment_number . ($amountToProcess < $totalTagihan ? " (Cicilan)" : "")
                    ]
                ]
            ];

            $snapToken = Snap::getSnapToken($params);
            
            // Token tidak disimpan ke details agar user bisa mencoba ulang pembayaran massal

            DB::commit();
            
            return response()->json([
                'status' => 'success',
                'type' => 'snap_token',
                'token' => $snapToken
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Client Bulk Midtrans Error: ' . $e->getMessage());
            $message = \App\Support\SafeErrorMessage::fromException($e, 'Gagal memproses pembayaran massal. Silakan coba lagi.');
            return response()->json(['status' => 'error', 'message' => $message], 500);
        }
    }

    /**
     * Klien membatalkan pengajuan pembayaran manual mereka sendiri
     */
    public function cancelManualPayment(Payment $payment): RedirectResponse
    {
        $client = Client::findOrFail(session('active_client_id'));

        if ($payment->invoice->client_id !== $client->client_id) {
            return back()->with('error', 'Akses ditolak.');
        }

        if ($payment->status !== 'pending_verification') {
            return back()->with('error', 'Pembayaran tidak dapat dibatalkan karena sudah diproses oleh Admin.');
        }

        try {
            DB::beginTransaction();

            $payment->update([
                'status' => 'failed',
                'notes' => '[DIBATALKAN KLIEN] ' . ($payment->notes ?? '')
            ]);
            
            ClientLedger::where('reference_type', Payment::class)
                ->where('reference_id', $payment->payment_id)
                ->delete();

            $payment->invoice->updatePaymentStatus();

            DB::commit();
            return back()->with('success', 'Pengajuan pembayaran berhasil dibatalkan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Klien gagal batal bayar: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan sistem saat membatalkan pembayaran.');
        }
    }

    /**
     * Klien membatalkan token gateway yang menggantung
     */
    public function resetToken(Invoice $invoice): RedirectResponse
    {
        $client = Client::findOrFail(session('active_client_id'));

        if ($invoice->client_id !== $client->client_id) {
            return back()->with('error', 'Akses ditolak.');
        }

        $invoice->update([
            'pending_snap_token' => null,
            'pending_snap_expires_at' => null
        ]);

        return back()->with('success', 'Sesi pembayaran sebelumnya telah dibatalkan. Silakan masukkan nominal baru.');
    }

    /**
     * Menampilkan daftar riwayat Bulk Payment Klien
     */
    public function bulkIndex(Request $request): Response
    {
        $client = Client::findOrFail(session('active_client_id'));
        
        $query = BulkInvoicePayment::where('client_id', $client->client_id)
            ->with(['paymentMethod'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('search')) {
            $query->where('payment_number', 'like', '%' . $request->search . '%');
        }

        $bulkPayments = $query->paginate(15)->appends($request->query());

        return Inertia::render('Client/BulkPayments/Index', [
            'bulkPayments' => $bulkPayments,
            'filters' => $request->only(['search'])
        ]);
    }

    /**
     * Menampilkan detail spesifik satu Bulk Payment Klien
     */
    public function bulkShow(BulkInvoicePayment $bulkPayment): Response
    {
        // Proteksi: Pastikan ini benar-benar milik klien yang sedang login
        if ($bulkPayment->client_id !== session('active_client_id')) {
            abort(403, 'Akses Ditolak');
        }

        $bulkPayment->load(['paymentMethod', 'companyBankAccount']);

        // Ambil daftar invoice yang terkait dengan pembayaran massal ini
        $invoiceIds = $bulkPayment->details['invoice_ids'] ?? [];
        $invoices = Invoice::whereIn('invoice_id', $invoiceIds)->get();

        return Inertia::render('Client/BulkPayments/Show', [
            'bulkPayment' => $bulkPayment,
            'invoices' => $invoices
        ]);
    }
}
