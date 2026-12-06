<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ClientLedger;
use App\Models\PaymentMethod;
use App\Models\BulkInvoicePayment;
use App\Models\User;
use App\Models\CompanyBankAccount;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

class InvoiceController extends Controller
{
    public function index(Request $request): Response
    {
        $client = Client::findOrFail(session('active_client_id'));
        $query = $client->invoices()->whereNotIn('status', ['draft', 'pending_approval'])->with(['deductingReturns', 'adjustments']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('invoice_number', 'like', "%{$search}%");
        }

        $invoices = $query->orderBy('due_date', 'asc')->orderBy('created_at', 'desc')->paginate(15)->appends($request->query());
        
        $uniqueOrderDates = $client->invoices()->select(DB::raw('DISTINCT DATE(order_date) as order_date'))->pluck('order_date');
        $uniqueDueDates = $client->invoices()->select(DB::raw('DISTINCT DATE(due_date) as due_date'))->pluck('due_date');

        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('is_available_for_client', true)
            ->whereIn('type', ['direct', 'pending'])
            ->orderBy('name')
            ->get();
            
        $gatewayMethod = PaymentMethod::where('is_active', true)
            ->where('is_available_for_client', true)
            ->where('type', 'gateway')
            ->first();
            
        $companyBankAccounts = CompanyBankAccount::where('is_active', true)
            ->where('show_in_client_portal', true)
            ->orderBy('bank_name')
            ->get();

        return Inertia::render('Client/Invoices/Index', [
            'invoices' => $invoices,
            'uniqueOrderDates' => $uniqueOrderDates,
            'uniqueDueDates' => $uniqueDueDates,
            'filters' => $request->only(['status', 'search']),
            'paymentMethods' => $paymentMethods,
            'companyBankAccounts' => $companyBankAccounts,
            'gatewayMethod' => $gatewayMethod,
            'clientId' => $client->client_id,
            'availableBalance' => $client->show_deposit_balance ? $client->balance : 0,
            'pendingBalance' => $client->show_deposit_balance ? $client->pending_balance : 0,
            'allowDepositUsage' => (bool) $client->allow_deposit_usage,
        ]);
    }

    public function show(Invoice $invoice): Response
    {
        $activeClientId = session('active_client_id');
        if ($invoice->client_id !== $activeClientId || in_array($invoice->status, ['draft', 'pending_approval'])) {
            abort(403, 'Akses Ditolak');
        }
        $invoice->load(['items.product', 'tax', 'payments.receivedBy', 'payments.paymentMethod', 'deductingReturns', 'adjustments.user', 'returns.items.product', 'additionalCosts']);
        
        // PERBAIKAN BUG: Tambahkan filter is_available_for_client = true
        $paymentMethods = PaymentMethod::where('is_active', true)
            ->where('is_available_for_client', true) 
            ->whereIn('type', ['direct', 'pending'])
            ->orderBy('name')
            ->get();
            
        $gatewayMethod = PaymentMethod::where('is_active', true)
            ->where('is_available_for_client', true)
            ->where('type', 'gateway')
            ->first();
            
        $companyBankAccounts = CompanyBankAccount::where('is_active', true)
            ->where('show_in_client_portal', true)
            ->orderBy('bank_name')
            ->get();
            
        return Inertia::render('Client/Invoices/Show', [
            'invoice' => $invoice,
            'paymentMethods' => $paymentMethods,
            'companyBankAccounts' => $companyBankAccounts,
            'gatewayMethod' => $gatewayMethod
        ]);
    }

    public function showBulkPay(Request $request): RedirectResponse
    {
        return redirect()->route('client.invoices.index');
    }

