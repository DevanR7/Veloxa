<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EquityTransaction;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use App\Models\ChartOfAccount;
use App\Services\AccountingService;
use Illuminate\Support\Facades\DB;
use App\Traits\ValidatesAccountingPeriod;
use Inertia\Inertia;
use Inertia\Response;

class EquityTransactionController extends Controller implements HasMiddleware
{   
    use ValidatesAccountingPeriod;
    protected $accountingService;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-equity-transactions', only: ['index', 'show']),
            new Middleware('can:create-equity-transactions', only: ['create', 'store']),
            new Middleware('can:edit-equity-transactions', only: ['edit', 'update']),
            new Middleware('can:delete-equity-transactions', only: ['destroy']),
        ];
    }

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(Request $request): Response
    {
        $query = EquityTransaction::with(['user', 'equityAccount', 'cashBankAccount']);

        if ($request->filled('start_date')) {
            $query->whereDate('transaction_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('transaction_date', '<=', $request->end_date);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $transactions = $query->latest('transaction_date')->paginate(15)->appends($request->query());

        // Kalkulasi Summary
        $queryTotals = clone $query; 
        $totalInvestment = $queryTotals->where('type', 'investment')->sum('amount');
        
        $queryTotals = clone $query; 
        $totalDrawing = $queryTotals->where('type', 'drawing')->sum('amount');
        $netModal = $totalInvestment - $totalDrawing;

        return Inertia::render('EquityTransactions/Index', [
            'transactions' => $transactions,
            'totalInvestment' => $totalInvestment,
            'totalDrawing' => $totalDrawing,
            'netModal' => $netModal,
            'filters' => $request->only('start_date', 'end_date', 'type')
        ]);
    }

    public function create(): Response
    {
        $equityAccounts = ChartOfAccount::where('account_type', 'Ekuitas')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();

        return Inertia::render('EquityTransactions/Create', [
            'equityAccounts' => $equityAccounts,
            'cashAccounts' => $cashAccounts
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'equity_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);

        $equityAccount = ChartOfAccount::find($validated['equity_account_id']);
        // Tipe ditentukan otomatis berdasarkan saldo normal akun ekuitas
        $type = ($equityAccount->normal_balance == 'Kredit') ? 'investment' : 'drawing';

        DB::beginTransaction();
        try {

            // GENERATE NOMOR BERDASARKAN TANGGAL INPUTAN
            $transactionNumber = EquityTransaction::generateNumber($validated['transaction_date']);

            $transaction = EquityTransaction::create([
                'branch_id' => Auth::user()->branch_id, 
                'transaction_number' => $transactionNumber,
                'transaction_date' => $validated['transaction_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'user_id' => Auth::id(),
                'equity_account_id' => $validated['equity_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
                'type' => $type,
            ]);

            // ID Jurnal menggunakan Nomor Transaksi
            $journalGroupId = $transactionNumber;
            $description = "Modal: " . $transaction->description;
            $debitEntries = [];
            $creditEntries = [];

            if ($type == 'investment') {
                $debitEntries[] = [$validated['cash_bank_account_id'], $validated['amount']];
                $creditEntries[] = [$validated['equity_account_id'], $validated['amount']];
            } else {
                $debitEntries[] = [$validated['equity_account_id'], $validated['amount']];
                $creditEntries[] = [$validated['cash_bank_account_id'], $validated['amount']];
            }

            $this->accountingService->postJournal(
                $journalGroupId,
                $validated['transaction_date'],
                $description,
                $debitEntries,
                $creditEntries,
                $transaction, 
                Auth::id()
            );

            DB::commit();
            return redirect()->route('admin.equity-transactions.index')->with('success', 'Transaksi modal berhasil dicatat dan dijurnal.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(EquityTransaction $equityTransaction): Response
    {
        $equityAccounts = ChartOfAccount::where('account_type', 'Ekuitas')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')
                                ->where('is_active', true)
                                ->orderBy('account_number')
                                ->get();
        
        return Inertia::render('EquityTransactions/Edit', [
            'transaction' => $equityTransaction,
            'equityAccounts' => $equityAccounts,
            'cashAccounts' => $cashAccounts
        ]);
    }

    public function update(Request $request, EquityTransaction $equityTransaction): RedirectResponse
    {   
        // FIX: Gunakan transaction_number untuk mengunci jurnal
        $journalGroupId = $equityTransaction->transaction_number;

        if ($error = $this->checkTransactionLock($equityTransaction->transaction_date, $journalGroupId)) {
            return back()->with('error', "Gagal Update: " . $error);
        }

        if ($request->filled('transaction_date') && $this->isDateClosed($request->transaction_date)) {
             return back()->with('error', "Gagal Update: Tanggal baru masuk periode tutup buku.");
        }

        $validated = $request->validate([
            'transaction_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'equity_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
        ]);

        $equityAccount = ChartOfAccount::find($validated['equity_account_id']);
        $type = ($equityAccount->normal_balance == 'Kredit') ? 'investment' : 'drawing';

        DB::beginTransaction();
        try {
            $equityTransaction->update([
                'transaction_date' => $validated['transaction_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'equity_account_id' => $validated['equity_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
                'type' => $type,
            ]);

            $description = "Modal (Update): " . $equityTransaction->description;
            $debitEntries = [];
            $creditEntries = [];

            if ($type == 'investment') {
                $debitEntries[] = [$validated['cash_bank_account_id'], $validated['amount']];
                $creditEntries[] = [$validated['equity_account_id'], $validated['amount']];
            } else {
                $debitEntries[] = [$validated['equity_account_id'], $validated['amount']];
                $creditEntries[] = [$validated['cash_bank_account_id'], $validated['amount']];
            }

            $this->accountingService->postJournal(
                $journalGroupId,
                $validated['transaction_date'],
                $description,
                $debitEntries,
                $creditEntries,
                $equityTransaction,
                Auth::id()
            );

            DB::commit();
            return redirect()->route('admin.equity-transactions.index')->with('success', 'Transaksi modal berhasil diupdate.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate data: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(EquityTransaction $equityTransaction): RedirectResponse
    {   
        // FIX: Gunakan transaction_number
        $journalGroupId = $equityTransaction->transaction_number;

        if ($error = $this->checkTransactionLock($equityTransaction->transaction_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }
        
        DB::beginTransaction();
        try {
            $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
            if ($originalEntries->isNotEmpty()) {
                $debitEntries = []; $creditEntries = [];
                foreach ($originalEntries as $entry) {
                    if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal Modal: " . $entry->description];
                    if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal Modal: " . $entry->description];
                }
                
                $this->accountingService->postJournal(
                    $journalGroupId . "-REV", 
                    now(), 
                    "Reversal Transaksi Modal #" . $equityTransaction->transaction_number, 
                    $debitEntries, 
                    $creditEntries, 
                    $equityTransaction, 
                    Auth::id()
                );
            }

            $equityTransaction->delete();
            
            DB::commit();
            return redirect()->route('admin.equity-transactions.index')->with('success', 'Transaksi modal berhasil dihapus dan dijurnal balik.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus data: ' . $e->getMessage());
        }
    }
}