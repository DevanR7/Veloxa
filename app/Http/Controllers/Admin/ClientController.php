<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceReturn;
use App\Models\InvoiceAdjustment;
use App\Models\CompanyBankAccount;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-clients', only: ['index', 'show', 'getTabContent']),
            new Middleware('can:create-clients', only: ['create', 'store']),
            new Middleware('can:edit-clients', only: ['edit', 'update', 'approve', 'lock', 'unlock', 'refundDeposit']),
            new Middleware('can:delete-clients', only: ['destroy', 'restore']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = Client::query();

        $status = $request->get('status', 'active');
        if ($status === 'deleted') {
            $query->onlyTrashed();
        } elseif ($status === 'locked') {
            $query->where('is_locked', true);
        } elseif ($status === 'unapproved') {
            $query->where('is_approved', false);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('client_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('person_in_charge', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $clients = $query->latest('client_id')->paginate(15)->appends($request->query());
        
        $allowClientRegistration = true; // Default true if not set
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $settingValue = \App\Models\Setting::getValue('allow_client_registration', null);
                if ($settingValue !== null) {
                    $allowClientRegistration = in_array($settingValue, [true, 'true', '1', 1], true);
                }
            }
        } catch (\Throwable $th) {
            // Fallback
        }

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'filters' => $request->only(['search', 'status']),
            'allowRegistration' => $allowClientRegistration
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Clients/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:150',
            'email' => 'nullable|string|email|max:100|unique:clients,email',
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'person_in_charge' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'phone_numbers' => 'nullable|array',
            'phone_numbers.*' => 'nullable|string|max:100',
            'has_credit_limit' => 'nullable|boolean',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }
        $validated['is_approved'] = false;
        
        $validated['has_credit_limit'] = $request->boolean('has_credit_limit');
        if (!$validated['has_credit_limit']) {
            $validated['credit_limit'] = 0;
        }

        Client::create($validated);

        return redirect()->route('admin.clients.index')->with('success', 'Klien baru berhasil ditambahkan dan menunggu approval.');
    }

    public function show(Client $client): Response
    {
        // Hitung piutang dinamis untuk ditampilkan di header UI Vue
        $currentPiutang = $client->getCurrentPiutang();
        $client->setAttribute('current_piutang', $currentPiutang);

        // Memuat Company Banks untuk keperluan form Refund Deposit
        $companyBankAccounts = CompanyBankAccount::getAvailableBanks();

        return Inertia::render('Clients/Show', [
            'client' => $client,
            'companyBankAccounts' => $companyBankAccounts
        ]);
    }

    // FIX: Ubah dari return View HTML menjadi JSON API untuk Vue
    public function getTabContent(Request $request, Client $client)
    {
        $tab = $request->get('tab');

        switch ($tab) {
            case 'ledger':
                $data = $client->ledgers()->latest('transaction_date')->latest('ledger_id')->paginate(10);
                return response()->json($data);

            case 'invoices':
                $data = $client->invoices()->withSum(['payments as total_paid' => fn($q) => $q->where('status', 'completed')], 'amount')->latest('order_date')->paginate(10);
                return response()->json($data);

            case 'returns':
                $data = InvoiceReturn::where('client_id', $client->client_id)->with('invoice')->latest('return_date')->paginate(10);
                return response()->json($data);

            case 'adjustments':
                $invoiceIds = $client->invoices()->pluck('invoice_id');
                $data = InvoiceAdjustment::whereIn('invoice_id', $invoiceIds)->with('invoice')->latest('adjustment_date')->paginate(10);
                return response()->json($data);

            default:
                return response()->json(['error' => 'Tab tidak ditemukan'], 404);
        }
    }

    public function edit(Client $client): Response
    {
        return Inertia::render('Clients/Edit', [
            'client' => $client
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:150',
            'email' => ['nullable', 'string', 'email', 'max:100', Rule::unique('clients')->ignore($client->client_id, 'client_id')],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'person_in_charge' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'phone_numbers' => 'nullable|array',
            'phone_numbers.*' => 'nullable|string|max:100',
            'has_credit_limit' => 'nullable|boolean',
            'credit_limit' => 'nullable|numeric|min:0',
        ]);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['has_credit_limit'] = $request->boolean('has_credit_limit');
        if (!$validated['has_credit_limit']) {
            $validated['credit_limit'] = 0;
        }

        $client->update($validated);

        return redirect()->route('admin.clients.index')->with('success', 'Data klien berhasil diperbarui.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();
        return redirect()->route('admin.clients.index')->with('success', 'Klien berhasil diarsipkan.');
    }

    public function approve(Client $client): RedirectResponse
    {
        $client->update(['is_approved' => true]);
        return back()->with('success', 'Akses Portal Klien untuk ' . $client->client_name . ' telah disetujui.');
    }

    public function restore($id): RedirectResponse
    {
        $client = Client::withTrashed()->findOrFail($id);
        if ($client->trashed()) {
            $client->restore();
            return back()->with('success', 'Klien ' . $client->client_name . ' telah dipulihkan dari arsip.');
        }
        return back()->with('error', 'Klien tidak dalam status terhapus.');
    }

    public function lock(Client $client): RedirectResponse
    {
        if (!$client->trashed()) {
            $client->update(['is_locked' => true]);
            return back()->with('success', 'Akun portal klien ' . $client->client_name . ' telah DIBEKUKAN.');
        }
        return back()->with('error', 'Tidak dapat membekukan klien yang sudah diarsipkan.');
    }

    public function unlock(Client $client): RedirectResponse
    {
        if (!$client->trashed()) {
            $client->update(['is_locked' => false]);
            return back()->with('success', 'Akun portal klien ' . $client->client_name . ' telah DIBUKA KEMBALI.');
        }
        return back()->with('error', 'Tidak dapat membuka klien yang sudah diarsipkan.');
    }

    public function refundDeposit(Request $request, Client $client): RedirectResponse
    {
        $request->validate([
            'refund_amount' => 'required|numeric|min:0.01|max:' . $client->balance,
            'refund_date' => 'required|date',
            'company_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id',
            'notes' => 'nullable|string'
        ]);

        $accountingSettings = app(\App\Services\AccountingSettingService::class);
        $accountingService = app(\App\Services\AccountingService::class);

        $clientDepositAccountId = $accountingSettings->getClientDepositId();
        $bankAccount = CompanyBankAccount::find($request->company_bank_account_id);

        if (!$clientDepositAccountId || !$bankAccount->chart_of_account_id) {
            return back()->with('error', 'Konfigurasi Akun COA (Deposit Klien/Bank) belum lengkap.');
        }

        DB::beginTransaction();
        try {
            \App\Models\ClientLedger::create([
                'client_id' => $client->client_id,
                'reference_type' => Client::class,
                'reference_id' => $client->client_id,
                'transaction_date' => $request->refund_date,
                'type' => 'debit', 
                'amount' => -$request->refund_amount,
                'status' => 'available',
                'description' => 'Pencairan Tunai Saldo Deposit Klien - ' . ($request->notes ?: 'Refund'),
                'user_id' => Auth::id(),
            ]);

            $journalGroupId = "REFUND-GLOBAL-CLI-" . $client->client_id . "-" . time();
            $debitEntries = [[$clientDepositAccountId, $request->refund_amount, "Pencairan Saldo Deposit Klien"]];
            $creditEntries = [[$bankAccount->chart_of_account_id, $request->refund_amount, "Pengeluaran Refund Tunai ke " . $client->client_name]];

            $accountingService->postJournal(
                $journalGroupId, \Carbon\Carbon::parse($request->refund_date)->format('Y-m-d'), 
                "Pencairan Deposit Klien: " . $client->client_name,
                $debitEntries, $creditEntries, $client, Auth::id()
            );

            DB::commit();
            return back()->with('success', 'Saldo deposit klien berhasil dicairkan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses refund: ' . $e->getMessage());
        }
    }

    /**
     * Membuka atau menutup pendaftaran klien baru (hanya Superadmin).
     */
    public function toggleRegistration(Request $request): RedirectResponse
    {
        if (!Auth::user()->hasRole('administrator')) {
            abort(403, 'Hanya administrator yang dapat mengubah pengaturan pendaftaran.');
        }

        $current = true;
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                $settingValue = \App\Models\Setting::getValue('allow_client_registration', null);
                if ($settingValue !== null) {
                    $current = in_array($settingValue, [true, 'true', '1', 1], true);
                }
            }
        } catch (\Throwable $th) {}

        $newVal = $current ? 'false' : 'true';

        \App\Models\Setting::updateOrCreate(
            ['key' => 'allow_client_registration'],
            ['value' => $newVal]
        );

        $status = $newVal === 'true' ? 'dibuka' : 'ditutup';
        return back()->with('success', "Pendaftaran klien publik berhasil {$status}.");
    }
}