    public function uploadProof(Request $request, Invoice $invoice): RedirectResponse
    {
        $activeClientId = session('active_client_id');
        if ($invoice->client_id !== $activeClientId) abort(403);
        $client = Client::findOrFail($activeClientId);
        $sisaTagihan = $invoice->remaining_balance;
        $saldoKlien = $client->balance;
        $validated = $request->validate([
            'payment_method_id' => [
                Rule::requiredIf(fn() => $request->input('payment_amount', 0) > 0 || !$request->has('use_credit')),
                'nullable',
                'exists:payment_methods,payment_method_id',
            ],
            'company_bank_account_id' => [
                 Rule::requiredIf(fn() => $request->input('payment_amount', 0) > 0),
                 'nullable',
                 'exists:company_bank_accounts,company_bank_account_id'
            ],
            'payment_amount'    => 'required|numeric|min:0',
            'use_credit'        => 'nullable|boolean',
            'notes'             => 'nullable|string',
        ]);
        $paymentMethod = null;
        if (!empty($validated['payment_method_id'])) {
            $paymentMethod = PaymentMethod::find($validated['payment_method_id']);
            
            $config = $paymentMethod->client_input_config;
            if (in_array($config, ['proof_only', 'proof_and_reference'])) {
                $request->validate(['proof_of_payment' => 'required|image|mimes:jpeg,png,jpg|max:2048']);
            } else {
                $request->validate(['proof_of_payment' => 'nullable|image|mimes:jpeg,png,jpg|max:2048']);
            }
            if (in_array($config, ['reference_only', 'proof_and_reference'])) {
                $request->validate(['reference_number' => 'required|string|max:255']);
            } else {
                $request->validate(['reference_number' => 'nullable|string|max:255']);
            }
        }
        $amountFromInput = (float) $validated['payment_amount'];
        $useCredit = ($validated['use_credit'] ?? false) && $client->allow_deposit_usage;
        $creditToUse = 0;
        $totalPaymentValue = $amountFromInput;
        if ($useCredit && $saldoKlien > 0) {
            $totalPaymentValue = $amountFromInput + $saldoKlien;
            $creditToUse = min($saldoKlien, $sisaTagihan, $totalPaymentValue);
        }
        if ($totalPaymentValue <= 0.01 && $sisaTagihan > 0.01) {
            return back()->with('error', 'Jumlah pembayaran harus lebih dari 0.');
        }
        DB::beginTransaction();
        try {
            $path = $request->hasFile('proof_of_payment')
                ? $request->file('proof_of_payment')->store('payment_proofs', \App\Support\PrivateStorage::DISK)
                : null;
            
            $status = $paymentMethod ? $paymentMethod->client_status_default : 'pending_verification';
            if ($creditToUse > 0) {
                Payment::create([
                    'invoice_id'        => $invoice->invoice_id,
                    'payment_method_id' => null, 
                    'payment_date'      => now(),
                    'amount'            => $creditToUse,
                    'status'            => 'completed', 
                    'notes'             => 'Saldo kredit digunakan oleh klien.',
                ]);
                ClientLedger::create([
                    'client_id'        => $client->client_id,
                    'invoice_id' => $invoice->invoice_id,
                    'reference_type'   => Invoice::class,
                    'reference_id'     => $invoice->invoice_id,
                    'transaction_date' => now(),
                    'type'             => 'debit',
                    'amount'           => -$creditToUse,
                    'status'           => 'available',
                    'description'      => 'Digunakan untuk membayar Invoice #' . $invoice->invoice_number,
                    'user_id'          => null,
                ]);
            }
            if ($amountFromInput > 0) {
                $invoice->payments()->create([
                    'payment_date'        => now(),
                    'amount'              => $amountFromInput,
                    'payment_method_id'   => $validated['payment_method_id'] ?? null,
                    'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                    'proof_of_payment_path' => $path,
                    'status'              => $status, 
                    'received_by_user_id' => null,
                    'notes'               => $validated['notes'],
                    'reference_number'    => $request->input('reference_number'),
                ]);
            }
            $invoice->updatePaymentStatus();
            DB::commit();
            return back()->with('success', 'Informasi pembayaran berhasil dikirim.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menyimpan bukti pembayaran klien: ' . $e->getMessage());
            return back()->with('error', \App\Support\SafeErrorMessage::fromException($e, 'Gagal menyimpan bukti pembayaran. Silakan coba lagi.'));
        }
    }

