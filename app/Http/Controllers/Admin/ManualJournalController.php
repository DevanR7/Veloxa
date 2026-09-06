<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ManualJournal;
use App\Models\ChartOfAccount;
use App\Services\AccountingService;
use App\Traits\ValidatesAccountingPeriod;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ====================================================================================
 * KONTROLER JURNAL MANUAL
 * Digunakan oleh Akuntan untuk melakukan penyesuaian saldo secara manual. 
 * Memungkinkan input multi-baris Debit dan Kredit (Compound Entry).
 * ====================================================================================
 */
class ManualJournalController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod; // Proteksi agar tidak merubah data pada periode yang sudah terkunci

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-manual-journals', only: ['index', 'show']),
            new Middleware('can:create-manual-journals', only: ['create', 'store']),
            new Middleware('can:edit-manual-journals', only: ['edit', 'update']),
            new Middleware('can:delete-manual-journals', only: ['destroy']),
        ];
    }

    protected AccountingService $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function index(Request $request): Response
    {
        $status = $request->input('status', 'active');
        $query = ManualJournal::with('user')->orderBy('entry_date', 'desc');

        if ($status === 'cancelled') {
            $query->where('journal_number', 'like', '%-CANC%');
        } else {
            $query->where('journal_number', 'not like', '%-CANC%');
        }

        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('description', 'like', '%' . $request->search . '%')
                  ->orWhere('journal_number', 'like', '%' . $request->search . '%');
            });
        }

        $manualJournals = $query->paginate(request('per_page', 20))->appends($request->query());

        // Attach is_locked status dynamically to each record
        $manualJournals->getCollection()->transform(function ($journal) {
            $isClosed = $this->isDateClosed($journal->entry_date);
            $isReconciled = \App\Models\GeneralLedger::where('journal_group_id', $journal->journal_number)
                ->whereNotNull('bank_reconciliation_id')
                ->exists();
            $isSystemClosing = str_contains($journal->description, 'Jurnal Penutup Bulan');

            $journal->is_locked = $isClosed || $isReconciled || $isSystemClosing;
            return $journal;
        });

        return Inertia::render('ManualJournals/Index', [
            'manualJournals' => $manualJournals,
            'filters' => $request->only(['search']),
            'isCancelledTab' => $status === 'cancelled'
        ]);
    }

    public function create(): Response
    {
        $accounts = ChartOfAccount::where('is_active', true)
            ->orderBy('account_number')
            ->get();
                        
        return Inertia::render('ManualJournals/Create', [
            'accounts' => $accounts
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if ($this->isDateClosed($request->entry_date)) {
            $year = \Carbon\Carbon::parse($request->entry_date)->year;
            return back()->with('error', "Gagal: Tahun buku $year sudah ditutup. Tidak bisa menambah transaksi mundur.")->withInput();
        }

        $validated = $request->validate([
            'entry_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'entries' => 'required|array|min:2',
            'entries.*.account_id' => 'required|exists:chart_of_accounts,account_id',
            'entries.*.debit' => 'nullable|numeric|min:0',
            'entries.*.credit' => 'nullable|numeric|min:0',
            'entries.*.description' => 'nullable|string|max:255',
        ]);

        $totalDebit = 0; $totalCredit = 0; $journalEntries = [];

        foreach ($validated['entries'] as $entry) {
            $debit = (float)($entry['debit'] ?? 0);
            $credit = (float)($entry['credit'] ?? 0);

            if ($debit > 0 && $credit > 0) return back()->with('error', 'Satu baris tidak boleh Debit & Kredit.')->withInput();
            if ($debit == 0 && $credit == 0) continue;
            
            $totalDebit += $debit;
            $totalCredit += $credit;
            $journalEntries[] = $entry;
        }

        if ($totalDebit <= 0) {
            return back()->with('error', 'Gagal: Total jurnal tidak boleh Rp 0.')->withInput();
        }

        if (round($totalDebit, 2) != round($totalCredit, 2)) {
            return back()->with('error', 'Jurnal tidak seimbang!')->withInput();
        }
        
        DB::beginTransaction();
        try {
            $manualJournal = ManualJournal::create([
                'journal_number' => ManualJournal::generateJournalNumber($validated['entry_date']),
                'entry_date' => $validated['entry_date'],
                'description' => $validated['description'],
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'user_id' => Auth::id(),
            ]);

            $debitEntriesForGL = [];
            $creditEntriesForGL = [];

            foreach ($journalEntries as $entry) {
                $debit = (float)($entry['debit'] ?? 0);
                $credit = (float)($entry['credit'] ?? 0);
                $desc = $entry['description'] ?? $validated['description'];

                $manualJournal->entries()->create([
                    'chart_of_account_id' => $entry['account_id'],
                    'debit' => $debit, 'credit' => $credit, 'description' => $desc,
                ]);

                if ($debit > 0) $debitEntriesForGL[] = [$entry['account_id'], $debit, $desc];
                if ($credit > 0) $creditEntriesForGL[] = [$entry['account_id'], $credit, $desc];
            }

            $this->accountingService->postJournal(
                $manualJournal->journal_number, $manualJournal->entry_date, $manualJournal->description,
                $debitEntriesForGL, $creditEntriesForGL, $manualJournal
            );

            DB::commit();
            return redirect()->route('admin.manual-journals.index')->with('success', 'Jurnal berhasil diposting.');
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Manual Journal Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage())->withInput();
        }
    }

    public function show(ManualJournal $manualJournal): Response
    {
        $manualJournal->load('entries.account', 'user');
        
        if ($manualJournal->is_cancelled) {
            $manualJournal->load('cancellationLog.user');
        }

        $isClosed = $this->isDateClosed($manualJournal->entry_date);
        $isReconciled = \App\Models\GeneralLedger::where('journal_group_id', $manualJournal->journal_number)
            ->whereNotNull('bank_reconciliation_id')
            ->exists();
        $isSystemClosing = str_contains($manualJournal->description, 'Jurnal Penutup Bulan');

        $manualJournal->is_locked = $isClosed || $isReconciled || $isSystemClosing;
        $manualJournal->lock_reason = $isClosed 
            ? "Tahun buku sudah ditutup." 
            : ($isReconciled 
                ? "Transaksi sudah direkonsiliasi dengan bank." 
                : ($isSystemClosing 
                    ? "Jurnal penutup otomatis sistem." 
                    : null));

        return Inertia::render('ManualJournals/Show', [
            'manualJournal' => $manualJournal
        ]);
    }

    public function edit(ManualJournal $manualJournal): Response
    {
        $manualJournal->load('entries');
        $accounts = ChartOfAccount::where('is_active', true)->orderBy('account_number')->get();

        $isClosed = $this->isDateClosed($manualJournal->entry_date);
        $isReconciled = \App\Models\GeneralLedger::where('journal_group_id', $manualJournal->journal_number)
            ->whereNotNull('bank_reconciliation_id')
            ->exists();
        $isSystemClosing = str_contains($manualJournal->description, 'Jurnal Penutup Bulan');

        $manualJournal->is_locked = $isClosed || $isReconciled || $isSystemClosing;
        $manualJournal->lock_reason = $isClosed 
            ? "Tahun buku sudah ditutup." 
            : ($isReconciled 
                ? "Transaksi sudah direkonsiliasi dengan bank." 
                : ($isSystemClosing 
                    ? "Jurnal penutup otomatis sistem." 
                    : null));

        return Inertia::render('ManualJournals/Edit', [
            'manualJournal' => $manualJournal,
            'accounts' => $accounts
        ]);
    }

    public function update(Request $request, ManualJournal $manualJournal): RedirectResponse
    {
        if ($error = $this->checkTransactionLock($manualJournal->entry_date, $manualJournal->journal_number, $manualJournal->description)) {
            return back()->with('error', $error);
        }

        if ($request->filled('entry_date') && $this->isDateClosed($request->entry_date)) {
            $year = \Carbon\Carbon::parse($request->entry_date)->year;
            return back()->with('error', "Gagal Update: Tanggal baru berada di tahun $year yang sudah ditutup.")->withInput();
        }

        $validated = $request->validate([
            'entry_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'entries' => 'required|array|min:2',
            'entries.*.account_id' => 'required|exists:chart_of_accounts,account_id',
            'entries.*.debit' => 'nullable|numeric|min:0',
            'entries.*.credit' => 'nullable|numeric|min:0',
            'entries.*.description' => 'nullable|string|max:255',
        ]);
        
        $totalDebit = 0; $totalCredit = 0; $journalEntries = [];
        foreach ($validated['entries'] as $entry) {
            $debit = (float)($entry['debit'] ?? 0);
            $credit = (float)($entry['credit'] ?? 0);
            if ($debit > 0 && $credit > 0) return back()->with('error', 'Error: Satu baris ada Debit & Kredit.')->withInput();
            if ($debit == 0 && $credit == 0) continue;
            $totalDebit += $debit; $totalCredit += $credit;
            $journalEntries[] = $entry;
        }

        if ($totalDebit <= 0) {
            return back()->with('error', 'Gagal: Total jurnal tidak boleh Rp 0.')->withInput();
        }

        if (round($totalDebit, 2) != round($totalCredit, 2)) return back()->with('error', 'Jurnal tidak seimbang!')->withInput();

        DB::beginTransaction();
        try {
            $manualJournal->update([
                'entry_date' => $validated['entry_date'],
                'description' => $validated['description'],
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'user_id' => Auth::id(),
            ]);

            $manualJournal->entries()->delete();
            $debitEntriesForGL = [];
            $creditEntriesForGL = [];

            foreach ($journalEntries as $entry) {
                $debit = (float)($entry['debit'] ?? 0);
                $credit = (float)($entry['credit'] ?? 0);
                $desc = $entry['description'] ?? $validated['description'];

                $manualJournal->entries()->create([
                    'chart_of_account_id' => $entry['account_id'],
                    'debit' => $debit, 'credit' => $credit, 'description' => $desc,
                ]);

                if ($debit > 0) $debitEntriesForGL[] = [$entry['account_id'], $debit, $desc];
                if ($credit > 0) $creditEntriesForGL[] = [$entry['account_id'], $credit, $desc];
            }

            $this->accountingService->postJournal(
                $manualJournal->journal_number, $manualJournal->entry_date, $manualJournal->description,
                $debitEntriesForGL, $creditEntriesForGL, $manualJournal
            );

            DB::commit();
            return redirect()->route('admin.manual-journals.index')->with('success', 'Jurnal berhasil diperbarui.');
            
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update Error: ' . $e->getMessage());
            return back()->with('error', 'Gagal update: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Request $request, ManualJournal $manualJournal): RedirectResponse
    {
        $validated = $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        if ($error = $this->checkTransactionLock($manualJournal->entry_date, $manualJournal->journal_number, $manualJournal->description)) {
            return back()->with('error', "Gagal Batal: " . $error);
        }

        DB::beginTransaction();
        try {
            $journalGroupId = $manualJournal->journal_number;
            
            // 1. Buat Reversal Journal alih-alih menghapus data GL agar audit trail terjaga
            $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
            if ($originalEntries->isNotEmpty()) {
                $debitEntries = []; $creditEntries = [];
                foreach ($originalEntries as $entry) {
                    if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal: " . $entry->description];
                    if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal: " . $entry->description];
                }
                
                $this->accountingService->postJournal(
                    $journalGroupId . "-REV", now(), 
                    "Reversal Jurnal Manual #" . $manualJournal->journal_number, 
                    $debitEntries, $creditEntries, $manualJournal, Auth::id()
                );
            }
            
            // 2. Batalkan dokumen dengan mengubah nomornya menjadi suffix -CANC
            $manualJournal->cancelDocument($manualJournal, 'journal_number', $validated['cancel_reason']);
            
            DB::commit();
            return redirect()->route('admin.manual-journals.index')->with('success', 'Jurnal Manual berhasil dibatalkan. Nomor jurnal dilepaskan dan tersedia kembali.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan: ' . $e->getMessage());
        }
    }

    public function forceDestroy(ManualJournal $manualJournal): RedirectResponse
    {
        if (!str_contains($manualJournal->journal_number, '-CANC')) {
            return back()->with('error', "Hanya jurnal berstatus Batal (Canceled) yang dapat dihapus permanen.");
        }

        DB::beginTransaction();
        try {
            // Hapus log pembatalan
            \App\Models\DocumentCancellationLog::where('document_type', ManualJournal::class)
                ->where('document_id', $manualJournal->journal_id)
                ->delete();

            // Hapus Jurnal Yatim (General Ledger records)
            \App\Models\GeneralLedger::where('reference_type', ManualJournal::class)
                ->where('reference_id', $manualJournal->journal_id)
                ->delete();

            // Hapus detail entries dan header-nya
            $manualJournal->entries()->delete();
            $manualJournal->delete();
            
            DB::commit();
            return redirect()->route('admin.manual-journals.index')->with('success', 'Sampah jurnal berhasil dihapus permanen.');
        
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }
}
