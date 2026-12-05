<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\Invoice;
use App\Models\InvoiceReturn;
use App\Models\InvoiceAdjustment;
use App\Models\CompanyBankAccount;
use App\Models\Branch;
use App\Models\Employee;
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
            new Middleware('can:edit-clients', only: ['edit', 'update', 'approve', 'toggleActive', 'lock', 'unlock', 'refundDeposit']),
            new Middleware('can:delete-clients', only: ['destroy', 'restore']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = Client::with(['users', 'branch', 'salesperson']);
        
        $user = auth()->user();
        if ($user && !$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        $status = $request->get('status', 'active');
        if ($status === 'deleted') {
            $query->onlyTrashed();
        } elseif ($status === 'locked') {
            $query->whereHas('users', function ($q) {
                $q->where('client_users.is_locked', true);
            });
        } elseif ($status === 'unapproved') {
            $query->where('is_approved', false);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } else {
            // default 'active' shows active clients, but 'active' here originally just meant not deleted.
            // We should filter where('is_active', true) if status is 'active'
            $query->where('is_active', true);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('client_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('person_in_charge', 'like', "%{$search}%")
                  ->orWhere('phone_numbers', 'like', "%{$search}%");
            });
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('employee_id_sales')) {
            $query->where('employee_id_sales', $request->employee_id_sales);
        }

        $clients = $query->latest('client_id')->paginate(request('per_page', 15))->appends($request->query());
        
        $branchesQuery = Branch::select('id', 'name', 'code');
        if ($user && !$user->isGlobal()) {
            $branchesQuery->where('id', $user->branch_id);
        }
        $branches = $branchesQuery->get();

        $employees = Employee::where('status', 'active')
            ->select('id', 'first_name', 'last_name', 'employee_code')
            ->get()
            ->map(fn($emp) => ['id' => $emp->id, 'name' => trim($emp->first_name . ' ' . $emp->last_name) . ' (' . $emp->employee_code . ')']);
        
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

        $baseCountQuery = Client::query();
        if ($user && !$user->isGlobal()) {
            $baseCountQuery->where('branch_id', $user->branch_id);
        }

        $counts = [
            'active' => (clone $baseCountQuery)->where('is_active', true)->count(),
            'inactive' => (clone $baseCountQuery)->where('is_active', false)->count(),
            'unapproved' => (clone $baseCountQuery)->where('is_approved', false)->count(),
            'locked' => (clone $baseCountQuery)->whereHas('users', fn($q) => $q->where('client_users.is_locked', true))->count(),
            'deleted' => (clone $baseCountQuery)->onlyTrashed()->count(),
        ];

        $invoiceQuery = Invoice::whereIn('status', ['unpaid', 'partially_paid']);
        if ($user && !$user->isGlobal()) {
            $invoiceQuery->where('branch_id', $user->branch_id);
        }
        $totalPiutang = (float) $invoiceQuery->sum(DB::raw('GREATEST(0, total_amount - amount_paid)'));

        $kpis = [
            'total_clients' => (clone $baseCountQuery)->count(),
            'active_clients' => $counts['active'],
            'unapproved_clients' => $counts['unapproved'],
            'total_piutang' => $totalPiutang,
        ];

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'counts' => $counts,
            'kpis' => $kpis,
            'filters' => $request->only(['search', 'status', 'branch_id', 'employee_id_sales']),
            'allowRegistration' => $allowClientRegistration,
            'branches' => $branches,
            'employees' => $employees,
        ]);
    }

    public function create(): Response
    {
        $branches = Branch::select('id', 'name', 'code')->get();
        $employees = Employee::where('status', 'active')
            ->select('id', 'first_name', 'last_name', 'employee_code')
            ->get()
            ->map(fn($emp) => ['id' => $emp->id, 'name' => trim($emp->first_name . ' ' . $emp->last_name) . ' (' . $emp->employee_code . ')']);

        return Inertia::render('Clients/Create', [
            'branches' => $branches,
            'employees' => $employees,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'client_name' => 'required|string|max:150',
            'email' => 'nullable|string|email|max:100',
            'nik' => 'nullable|string|max:30',
            'npwp' => 'nullable|string|max:30',
            'person_in_charge' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'province_name' => 'nullable|string|max:100',
            'city_name' => 'nullable|string|max:100',
            'district_name' => 'nullable|string|max:100',
            'subdistrict_id' => 'nullable|integer',
            'postal_code' => 'nullable|string|max:10',
            'phone_numbers' => 'nullable|array',
            'phone_numbers.*' => 'nullable|string|max:100',
            'has_credit_limit' => 'nullable|boolean',
            'credit_limit' => 'nullable|numeric|min:0',
            'show_deposit_balance' => 'nullable|boolean',
            'allow_deposit_usage' => 'nullable|boolean',
            'branch_id' => 'required|exists:branches,id',
            'employee_id_sales' => 'nullable|exists:employees,id',
            'is_active' => 'nullable|boolean',
            'create_user_account' => 'nullable|string|in:none,manual',
        ]);

        $wantsManualUser = ($request->input('create_user_account') === 'manual');

        DB::beginTransaction();
        try {
            $clientData = $request->only([
                'client_name', 'email', 'nik', 'npwp', 'person_in_charge', 'address',
                'province_name', 'city_name', 'district_name', 'subdistrict_id', 'postal_code',
                'phone_numbers', 'branch_id', 'employee_id_sales'
            ]);
            $clientData['is_approved'] = false;
            
            $clientData['has_credit_limit'] = $request->boolean('has_credit_limit');
            $clientData['credit_limit'] = $clientData['has_credit_limit'] ? $request->input('credit_limit', 0) : 0;
            $clientData['is_active'] = $request->boolean('is_active', true);

            $clientData['show_deposit_balance'] = $request->boolean('show_deposit_balance', true);
            $clientData['allow_deposit_usage'] = $request->boolean('allow_deposit_usage', true);

            $client = Client::create($clientData);

            DB::commit();

            if ($wantsManualUser) {
                return redirect()->route('admin.client-users.create', [
                    'client_id' => $client->client_id,
                    'name' => $client->person_in_charge ?: $client->client_name,
                    'email' => $client->email ?: '',
                ])->with('success', 'Data Klien berhasil disimpan. Silakan buat akun pengguna portal secara manual untuk klien ini.');
            }

            return redirect()->route('admin.clients.show', $client->client_id)->with('success', 'Klien baru berhasil ditambahkan dan menunggu approval.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menambahkan klien: ' . $e->getMessage());
        }
    }

    public function show(Client $client): Response
    {
        $client->load(['branch', 'salesperson']);
        
        // Hitung piutang dinamis untuk ditampilkan di header UI Vue
        $currentPiutang = $client->getCurrentPiutang();
        $client->setAttribute('current_piutang', $currentPiutang);

        // Memuat Company Banks untuk keperluan form Refund Deposit
        $companyBankAccounts = CompanyBankAccount::getAvailableBanks();

        // Memuat daftar user yang punya akses ke perusahaan ini
        $clientUsers = $client->users()->get(['client_users.client_user_id', 'client_users.name', 'client_users.email', 'client_users.is_locked', 'client_users.created_at']);

        return Inertia::render('Clients/Show', [
            'client' => $client,
            'companyBankAccounts' => $companyBankAccounts,
            'clientUsers' => $clientUsers,
        ]);
    }

    // FIX: Ubah dari return View HTML menjadi JSON API untuk Vue
    public function getTabContent(Request $request, Client $client)
    {
        $tab = $request->get('tab');

        switch ($tab) {
            case 'ledger':
                $data = $client->ledgers()->latest('transaction_date')->latest('ledger_id')->paginate(request('per_page', 10));
                return response()->json($data);

            case 'invoices':
                $data = $client->invoices()->withSum(['payments as total_paid' => fn($q) => $q->where('status', 'completed')], 'amount')->latest('order_date')->paginate(request('per_page', 10));
                return response()->json($data);

            case 'returns':
                $data = InvoiceReturn::where('client_id', $client->client_id)->with('invoice')->latest('return_date')->paginate(request('per_page', 10));
                return response()->json($data);

            case 'adjustments':
                $invoiceIds = $client->invoices()->pluck('invoice_id');
                $data = InvoiceAdjustment::whereIn('invoice_id', $invoiceIds)->with('invoice')->latest('adjustment_date')->paginate(request('per_page', 10));
                return response()->json($data);

            default:
                return response()->json(['error' => 'Tab tidak ditemukan'], 404);
        }
    }

    public function edit(Client $client): Response
    {
        $branches = Branch::select('id', 'name', 'code')->get();
        $employees = Employee::where('status', 'active')
            ->select('id', 'first_name', 'last_name', 'employee_code')
            ->get()
            ->map(fn($emp) => ['id' => $emp->id, 'name' => trim($emp->first_name . ' ' . $emp->last_name) . ' (' . $emp->employee_code . ')']);

        return Inertia::render('Clients/Edit', [
            'client' => $client,
            'branches' => $branches,
            'employees' => $employees,
        ]);
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $validated = $request->validate([
            'client_name' => 'required|string|max:150',
            'email' => 'nullable|string|email|max:100',
            'nik' => 'nullable|string|max:30',
            'npwp' => 'nullable|string|max:30',
            'person_in_charge' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'province_name' => 'nullable|string|max:100',
            'city_name' => 'nullable|string|max:100',
            'district_name' => 'nullable|string|max:100',
            'subdistrict_id' => 'nullable|integer',
            'postal_code' => 'nullable|string|max:10',
            'phone_numbers' => 'nullable|array',
            'phone_numbers.*' => 'nullable|string|max:100',
            'has_credit_limit' => 'nullable|boolean',
            'credit_limit' => 'nullable|numeric|min:0',
            'show_deposit_balance' => 'nullable|boolean',
            'allow_deposit_usage' => 'nullable|boolean',
            'branch_id' => 'required|exists:branches,id',
            'employee_id_sales' => 'nullable|exists:employees,id',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['has_credit_limit'] = $request->boolean('has_credit_limit');
        if (!$validated['has_credit_limit']) {
            $validated['credit_limit'] = 0;
        }

        $validated['show_deposit_balance'] = $request->boolean('show_deposit_balance', true);
        $validated['allow_deposit_usage'] = $request->boolean('allow_deposit_usage', true);
        $validated['is_active'] = $request->boolean('is_active', true);

        $client->update($validated);

        return redirect()->route('admin.clients.show', $client->client_id)->with('success', 'Data klien berhasil diperbarui.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();
        return redirect()->route('admin.clients.index')->with('success', 'Klien berhasil diarsipkan.');
    }

    public function toggleActive(Client $client): RedirectResponse
    {
        $client->update(['is_active' => !$client->is_active]);
        $status = $client->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Klien {$client->client_name} berhasil $status.");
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
        // Lock sekarang di level ClientUser, bukan Client.
        // Lock semua user yang terhubung ke perusahaan ini.
        $users = $client->users;
        if ($users->isEmpty()) {
            return back()->with('error', 'Tidak ada user portal yang terhubung ke perusahaan ini.');
        }
        foreach ($users as $user) {
            $user->update(['is_locked' => true]);
        }
        return back()->with('success', 'Semua akun portal yang terhubung ke ' . $client->client_name . ' telah DIBEKUKAN.');
    }

    public function unlock(Client $client): RedirectResponse
    {
        $users = $client->users;
        if ($users->isEmpty()) {
            return back()->with('error', 'Tidak ada user portal yang terhubung ke perusahaan ini.');
        }
        foreach ($users as $user) {
            $user->update(['is_locked' => false]);
        }
        return back()->with('success', 'Semua akun portal yang terhubung ke ' . $client->client_name . ' telah DIBUKA KEMBALI.');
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
