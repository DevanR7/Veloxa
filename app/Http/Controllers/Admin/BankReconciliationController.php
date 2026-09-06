<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankReconciliation;
use App\Models\CompanyBankAccount;
use App\Models\GeneralLedger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use App\Traits\ValidatesAccountingPeriod;
use Inertia\Inertia;
use Inertia\Response;

class BankReconciliationController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-bank-reconciliations', only: ['index', 'show']),
            new Middleware('can:create-bank-reconciliations', only: ['create', 'store']),
            new Middleware('can:edit-bank-reconciliations', only: ['update', 'edit']),
            new Middleware('can:delete-bank-reconciliations', only: ['destroy']),
            new Middleware('can:process-bank-reconciliations', only: ['cancel', 'forceDestroy']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = BankReconciliation::with(['account', 'companyBankAccount.branch', 'user'])
            ->orderBy('statement_date', 'desc');

        $user = Auth::user();
        if (!$user->isGlobal()) {
            $query->whereHas('companyBankAccount', function($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }

        // --- FITUR BARU: TAB FILTER ---
        $tab = $request->input('tab', 'all');
        if ($tab === 'draft') {
            $query->where('status', 'draft');
        } elseif ($tab === 'reconciled') {
            $query->where('status', 'reconciled');
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        }

        $reconciliations = $query->paginate(request('per_page', 15))->appends($request->query());

        // --- FITUR BARU: STATISTIK DASHBOARD ---
        $statTotalReconciled = BankReconciliation::where('status', 'reconciled')
            ->when(!$user->isGlobal(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->count();
        $statTotalDrafts = BankReconciliation::where('status', 'draft')
            ->when(!$user->isGlobal(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->count();
        $statTotalVoid = BankReconciliation::where('status', 'cancelled')
            ->when(!$user->isGlobal(), fn($q) => $q->where('branch_id', $user->branch_id))
            ->count();

        return Inertia::render('BankReconciliations/Index', [
            'reconciliations' => $reconciliations,
            'stats' => [
                'totalReconciled' => $statTotalReconciled,
                'totalDrafts' => $statTotalDrafts,
                'totalVoid' => $statTotalVoid,
            ],
            'filters' => $request->only('tab')
        ]);
    }

    public function create(): Response
    {
        $bankAccounts = CompanyBankAccount::getAvailableBanks();    
        return Inertia::render('BankReconciliations/Create', [
            'bankAccounts' => $bankAccounts
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id',
            'statement_date' => 'required|date',
            'statement_balance' => 'required|numeric',
        ]);

        if ($this->isDateClosed($validated['statement_date'])) {
            return back()->with('error', 'Gagal: Tanggal Statement berada di periode tahun buku yang sudah ditutup.')->withInput();
        }

        $reconciliationNumber = BankReconciliation::generateNumber($validated['statement_date']);

        $bankAccount = CompanyBankAccount::find($validated['company_bank_account_id']);
        $chartOfAccountId = $bankAccount->chart_of_account_id;
        
        $existing = BankReconciliation::where('chart_of_account_id', $chartOfAccountId)
            ->where('status', 'draft')
            ->first();
            
        if ($existing) {
            return redirect()->route('admin.bank-reconciliations.show', $existing->reconciliation_id)
                ->with('info', 'Anda memiliki draf rekonsiliasi yang belum selesai. Melanjutkan draf tersebut.');
        }

        $closingBalance = GeneralLedger::where('chart_of_account_id', $chartOfAccountId)
            ->where('entry_date', '<=', $validated['statement_date'])
            ->sum(DB::raw('debit - credit'));

        $reconciliation = BankReconciliation::create([
            'branch_id' => Auth::user()->branch_id,
            'reconciliation_number' => $reconciliationNumber,
            'chart_of_account_id' => $chartOfAccountId,
            'company_bank_account_id' => $validated['company_bank_account_id'],
            'statement_date' => $validated['statement_date'],
            'statement_balance' => $validated['statement_balance'],
            'closing_balance' => $closingBalance, 
            'difference' => $closingBalance - $validated['statement_balance'],
            'status' => 'draft',
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('admin.bank-reconciliations.show', $reconciliation->reconciliation_id)
                         ->with('success', 'Kertas kerja rekonsiliasi berhasil dibuat.');
    }

    public function show(BankReconciliation $bankReconciliation): Response
    {
        $bankReconciliation->load(['account', 'companyBankAccount.branch', 'user']);
        if ($bankReconciliation->status === 'cancelled') {
            $bankReconciliation->load('cancellationLog.user');
        }

        $accountId = $bankReconciliation->chart_of_account_id;
        $statementDate = $bankReconciliation->statement_date;

        // Auto-recalculate closing balance
        $actualClosingBalance = GeneralLedger::where('chart_of_account_id', $accountId)
            ->where('entry_date', '<=', $statementDate)
            ->sum(DB::raw('debit - credit'));
        
        if ($bankReconciliation->status !== 'cancelled' && abs($bankReconciliation->closing_balance - $actualClosingBalance) > 0.01) {
            $bankReconciliation->update(['closing_balance' => $actualClosingBalance]);
        }
        $closingBalance = $actualClosingBalance;
        
        $clearedEntries = GeneralLedger::where('bank_reconciliation_id', $bankReconciliation->reconciliation_id)
            ->orderBy('entry_date')
            ->get();

        $unreconciledEntries = GeneralLedger::where('chart_of_account_id', $accountId)
            ->whereNull('bank_reconciliation_id')
            ->where('entry_date', '<=', $statementDate)
            ->orderBy('entry_date')
            ->get();

        $totalClearedNet = $clearedEntries->sum('debit') - $clearedEntries->sum('credit');
        $totalUnreconciledNet = $unreconciledEntries->sum('debit') - $unreconciledEntries->sum('credit');
        
        $statementBalance = $bankReconciliation->statement_balance;
        $currentClearedBalance = $closingBalance - $totalUnreconciledNet;
        $difference = $statementBalance - $currentClearedBalance;

        if ($bankReconciliation->status !== 'cancelled' && abs($bankReconciliation->difference - $difference) > 0.01) {
            $bankReconciliation->update(['difference' => $difference]);
        }

        $calcOpeningBalance = $currentClearedBalance - $totalClearedNet;

        return Inertia::render('BankReconciliations/Show', [
            'bankReconciliation' => $bankReconciliation,
            'clearedEntries' => $clearedEntries,
            'unreconciledEntries' => $unreconciledEntries,
            'closingBalance' => $closingBalance,
            'statementBalance' => $statementBalance,
            'difference' => $difference,
            'calcOpeningBalance' => $calcOpeningBalance
        ]);
    }

    public function update(Request $request, BankReconciliation $bankReconciliation): RedirectResponse
    {
        if ($bankReconciliation->status === 'cancelled') {
            return back()->with('error', 'Kertas kerja yang sudah dibatalkan tidak dapat diproses lagi.');
        }

        $validated = $request->validate([
            'cleared_entries' => 'nullable|array',
            'cleared_entries.*' => 'exists:general_ledgers,ledger_id',
            'action' => 'required|in:save_draft,reconcile',
        ]);
        
        $accountId = $bankReconciliation->chart_of_account_id;
        $reconciliationId = $bankReconciliation->reconciliation_id;
        $clearedEntryIds = $validated['cleared_entries'] ?? [];

        DB::beginTransaction();
        try {
            // Kosongkan semua yang terkait rekonsiliasi ini dulu
            GeneralLedger::where('bank_reconciliation_id', $reconciliationId)
                ->update(['bank_reconciliation_id' => null]);
            
            // Setel ulang yang dicentang
            if (!empty($clearedEntryIds)) {
                GeneralLedger::whereIn('ledger_id', $clearedEntryIds)
                    ->where('chart_of_account_id', $accountId) 
                    ->update(['bank_reconciliation_id' => $reconciliationId]);
            }

            $actualClosingBalance = GeneralLedger::where('chart_of_account_id', $accountId)
                ->where('entry_date', '<=', $bankReconciliation->statement_date)
                ->sum(DB::raw('debit - credit'));

            $statementBalance = $bankReconciliation->statement_balance;

            $totalUnreconciledNet = GeneralLedger::where('chart_of_account_id', $accountId)
                ->whereNull('bank_reconciliation_id')
                ->where('entry_date', '<=', $bankReconciliation->statement_date)
                ->sum(DB::raw('debit - credit'));
            
            $reconciledBalance = $actualClosingBalance - $totalUnreconciledNet;
            $difference = $statementBalance - $reconciledBalance;

            $bankReconciliation->update([
                'closing_balance' => $actualClosingBalance,
                'difference' => $difference,
                'user_id' => Auth::id(),
            ]);

            if ($request->action == 'reconcile') {
                if (abs($difference) > 0.01) {
                    throw new \Exception('Selisih belum nol (Rp ' . number_format($difference, 2) . '). Transaksi sistem tidak balance dengan saldo fisik bank Anda.');
                }

                $bankReconciliation->update(['status' => 'reconciled']);
                DB::commit();
                return redirect()->route('admin.bank-reconciliations.index')
                    ->with('success', 'Rekonsiliasi Selesai! Saldo sistem telah sinkron penuh dengan Rekening Koran.');
            }
            
            DB::commit();
            return back()->with('success', 'Draf Kertas Kerja tersimpan. Anda bisa melanjutkannya nanti.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses: ' . $e->getMessage());
        }
    }

    public function edit(BankReconciliation $bankReconciliation)
    {
        return redirect()->route('admin.bank-reconciliations.show', $bankReconciliation->reconciliation_id);
    }

    /**
     * VOID / CANCEL MECHANISM
     */
    public function cancel(Request $request, BankReconciliation $bankReconciliation): RedirectResponse
    {
        if ($bankReconciliation->status === 'cancelled') {
            return back()->with('error', 'Sudah dibatalkan sebelumnya.');
        }

        $request->validate(['cancel_reason' => 'required|string|max:1000']);

        if ($this->isDateClosed($bankReconciliation->statement_date)) {
            return back()->with('error', "Gagal Batal: Tanggal statement masuk periode tahun buku yang ditutup.");
        }

        DB::beginTransaction();
        try {
            // Unlink semua jurnal yang sudah ditandai
            GeneralLedger::where('bank_reconciliation_id', $bankReconciliation->reconciliation_id)
                ->update(['bank_reconciliation_id' => null]);

            BankReconciliation::cancelDocument($bankReconciliation, 'reconciliation_number', $request->cancel_reason);
            $bankReconciliation->update(['status' => 'cancelled']);

            DB::commit();
            return redirect()->route('admin.bank-reconciliations.index')->with('success', 'Dokumen Rekonsiliasi dibatalkan. Jurnal telah dilepaskan kembali.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan rekonsiliasi: ' . $e->getMessage());
        }
    }

    /**
     * FORCE DELETE
     */
    public function forceDestroy(BankReconciliation $bankReconciliation): RedirectResponse
    {
        if ($bankReconciliation->status !== 'cancelled') {
            return back()->with('error', 'Hanya dokumen rekonsiliasi yang sudah Dibatalkan (Void) yang dapat dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            BankReconciliation::forceDestroyDocument($bankReconciliation, 'reconciliation_number');
            $bankReconciliation->delete();

            DB::commit();
            return redirect()->route('admin.bank-reconciliations.index')->with('success', 'Dokumen rekonsiliasi bank dihapus permanen dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }

    public function destroy(BankReconciliation $bankReconciliation)
    {
        return back()->with('error', 'Gunakan rute cancel() / Batalkan Dokumen (Void).');
    }
}