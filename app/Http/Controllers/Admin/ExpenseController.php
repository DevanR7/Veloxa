<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ChartOfAccount;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use App\Traits\ValidatesAccountingPeriod;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

/**
 * ====================================================================================
 * KONTROLER PENGELUARAN (EXPENSES)
 * Menangani pencatatan biaya operasional harian. 
 * Setiap transaksi di sini langsung memicu Jurnal Umum (Debit: Beban, Kredit: Kas/Bank).
 * ====================================================================================
 */
class ExpenseController extends Controller implements HasMiddleware
{   
    use ValidatesAccountingPeriod; // Mencegah pencatatan biaya pada periode yang sudah tutup buku
    protected $accountingService;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-expenses', only: ['index', 'show']),
            new Middleware('can:create-expenses', only: ['create', 'store']),
            new Middleware('can:edit-expenses', only: ['edit', 'update']),
            new Middleware('can:delete-expenses', only: ['destroy']),
        ];
    }

    public function __construct(AccountingService $accountingService)
    {
        
        $this->accountingService = $accountingService;
    }

    public function index(Request $request): View
    {
        // [PERBAIKAN TEMUAN 3]: Isolasi data pengeluaran berdasarkan cabang user
        $user = Auth::user();
        $query = Expense::with(['user', 'expenseAccount', 'cashBankAccount']); 

        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('category', 'like', "%{$search}%");
            });
        }
        
        if ($request->filled('start_date')) {
            $query->whereDate('expense_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('expense_date', '<=', $request->end_date);
        }

        $expenses = $query->latest('expense_date')->paginate(15)->appends($request->query());
        $totalExpenses = $query->sum('amount'); 
        
        return view('admin.expenses.index', compact('expenses', 'totalExpenses'));
    }

    public function create(): View
    {
        $expenseAccounts = ChartOfAccount::where('account_type', 'Beban')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        return view('admin.expenses.create', compact('expenseAccounts', 'cashAccounts'));
    }

    /**
     * [STORE]
     * Menyimpan data pengeluaran dan mem-posting Jurnal Akuntansi secara otomatis.
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Validasi Input
        $validated = $request->validate([
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id', // Akun Beban (E)
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id', // Akun Kas/Bank (A)
        ]);

        // 2. Proteksi Tutup Buku
        if ($this->isDateClosed($validated['expense_date'])) {
             return back()->with('error', 'Gagal: Tanggal pengeluaran masuk periode tutup buku.')->withInput();
        }

        $expenseAccount = ChartOfAccount::find($validated['chart_of_account_id']);
        
        DB::beginTransaction();
        try {
            // 3. Simpan data Pengeluaran
            $expense = Expense::create([
                'branch_id' => Auth::user()->branch_id,
                'expense_date' => $validated['expense_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'user_id' => Auth::id(),
                'chart_of_account_id' => $validated['chart_of_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
                'category' => $expenseAccount->account_name, 
            ]);

            // 4. PERSAPAN JURNAL UMUM
            $journalGroupId = "EXP-" . $expense->expense_id;
            $description = "Beban: " . $expense->description;

            // Debit: Akun Beban (Biaya bertambah)
            $debitEntries = [
                [$validated['chart_of_account_id'], $validated['amount'], "Pembebanan Biaya"]
            ];
            // Kredit: Akun Kas/Bank (Aset berkurang)
            $creditEntries = [
                [$validated['cash_bank_account_id'], $validated['amount'], "Pembayaran Biaya"]
            ];

            // 5. Posting ke Buku Besar (General Ledger)
            $this->accountingService->postJournal(
                $journalGroupId,
                $validated['expense_date'],
                $description,
                $debitEntries,
                $creditEntries,
                $expense,
                Auth::id()
            );

            DB::commit();
            return redirect()->route('admin.expenses.index')->with('success', 'Data pengeluaran berhasil disimpan dan dijurnal.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(Expense $expense): View
    {
        $expenseAccounts = ChartOfAccount::where('account_type', 'Beban')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();
        
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        return view('admin.expenses.edit', compact('expense', 'expenseAccounts', 'cashAccounts'));
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {   
        $journalGroupId = "EXP-" . $expense->expense_id;

        if ($error = $this->checkTransactionLock($expense->expense_date, $journalGroupId)) {
            return back()->with('error', "Gagal Update: " . $error);
        }
        if ($request->filled('expense_date') && $this->isDateClosed($request->expense_date)) {
            return back()->with('error', "Gagal Update: Tanggal baru masuk periode tutup buku.");
        }

        $validated = $request->validate([
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);

        $expenseAccount = ChartOfAccount::find($validated['chart_of_account_id']);

        DB::beginTransaction();
        try {
            $expense->update([
                'expense_date' => $validated['expense_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'chart_of_account_id' => $validated['chart_of_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
                'category' => $expenseAccount->account_name, 
            ]);

            $description = "Beban (Update): " . $expense->description;

            $debitEntries = [
                [$validated['chart_of_account_id'], $validated['amount'], "Pembebanan Biaya"]
            ];
            $creditEntries = [
                [$validated['cash_bank_account_id'], $validated['amount'], "Pembayaran Biaya"]
            ];

            // Hapus Jurnal Lama Dulu Sebelum Membuat yang Baru
            DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->delete();

            $this->accountingService->postJournal(
                $journalGroupId,
                $validated['expense_date'],
                $description,
                $debitEntries,
                $creditEntries,
                $expense, 
                Auth::id()
            );

            DB::commit();
            return redirect()->route('admin.expenses.index')->with('success', 'Data pengeluaran berhasil diupdate.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate data: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Expense $expense): RedirectResponse
    {   
        $journalGroupId = "EXP-" . $expense->expense_id;
        if ($error = $this->checkTransactionLock($expense->expense_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }
        
        DB::beginTransaction();
        try {
            $reversalGroupId = "EXP-REVERSAL-" . $expense->expense_id;
            $description = "Reversal Beban: " . $expense->description;

            // Posisi Dibalik (Kredit -> Debit, Debit -> Kredit)
            $debitEntries = [
                [$expense->cash_bank_account_id, $expense->amount, "Reversal Kas/Bank Masuk"]
            ];
            $creditEntries = [
                [$expense->chart_of_account_id, $expense->amount, "Reversal Pembebanan Biaya"]
            ];
            
            $this->accountingService->postJournal(
                $reversalGroupId,
                now(), 
                $description,
                $debitEntries,
                $creditEntries,
                $expense,
                Auth::id()
            );
            
            $expense->delete();
            
            DB::commit();
            return redirect()->route('admin.expenses.index')->with('success', 'Data pengeluaran berhasil dihapus.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }
}
