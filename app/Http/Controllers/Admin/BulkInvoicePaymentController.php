<?php

namespace App\Http\Controllers\Admin;

use App\Mail\PaymentReceivedNotification;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\BulkInvoicePayment;
use App\Models\ClientLedger;
use App\Models\PaymentMethod;
use App\Models\Payment;
use App\Models\User;
use App\Models\CompanyBankAccount;
use App\Models\GeneralLedger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;

class BulkInvoicePaymentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-bulk-payments', only: ['index', 'show']),
            new Middleware('can:create-bulk-payments', only: ['create', 'store']),
            new Middleware('can:process-bulk-payments', only: ['approve']),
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

    public function create(): RedirectResponse
    {
        return redirect('/velx/invoices?tab=payments');
    }

    public function getUnpaidInvoicesApi(Client $client): JsonResponse
    {
        $user = Auth::user();
        $invoicesQuery = $client->invoices()->whereIn('status', ['unpaid', 'partially_paid']);
        
        if (!$user->isGlobal()) {
            $invoicesQuery->where('branch_id', $user->branch_id);
        }

        // PERBAIKAN PERFORMA: Gunakan agregasi tingkat Database (withSum)
        $invoices = $invoicesQuery
            ->withSum(['payments as total_paid' => fn($q) => $q->where('status', 'completed')], 'amount')
            ->withSum('deductingReturns as total_returned', 'total_amount')
            ->withSum(['adjustments as total_adj_debit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'debit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->withSum(['adjustments as total_adj_credit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'credit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->orderBy('due_date', 'asc')
            ->get();

        $invoicesWithBalance = $invoices->map(function ($invoice) {
            $totalPaid = $invoice->total_paid ?? 0;
            $totalReturned = $invoice->total_returned ?? 0;
            $totalAdj = ($invoice->total_adj_debit ?? 0) - ($invoice->total_adj_credit ?? 0);

            $sisa = max(0, round(($invoice->total_amount + $totalAdj) - $totalPaid - $totalReturned, 2));

            return [
                'invoice_id' => $invoice->invoice_id,
                'invoice_number' => $invoice->invoice_number,
                'due_date_formatted' => $invoice->due_date->format('d M Y'),
                'sisa_tagihan' => $sisa,
            ];
        })->filter(fn($inv) => $inv['sisa_tagihan'] > 0.01); 

        return response()->json($invoicesWithBalance->values());
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'client_id' => 'required|exists:clients,client_id',
            'payment_date' => 'required|date',
            'total_amount' => 'required|numeric|min:0',
            'payment_method_id' => [
                'required_unless:total_amount,0',
                'nullable',
                'exists:payment_methods,payment_method_id',
            ],
            'company_bank_account_id' => [
                'required_unless:total_amount,0',
                'nullable',
                'exists:company_bank_accounts,company_bank_account_id',
            ],
            'notes' => 'nullable|string',
            'invoice_ids' => 'required|array|min:1',
            'invoice_ids.*' => 'required|exists:invoices,invoice_id',
            'use_credit' => 'nullable|boolean',
        ];
        
        $paymentMethod = $request->filled('payment_method_id') 
            ? PaymentMethod::find($request->input('payment_method_id')) 
            : null;

        if ($paymentMethod) {
            $config = $paymentMethod->internal_input_config ?? 'none';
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
            $client = Client::lockForUpdate()->findOrFail($validated['client_id']);
            
            $pakaiKredit = $validated['use_credit'] ?? false;
            $danaDariInput = round((float) ($validated['total_amount'] ?? 0), 2);
            $kreditAwalKlien = $client->balance;
            
            $invoicesDipilih = Invoice::whereIn('invoice_id', $validated['invoice_ids'])
                ->lockForUpdate()
                ->orderBy('invoice_id', 'asc') // FIX: Cegah Deadlock MySQL
                ->get();

            $invoicesValidData = [];
            $totalTagihanTerpilih = 0;

            foreach ($invoicesDipilih as $inv) {
                $paid = $inv->payments()->where('status', 'completed')->sum('amount');
                $returns = $inv->deductingReturns()->sum('total_amount');
                
                $inv->load('adjustments');
                $totalAdj = $inv->adjustments
                    ->where('is_calculation_adjustment', true)
                    ->reduce(function ($carry, $adj) {
                        return $carry + ($adj->type === 'debit_note' ? $adj->amount : -$adj->amount);
                    }, 0);

                $sisa = max(0, round(($inv->total_amount + $totalAdj) - $paid - $returns, 2));
                
                if ($sisa > 0.01) {
                    $invoicesValidData[] = [
                        'model' => $inv,
                        'sisa_tagihan' => $sisa
                    ];
                    $totalTagihanTerpilih += $sisa;
                }
            }

            if (empty($invoicesValidData)) {
                throw new \Exception("Semua invoice yang dipilih sudah lunas (mungkin baru saja dibayar user lain).");
            }

            $kreditAkanDigunakan = 0;
            if ($pakaiKredit && $kreditAwalKlien > 0) {
                $kreditAkanDigunakan = min($kreditAwalKlien, $totalTagihanTerpilih);
            }
            $kreditAkanDigunakan = round($kreditAkanDigunakan, 2);

            $sisaTagihanSetelahKredit = max(0, round($totalTagihanTerpilih - $kreditAkanDigunakan, 2));
            
            $danaInputAkanDigunakan = min($danaDariInput, $sisaTagihanSetelahKredit);
            $danaInputAkanDigunakan = round($danaInputAkanDigunakan, 2);
            
            $totalDanaAlokasi = round($kreditAkanDigunakan + $danaInputAkanDigunakan, 2);
            
            $sisaDanaInput = max(0, round($danaDariInput - $danaInputAkanDigunakan, 2)); 

            if ($totalDanaAlokasi <= 0.01 && $sisaDanaInput <= 0.01) {
                throw new \Exception("Tidak ada dana (input/kredit) yang bisa dialokasikan.");
            }

            $arAccountId = $this->accountingSettings->getAccountsReceivableId();
            $clientDepositAccountId = $this->accountingSettings->getClientDepositId();

            if (!$arAccountId || !$clientDepositAccountId) {
                throw new \Exception("Akun AR atau Deposit Klien belum diatur di Pengaturan.");
            }
            
            $cashBankAccount = null;
            if ($danaDariInput > 0) {
                $cashBankAccount = CompanyBankAccount::find($validated['company_bank_account_id']);
                if (!$cashBankAccount || !$cashBankAccount->chart_of_account_id) {
                    throw new \Exception("Akun Bank tidak valid atau belum terhubung ke COA.");
                }
            }

            $newPaymentStatus = ($paymentMethod && $paymentMethod->internal_status_default === 'pending_verification') ? 'pending_verification' : 'completed';

            $proofPath = $request->hasFile('proof_of_payment')
                ? $request->file('proof_of_payment')->store('payment_proofs', \App\Support\PrivateStorage::DISK)
                : null;

            $bulkPayment = BulkInvoicePayment::create([
                'branch_id' => Auth::user()->branch_id, // <--- [PERBAIKAN TEMUAN 2]
                'client_id' => $validated['client_id'],
                'payment_number' => BulkInvoicePayment::generateNumber($validated['payment_date']),
                'processed_by_user_id' => Auth::id(),
                'payment_date' => $validated['payment_date'],
                'total_amount' => $danaDariInput, 
                'notes' => $validated['notes'] ?? null,
                'payment_method_id' => $validated['payment_method_id'] ?? null,
                'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                'status' => $newPaymentStatus,
                'details' => [
                    'invoice_ids' => collect($invoicesValidData)->pluck('model.invoice_id')->toArray(),
                    'credit_amount_to_use' => $kreditAkanDigunakan,
                    'cash_amount_allocated' => $danaInputAkanDigunakan
                ],
                'reference_number' => $validated['reference_number'] ?? null,
                'proof_of_payment_path' => $proofPath,
            ]);

            if ($newPaymentStatus == 'completed') {
                
                if ($kreditAkanDigunakan > 0) {
                    ClientLedger::create([
                        'client_id' => $client->client_id,
                        'invoice_id' => null, 
                        'reference_type' => BulkInvoicePayment::class,
                        'reference_id' => $bulkPayment->bulk_invoice_payment_id,
                        'transaction_date' => $validated['payment_date'],
                        'type' => 'debit',
                        'amount' => -$kreditAkanDigunakan,
                        'status' => 'available',
                        'description' => 'Digunakan untuk Bulk #' . $bulkPayment->payment_number,
                        'user_id' => Auth::id(),
                    ]);
                }

                $sisaKredit = $kreditAkanDigunakan;
                $sisaInput = $danaInputAkanDigunakan;
                $alokasiLog = [];

                foreach ($invoicesValidData as $item) {
                    $invoice = $item['model'];
                    $sisaTagihan = $item['sisa_tagihan'];

                    if ($sisaKredit <= 0.01 && $sisaInput <= 0.01) break;
                    if ($sisaTagihan <= 0.01) continue;

                    $bayarDariKredit = min($sisaTagihan, $sisaKredit);
                    $bayarDariKredit = round($bayarDariKredit, 2);
                    $sisaTagihan = round($sisaTagihan - $bayarDariKredit, 2);

                    $bayarDariInput = min($sisaTagihan, $sisaInput);
                    $bayarDariInput = round($bayarDariInput, 2);

                    $jumlahBayar = round($bayarDariKredit + $bayarDariInput, 2);

                    if ($jumlahBayar <= 0.01) continue;

                    $invoice->payments()->create([
                        'payment_number' => \App\Models\Payment::generateReceiptNumber($validated['payment_date'], $invoice->branch_id),
                        'branch_id' => $invoice->branch_id, // <--- [PERBAIKAN TEMUAN 2]
                        'bulk_invoice_payment_id' => $bulkPayment->bulk_invoice_payment_id,
                        'payment_date' => $validated['payment_date'],
                        'amount' => $jumlahBayar,
                        'payment_method_id' => $validated['payment_method_id'] ?? null,
                        'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                        'status' => 'completed',
                        'received_by_user_id' => Auth::id(),
                        'notes' => 'Auto-allocated Bulk #' . $bulkPayment->payment_number,
                        'reference_number' => $validated['reference_number'] ?? null,
                        'proof_of_payment_path' => $proofPath,
                    ]);

                    $invoice->updatePaymentStatus();

                    $sisaKredit = round($sisaKredit - $bayarDariKredit, 2);
                    $sisaInput = round($sisaInput - $bayarDariInput, 2);
                    $alokasiLog[] = $invoice->invoice_number;
                }

                $totalDepositBaru = round($sisaDanaInput + $sisaInput, 2);

                if ($totalDepositBaru > 0.01) {
                    ClientLedger::create([
                        'client_id' => $client->client_id,
                        'invoice_id' => null,
                        'reference_type' => BulkInvoicePayment::class,
                        'reference_id' => $bulkPayment->bulk_invoice_payment_id,
                        'transaction_date' => $validated['payment_date'],
                        'type' => 'credit',
                        'amount' => $totalDepositBaru,
                        'status' => 'available',
                        'description' => 'Kelebihan dana Bulk #' . $bulkPayment->payment_number,
                        'user_id' => Auth::id(),
                    ]);
                }

                $journalGroupId = "BULK-" . $bulkPayment->bulk_invoice_payment_id;
                $description = "Penerimaan Bulk #" . $bulkPayment->payment_number . " (" . $client->client_name . ")";
                
                $debitEntries = [];
                $creditEntries = [];

                if ($danaDariInput > 0 && $cashBankAccount) {
                    $debitEntries[] = [$cashBankAccount->chart_of_account_id, $danaDariInput, "Masuk Bank (Verified)"];
                }
                if ($kreditAkanDigunakan > 0) {
                    $debitEntries[] = [$clientDepositAccountId, $kreditAkanDigunakan, "Potong Deposit Klien"];
                }

                $totalLunasPiutang = round($totalDanaAlokasi - $sisaInput - $sisaKredit, 2); 
                
                if ($totalLunasPiutang > 0) {
                    $creditEntries[] = [$arAccountId, $totalLunasPiutang, "Pelunasan Piutang Bulk"];
                }
                if ($totalDepositBaru > 0) {
                    $creditEntries[] = [$clientDepositAccountId, $totalDepositBaru, "Kelebihan Bayar (Deposit)"];
                }

                $this->accountingService->postJournal(
                    $journalGroupId,
                    $validated['payment_date'],
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $bulkPayment,
                    Auth::id()
                );
            }

            DB::commit();
            
            $msg = ($newPaymentStatus == 'completed') 
                ? 'Pembayaran massal berhasil disimpan dan dialokasikan.' 
                : 'Pembayaran massal disimpan sebagai draft (Menunggu Verifikasi).';
                
            return redirect('/velx/invoices?tab=payments')
                ->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menyimpan bulk payment: ' . $e->getMessage() . " on line " . $e->getLine());
            return back()->with('error', 'Gagal menyimpan pembayaran bulk: ' . $e->getMessage())->withInput();
        }
    }


    public function pending(Request $request): Response
    {
        $user = Auth::user();
        $query = BulkInvoicePayment::with('client')->where('status', 'pending');
        if (!$user->isGlobal()) {
            $query->whereHas('client', function($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }
        $pendingBulkPayments = $query->orderBy('created_at', 'desc')->paginate(request('per_page', 10));
        return Inertia::render('BulkPayments/Pending', ['pendingBulkPayments' => $pendingBulkPayments]);
    }

    public function showPending(BulkInvoicePayment $bulkInvoicePayment): Response
    {
        if ($bulkInvoicePayment->status !== 'pending') {
            return redirect()->route('admin.bulk-invoice-payments.pending')->with('error', 'Pembayaran ini sudah diproses.');
        }

        $bulkInvoicePayment->load([
            'client.invoices' => function($q) {
                $q->whereIn('status', ['unpaid', 'partially_paid'])
                  ->withSum(['payments as total_paid' => fn($q) => $q->where('status', 'completed')], 'amount')
                  ->withSum(['deductingReturns as total_returned'], 'total_amount')
                  ->orderBy('due_date', 'asc');
            }, 
            'details.invoice', 
            'paymentMethod'
        ]);

        $companyBankAccounts = CompanyBankAccount::where('is_active', true)->get();

        return Inertia::render('BulkPayments/ShowPending', [
            'bulkPayment' => $bulkInvoicePayment,
            'companyBankAccounts' => $companyBankAccounts
        ]);
    }

    public function approve(Request $request, BulkInvoicePayment $bulkInvoicePayment): RedirectResponse
    {
        if (!in_array($bulkInvoicePayment->status, ['pending_verification', 'pending'])) {
            return redirect()->route('admin.bulk-invoice-payments.pending')
                ->with('error', 'Pembayaran ini sudah diproses atau status tidak valid.');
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
                ->orderBy('invoice_id', 'asc') // FIX: Cegah Deadlock MySQL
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
                    'branch_id' => $invoice->branch_id, // <--- [PERBAIKAN TEMUAN 2]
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

            // KODE BARU: Kirim Email Bulk Payment
            if ($client->email) {
                try {
                    $settings = \App\Models\Setting::getAllSettings();
                    $pdfService = app(\App\Services\ReportPdfService::class);
                    $pdf = $pdfService->generateReceiptPdf($bulkInvoicePayment, $settings, 'bulk');
                    $pdfOutput = $pdf->Output('', 'S');
                    Mail::to($client->email)->queue(new \App\Mail\PaymentReceivedNotification($bulkInvoicePayment, 'bulk', $pdfOutput));
                } catch (\Exception $e) {
                    Log::error("Gagal mengirim email kuitansi (Manual Bulk): " . $e->getMessage());
                }
            }

            return redirect()->route('admin.bulk-invoice-payments.pending')
                ->with('success', 'Bulk #' . $bulkInvoicePayment->payment_number . ' berhasil disetujui & Kuitansi dikirim.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menyetujui bulk payment: ' . $e->getMessage() . " on line " . $e->getLine());
            return back()->with('error', 'Gagal menyetujui bulk: ' . $e->getMessage());
        }
    }

    public function reject(BulkInvoicePayment $bulkInvoicePayment, Request $request): RedirectResponse
    {
        if (!in_array($bulkInvoicePayment->status, ['pending_verification', 'pending'])) {
            return redirect()->route('admin.bulk-invoice-payments.pending')
                ->with('error', 'Pembayaran ini sudah diproses.');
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
            return redirect()->route('admin.bulk-invoice-payments.pending')
                ->with('success', 'Bulk #' . $bulkInvoicePayment->payment_number . ' berhasil ditolak.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menolak bulk payment: ' . $e->getMessage());
            return back()->with('error', 'Gagal menolak bulk payment: ' . $e->getMessage());
        }
    }

    public function index(Request $request): RedirectResponse
    {
        return redirect('/velx/invoices?tab=payments');
    }

    public function show(BulkInvoicePayment $bulkInvoicePayment): RedirectResponse
    {
        return redirect('/velx/invoices?tab=payments');
    }

    public function destroy(Request $request, BulkInvoicePayment $bulkInvoicePayment): RedirectResponse
    {
        if ($bulkInvoicePayment->paymentMethod && $bulkInvoicePayment->paymentMethod->type === 'gateway') {
            return back()->with('error', 'GAGAL: Pembayaran melalui Payment Gateway (Online) tidak dapat dihapus secara manual dari sistem.');
        }
        if ($bulkInvoicePayment->status === 'cancelled') {
            return back()->with('error', 'Pembayaran massal ini sudah dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        $journalGroupId = "BULK-" . $bulkInvoicePayment->bulk_invoice_payment_id;
        
        if ($error = $this->checkTransactionLock($bulkInvoicePayment->payment_date, $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        $paymentDeposit = ClientLedger::where('reference_type', BulkInvoicePayment::class)
            ->where('reference_id', $bulkInvoicePayment->bulk_invoice_payment_id)
            ->where('type', 'credit')
            ->sum('amount');

        if ($paymentDeposit > 0.01 && $bulkInvoicePayment->client->balance < $paymentDeposit) {
            return back()->with('error', 'GAGAL: Pembayaran massal ini tidak bisa dibatalkan karena telah memicu Deposit (Kelebihan Bayar) yang sudah terpakai oleh Klien untuk transaksi lain. Saldo Klien saat ini tidak mencukupi untuk ditarik kembali.');
        }

        DB::beginTransaction();
        try {
            $cancelReason = $request->input('cancel_reason', 'Tidak ada alasan diberikan');
            
            $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
            if ($originalEntries->isNotEmpty()) {
                $debitEntries = []; $creditEntries = [];
                foreach ($originalEntries as $entry) {
                    if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal Bulk: " . $entry->description];
                    if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal Bulk: " . $entry->description];
                }
                $this->accountingService->postJournal($journalGroupId . "-REV", now(), "Reversal Bulk Payment #" . $bulkInvoicePayment->payment_number, $debitEntries, $creditEntries, $bulkInvoicePayment, Auth::id());
            }

            ClientLedger::where('reference_type', BulkInvoicePayment::class)
                ->where('reference_id', $bulkInvoicePayment->bulk_invoice_payment_id)
                ->delete();

            foreach ($bulkInvoicePayment->payments as $payment) {
                $invoice = $payment->invoice;
                // VOID invoice payment instead of deleting
                $payment->update(['status' => 'cancelled']);
                
                if ($invoice) {
                    \App\Models\AuditLog::create([
                        'user_type'    => Auth::guard('web')->check() ? 'admin' : (Auth::guard('client')->check() ? 'client' : null),
                        'user_id'      => Auth::id(),
                        'action'       => 'cancelled',
                        'subject_type' => Invoice::class,
                        'subject_id'   => $invoice->invoice_id,
                        'description'  => "Membatalkan pembayaran massal (Bulk #" . $bulkInvoicePayment->payment_number . "). Alasan: " . $cancelReason,
                        'ip_address'   => request()->ip(),
                    ]);
                    $invoice->updatePaymentStatus();
                }
            }

            BulkInvoicePayment::cancelDocument($bulkInvoicePayment, 'payment_number', $cancelReason);
            $bulkInvoicePayment->update(['status' => 'cancelled']);

            DB::commit();
            $referer = request()->header('referer');
            if ($referer && (preg_match('/invoices\/\d+/', $referer) || preg_match('/invoices\?/', $referer))) {
                return back()->with('success', 'Pembayaran massal berhasil dibatalkan (Void). Jurnal dan deposit telah direversal.');
            }

            return redirect('/velx/invoices?tab=payments')
                ->with('success', 'Pembayaran massal berhasil dibatalkan (Void). Jurnal dan deposit telah direversal.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan bulk: ' . $e->getMessage());
        }
    }

    public function forceDestroy(BulkInvoicePayment $bulkInvoicePayment): RedirectResponse
    {
        Gate::authorize('delete', $bulkInvoicePayment);

        if ($bulkInvoicePayment->status !== 'cancelled') {
            return back()->with('error', 'Hanya pembayaran yang sudah Dibatalkan yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            BulkInvoicePayment::forceDestroyDocument($bulkInvoicePayment, 'payment_number');
            $bulkInvoicePayment->payments()->delete();
            $bulkInvoicePayment->delete();

            DB::commit();
            return redirect('/velx/invoices?tab=payments')
                ->with('success', 'Pembayaran massal dihapus sepenuhnya dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus permanen: ' . $e->getMessage());
        }
    }

    /**
     * Generate Link / Token Midtrans untuk Pembayaran Massal (Bulk)
     */
    public function generateGatewayLink(Request $request)
    {
        $request->validate([
            'client_id' => 'required|exists:clients,client_id',
            'invoice_ids' => 'required|array|min:1',
            'invoice_ids.*' => 'exists:invoices,invoice_id',
            'payment_method_id' => 'required|exists:payment_methods,payment_method_id',
            'use_credit' => 'boolean',
            'custom_amount' => 'nullable|numeric|min:1000' // <--- TERIMA NOMINAL CUSTOM
        ]);

        try {
            $client = Client::findOrFail($request->client_id);
            $invoices = Invoice::whereIn('invoice_id', $request->invoice_ids)->get();
            
            // Hitung Total Tagihan Real Maksimal
            $totalTagihan = 0;
            foreach ($invoices as $inv) {
                $paid = $inv->payments()->where('status', 'completed')->sum('amount');
                $returns = $inv->deductingReturns()->sum('total_amount');
                $inv->load('adjustments');
                $totalAdj = $inv->adjustments->where('is_calculation_adjustment', true)
                    ->reduce(fn($c, $a) => $c + ($a->type === 'debit_note' ? $a->amount : -$a->amount), 0);
                
                $totalTagihan += max(0, round(($inv->total_amount + $totalAdj) - $paid - $returns, 2));
            }

            if ($totalTagihan <= 0) return response()->json(['status' => 'error', 'message' => 'Semua invoice terpilih sudah lunas.']);

            // Hitung Penggunaan Deposit
            $useCredit = $request->boolean('use_credit');
            $creditUsed = 0;
            if ($useCredit && $client->balance > 0) {
                $creditUsed = min($client->balance, $totalTagihan);
            }

            $maxGrossAmount = round($totalTagihan - $creditUsed);
            $customAmount = $request->input('custom_amount');

            if ($customAmount !== null && $customAmount > 0) {
                $grossAmount = min(round($customAmount), $maxGrossAmount);
            } else {
                $grossAmount = $maxGrossAmount;
            }

            if ($grossAmount <= 0) return response()->json(['status' => 'full_credit', 'message' => 'Tagihan lunas dengan deposit. Silakan gunakan pembayaran manual (Tombol Simpan).']);
            if ($grossAmount < 1000) return response()->json(['status' => 'error', 'message' => 'Sisa tagihan yang dibayar via Gateway kurang dari Rp 1.000 (aturan Midtrans).'], 422);

            // 1. BUAT DRAFT BULK PAYMENT (Status Pending Gateway)
            $bulkPayment = BulkInvoicePayment::create([
                'branch_id' => Auth::user()->branch_id, 
                'client_id' => $client->client_id,
                'payment_number' => BulkInvoicePayment::generateNumber(),
                'processed_by_user_id' => Auth::id(),
                'payment_date' => now(),
                'total_amount' => $grossAmount, 
                'payment_method_id' => $request->payment_method_id,
                'status' => 'pending_gateway', // STATUS KHUSUS
                'details' => [
                    'invoice_ids' => $invoices->pluck('invoice_id')->toArray(),
                    'credit_amount_to_use' => $creditUsed,
                    'cash_amount_allocated' => $grossAmount
                ]
            ]);

            // 2. REQUEST TOKEN MIDTRANS
            \Midtrans\Config::$serverKey = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = config('midtrans.is_production');
            \Midtrans\Config::$isSanitized = true;
            \Midtrans\Config::$is3ds = true;

            $customOrderId = "BULK-{$bulkPayment->bulk_invoice_payment_id}-T" . time() . "-C" . $creditUsed;

            $params = [
                'transaction_details' => [
                    'order_id' => $customOrderId,
                    'gross_amount' => $grossAmount,
                ],
                'customer_details' => [
                    'first_name' => $client->client_name,
                    'email' => $client->email ?? 'no-email@example.com',
                    'phone' => $client->phone_number ?? '000',
                ],
                'item_details' => [
                    [
                        'id' => $bulkPayment->payment_number,
                        'price' => $grossAmount,
                        'quantity' => 1,
                        'name' => "Pembayaran Massal (" . count($invoices) . " Faktur)" . ($amountToProcess < $totalTagihan ? " (Cicilan)" : "")
                    ]
                ]
            ];

            $snapToken = \Midtrans\Snap::getSnapToken($params);

            // Simpan token & order_id ke details agar bisa dilanjutkan & disinkronkan
            $details = $bulkPayment->details;
            $details['snap_token'] = $snapToken;
            $details['snap_order_id'] = $customOrderId; // SIMPAN untuk keperluan sync
            $bulkPayment->update(['details' => $details]);

            return response()->json([
                'status' => 'success',
                'type'   => 'snap_token',
                'token'  => $snapToken,
                'bulk_payment_id' => $bulkPayment->bulk_invoice_payment_id, // kirim ke frontend
            ]);

        } catch (\Exception $e) {
            Log::error("Midtrans Bulk Error: " . $e->getMessage());
            $message = \App\Support\SafeErrorMessage::fromException($e, 'Gagal menghubungi gateway pembayaran. Silakan coba lagi.');
            return response()->json(['status' => 'error', 'message' => $message], 500);
        }
    }

    public function getDetailsApi(BulkInvoicePayment $bulkInvoicePayment): JsonResponse
    {
        if (!Auth::user()->can('view-bulk-payments')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $bulkInvoicePayment->load([
            'client', 
            'paymentMethod', 
            'processedByUser', 
            'approvedByUser', 
            'rejectedByUser', 
            'payments.invoice',
            'companyBankAccount'
        ]);

        $bulkInvoicePayment->proof_of_payment_url = \App\Support\PrivateStorage::url($bulkInvoicePayment->proof_of_payment_path);

        // If the bulk payment is pending verification/pending and doesn't have actual payment records saved yet,
        // we simulate the allocation to show the selected invoices and their allocated amounts in the details popup.
        if (in_array($bulkInvoicePayment->status, ['pending_verification', 'pending']) && $bulkInvoicePayment->payments->isEmpty()) {
            $details = $bulkInvoicePayment->details ?? [];
            $invoiceIds = $details['invoice_ids'] ?? [];
            
            $invoices = Invoice::whereIn('invoice_id', $invoiceIds)
                ->orderBy('invoice_id', 'asc')
                ->get();
                
            $client = $bulkInvoicePayment->client;
            
            $danaDariInput = round((float) $bulkInvoicePayment->total_amount, 2);
            $kreditAkanDigunakan = round((float) ($details['credit_amount_to_use'] ?? 0), 2);
            
            if ($client && $kreditAkanDigunakan > 0 && $client->balance < $kreditAkanDigunakan) {
                $kreditAkanDigunakan = round($client->balance, 2);
            }
            
            $sisaKredit = $kreditAkanDigunakan;
            $sisaInput = $danaDariInput;
            
            $simulatedPayments = [];
            
            foreach ($invoices as $index => $invoice) {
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
                
                if ($jumlahBayar > 0.01) {
                    $simulatedPayments[] = [
                        'payment_id' => 'simulated-' . $index,
                        'amount' => $jumlahBayar,
                        'invoice' => [
                            'invoice_id' => $invoice->invoice_id,
                            'invoice_number' => $invoice->invoice_number,
                        ]
                    ];
                    
                    $sisaKredit = round($sisaKredit - $bayarDariKredit, 2);
                    $sisaInput = round($sisaInput - $bayarDariInput, 2);
                }
            }
            
            $bulkInvoicePayment->setRelation('payments', collect($simulatedPayments));
        }

        return response()->json($bulkInvoicePayment);
    }
}
