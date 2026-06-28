<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ChartOfAccountController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-chart-of-accounts', only: ['index']),
            new Middleware('can:create-chart-of-accounts', only: ['create', 'store']),
            new Middleware('can:edit-chart-of-accounts', only: ['edit', 'update']),
            new Middleware('can:delete-chart-of-accounts', only: ['destroy']),
        ];
    }

    public function index(): Response
    {
        $allAccounts = ChartOfAccount::orderBy('account_number', 'asc')->get();
        $flattenedAccounts = collect();

        $buildTree = function($parentId, $depth, $path = []) use (&$buildTree, $allAccounts, &$flattenedAccounts) {
            $children = $allAccounts->where('parent_account_id', $parentId);
            
            foreach ($children as $child) {
                $child->depth = $depth;
                $child->ancestors = $path;
                $child->has_children = $allAccounts->where('parent_account_id', $child->account_id)->isNotEmpty();
                
                $flattenedAccounts->push($child);
                
                $currentPath = array_merge($path, [$child->account_id]);
                $buildTree($child->account_id, $depth + 1, $currentPath);
            }
        };

        $buildTree(null, 0);

        // Ubah menjadi Response Inertia
        return Inertia::render('ChartOfAccounts/Index', [
            'accounts' => $flattenedAccounts->values()->all() // .values() memastikan ini menjadi array JSON biasa
        ]);
    }

    public function create(): Response
    {
        $parentAccounts = ChartOfAccount::orderBy('account_number', 'asc')
            ->get()
            ->map(fn($acc) => ['value' => $acc->account_id, 'label' => $acc->account_number . ' - ' . $acc->account_name]);
            
        $accountTypes = collect(['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'])
            ->map(fn($type) => ['value' => $type, 'label' => $type]);
            
        $normalBalances = collect(['Debit', 'Kredit'])
            ->map(fn($bal) => ['value' => $bal, 'label' => $bal]);

        return Inertia::render('ChartOfAccounts/Create', [
            'parentAccounts' => $parentAccounts,
            'accountTypes' => $accountTypes,
            'normalBalances' => $normalBalances
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account_number' => 'required|string|max:20|unique:chart_of_accounts,account_number',
            'account_name' => 'required|string|max:255',
            'account_type' => ['required', Rule::in(['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'])],
            'normal_balance' => ['required', Rule::in(['Debit', 'Kredit'])],
            'parent_account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'is_active' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $normalBalanceRules = [
            'Aset' => 'Debit', 'HPP' => 'Debit', 'Beban' => 'Debit',
            'Liabilitas' => 'Kredit', 'Ekuitas' => 'Kredit', 'Pendapatan' => 'Kredit',
        ];
        if ($normalBalanceRules[$validated['account_type']] !== $validated['normal_balance']) {
            return back()->with('error', "Akun tipe {$validated['account_type']} harus memiliki Normal Balance {$normalBalanceRules[$validated['account_type']]}.")->withInput();
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['parent_account_id'] = $validated['parent_account_id'] ?? null;

        ChartOfAccount::create($validated);

        return redirect()->route('admin.chart-of-accounts.index')->with('success', 'Akun baru berhasil ditambahkan.');
    }

    public function edit(ChartOfAccount $chartOfAccount): Response
    {
        $parentAccounts = ChartOfAccount::where('account_id', '!=', $chartOfAccount->account_id) 
            ->orderBy('account_number', 'asc')
            ->get()
            ->map(fn($acc) => ['value' => $acc->account_id, 'label' => $acc->account_number . ' - ' . $acc->account_name]);
            
        $accountTypes = collect(['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'])
            ->map(fn($type) => ['value' => $type, 'label' => $type]);
            
        $normalBalances = collect(['Debit', 'Kredit'])
            ->map(fn($bal) => ['value' => $bal, 'label' => $bal]);

        return Inertia::render('ChartOfAccounts/Edit', [
            'account' => $chartOfAccount,
            'parentAccounts' => $parentAccounts,
            'accountTypes' => $accountTypes,
            'normalBalances' => $normalBalances
        ]);
    }

    public function update(Request $request, ChartOfAccount $chartOfAccount): RedirectResponse
    {
        $validated = $request->validate([
            'account_number' => [
                'required', 'string', 'max:20',
                Rule::unique('chart_of_accounts')->ignore($chartOfAccount->account_id, 'account_id')
            ],
            'account_name' => 'required|string|max:255',
            'account_type' => ['required', Rule::in(['Aset', 'Liabilitas', 'Ekuitas', 'Pendapatan', 'HPP', 'Beban'])],
            'normal_balance' => ['required', Rule::in(['Debit', 'Kredit'])],
            'parent_account_id' => 'nullable|exists:chart_of_accounts,account_id',
            'is_active' => 'boolean',
            'description' => 'nullable|string',
        ]);

        $normalBalanceRules = [
            'Aset' => 'Debit', 'HPP' => 'Debit', 'Beban' => 'Debit',
            'Liabilitas' => 'Kredit', 'Ekuitas' => 'Kredit', 'Pendapatan' => 'Kredit',
        ];
        if ($normalBalanceRules[$validated['account_type']] !== $validated['normal_balance']) {
            return back()->with('error', "Akun tipe {$validated['account_type']} harus memiliki Normal Balance {$normalBalanceRules[$validated['account_type']]}.")->withInput();
        }

        $validated['is_active'] = $request->has('is_active');
        $validated['parent_account_id'] = $validated['parent_account_id'] ?? null;
        
        $chartOfAccount->update($validated);

        return redirect()->route('admin.chart-of-accounts.index')->with('success', 'Akun berhasil diperbarui.');
    }

    public function destroy(ChartOfAccount $chartOfAccount): RedirectResponse
    {
        if ($chartOfAccount->children()->exists()) {
            return back()->with('error', 'Gagal: Akun ini tidak bisa dihapus karena memiliki sub-akun.');
        }

        $existsInLedger = \Illuminate\Support\Facades\DB::table('general_ledgers')
            ->where('chart_of_account_id', $chartOfAccount->account_id)
            ->exists();

        if ($existsInLedger) {
            return back()->with('error', 'Gagal: Akun ini sudah digunakan dalam transaksi jurnal. Silakan non-aktifkan saja status akunnya.');
        }

        $isDefault = \App\Models\Setting::where('value', $chartOfAccount->account_id)->exists();
        if ($isDefault) {
            return back()->with('error', 'Gagal: Akun ini digunakan sebagai Akun Default di Pengaturan Sistem.');
        }

        try {
            $chartOfAccount->delete();
            return redirect()->route('admin.chart-of-accounts.index')->with('success', 'Akun berhasil dihapus.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus akun: ' . $e->getMessage());
        }
    }
}
