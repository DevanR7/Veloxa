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
            new Middleware('can:create-loans', only: ['create', 'store', 'submit']),
            new Middleware('can:edit-loans', only: ['edit', 'update', 'approve']),
            new Middleware('can:delete-loans', only: ['destroy', 'cancel', 'forceDelete']),
        ];
    }

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(Request $request): Response
    {
        $query = Loan::with(['loanAccount', 'cashBankAccount', 'user', 'approver']);
        
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('loan_number', 'like', '%' . $request->search . '%')
                  ->orWhere('lender_name', 'like', '%' . $request->search . '%')
                  ->orWhere('reference_number', 'like', '%' . $request->search . '%');
            });
        }
        
        if ($request->filled('start_date')) $query->whereDate('loan_date', '>=', $request->start_date);
        if ($request->filled('end_date')) $query->whereDate('loan_date', '<=', $request->end_date);
        if ($request->filled('tab') && $request->tab !== 'all') $query->where('status', $request->tab);

        $loans = $query->latest('loan_date')->latest('loan_id')->paginate(request('per_page', 15))->withQueryString();
        
        // --- STATISTIK UNTUK GRID CARDS ---
        $statRemainingBalance = Loan::where('status', 'active')->sum('remaining_balance');
        $statTotalPrincipal = Loan::whereIn('status', ['active', 'paid_off'])->sum('principal_amount');
        $statTotalPaidOff = Loan::where('status', 'paid_off')->count();
        $statTotalInterest = \App\Models\LoanPayment::sum('interest_paid');

        return Inertia::render('Loans/Index', [
            'loans' => $loans,
            'stats' => [
                'remainingBalance' => (float) $statRemainingBalance,
                'totalPrincipal' => (float) $statTotalPrincipal,
                'totalPaidOff' => (int) $statTotalPaidOff,
                'totalInterest' => (float) $statTotalInterest,
            ],
            'filters' => $request->only(['search', 'start_date', 'end_date', 'tab'])
        ]);
    }

    public function create(): Response
    {
        $loanAccounts = ChartOfAccount::where('account_type', 'Liabilitas')->where('is_active', true)->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->get();

        return Inertia::render('Loans/Create', [
            'loanAccounts' => $loanAccounts,
            'cashAccounts' => $cashAccounts
        ]);
    }

    // TAHAP 1: SIMPAN SEBAGAI DRAFT
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLoan($request);
        
        DB::beginTransaction();
        try {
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
                'status' => 'draft',
                'user_id' => Auth::id(),
                'loan_account_id' => $validated['loan_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
            ]);

            DB::commit();
            return redirect()->route('admin.loans.show', $loan->loan_id)
                ->with('success', "Draft Dokumen $loanNumber berhasil disimpan. Silakan ajukan untuk Approval.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage())->withInput();
        }
    }

    // TAHAP 2: AJUKAN PERSETUJUAN
    public function submit(Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'draft') return back()->with('error', 'Hanya dokumen Draft yang bisa diajukan.');
        
        $loan->update(['status' => 'pending']);
        return back()->with('success', 'Dokumen berhasil diajukan untuk Approval (Pending).');
    }

    // TAHAP 3: SETUJUI & POSTING JURNAL
    public function approve(Loan $loan): RedirectResponse
    {
        if ($loan->status !== 'pending') return back()->with('error', 'Hanya dokumen berstatus Pending yang bisa disetujui.');

        if ($this->isDateClosed($loan->loan_date)) {
            return back()->with('error', 'Gagal: Tanggal dokumen berada dalam periode tutup buku.');
        }

        DB::beginTransaction();
        try {
            $loan->update([
                'status' => 'active',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            // POSTING JURNAL (Menerima Uang Masuk)
            $journalGroupId = "LOAN-" . $loan->loan_id;
            $description = "Penerimaan Pinjaman [" . $loan->loan_number . "]: " . $loan->lender_name;

            // Debit: Kas bertambah
            $debitEntries = [[$loan->cash_bank_account_id, $loan->principal_amount]];
            // Kredit: Hutang bertambah
            $creditEntries = [[$loan->loan_account_id, $loan->principal_amount]];

            $this->accountingService->postJournal($journalGroupId, $loan->loan_date, $description, $debitEntries, $creditEntries, $loan, Auth::id());

            DB::commit();
            return back()->with('success', 'Pinjaman disetujui. Dana diakui dan Jurnal Akuntansi telah diposting.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memposting jurnal: ' . $e->getMessage());
        }
    }

    public function show(Loan $loan): Response
    {
        $loan->load(['payments.user', 'payments.cashBankAccount', 'payments.interestExpenseAccount', 'loanAccount', 'cashBankAccount', 'cancellationLog', 'approver', 'user']); 
        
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
        if (in_array($loan->status, ['active', 'paid_off', 'cancelled'])) {
            return redirect()->route('admin.loans.show', $loan->loan_id)
                ->with('error', 'Dokumen pinjaman yang sudah diposting atau dibatalkan tidak dapat diedit. Silakan lakukan Void jika terjadi kesalahan.');
        }

        $loanAccounts = ChartOfAccount::where('account_type', 'Liabilitas')->where('is_active', true)->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->get();

        return Inertia::render('Loans/Edit', [
            'loan' => $loan,
            'loanAccounts' => $loanAccounts,
            'cashAccounts' => $cashAccounts
        ]);
    }

    public function update(Request $request, Loan $loan): RedirectResponse
    {   
        if (in_array($loan->status, ['active', 'paid_off', 'cancelled'])) {
            return back()->with('error', 'Dokumen yang sudah diposting tidak dapat diedit.');
        }

        $validated = $this->validateLoan($request);
        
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

            DB::commit();
            return redirect()->route('admin.loans.show', $loan->loan_id)->with('success', 'Data draf pinjaman berhasil diupdate.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate data: ' . $e->getMessage())->withInput();
        }
    }

    public function cancel(Request $request, Loan $loan): RedirectResponse
    {
        $request->validate(['cancel_reason' => 'required|string|max:1000']);

        if ($loan->payments()->exists()) {
            return back()->with('error', 'Pinjaman ini tidak bisa dibatalkan karena sudah memiliki riwayat cicilan. Hapus cicilan terlebih dahulu.');
        }

        DB::beginTransaction();
        try {
            // Reversal jurnal HANYA JIKA pinjaman sudah masuk buku besar
            if (in_array($loan->status, ['active', 'paid_off'])) {
                $journalGroupId = "LOAN-" . $loan->loan_id;
                
                if ($error = $this->checkTransactionLock($loan->loan_date, $journalGroupId)) {
                    return back()->with('error', "Gagal Batal: " . $error);
                }

                $journalGroupIdReversal = "LOAN-REVERSAL-" . $loan->loan_id;
                $description = "Void Penerimaan Pinjaman [" . $loan->loan_number . "]: " . $loan->lender_name;

                // Balikkan: Debit Hutang, Kredit Kas
                $debitEntries = [[$loan->loan_account_id, $loan->principal_amount]];
                $creditEntries = [[$loan->cash_bank_account_id, $loan->principal_amount]];
                
                $this->accountingService->postJournal($journalGroupIdReversal, now(), $description, $debitEntries, $creditEntries, $loan, Auth::id());
            }

            Loan::cancelDocument($loan, 'loan_number', $request->cancel_reason);

            $loan->update([
                'status' => 'cancelled',
                'remaining_balance' => 0
            ]);

            DB::commit();
            return redirect()->route('admin.loans.index')->with('success', 'Dokumen berhasil dibatalkan (Void). Nomor urut dibebaskan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan dokumen: ' . $e->getMessage());
        }
    }

    public function destroy(Request $request, Loan $loan) {
        return $this->cancel($request, $loan); // Standar form helper
    }

    public function forceDelete(Loan $loan): RedirectResponse
    {
        // REVISI: Hanya dokumen yang sudah Void/Cancelled yang bisa dihapus permanen.
        if ($loan->status !== 'cancelled') {
            return back()->with('error', 'Hanya dokumen yang sudah Dibatalkan (Void) yang bisa dihapus secara permanen.');
        }

        DB::beginTransaction();
        try {
            Loan::forceDestroyDocument($loan, 'loan_number');
            
            \App\Models\GeneralLedger::where('journal_group_id', "LOAN-" . $loan->loan_id)->delete();
            \App\Models\GeneralLedger::where('journal_group_id', "LOAN-REVERSAL-" . $loan->loan_id)->delete();
            
            $loan->delete();
            
            DB::commit();
            return redirect()->route('admin.loans.index')->with('success', 'Data pinjaman dihapus permanen dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }

    private function validateLoan(Request $request)
    {
        return $request->validate([
            'lender_name' => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:255',
            'loan_date' => 'required|date',
            'principal_amount' => 'required|numeric|min:1',
            'description' => 'nullable|string',
            'loan_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);
    }
}