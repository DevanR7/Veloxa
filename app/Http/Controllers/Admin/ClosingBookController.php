<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\ManualJournal;
use App\Models\GeneralLedger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;

class ClosingBookController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-closing-book', only: ['index']),
            new Middleware('can:process-closing-book', only: ['store']),
        ];
    }

    protected $accountingService;
    protected $accountingSettings;

    public function __construct(
        AccountingService $accountingService,
        AccountingSettingService $accountingSettings
    ) {
        $this->accountingService = $accountingService;
        $this->accountingSettings = $accountingSettings;
    }

    public function index(): Response
    {
        $firstEntryYear = GeneralLedger::min(DB::raw('YEAR(entry_date)'));
        $currentYear = now()->year;
        
        $availableYears = [];
        if ($firstEntryYear) {
            for ($year = $currentYear; $year >= $firstEntryYear; $year--) {
                $availableYears[] = $year;
            }
        } else {
            $availableYears[] = $currentYear;
        }

        $closedPeriods = ManualJournal::where('description', 'LIKE', 'Jurnal Penutup Bulan%')
                        ->select(DB::raw('MONTH(entry_date) as month'), DB::raw('YEAR(entry_date) as year'))
                        ->distinct()
                        ->get()
                        ->map(function ($item) {
                            return str_pad($item->month, 2, '0', STR_PAD_LEFT) . '-' . $item->year;
                        })
                        ->toArray();

        return Inertia::render('ClosingBook/Index', [
            'availableYears' => $availableYears,
            'closedPeriods' => $closedPeriods
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => 'required|numeric|min:2020|max:' . now()->year,
            'month' => 'required|numeric|min:1|max:12',
        ]);

        $year = $validated['year'];
        $month = $validated['month'];
        $paddedMonth = str_pad($month, 2, '0', STR_PAD_LEFT);
        $startDate = Carbon::create($year, $month, 1)->startOfDay();
        $endDate = Carbon::create($year, $month, 1)->endOfMonth()->endOfDay();
        $retainedEarningsAccount = $this->accountingSettings->getRetainedEarningsId();

        if (!$retainedEarningsAccount) {
            return back()->with('error', 'Gagal: Akun "Laba Ditahan" belum diatur di Pengaturan -> Akun Default.');
        }

        $isClosed = ManualJournal::where('description', 'LIKE', 'Jurnal Penutup Bulan ' . $paddedMonth . ' Tahun ' . $year)->exists();
        if ($isClosed) {
            return back()->with('error', "Gagal: Bulan $paddedMonth Tahun $year sudah ditutup sebelumnya.");
        }

        // ========================================================
        // PRE-CLOSING CHECKLIST VALIDATION
        // ========================================================
        $unpaidInvoices = \App\Models\Invoice::whereYear('order_date', $year)->whereMonth('order_date', $month)
            ->whereIn('status', ['unpaid', 'overdue', 'partial'])
            ->count();
        
        $pendingPOs = \App\Models\PurchaseOrder::whereYear('order_date', $year)->whereMonth('order_date', $month)
            ->whereIn('status', ['draft', 'pending_approval'])
            ->count();
            
        if ($unpaidInvoices > 0 || $pendingPOs > 0) {
            $msg = "PRE-CLOSING FAILED: Tidak dapat melakukan tutup buku untuk bulan $paddedMonth tahun $year. ";
            if ($unpaidInvoices > 0) $msg .= "Terdapat $unpaidInvoices Invoice yang belum lunas. ";
            if ($pendingPOs > 0) $msg .= "Terdapat $pendingPOs Purchase Order yang belum diproses. ";
            $msg .= "Harap selesaikan seluruh dokumen ini atau batalkan sebelum tutup buku.";
            
            return back()->with('error', $msg);
        }

        // Ambil SEMUA akun P&L dari SEMUA Cabang (Konsolidasi)
        $plAccounts = GeneralLedger::join('chart_of_accounts as coa', 'general_ledgers.chart_of_account_id', '=', 'coa.account_id')
            ->whereIn('coa.account_type', ['Pendapatan', 'HPP', 'Beban'])
            ->whereBetween('general_ledgers.entry_date', [$startDate, $endDate])
            ->select(
                'coa.account_id', 
                'coa.account_name', 
                DB::raw('SUM(general_ledgers.debit) as total_debit'), 
                DB::raw('SUM(general_ledgers.credit) as total_credit')
            )
            ->groupBy('coa.account_id', 'coa.account_name')
            ->get();

        $debitEntriesForGL = [];
        $creditEntriesForGL = [];
        $totalNetIncome = 0; 

        foreach ($plAccounts as $account) {
            $netBalance = $account->total_debit - $account->total_credit;

            if ($netBalance > 0) {
                $creditEntriesForGL[] = [$account->account_id, $netBalance, "Tutup Buku: " . $account->account_name];
                $totalNetIncome -= $netBalance; 
            } elseif ($netBalance < 0) {
                $debitAmount = abs($netBalance);
                $debitEntriesForGL[] = [$account->account_id, $debitAmount, "Tutup Buku: " . $account->account_name];
                $totalNetIncome += $debitAmount; 
            }
        }

        // ========================================================
        // FIX DEADLOCK: Jika tidak ada transaksi, TETAP BUAT JURNAL Rp 0 sebagai penanda tutup buku.
        // ========================================================
        if (empty($debitEntriesForGL) && empty($creditEntriesForGL)) {
             // Kita paksa masukkan akun Laba Ditahan dengan nilai 0 agar terbentuk baris jurnal
             $debitEntriesForGL[] = [$retainedEarningsAccount, 0, "Tutup Buku Nihil (Tidak Ada Transaksi)"];
             $creditEntriesForGL[] = [$retainedEarningsAccount, 0, "Tutup Buku Nihil (Tidak Ada Transaksi)"];
        } else {
             // Masukkan selisihnya ke Laba Ditahan (Retained Earnings)
             if ($totalNetIncome > 0) {
                 $creditEntriesForGL[] = [$retainedEarningsAccount, $totalNetIncome, "Tutup Buku: Laba Bersih Bulan " . $paddedMonth . " Tahun " . $year];
             } elseif ($totalNetIncome < 0) {
                 $debitEntriesForGL[] = [$retainedEarningsAccount, abs($totalNetIncome), "Tutup Buku: Rugi Bersih Bulan " . $paddedMonth . " Tahun " . $year];
             }
        }
        
        $totalDebit = round(array_sum(array_column($debitEntriesForGL, 1)), 2);
        $totalCredit = round(array_sum(array_column($creditEntriesForGL, 1)), 2);

        DB::beginTransaction();
        try {
            $manualJournal = ManualJournal::create([
                'branch_id' => null, // KONSOLIDASI GLOBAL
                'journal_number' => ManualJournal::generateJournalNumber(),
                'entry_date' => $endDate,
                'description' => "Jurnal Penutup Bulan " . $paddedMonth . " Tahun " . $year,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'user_id' => Auth::id(),
            ]);

            $this->accountingService->postJournal(
                $manualJournal->journal_number,
                $manualJournal->entry_date,
                $manualJournal->description,
                $debitEntriesForGL,
                $creditEntriesForGL,
                $manualJournal,
                Auth::id()
            );
            
            foreach ($debitEntriesForGL as $entry) {
                $manualJournal->entries()->create(['chart_of_account_id' => $entry[0], 'debit' => $entry[1], 'description' => $entry[2]]);
            }
            foreach ($creditEntriesForGL as $entry) {
                $manualJournal->entries()->create(['chart_of_account_id' => $entry[0], 'credit' => $entry[1], 'description' => $entry[2]]);
            }

            DB::commit();
            return redirect()->route('admin.closing-book.index')->with('success', "Tutup Buku Bulan $paddedMonth Tahun $year berhasil dikunci secara permanen.");

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal Proses Tutup Buku: ' . $e->getMessage());
            return back()->with('error', 'Gagal memproses Tutup Buku: ' . $e->getMessage());
        }
    }
}