    public function storeBulkProof(Request $request): RedirectResponse
    {
        $client = Client::findOrFail(session('active_client_id'));
        $rules = [
            'invoice_ids'   => 'required|array|min:1',
            'invoice_ids.*' => 'exists:invoices,invoice_id',
            'payment_amount'=> 'required|numeric|min:0',
            'use_credit'    => 'nullable|boolean',
            'notes'         => 'nullable|string',
            'payment_method_id' => [
                Rule::requiredIf(fn() => $request->input('payment_amount', 0) > 0 || !$request->has('use_credit')),
                'nullable',
                'exists:payment_methods,payment_method_id',
            ],
            'company_bank_account_id' => [
                 Rule::requiredIf(fn() => $request->input('payment_amount', 0) > 0),
                 'nullable',
                 'exists:company_bank_accounts,company_bank_account_id'
            ],
        ];
        $paymentMethod = null;
        if ($request->filled('payment_method_id')) {
            $paymentMethod = PaymentMethod::find($request->input('payment_method_id'));
            
            $config = $paymentMethod->client_input_config;
            if (in_array($config, ['proof_only', 'proof_and_reference'])) {
                $rules['proof_of_payment'] = 'required|image|mimes:jpeg,png,jpg|max:2048';
            } else {
                $rules['proof_of_payment'] = 'nullable|image|mimes:jpeg,png,jpg|max:2048';
            }
            if (in_array($config, ['reference_only', 'proof_and_reference'])) {
                $rules['reference_number'] = 'required|string|max:255';
            } else {
                $rules['reference_number'] = 'nullable|string|max:255';
            }
        } else {
            $rules['proof_of_payment'] = 'nullable|image|mimes:jpeg,png,jpg|max:2048';
            $rules['reference_number'] = 'nullable|string|max:255';
        }
        $validated = $request->validate($rules);
        
        DB::beginTransaction();
        try {
            $path = $request->hasFile('proof_of_payment')
                ? $request->file('proof_of_payment')->store('payment_proofs', \App\Support\PrivateStorage::DISK)
                : null;

            $invoices = Invoice::whereIn('invoice_id', $validated['invoice_ids'])
                ->where('client_id', $client->client_id)
                ->get();

            $totalSisaTagihan = $invoices->sum('remaining_balance');
            $useCredit = ($validated['use_credit'] ?? false) && $client->allow_deposit_usage;
            $kreditAkanDigunakan = 0;
            $amountFromInput = (float) $validated['payment_amount'];

            if ($useCredit && $client->balance > 0) {
                $totalPaymentValue = $amountFromInput + $client->balance;
                $kreditAkanDigunakan = min($client->balance, max(0, $totalSisaTagihan), $totalPaymentValue);
            }

            $totalPaymentValue = $amountFromInput + $kreditAkanDigunakan;

            if ($totalPaymentValue <= 0.01 && $totalSisaTagihan > 0.01) {
                throw new \Exception("Jumlah pembayaran harus lebih dari 0.");
            }
            
            $status = $paymentMethod ? $paymentMethod->client_status_default : 'pending_verification';

            BulkInvoicePayment::create([
                'client_id'             => $client->client_id,
                'payment_number' => BulkInvoicePayment::generateNumber(),
                'processed_by_user_id'  => null,
                'payment_date'          => now(),
                'total_amount'          => $validated['payment_amount'], 
                'payment_method_id'     => $validated['payment_method_id'] ?? null,
                'company_bank_account_id' => $validated['company_bank_account_id'] ?? null,
                'status'                => $status, 
                'notes'                 => $validated['notes'],
                'proof_of_payment_path' => $path,
                'reference_number'      => $validated['reference_number'] ?? null,
                'details'               => [
                    'invoice_ids'           => $validated['invoice_ids'],
                    'total_tagihan_dipilih' => $totalSisaTagihan,
                    'use_credit'            => $useCredit,
                    'credit_amount_to_use'  => $kreditAkanDigunakan,
                    'proof_path'            => $path,
                    'payment_method_id'     => $validated['payment_method_id'] ?? null,
                    'reference_number'      => $validated['reference_number'] ?? null,
                ],
            ]);

            DB::commit();
            return redirect()->route('client.invoices.index')
                ->with('success', 'Informasi pembayaran batch berhasil dikirim.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menyimpan bukti batch klien: ' . $e->getMessage());
            return back()->with('error', \App\Support\SafeErrorMessage::fromException($e, 'Gagal menyimpan pembayaran batch. Silakan coba lagi.'));
        }
    }
}
