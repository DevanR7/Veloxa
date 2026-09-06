<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneralLedger;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Branch;
use App\Services\ReportPdfService;
class GeneralLedgerController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-general-ledger', only: ['index']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = GeneralLedger::with(['account', 'reference', 'user', 'branch'])
                    ->orderBy('entry_date', 'desc')
                    ->orderBy('ledger_id', 'desc');
        if ($request->filled('start_date')) {
            $query->whereDate('entry_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('entry_date', '<=', $request->end_date);
        }

        if ($request->filled('account_id')) {
            $query->where('chart_of_account_id', $request->account_id);
        }
        if ($request->filled('journal_group_id')) {
            $query->where('journal_group_id', 'like', '%' . $request->journal_group_id . '%');
        }

        $user = auth()->user();
        if ($user->isGlobal() && $request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $journalEntries = $query->paginate(request('per_page', 50))->appends($request->query());
        
        $accounts = ChartOfAccount::where('is_active', true)
            ->orderBy('account_number')
            ->get()
            ->map(fn($acc) => [
                'value' => $acc->account_id,
                'label' => $acc->account_number . ' - ' . $acc->account_name
            ]);

        $branches = [];
        if ($user->isGlobal()) {
            $branches = \App\Models\Branch::orderBy('is_hq', 'desc')->orderBy('name')
                ->get()
                ->map(fn($b) => [
                    'value' => $b->branch_id,
                    'label' => $b->name
                ]);
        }

        // Ambil data tahun yang tersedia secara dinamis dari database
        $minYear = \App\Models\GeneralLedger::min(\Illuminate\Support\Facades\DB::raw('YEAR(entry_date)')) ?? \Carbon\Carbon::now()->year;
        $currentYear = \Carbon\Carbon::now()->year;
        $availableYears = range(min($minYear, $currentYear), $currentYear);
        rsort($availableYears);
        $availableYearsFormatted = array_map(function($y) {
            return ['value' => $y, 'label' => (string)$y];
        }, $availableYears);

        return Inertia::render('Reports/GeneralLedger/Index', [
            'journalEntries' => $journalEntries,
            'accounts' => $accounts,
            'branches' => $branches,
            'filters' => [
                'start_date' => $request->input('start_date', ''),
                'end_date' => $request->input('end_date', ''),
                'account_id' => $request->input('account_id', ''),
                'journal_group_id' => $request->input('journal_group_id', ''),
                'branch_id' => $request->input('branch_id', ''),
            ],
            'availableYears' => $availableYearsFormatted
        ]);
    }

    public function exportPdf(Request $request)
    {
        // FIX: Eager load 'branch' untuk cetak PDF
        $query = GeneralLedger::with(['account', 'reference', 'user', 'branch'])
                    ->orderBy('entry_date', 'desc')
                    ->orderBy('ledger_id', 'desc');

        if ($request->filled('start_date')) {
            $query->whereDate('entry_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('entry_date', '<=', $request->end_date);
        }
        if ($request->filled('account_id')) {
            $query->where('chart_of_account_id', $request->account_id);
        }
        if ($request->filled('journal_group_id')) {
            $query->where('journal_group_id', 'like', '%' . $request->journal_group_id . '%');
        }

        if (auth()->user()->isGlobal() && $request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        // FIX: Mencegah Server Crash (Batas maksimal 2000 baris untuk PDF)
        // Jika data lebih dari ini, minta user untuk mempersempit rentang tanggal.
        $journalEntries = $query->limit(2000)->get();
        
        $branchName = 'Semua Cabang';
        if (auth()->user()->isGlobal() && $request->filled('branch_id')) {
            $b = Branch::find($request->branch_id);
            if ($b) $branchName = $b->name;
        } elseif (!auth()->user()->isGlobal()) {
            $b = Branch::find(auth()->user()->branch_id);
            if ($b) $branchName = $b->name;
        }
        
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $pdfService = app(ReportPdfService::class);
        $pdf = $pdfService->generateGeneralLedgerPdf($journalEntries, $branchName, $startDate, $endDate);

        $pdf->Output('Buku_Besar_' . date('Ymd_His') . '.pdf', 'I');
    }
}
