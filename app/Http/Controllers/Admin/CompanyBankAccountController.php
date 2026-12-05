<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyBankAccount;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Models\ChartOfAccount;
use App\Models\Branch;
use Inertia\Inertia;
use Inertia\Response;

class CompanyBankAccountController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-bank-accounts', only: ['index']),
            new Middleware('can:create-bank-accounts', only: ['create', 'store']),
            new Middleware('can:edit-bank-accounts', only: ['edit', 'update']),
            new Middleware('can:delete-bank-accounts', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = CompanyBankAccount::with(['account', 'branch']);

        $user = Auth::user();
        if (!$user->isGlobal()) {
            $query->where(function($q) use ($user) {
                $q->where('branch_id', $user->branch_id)
                  ->orWhereNull('branch_id');
            });
        }

        $isTrashMode = $request->get('status') === 'trash';
        if ($isTrashMode) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('bank_name', 'like', "%{$search}%")
                  ->orWhere('account_name', 'like', "%{$search}%")
                  ->orWhere('account_number', 'like', "%{$search}%");
            });
        }

        $accounts = $query->orderBy('bank_name')->paginate(request('per_page', 15))->withQueryString();
        
        $accounts->getCollection()->transform(function ($account) {
            $account->can_force_delete = $account->canBeForceDeleted();
            $account->activity_count = $account->getActivityHistoryCount();
            return $account;
        });
        
        return Inertia::render('CompanyBankAccounts/Index', [
            'accounts' => $accounts,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        // Format untuk PrimeVue SelectInput
        $assetAccounts = ChartOfAccount::where('account_type', 'Aset')
            ->where('is_active', true)
            ->orderBy('account_number')
            ->get()
            ->map(fn($item) => ['value' => $item->account_id, 'label' => $item->account_number . ' - ' . $item->account_name]);
            
        $branches = Branch::orderBy('name')
            ->get()
            ->map(fn($item) => ['value' => $item->id, 'label' => $item->name]);
                            
        return Inertia::render('CompanyBankAccounts/Create', [
            'assetAccounts' => $assetAccounts,
            'branches' => $branches
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id', 
            'bank_name' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'is_active' => 'required|boolean',
            'show_in_invoice' => 'required|boolean',
            'show_in_purchase_order' => 'required|boolean',
            'show_in_client_portal' => 'required|boolean',
            'show_in_web' => 'required|boolean',
            'show_in_pdf' => 'required|boolean',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);

        CompanyBankAccount::create($validated);
        
        return redirect()->route('admin.company-bank-accounts.index')->with('success', 'Akun bank baru berhasil ditambahkan.');
    }

    public function edit(CompanyBankAccount $companyBankAccount): Response
    {
        $assetAccounts = ChartOfAccount::where('account_type', 'Aset')
            ->where('is_active', true)
            ->orderBy('account_number')
            ->get()
            ->map(fn($item) => ['value' => $item->account_id, 'label' => $item->account_number . ' - ' . $item->account_name]);
                            
        $branches = Branch::orderBy('name')
            ->get()
            ->map(fn($item) => ['value' => $item->id, 'label' => $item->name]);
                            
        return Inertia::render('CompanyBankAccounts/Edit', [
            'account' => $companyBankAccount,
            'assetAccounts' => $assetAccounts,
            'branches' => $branches
        ]);
    }

    public function update(Request $request, CompanyBankAccount $companyBankAccount): RedirectResponse
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id', 
            'bank_name' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'account_number' => 'nullable|string|max:50',
            'is_active' => 'required|boolean',
            'show_in_invoice' => 'required|boolean',
            'show_in_purchase_order' => 'required|boolean',
            'show_in_pdf' => 'required|boolean',
            'show_in_client_portal' => 'required|boolean',
            'show_in_web' => 'required|boolean',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);

        $companyBankAccount->update($validated);
        
        return redirect()->route('admin.company-bank-accounts.index')->with('success', 'Akun bank berhasil diperbarui.');
    }

    public function destroy(CompanyBankAccount $companyBankAccount): RedirectResponse
    {
        $companyBankAccount->delete();
        return redirect()->route('admin.company-bank-accounts.index')->with('success', 'Akun bank dipindahkan ke arsip.');
    }

    public function restore($id): RedirectResponse
    {
        $account = CompanyBankAccount::onlyTrashed()->findOrFail($id);
        $account->restore();
        return redirect()->route('admin.company-bank-accounts.index', ['status' => 'trash'])->with('success', 'Akun bank berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $account = CompanyBankAccount::onlyTrashed()->findOrFail($id);

        if (!$account->canBeForceDeleted()) {
            return back()->with('error', 'Gagal: Akun ini memiliki riwayat transaksi perbankan (' . $account->getActivityHistoryCount() . ' transaksi). Tidak bisa dihapus permanen demi integritas laporan & audit keuangan.');
        }

        $account->forceDelete();
        return redirect()->route('admin.company-bank-accounts.index', ['status' => 'trash'])->with('success', 'Akun bank dihapus permanen.');
    }
}
