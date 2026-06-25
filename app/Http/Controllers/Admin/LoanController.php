<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\ChartOfAccount;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use App\Traits\ValidatesAccountingPeriod;

class LoanController extends Controller implements HasMiddleware
{   
    use ValidatesAccountingPeriod;
    protected $accountingService;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-loans', only: ['index', 'show']),
            new Middleware('can:create-loans', only: ['create', 'store']),
            new Middleware('can:edit-loans', only: ['edit', 'update']),
            // Tambahkan hak akses untuk operasi pembatalan & hapus permanen
            new Middleware('can:delete-loans', only: ['destroy', 'cancel', 'forceDelete']),
        ];
    }

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(Request $request): Response
    {
        $query = Loan::with(['loanAccount', 'cashBankAccount']);
        
        // Filtering untuk Pencarian & Pagination di Sisi Inertia Vue
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('loan_number', 'like', '%' . $request->search . '%')
                  ->orWhere('lender_name', 'like', '%' . $request->search . '%')
                  ->orWhere('reference_number', 'like', '%' . $request->search . '%');
            });
        }
        
        if ($request->filled('start_date')) {
            $query->whereDate('loan_date', '>=', $request->start_date);
        }
        
        if ($request->filled('end_date')) {
            $query->whereDate('loan_date', '<=', $request->end_date);
        }

        if ($request->filled('tab') && $request->tab !== 'all') {
            $query->where('status', $request->tab);
        }

        $loans = $query->latest('loan_date')->paginate(15)->withQueryString();
        
        // Hitung total hutang aktif untuk Dashboard/Header Card
        $totalActiveLoans = Loan::where('status', 'active')->sum('remaining_balance');

        return Inertia::render('Loans/Index', [
            'loans' => $loans,
            'totalActiveLoans' => (float) $totalActiveLoans,
            'filters' => $request->only(['search', 'start_date', 'end_date', 'tab'])
        ]);
    }

    public function create(): Response
    {
        $loanAccounts = ChartOfAccount::where('account_type', 'Liabilitas')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();
        
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        return Inertia::render('Loans/Create', [
            'loanAccounts' => $loanAccounts,
            'cashAccounts' => $cashAccounts
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lender_name' => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:255',
            'loan_date' => 'required|date',
            'principal_amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
            'loan_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);
        
        DB::beginTransaction();
        try {
            // Generate nomor dokumen mengikuti tanggal yang diinput user
            $loanNumber = Loan::generateNumber($validated['loan_date']);

            $loan = Loan::create([
                'branch_id' => Auth::user()->branch_id, 
                'loan_number' => $loanNumber,
                'lender_name' => $validated['lender_name'],
                'reference_number' => $validated['reference_number'] ?? null,
                'loan_date' => $validated['loan_date'],
                'principal_amount' => $validated['principal_amount'],
                'remaining_balance' => $validated['principal_amount'], 
                'description' => $validated['description'],
                'status' => 'active',
                'user_id' => Auth::id(),
                'loan_account_id' => $validated['loan_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
            ]);

            $journalGroupId = "LOAN-" . $loan->loan_id;
            $description = "Penerimaan Pinjaman [$loanNumber]: " . $loan->lender_name;

            $debitEntries = [[$validated['cash_bank_account_id'], $validated['principal_amount']]];
            $creditEntries = [[$validated['loan_account_id'], $validated['principal_amount']]];

            $this->accountingService->postJournal($journalGroupId, $validated['loan_date'], $description, $debitEntries, $creditEntries, $loan, Auth::id());

            DB::commit();
            return redirect()->route('admin.loans.index')->with('success', "Dokumen $loanNumber berhasil disimpan dan dijurnal.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage())->withInput();
        }
    }

    public function show(Loan $loan): Response
    {
        $loan->load(['payments.user', 'payments.cashBankAccount', 'payments.interestExpenseAccount', 'loanAccount', 'cashBankAccount']); 
        
        // TAMBAHKAN INI UNTUK MODAL PEMBAYARAN
        $expenseAccounts = ChartOfAccount::where('account_type', 'Beban')->where('is_active', true)->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->get();

        return Inertia::render('Loans/Show', [
            'loan' => $loan,
            'expenseAccounts' => $expenseAccounts,
            'cashAccounts' => $cashAccounts
        ]);
    }

    public function edit(Loan $loan): Response
    {
        $loanAccounts = ChartOfAccount::where('account_type', 'Liabilitas')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        return Inertia::render('Loans/Edit', [
            'loan' => $loan,
            'loanAccounts' => $loanAccounts,
            'cashAccounts' => $cashAccounts
        ]);
    }

    public function update(Request $request, Loan $loan): RedirectResponse
    {   
        $journalGroupId = "LOAN-" . $loan->loan_id;
        if ($error = $this->checkTransactionLock($loan->loan_date, $journalGroupId)) {
            return back()->with('error', "Gagal Update: " . $error);
        }
        
        if ($loan->payments()->exists()) {
            return back()->with('error', 'Pinjaman ini tidak bisa diedit karena sudah memiliki riwayat pembayaran.');
        }

        $validated = $request->validate([
            'lender_name' => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:255',
            'loan_date' => 'required|date',
            'principal_amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
            'loan_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);
        
        DB::beginTransaction();
        try {
            $loan->update([
                'lender_name' => $validated['lender_name'],
                'reference_number' => $validated['reference_number'] ?? null,
                'loan_date' => $validated['loan_date'],
                'principal_amount' => $validated['principal_amount'],
                'remaining_balance' => $validated['principal_amount'],
                'description' => $validated['description'],
                'loan_account_id' => $validated['loan_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
            ]);

            $description = "Penerimaan Pinjaman (Update) [" . $loan->loan_number . "]: " . $loan->lender_name;
            $debitEntries = [[$validated['cash_bank_account_id'], $validated['principal_amount']]];
            $creditEntries = [[$validated['loan_account_id'], $validated['principal_amount']]];

            $this->accountingService->postJournal($journalGroupId, $validated['loan_date'], $description, $debitEntries, $creditEntries, $loan, Auth::id());

            DB::commit();
            return redirect()->route('admin.loans.index')->with('success', 'Data pinjaman berhasil diupdate.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate data: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Loan $loan): RedirectResponse
    {
        // Standar destroy dari route::resource kita arahkan langsung ke forceDelete
        return $this->forceDelete($loan);
    }

    public function cancel(Request $request, Loan $loan): RedirectResponse
    {
        $request->validate(['cancel_reason' => 'required|string']);

        $journalGroupId = "LOAN-" . $loan->loan_id;
        if ($error = $this->checkTransactionLock($loan->loan_date, $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }
        
        if ($loan->payments()->exists()) {
            return back()->with('error', 'Pinjaman ini tidak bisa dibatalkan karena sudah memiliki riwayat pembayaran.');
        }

        DB::beginTransaction();
        try {
            // Balikkan Jurnal (Reversal)
            $journalGroupIdReversal = "LOAN-REVERSAL-" . $loan->loan_id;
            $description = "Void Pinjaman [" . $loan->loan_number . "]: " . $loan->lender_name;

            $debitEntries = [[$loan->loan_account_id, $loan->principal_amount]];
            $creditEntries = [[$loan->cash_bank_account_id, $loan->principal_amount]];
            
            $this->accountingService->postJournal($journalGroupIdReversal, now(), $description, $debitEntries, $creditEntries, $loan, Auth::id());

            // Rename nomor dokumen (Trait)
            Loan::cancelDocument($loan, 'loan_number', $request->cancel_reason);

            // Update status dan nol-kan saldo
            $loan->update([
                'status' => 'cancelled',
                'remaining_balance' => 0
            ]);

            DB::commit();
            return redirect()->route('admin.loans.index')->with('success', 'Dokumen berhasil di-void. Jurnal dibalikkan dan nomor urut dibebaskan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan dokumen: ' . $e->getMessage());
        }
    }

    public function forceDelete(Loan $loan): RedirectResponse
    {
        DB::beginTransaction();
        try {
            // Hapus physical document cancellation log terlebih dahulu (Trait)
            Loan::forceDestroyDocument($loan, 'loan_number');
            
            // Hapus record utamanya
            $loan->delete();
            
            DB::commit();
            return redirect()->route('admin.loans.index')->with('success', 'Data pinjaman beserta log-nya berhasil dihapus permanen.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }
}