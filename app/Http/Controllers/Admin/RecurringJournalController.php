<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RecurringJournal;
use App\Models\RecurringJournalLog;
use App\Models\RecurringJournalItem;
use App\Models\ChartOfAccount;
use App\Models\ManualJournal;
use App\Models\ManualJournalEntry;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use App\Traits\ValidatesAccountingPeriod;

class RecurringJournalController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-recurring-journals', only: ['index']),
            new Middleware('can:create-recurring-journals', only: ['create', 'store']),
            new Middleware('can:edit-recurring-journals', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('can:delete-recurring-journals', only: ['destroy']),
        ];
    }
    use ValidatesAccountingPeriod;

    protected $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(): Response
    {
        $user = Auth::user();
        $query = RecurringJournal::with('creator');

        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

        $schedules = $query->orderBy('created_at', 'desc')->paginate(request('per_page', 10));
        
        $logsQuery = RecurringJournalLog::with('recurringJournal');
        if (!$user->isGlobal()) {
            $logsQuery->whereHas('recurringJournal', function($q) use ($user) {
                $q->where('branch_id', $user->branch_id);
            });
        }
        $pendingLogs = $logsQuery->where('status', 'draft')->orderBy('run_date', 'asc')->get();

        return Inertia::render('RecurringJournals/Index', [
            'schedules' => $schedules,
            'pendingLogs' => $pendingLogs
        ]);
    }

    public function create(): Response
    {
        $accounts = ChartOfAccount::orderBy('account_number')->get();
        return Inertia::render('RecurringJournals/Create', [
            'accounts' => $accounts
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'frequency' => 'required|in:daily,weekly,monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'items' => 'required|array|min:2',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
            'items.*.debit' => 'required|numeric|min:0',
            'items.*.credit' => 'required|numeric|min:0',
        ]);

        $user = Auth::user();

        // Validate balance
        $totalDebit = collect($request->items)->sum('debit');
        $totalCredit = collect($request->items)->sum('credit');

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            return back()->with('error', 'Total Debit dan Kredit harus seimbang (Balance).');
        }
        if ($totalDebit <= 0) {
            return back()->with('error', 'Total jurnal tidak boleh nol.');
        }

        DB::beginTransaction();
        try {
            $journal = RecurringJournal::create([
                'branch_id' => $user->isGlobal() ? null : $user->branch_id,
                'name' => $request->name,
                'description' => $request->description,
                'frequency' => $request->frequency,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'next_run_date' => $request->start_date, // initial run
                'is_active' => true,
                'created_by' => $user->user_id,
            ]);

            foreach ($request->items as $item) {
                RecurringJournalItem::create([
                    'recurring_journal_id' => $journal->recurring_journal_id,
                    'chart_of_account_id' => $item['chart_of_account_id'],
                    'debit' => $item['debit'],
                    'credit' => $item['credit'],
                    'description' => $item['description'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('admin.recurring-journals.index')->with('success', 'Jadwal jurnal rutin berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat jadwal: ' . $e->getMessage());
        }
    }

    public function edit(RecurringJournal $recurringJournal): Response
    {
        $recurringJournal->load('items');
        $accounts = ChartOfAccount::orderBy('account_number')->get();
        return Inertia::render('RecurringJournals/Edit', [
            'journal' => $recurringJournal,
            'accounts' => $accounts
        ]);
    }

    public function update(Request $request, RecurringJournal $recurringJournal): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'frequency' => 'required|in:daily,weekly,monthly,yearly',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'items' => 'required|array|min:2',
            'items.*.chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
            'items.*.debit' => 'required|numeric|min:0',
            'items.*.credit' => 'required|numeric|min:0',
        ]);

        $totalDebit = collect($request->items)->sum('debit');
        $totalCredit = collect($request->items)->sum('credit');

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            return back()->with('error', 'Total Debit dan Kredit harus seimbang (Balance).');
        }
        if ($totalDebit <= 0) {
            return back()->with('error', 'Total jurnal tidak boleh nol.');
        }

        DB::beginTransaction();
        try {
            $recurringJournal->update([
                'name' => $request->name,
                'description' => $request->description,
                'frequency' => $request->frequency,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
            ]);

            // Sync items (delete old, create new is easier than finding differences)
            $recurringJournal->items()->delete();

            foreach ($request->items as $item) {
                RecurringJournalItem::create([
                    'recurring_journal_id' => $recurringJournal->recurring_journal_id,
                    'chart_of_account_id' => $item['chart_of_account_id'],
                    'debit' => $item['debit'],
                    'credit' => $item['credit'],
                    'description' => $item['description'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('admin.recurring-journals.index')->with('success', 'Jadwal jurnal rutin berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui jadwal: ' . $e->getMessage());
        }
    }

    public function toggleStatus(RecurringJournal $recurringJournal): RedirectResponse
    {
        $recurringJournal->update([
            'is_active' => !$recurringJournal->is_active
        ]);
        
        $status = $recurringJournal->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Jadwal jurnal rutin berhasil {$status}.");
    }

    public function destroy(RecurringJournal $recurringJournal): RedirectResponse
    {
        DB::beginTransaction();
        try {
            $recurringJournal->delete();
            DB::commit();
            return redirect()->route('admin.recurring-journals.index')->with('success', 'Jadwal jurnal rutin berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus jadwal: ' . $e->getMessage());
        }
    }

    public function postLog(Request $request, RecurringJournalLog $log): RedirectResponse
    {
        if ($log->status !== 'draft') {
            return back()->with('error', 'Jurnal ini sudah diproses.');
        }

        $journal = $log->recurringJournal;
        $items = $journal->items;

        if ($this->isDateClosed($log->run_date)) {
            return back()->with('error', 'Gagal: Tahun buku untuk tanggal ' . $log->run_date->format('Y-m-d') . ' sudah ditutup.');
        }

        DB::beginTransaction();
        try {
            $totalDebit = $items->sum('debit');
            $totalCredit = $items->sum('credit');
            
            $journalNumber = ManualJournal::generateJournalNumber($log->run_date);

            $manualJournal = ManualJournal::create([
                'branch_id' => $journal->branch_id,
                'journal_number' => $journalNumber,
                'entry_date' => $log->run_date,
                'description' => 'AUTO: ' . $journal->name . ' (' . $log->run_date->format('Y-m-d') . ')',
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'user_id' => Auth::id(),
            ]);

            $debitEntries = [];
            $creditEntries = [];

            foreach ($items as $item) {
                ManualJournalEntry::create([
                    'journal_id' => $manualJournal->journal_id,
                    'chart_of_account_id' => $item->chart_of_account_id,
                    'debit' => $item->debit,
                    'credit' => $item->credit,
                    'description' => $item->description,
                ]);

                if ($item->debit > 0) {
                    $debitEntries[] = [$item->chart_of_account_id, $item->debit, $item->description];
                }
                if ($item->credit > 0) {
                    $creditEntries[] = [$item->chart_of_account_id, $item->credit, $item->description];
                }
            }

            // Post ke buku besar
            $journalGroupId = "AUTO-JRNL-" . $manualJournal->journal_id;
            
            $this->accountingService->postJournal(
                $journalGroupId,
                $log->run_date,
                'AUTO: ' . $journal->name,
                $debitEntries,
                $creditEntries,
                $manualJournal,
                Auth::id()
            );

            $log->update([
                'status' => 'posted',
                'manual_journal_id' => $manualJournal->journal_id,
                'posted_by' => Auth::id(),
            ]);

            DB::commit();
            return back()->with('success', 'Jurnal berhasil di-posting.');

        } catch (\Exception $e) {
            DB::rollBack();
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage()
            ]);
            return back()->with('error', 'Gagal memposting jurnal: ' . $e->getMessage());
        }
    }
}
