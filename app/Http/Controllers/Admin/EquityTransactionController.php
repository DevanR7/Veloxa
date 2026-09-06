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
            new Middleware('can:create-equity-transactions', only: ['create', 'store', 'requestApproval']),
            new Middleware('can:edit-equity-transactions', only: ['edit', 'update', 'confirm', 'rejectApproval']),
            new Middleware('can:delete-equity-transactions', only: ['destroy', 'cancel', 'forceDestroy']),
        ];
    }

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $query = EquityTransaction::with(['user', 'approver', 'equityAccount', 'cashBankAccount']);

        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('start_date')) $query->whereDate('transaction_date', '>=', $request->start_date);
        if ($request->filled('end_date')) $query->whereDate('transaction_date', '<=', $request->end_date);
        
        $tab = $request->input('tab', 'active');
        if ($tab === 'draft') {
            $query->whereIn('status', ['draft', 'pending_approval']);
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        } elseif ($tab === 'all') {
            // Tampilkan semua
        } else {
            $query->where('status', 'completed');
        }

        $transactions = $query->latest('transaction_date')->latest('transaction_id')->paginate(request('per_page', 15))->withQueryString();

        // Statistik hanya untuk yang "completed"
        $baseTotalQuery = EquityTransaction::where('status', 'completed')
            ->when(!$user->isGlobal(), fn($q) => $q->where('branch_id', $user->branch_id));
            
        $totalInvestment = (clone $baseTotalQuery)->where('type', 'investment')->sum('amount');
        $totalDrawing = (clone $baseTotalQuery)->where('type', 'drawing')->sum('amount');
        $netModal = $totalInvestment - $totalDrawing;

        return Inertia::render('EquityTransactions/Index', [
            'transactions' => $transactions,
            'totalInvestment' => (float) $totalInvestment,
            'totalDrawing' => (float) $totalDrawing,
            'netModal' => (float) $netModal,
            'filters' => $request->only('start_date', 'end_date', 'tab')
        ]);
    }

    public function create(): Response
    {
        $equityAccounts = ChartOfAccount::where('account_type', 'Ekuitas')->where('is_active', true)->orderBy('account_number')->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->orderBy('account_number')->get();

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

        if ($this->isDateClosed($validated['transaction_date'])) {
             return back()->with('error', 'Gagal: Tanggal transaksi masuk periode tutup buku.')->withInput();
        }

        $equityAccount = ChartOfAccount::find($validated['equity_account_id']);
        $type = ($equityAccount->normal_balance == 'Kredit') ? 'investment' : 'drawing';

        DB::beginTransaction();
        try {
            $transactionNumber = EquityTransaction::generateNumber($validated['transaction_date']);
            
            // Cek Bypass Jurnal
            $action = $request->input('submit_action', 'draft');
            $isBypass = (Auth::user()->isGlobal() || Auth::user()->can('edit-equity-transactions')) && $action === 'posting';
            
            $status = $isBypass ? 'completed' : 'draft';
            $approvedBy = $isBypass ? Auth::id() : null;
            $approvedAt = $isBypass ? now() : null;

            $transaction = EquityTransaction::create([
                'branch_id' => Auth::user()->branch_id, 
                'transaction_number' => $transactionNumber,
                'status' => $status,
                'transaction_date' => $validated['transaction_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'user_id' => Auth::id(),
                'approved_by' => $approvedBy,
                'approved_at' => $approvedAt,
                'equity_account_id' => $validated['equity_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
                'type' => $type,
            ]);

            if ($isBypass) {
                $description = "Modal: " . $transaction->description;
                $debitEntries = []; $creditEntries = [];

                if ($type == 'investment') {
                    $debitEntries[] = [$validated['cash_bank_account_id'], $validated['amount'], $description];
                    $creditEntries[] = [$validated['equity_account_id'], $validated['amount'], $description];
                } else {
                    $debitEntries[] = [$validated['equity_account_id'], $validated['amount'], $description];
                    $creditEntries[] = [$validated['cash_bank_account_id'], $validated['amount'], $description];
                }

                $this->accountingService->postJournal(
                    $transactionNumber, $validated['transaction_date'], $description,
                    $debitEntries, $creditEntries, $transaction, Auth::id()
                );
            }

            DB::commit();
            $msg = $isBypass ? 'Transaksi modal disetujui dan diposting ke Buku Besar.' : 'Draf transaksi modal berhasil dibuat.';
            return redirect()->route('admin.equity-transactions.show', $transaction->transaction_id)->with('success', $msg);
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage())->withInput();
        }
    }

    public function requestApproval(EquityTransaction $equityTransaction): RedirectResponse
    {
        if ($equityTransaction->status !== 'draft') return back()->with('error', 'Hanya dokumen Draft yang bisa diajukan.');
        $equityTransaction->update(['status' => 'pending_approval']);
        return back()->with('success', 'Dokumen diajukan untuk disetujui Manajer/Atasan.');
    }

    public function rejectApproval(Request $request, EquityTransaction $equityTransaction): RedirectResponse
    {
        if ($equityTransaction->status !== 'pending_approval') return back()->with('error', 'Hanya dokumen Menunggu Persetujuan yang bisa ditolak.');
        $request->validate(['reject_notes' => 'required|string|max:500']);
        
        $equityTransaction->update([
            'status' => 'draft',
            'description' => $equityTransaction->description . "\n[Ditolak: " . $request->reject_notes . "]"
        ]);
        return back()->with('success', 'Transaksi ditolak dan dikembalikan menjadi Draft.');
    }

    public function confirm(EquityTransaction $equityTransaction): RedirectResponse
    {
        if (!in_array($equityTransaction->status, ['draft', 'pending_approval'])) {
            return back()->with('error', 'Hanya dokumen Draft atau Pending yang bisa diposting.');
        }

        if ($this->isDateClosed($equityTransaction->transaction_date)) {
             return back()->with('error', 'Gagal: Tanggal transaksi masuk periode tutup buku.');
        }

        DB::beginTransaction();
        try {
            $equityTransaction->update([
                'status' => 'completed',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            $description = "Modal: " . $equityTransaction->description;
            $debitEntries = []; $creditEntries = [];

            if ($equityTransaction->type == 'investment') {
                $debitEntries[] = [$equityTransaction->cash_bank_account_id, $equityTransaction->amount, $description];
                $creditEntries[] = [$equityTransaction->equity_account_id, $equityTransaction->amount, $description];
            } else {
                $debitEntries[] = [$equityTransaction->equity_account_id, $equityTransaction->amount, $description];
                $creditEntries[] = [$equityTransaction->cash_bank_account_id, $equityTransaction->amount, $description];
            }

            $this->accountingService->postJournal(
                $equityTransaction->transaction_number, $equityTransaction->transaction_date, $description,
                $debitEntries, $creditEntries, $equityTransaction, Auth::id()
            );

            DB::commit();
            return back()->with('success', 'Transaksi Modal disetujui dan Jurnal diposting.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memposting: ' . $e->getMessage());
        }
    }

    public function show(EquityTransaction $equityTransaction): Response
    {
        $equityTransaction->load(['user', 'approver', 'equityAccount', 'cashBankAccount']);
        if ($equityTransaction->status === 'cancelled') {
            $equityTransaction->load('cancellationLog.user');
        }

        return Inertia::render('EquityTransactions/Show', ['transaction' => $equityTransaction]);
    }

    public function edit(EquityTransaction $equityTransaction): Response|RedirectResponse
    {
        if (!in_array($equityTransaction->status, ['draft', 'pending_approval'])) {
            return back()->with('error', 'Transaksi yang sudah diposting atau dibatalkan tidak dapat diedit langsung. Silakan Batalkan (Void) dan buat baru.');
        }

        $equityAccounts = ChartOfAccount::where('account_type', 'Ekuitas')->where('is_active', true)->orderBy('account_number')->get();
        $cashAccounts = ChartOfAccount::where('account_type', 'Aset')->where('is_active', true)->orderBy('account_number')->get();
        
        return Inertia::render('EquityTransactions/Edit', [
            'transaction' => $equityTransaction,
            'equityAccounts' => $equityAccounts,
            'cashAccounts' => $cashAccounts
        ]);
    }

    public function update(Request $request, EquityTransaction $equityTransaction): RedirectResponse
    {   
        if (!in_array($equityTransaction->status, ['draft', 'pending_approval'])) return back()->with('error', 'Tidak bisa diupdate.');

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
            $newStatus = $equityTransaction->status === 'pending_approval' ? 'draft' : $equityTransaction->status;

            $equityTransaction->update([
                'transaction_date' => $validated['transaction_date'],
                'amount' => $validated['amount'],
                'description' => $validated['description'],
                'equity_account_id' => $validated['equity_account_id'],
                'cash_bank_account_id' => $validated['cash_bank_account_id'],
                'type' => $type,
                'status' => $newStatus
            ]);

            DB::commit();
            return redirect()->route('admin.equity-transactions.show', $equityTransaction->transaction_id)->with('success', 'Draf Transaksi Modal berhasil diperbarui.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengupdate data: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(EquityTransaction $equityTransaction)
    {
        return back()->with('error', 'Gunakan rute cancel() / Batalkan Dokumen (Void).');
    }

    public function cancel(Request $request, EquityTransaction $equityTransaction): RedirectResponse
    {
        if ($equityTransaction->status === 'cancelled') return back()->with('error', 'Sudah dibatalkan sebelumnya.');
        $request->validate(['cancel_reason' => 'required|string|max:1000']);
        
        $journalGroupId = $equityTransaction->transaction_number;
        if ($error = $this->checkTransactionLock($equityTransaction->transaction_date, $journalGroupId)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        DB::beginTransaction();
        try {
            if ($equityTransaction->status === 'completed') {
                $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
                if ($originalEntries->isNotEmpty()) {
                    $debitEntries = []; $creditEntries = [];
                    foreach ($originalEntries as $entry) {
                        if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal Modal: " . $entry->description];
                        if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal Modal: " . $entry->description];
                    }
                    
                    $this->accountingService->postJournal(
                        $journalGroupId . "-REV", now(), 
                        "Reversal Transaksi Modal #" . $equityTransaction->transaction_number, 
                        $debitEntries, $creditEntries, $equityTransaction, Auth::id()
                    );
                }
            }

            EquityTransaction::cancelDocument($equityTransaction, 'transaction_number', $request->cancel_reason);
            $equityTransaction->update(['status' => 'cancelled']);
            
            DB::commit();
            return redirect()->route('admin.equity-transactions.index')->with('success', 'Transaksi dibatalkan. Nomor dokumen telah dibebaskan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    public function forceDestroy(EquityTransaction $equityTransaction): RedirectResponse
    {   
        if (!in_array($equityTransaction->status, ['cancelled', 'draft'])) {
            return back()->with('error', 'Hanya data yang sudah Dibatalkan (Void) atau Draft yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            EquityTransaction::forceDestroyDocument($equityTransaction, 'transaction_number');
            
            \App\Models\GeneralLedger::where('journal_group_id', $equityTransaction->transaction_number)->delete();
            \App\Models\GeneralLedger::where('journal_group_id', $equityTransaction->transaction_number . "-REV")->delete();

            $equityTransaction->delete();
            DB::commit();
            return redirect()->route('admin.equity-transactions.index')->with('success', 'Data Transaksi Modal dihapus permanen dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }
}