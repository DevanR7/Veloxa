<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyBankAccount;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Models\ChartOfAccount;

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

    public function index(Request $request): View
    {
        $query = CompanyBankAccount::with(['account', 'branch']);

        // ========================================================
        // FIX BUG: ISOLASI DATA REKENING BANK BERDASARKAN CABANG
        // ========================================================
        $user = Auth::user();
        if (!$user->isGlobal()) {
            $query->where(function($q) use ($user) {
                $q->where('branch_id', $user->branch_id) // Hanya bisa lihat Rekening Cabangnya sendiri
                  ->orWhereNull('branch_id');            // DAN biarkan mereka melihat Rekening Pusat (HQ)
            });
        }

        // Filter Sampah
        if ($request->get('status') === 'trash') {
            $query->onlyTrashed();
        }

        // Pencarian
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('bank_name', 'like', "%{$search}%")
                  ->orWhere('account_name', 'like', "%{$search}%")
                  ->orWhere('account_number', 'like', "%{$search}%");
            });
        }

        $accounts = $query->orderBy('bank_name')->paginate(15)->appends($request->query());
        return view('admin.company_bank_accounts.index', compact('accounts'));
    }

    public function create(): View
    {
        $assetAccounts = ChartOfAccount::where('account_type', 'Aset')
                            ->where('is_active', true)
                            ->orderBy('account_number')
                            ->get();
        
        $branches = \App\Models\Branch::orderBy('name')->get();
                            
        return view('admin.company_bank_accounts.create', compact('assetAccounts', 'branches'));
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
            'show_in_pdf' => 'required|boolean',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);

        CompanyBankAccount::create($validated);
        
        return redirect()->route('admin.company-bank-accounts.index')
                         ->with('success', 'Akun bank baru berhasil ditambahkan.');
    }

    public function edit(CompanyBankAccount $companyBankAccount): View
    {
        $assetAccounts = ChartOfAccount::where('account_type', 'Aset')
                            ->where('is_active', true)
                            ->orderBy('account_number')
                            ->get();
                            
        $branches = \App\Models\Branch::orderBy('name')->get(); 
                            
        return view('admin.company_bank_accounts.edit', [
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
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);

        $companyBankAccount->update($validated);
        
        return redirect()->route('admin.company-bank-accounts.index')
                         ->with('success', 'Akun bank berhasil diperbarui.');
    }

    public function destroy(CompanyBankAccount $companyBankAccount): RedirectResponse
    {
        try {
            $companyBankAccount->delete();
            return redirect()
                ->route('admin.company-bank-accounts.index')
                ->with('success', 'Akun bank dipindahkan ke sampah.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus akun: ' . $e->getMessage());
        }
    }

    public function restore($id): RedirectResponse
    {
        try {
            $account = CompanyBankAccount::onlyTrashed()->findOrFail($id);
            $account->restore();
            return redirect()
                ->route('admin.company-bank-accounts.index', ['status' => 'trash'])
                ->with('success', 'Akun bank berhasil dipulihkan.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memulihkan akun: ' . $e->getMessage());
        }
    }

    public function forceDelete($id): RedirectResponse
    {
        try {
            $account = CompanyBankAccount::onlyTrashed()->findOrFail($id);

            if ($account->salesPayments()->exists() || $account->purchasePayments()->exists()) {
                return back()->with('error', 'Gagal: Akun ini memiliki riwayat transaksi pembayaran. Tidak bisa dihapus permanen demi integritas laporan.');
            }

            $account->forceDelete();
            return redirect()
                ->route('admin.company-bank-accounts.index', ['status' => 'trash'])
                ->with('success', 'Akun bank dihapus permanen.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }
}