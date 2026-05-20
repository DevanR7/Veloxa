<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GeneralLedger;
use App\Models\ChartOfAccount;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;

class GeneralLedgerController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-general-ledger', only: ['index']),
        ];
    }

    public function index(Request $request): View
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

        $journalEntries = $query->paginate(50)->appends($request->query());
        $accounts = ChartOfAccount::where('is_active', true)->orderBy('account_number')->get();

        $branches = [];
        if ($user->isGlobal()) {
            $branches = \App\Models\Branch::orderBy('is_hq', 'desc')->orderBy('name')->get();
        }

        return view('admin.reports.general-ledger.index', compact(
            'journalEntries', 
            'accounts',
            'branches'
        ));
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
        
        $pdf = Pdf::loadView('admin.reports.general-ledger.print', compact('journalEntries'))
            ->setPaper('a4', 'landscape');

        return $pdf->stream('Buku_Besar_' . date('Ymd_His') . '.pdf');
    }
}