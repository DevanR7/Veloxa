<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FixedAsset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Models\ChartOfAccount;
use App\Services\AccountingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Traits\ValidatesAccountingPeriod;   
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

// IMPORT INERTIA & RESPONSE
use Inertia\Inertia;
use Inertia\Response;

/**
 * ====================================================================================
 * KONTROLER ASET TETAP (FIXED ASSETS) - INERTIA MODERNIZED
 * ====================================================================================
 */
class FixedAssetController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-fixed-assets', only: ['index', 'show']),
            new Middleware('can:create-fixed-assets', only: ['create', 'store']),
            new Middleware('can:edit-fixed-assets', only: ['edit', 'update']),
            new Middleware('can:delete-fixed-assets', only: ['destroy']),
        ];
    }

    protected $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(Request $request): Response
    {
        $query = FixedAsset::with([
            'user', 
            'assetAccount', 
            'cashBankAccount',
            'accumulatedDepreciationAccount', 
            'depreciationExpenseAccount'
        ]);
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('asset_name', 'like', "%{$search}%");
        }
        
        $fixedAssets = $query->latest('purchase_date')->paginate(15)->appends($request->query());
        
        return Inertia::render('FixedAssets/Index', [
            'fixedAssets' => $fixedAssets,
            'filters' => $request->only(['search'])
        ]);
    }

    public function create(): Response
    {
        $assetAccounts = ChartOfAccount::where('account_type', 'Aset')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        $cashAccounts = $assetAccounts->filter(function($account) {
            return str_contains($account->account_name, 'Kas') || str_contains($account->account_name, 'Bank');
        })->values(); // Reset array keys agar rapi saat diconvert ke JSON

        $contraAssetAccounts = $assetAccounts->filter(function($account) {
            return str_contains($account->account_name, 'Akumulasi');
        })->values();

        $expenseAccounts = ChartOfAccount::where('account_type', 'Beban')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();
                                
        return Inertia::render('FixedAssets/Create', [
            'assetAccounts' => $assetAccounts->values(),
            'cashAccounts' => $cashAccounts,
            'contraAssetAccounts' => $contraAssetAccounts,
            'expenseAccounts' => $expenseAccounts
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'asset_name' => 'required|string|max:255',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:1',
            'description' => 'nullable|string',
            'fixed_asset_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required_if:is_migrated,false|nullable|exists:chart_of_accounts,account_id',
            'accumulated_depreciation_account_id' => 'required|exists:chart_of_accounts,account_id',
            'depreciation_expense_account_id' => 'required|exists:chart_of_accounts,account_id',
            'depreciation_method' => 'required|in:straight_line,double_declining',
            'useful_life_months' => 'required|integer|min:1',
            'salvage_value' => 'required|numeric|min:0',
            'is_migrated' => 'required|boolean',
            'accumulated_depreciation_at_migration' => 'required_if:is_migrated,true|numeric|min:0',
        ]);
        
        if ($validated['salvage_value'] >= $validated['purchase_cost']) {
            return back()->with('error', 'Nilai Sisa tidak boleh lebih besar atau sama dengan Harga Beli.')->withInput();
        }
        
        DB::beginTransaction();
        try {
            $asset = FixedAsset::create([
                'branch_id' => Auth::user()->branch_id, // Integrasi Multi-Branch
                'asset_name' => $validated['asset_name'],
                'purchase_date' => $validated['purchase_date'],
                'purchase_cost' => $validated['purchase_cost'],
                'description' => $validated['description'],
                'user_id' => Auth::id(),
                'fixed_asset_account_id' => $validated['fixed_asset_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'] ?? null,
                'accumulated_depreciation_account_id' => $validated['accumulated_depreciation_account_id'],
                'depreciation_expense_account_id' => $validated['depreciation_expense_account_id'],
                'depreciation_method' => $validated['depreciation_method'],
                'useful_life_months' => $validated['useful_life_months'],
                'salvage_value' => $validated['salvage_value'],
                'is_migrated' => $validated['is_migrated'],
                'accumulated_depreciation_at_migration' => $validated['accumulated_depreciation_at_migration'] ?? 0,
            ]);

            if (!$validated['is_migrated']) {
                $journalGroupId = "FASSET-" . $asset->asset_id;
                $description = "Pembelian Aset Tetap: " . $asset->asset_name;

                $debitEntries = [
                    [$validated['fixed_asset_account_id'], $validated['purchase_cost']]
                ];
                $creditEntries = [
                    [$validated['cash_bank_account_id'], $validated['purchase_cost']]
                ];

                $this->accountingService->postJournal(
                    $journalGroupId,
                    $validated['purchase_date'],
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $asset, 
                    Auth::id()
                );
            }
            
            DB::commit();
            return redirect()->route('admin.fixed-assets.index')->with('success', $validated['is_migrated'] ? 'Aset migrasi berhasil dicatat tanpa jurnal ganda.' : 'Aset tetap berhasil dicatat dan dijurnal otomatis.');
            
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan data aset: ' . $e->getMessage())->withInput();
        }
    }

    public function show(FixedAsset $fixedAsset): Response
    {
        // Muat semua relasi akun, user, cabang, dan riwayat penyusutan terbaru
        $fixedAsset->load([
            'user',
            'branch',
            'assetAccount',
            'cashBankAccount',
            'accumulatedDepreciationAccount',
            'depreciationExpenseAccount',
            'depreciations' => function($query) {
                $query->latest('depreciation_date')->latest('id');
            }
        ]);

        return Inertia::render('FixedAssets/Show', [
            'fixedAsset' => $fixedAsset
        ]);
    }

    public function edit(FixedAsset $fixedAsset): Response|RedirectResponse
    {
        if ($fixedAsset->depreciations()->exists()) {
             return redirect()->route('admin.fixed-assets.index')->with('error', 'Gagal: Aset ini sudah memiliki riwayat kalkulasi penyusutan sistem dan tidak dapat diubah lagi.');
        }

        $assetAccounts = ChartOfAccount::where('account_type', 'Aset')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        $cashAccounts = $assetAccounts->filter(function($account) {
            return str_contains($account->account_name, 'Kas') || str_contains($account->account_name, 'Bank');
        })->values();

        $contraAssetAccounts = $assetAccounts->filter(function($account) {
            return str_contains($account->account_name, 'Akumulasi');
        })->values();

        $expenseAccounts = ChartOfAccount::where('account_type', 'Beban')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        return Inertia::render('FixedAssets/Edit', [
            'fixedAsset' => $fixedAsset,
            'assetAccounts' => $assetAccounts->values(),
            'cashAccounts' => $cashAccounts,
            'contraAssetAccounts' => $contraAssetAccounts,
            'expenseAccounts' => $expenseAccounts
        ]);
    }

    public function update(Request $request, FixedAsset $fixedAsset): RedirectResponse
    {   
        $journalGroupId = "FASSET-" . $fixedAsset->asset_id;

        if (!$fixedAsset->is_migrated && $error = $this->checkTransactionLock($fixedAsset->purchase_date, $journalGroupId)) {
            return back()->with('error', "Gagal Update: " . $error);
        }   
        if (!$fixedAsset->is_migrated && $request->filled('purchase_date') && $this->isDateClosed($request->purchase_date)) {
             return back()->with('error', "Gagal Update: Tanggal pembelian baru masuk periode tutup buku.");
        }
        if ($fixedAsset->depreciations()->exists()) {
             return back()->with('error', 'Gagal: Aset ini sudah memiliki riwayat penyusutan dan tidak dapat diubah lagi.');
        }
        
        $validated = $request->validate([
            'asset_name' => 'required|string|max:255',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:1',
            'description' => 'nullable|string',
            'fixed_asset_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required_if:is_migrated,false|nullable|exists:chart_of_accounts,account_id',
            'accumulated_depreciation_account_id' => 'required|exists:chart_of_accounts,account_id',
            'depreciation_expense_account_id' => 'required|exists:chart_of_accounts,account_id',
            'depreciation_method' => 'required|in:straight_line,double_declining',
            'useful_life_months' => 'required|integer|min:1',
            'salvage_value' => 'required|numeric|min:0',
            'is_migrated' => 'required|boolean',
            'accumulated_depreciation_at_migration' => 'required_if:is_migrated,true|numeric|min:0',
        ]);
        
        if ($validated['salvage_value'] >= $validated['purchase_cost']) {
            return back()->with('error', 'Nilai Sisa tidak boleh lebih besar atau sama dengan Harga Beli.')->withInput();
        }
        
        DB::beginTransaction();
        try {
            $currentBookValue = $validated['is_migrated'] ? max(0, $validated['purchase_cost'] - ($validated['accumulated_depreciation_at_migration'] ?? 0)) : $validated['purchase_cost'];

            $fixedAsset->update([
                'asset_name' => $validated['asset_name'],
                'purchase_date' => $validated['purchase_date'],
                'purchase_cost' => $validated['purchase_cost'],
                'description' => $validated['description'],
                'fixed_asset_account_id' => $validated['fixed_asset_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'] ?? null,
                'accumulated_depreciation_account_id' => $validated['accumulated_depreciation_account_id'],
                'depreciation_expense_account_id' => $validated['depreciation_expense_account_id'],
                'depreciation_method' => $validated['depreciation_method'],
                'useful_life_months' => $validated['useful_life_months'],
                'salvage_value' => $validated['salvage_value'],
                'is_migrated' => $validated['is_migrated'],
                'accumulated_depreciation_at_migration' => $validated['accumulated_depreciation_at_migration'] ?? 0,
                'current_book_value' => $currentBookValue, // Set ulang nilai buku awal
            ]);

            if (!$validated['is_migrated']) {
                $description = "Pembelian Aset (Update): " . $fixedAsset->asset_name;

                $debitEntries = [
                    [$validated['fixed_asset_account_id'], $validated['purchase_cost']]
                ];
                $creditEntries = [
                    [$validated['cash_bank_account_id'], $validated['purchase_cost']]
                ];

                $this->accountingService->postJournal(
                    $journalGroupId,
                    $validated['purchase_date'],
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $fixedAsset,
                    Auth::id()
                );
            } else {
                // If it was changed to migrated, delete the journal if it existed
                if (!$fixedAsset->getOriginal('is_migrated')) {
                    \App\Models\GeneralLedger::where('journal_group_id', $journalGroupId)->delete();
                }
            }

            DB::commit();
            return redirect()->route('admin.fixed-assets.index')->with('success', 'Data aset tetap berhasil diperbarui.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate data: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(FixedAsset $fixedAsset): RedirectResponse
    {   
        $journalGroupId = "FASSET-" . $fixedAsset->asset_id;

        if (!$fixedAsset->is_migrated && $error = $this->checkTransactionLock($fixedAsset->purchase_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }
        if ($fixedAsset->depreciations()->exists()) {
             return back()->with('error', 'Gagal: Aset ini sudah memiliki riwayat akumulasi penyusutan berjalan dan tidak dapat dihapus.');
        }

        DB::beginTransaction();
        try {
            if (!$fixedAsset->is_migrated) {
                // Hapus Jurnal Lama (Slate Clean) dan Buat Reversal
                $journalGroupIdReversal = "FASSET-REVERSAL-" . $fixedAsset->asset_id;
                $description = "Reversal Pembelian Aset (Hapus): " . $fixedAsset->asset_name;

                $debitEntries = [
                    [$fixedAsset->cash_bank_account_id, $fixedAsset->purchase_cost]
                ];
                $creditEntries = [
                    [$fixedAsset->fixed_asset_account_id, $fixedAsset->purchase_cost]
                ];
                
                $this->accountingService->postJournal(
                    $journalGroupIdReversal,
                    now(), 
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $fixedAsset,
                    Auth::id()
                );
                
                // Hapus jurnal asli bawaan FASSET-{id} agar pembukuan bersih
                \App\Models\GeneralLedger::where('journal_group_id', "FASSET-" . $fixedAsset->asset_id)->delete();
            }

            $fixedAsset->delete();
            
            DB::commit();
            return redirect()->route('admin.fixed-assets.index')->with('success', 'Aset tetap berhasil dihapus' . (!$fixedAsset->is_migrated ? ' dan pembukuan dibalik.' : '.'));
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus aset: ' . $e->getMessage());
        }
    }
}