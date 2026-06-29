<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\FixedAsset;
use App\Models\EquityTransaction;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Depreciation;
use App\Models\GeneralLedger;
use App\Models\ChartOfAccount;
use App\Models\CompanyBankAccount;
use App\Models\Branch;
use App\Services\AccountingSettingService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Services\ReportPdfService;

class ReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-reports', only: ['index', 'printPDF', 'agingSchedule', 'exportAgingPdf']),
        ];
    }

    protected $accountingSettings;

    public function __construct(AccountingSettingService $accountingSettingService)
    {
        $this->accountingSettings = $accountingSettingService;
    }

    private function getFinancialData($startDate, $endDate, $branchId = null)
    {
        $startDateCarbon = Carbon::parse($startDate)->startOfDay();
        $endDateCarbon = Carbon::parse($endDate)->endOfDay();
        $previousDateCarbon = Carbon::parse($startDate)->subDay()->endOfDay();

        // --- 1. LABA RUGI (Tetap Sama) ---
        $plAccounts = GeneralLedger::join('chart_of_accounts as coa', 'general_ledgers.chart_of_account_id', '=', 'coa.account_id')
            ->whereIn('coa.account_type', ['Pendapatan', 'HPP', 'Beban'])
            ->whereBetween('general_ledgers.entry_date', [$startDate, $endDate])
            ->when($branchId, fn($q) => $q->where('general_ledgers.branch_id', $branchId))
            ->select(
                'coa.account_id', 'coa.account_name', 'coa.account_type', 'coa.normal_balance', 'coa.account_number',
                DB::raw('SUM(general_ledgers.debit) as total_debit'),
                DB::raw('SUM(general_ledgers.credit) as total_credit')
            )
            ->groupBy('coa.account_id', 'coa.account_name', 'coa.account_type', 'coa.normal_balance', 'coa.account_number')
            ->orderBy('coa.account_number')
            ->get();

        $labaRugi_pendapatan = $plAccounts->where('account_type', 'Pendapatan');
        $labaRugi_hpp = $plAccounts->where('account_type', 'HPP');
        $labaRugi_beban = $plAccounts->where('account_type', 'Beban');

        $totalPendapatan = $labaRugi_pendapatan->sum(fn($acc) => $acc->total_credit - $acc->total_debit);
        $totalHPP = $labaRugi_hpp->sum(fn($acc) => $acc->total_debit - $acc->total_credit);
        $totalBeban = $labaRugi_beban->sum(fn($acc) => $acc->total_debit - $acc->total_credit);

        // Budget vs Actual for Beban (Expenses)
        $budgets = \App\Models\Budget::where('year', Carbon::parse($startDate)->year)
            ->where('month', Carbon::parse($startDate)->month)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->get()
            ->keyBy('chart_of_account_id');

        $budgetVsActual = $labaRugi_beban->map(function ($acc) use ($budgets) {
            $budget = $budgets->get($acc->account_id);
            $budgetAmount = $budget ? $budget->amount : 0;
            $actualAmount = $acc->total_debit - $acc->total_credit;
            return [
                'account_id' => $acc->account_id,
                'account_name' => $acc->account_name,
                'budget' => $budgetAmount,
                'actual' => $actualAmount,
                'variance' => $budgetAmount - $actualAmount,
                'percentage' => $budgetAmount > 0 ? round(($actualAmount / $budgetAmount) * 100, 2) : 0,
            ];
        });

        $labaKotor = $totalPendapatan - $totalHPP;
        $labaBersih = $labaKotor - $totalBeban;

        // --- 2. NERACA (Tetap Sama) ---
        $bsAccounts = DB::table('general_ledgers')
            ->join('chart_of_accounts as coa', 'general_ledgers.chart_of_account_id', '=', 'coa.account_id')
            ->whereIn('coa.account_type', ['Aset', 'Liabilitas', 'Ekuitas'])
            ->where('general_ledgers.entry_date', '<=', $endDateCarbon)
            ->when($branchId, fn($q) => $q->where('general_ledgers.branch_id', $branchId))
            ->select(
                'coa.account_id', 'coa.account_name', 'coa.account_type', 'coa.normal_balance', 'coa.account_number',
                DB::raw('SUM(CASE 
                    WHEN coa.normal_balance = "Debit" THEN general_ledgers.debit - general_ledgers.credit 
                    ELSE general_ledgers.credit - general_ledgers.debit 
                END) as balance')
            )
            ->groupBy('coa.account_id', 'coa.account_name', 'coa.account_type', 'coa.normal_balance', 'coa.account_number')
            ->orderBy('coa.account_number')
            ->get()
            ->filter(fn($acc) => round($acc->balance, 2) != 0);

        $neraca_aset = $bsAccounts->where('account_type', 'Aset');
        $neraca_liabilitas = $bsAccounts->where('account_type', 'Liabilitas');
        $neraca_ekuitas_non_pl = $bsAccounts->where('account_type', 'Ekuitas');

        $plAccumulated = GeneralLedger::join('chart_of_accounts as coa', 'general_ledgers.chart_of_account_id', '=', 'coa.account_id')
            ->whereIn('coa.account_type', ['Pendapatan', 'HPP', 'Beban'])
            ->where('general_ledgers.entry_date', '<=', $endDateCarbon)
            ->when($branchId, fn($q) => $q->where('general_ledgers.branch_id', $branchId))
            ->select(DB::raw('SUM(CASE WHEN coa.normal_balance = "Kredit" THEN credit - debit ELSE debit - credit END) as net_balance'), 'coa.account_type')
            ->groupBy('coa.account_type')
            ->pluck('net_balance', 'account_type');

        $ekuitas_labaRugiAkumulasi = ($plAccumulated['Pendapatan'] ?? 0) - (($plAccumulated['HPP'] ?? 0) + ($plAccumulated['Beban'] ?? 0));

        $totalAset = $neraca_aset->sum('balance');
        $totalLiabilitas = $neraca_liabilitas->sum('balance');
        $totalEkuitas = $neraca_ekuitas_non_pl->sum('balance') + $ekuitas_labaRugiAkumulasi;
        $totalLiabilitasDanEkuitas = $totalLiabilitas + $totalEkuitas;

        // --- 3. ARUS KAS ---
        $cf_operating_net_income = $labaBersih;
        $cf_operating_depreciation = Depreciation::whereBetween('depreciation_date', [$startDate, $endDate])->sum('amount');

        $arId = $this->accountingSettings->getAccountsReceivableId();
        $invId = $this->accountingSettings->getInventoryId();
        $apId = $this->accountingSettings->getAccountsPayableId();
        $clientDepositId = $this->accountingSettings->getClientDepositId();
        $supplierDepositId = $this->accountingSettings->getSupplierDepositId();

        $getChange = function($accountId, $isAsset) use ($previousDateCarbon, $endDateCarbon, $branchId) {
            if (!$accountId) return 0;
            $startBal = GeneralLedger::where('chart_of_account_id', $accountId)
                ->where('entry_date', '<=', $previousDateCarbon)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->sum(DB::raw($isAsset ? 'debit - credit' : 'credit - debit'));
                
            $endBal = GeneralLedger::where('chart_of_account_id', $accountId)
                ->where('entry_date', '<=', $endDateCarbon)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->sum(DB::raw($isAsset ? 'debit - credit' : 'credit - debit'));
                
            return $isAsset ? ($startBal - $endBal) : ($endBal - $startBal);
        };

        $cf_change_ar = $getChange($arId, true);
        $cf_change_inventory = $getChange($invId, true);
        $cf_change_supplier_deposit = $getChange($supplierDepositId, true);
        $cf_change_ap = $getChange($apId, false);
        $cf_change_client_deposit = $getChange($clientDepositId, false);

        $total_cash_from_operations = $cf_operating_net_income + $cf_operating_depreciation + $cf_change_ar + $cf_change_inventory + $cf_change_supplier_deposit + $cf_change_ap + $cf_change_client_deposit;

        $cf_investing_purchase_asset = $branchId ? 0 : FixedAsset::whereBetween('purchase_date', [$startDate, $endDate])->sum('purchase_cost');
        $total_cash_from_investing = -($cf_investing_purchase_asset);

        $cf_financing_capital_in = $branchId ? 0 : EquityTransaction::where('type', 'investment')->whereBetween('transaction_date', [$startDate, $endDate])->sum('amount');
        $cf_financing_drawing = $branchId ? 0 : EquityTransaction::where('type', 'drawing')->whereBetween('transaction_date', [$startDate, $endDate])->sum('amount');
        
        $cf_financing_loan_in = Loan::when($branchId, fn($q) => $q->where('branch_id', $branchId))->whereBetween('loan_date', [$startDate, $endDate])->sum('principal_amount');
        $cf_financing_loan_pay = LoanPayment::when($branchId, fn($q) => $q->whereHas('loan', fn($sq) => $sq->where('branch_id', $branchId)))
                                            ->whereBetween('payment_date', [$startDate, $endDate])->sum('principal_paid');

        $total_cash_from_financing = $cf_financing_capital_in - $cf_financing_drawing + $cf_financing_loan_in - $cf_financing_loan_pay;

        // FIX: Tambahkan NET Mutasi Internal
        $cashAccountIds = CompanyBankAccount::whereNotNull('chart_of_account_id')->pluck('chart_of_account_id')->toArray();
        if (empty($cashAccountIds)) {
            $cashAccountIds = ChartOfAccount::where('account_type', 'Aset')->where(function($q) {
                $q->where('account_name', 'like', '%Kas%')->orWhere('account_name', 'like', '%Bank%');
            })->pluck('account_id')->toArray();
        }

        // Hitung mutasi in/out hanya untuk branch ini
        $cf_internal_transfer_net = GeneralLedger::whereIn('chart_of_account_id', $cashAccountIds)
            ->where('reference_type', \App\Models\InternalTransfer::class)
            ->whereBetween('entry_date', [$startDate, $endDate])
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->sum(DB::raw('debit - credit'));

        $net_increase_cash = $total_cash_from_operations + $total_cash_from_investing + $total_cash_from_financing + $cf_internal_transfer_net;

        $cash_beginning = GeneralLedger::whereIn('chart_of_account_id', $cashAccountIds)
            ->where('entry_date', '<', $startDate)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->sum(DB::raw('debit - credit'));
            
        $cash_ending = $cash_beginning + $net_increase_cash;

        // --- 4. DETAILS (Tetap Sama) ---
        $laporanPiutang = Invoice::with('client')
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->orderBy('due_date', 'asc')->get();
        $totalPiutang_SL = $laporanPiutang->sum(fn($inv) => $inv->remaining_balance);

        $laporanUtang = PurchaseOrder::with('supplier')
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->orderBy('due_date', 'asc')->get();
        $totalUtang_SL = $laporanUtang->sum(fn($po) => $po->remaining_balance);

        return compact(
            'startDate', 'endDate', 'endDateCarbon',
            'labaRugi_pendapatan', 'totalPendapatan', 'labaRugi_hpp', 'totalHPP', 'labaKotor', 'labaRugi_beban', 'totalBeban', 'labaBersih',
            'neraca_aset', 'totalAset', 'neraca_liabilitas', 'totalLiabilitas', 'neraca_ekuitas_non_pl', 'ekuitas_labaRugiAkumulasi', 'totalEkuitas', 'totalLiabilitasDanEkuitas',
            'cf_operating_net_income', 'cf_operating_depreciation', 'cf_change_ar', 'cf_change_inventory', 'cf_change_ap', 'cf_change_supplier_deposit', 'cf_change_client_deposit',
            'total_cash_from_operations', 'cf_investing_purchase_asset', 'total_cash_from_investing', 'cf_financing_capital_in', 'cf_financing_drawing', 'cf_financing_loan_in', 'cf_financing_loan_pay', 'total_cash_from_financing',
            'cf_internal_transfer_net', 'net_increase_cash', 'cash_beginning', 'cash_ending', // <-- Tambahan variabel
            'laporanPiutang', 'totalPiutang_SL', 'laporanUtang', 'totalUtang_SL', 'branchId',
            'budgetVsActual'
        );
    }

    public function index(Request $request): Response
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user->isGlobal() ? $request->input('branch_id') : $user->branch_id;

        $data = $this->getFinancialData($startDate, $endDate, $branchId);
        
        $data['branches'] = Branch::orderBy('name')->get();
        $data['selectedBranchId'] = $branchId;

        // Ambil data tahun yang tersedia secara dinamis dari database (dari general_ledgers)
        $minYear = \App\Models\GeneralLedger::min(\Illuminate\Support\Facades\DB::raw('YEAR(entry_date)')) ?? \Carbon\Carbon::now()->year;
        $currentYear = \Carbon\Carbon::now()->year;
        $availableYears = range(min($minYear, $currentYear), $currentYear);
        rsort($availableYears);
        $data['availableYears'] = array_map(function($y) {
            return ['value' => $y, 'label' => (string)$y];
        }, $availableYears);

        return Inertia::render('Reports/Financial/Index', $data);
    }

    public function printPDF(Request $request)
    {
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user->isGlobal() ? $request->input('branch_id') : $user->branch_id;

        $data = $this->getFinancialData($startDate, $endDate, $branchId);
        
        // Ambil nama cabang untuk judul PDF
        $branchName = 'Semua Cabang';
        if ($branchId) {
            $b = Branch::find($branchId);
            if ($b) $branchName = $b->name;
        }

        $pdfService = app(ReportPdfService::class);
        $pdf = $pdfService->generateFinancialReportPdf($data, $branchName);

        $filename = 'Laporan_Keuangan_' . str_replace(' ', '_', $branchName) . '_' . Carbon::parse($startDate)->format('Ymd') . '-' . Carbon::parse($endDate)->format('Ymd') . '.pdf';
        
        $pdf->Output($filename, 'I');
    }

    private function getAgingData($branchId = null, $month = null, $year = null, $status = null)
    {
        $arAging = ['current' => 0, '1_30' => 0, '31_60' => 0, '61_90' => 0, '90_plus' => 0, 'total' => 0, 'details' => []];

        if ($month && $year) {
            $today = Carbon::create($year, $month, 1)->endOfMonth()->startOfDay();
        } else {
            $today = Carbon::now()->startOfDay();
        }

        // ---------------------------------------------------------
        // PERBAIKAN 1: Optimasi N+1 Query pada Piutang (AR)
        // ---------------------------------------------------------
        $unpaidInvoices = Invoice::with(['client', 'branch'])
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->withSum(['payments as total_paid' => fn($q) => $q->where('status', 'completed')], 'amount')
            ->withSum('deductingReturns as total_returned', 'total_amount')
            ->withSum(['adjustments as total_adj_debit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'debit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->withSum(['adjustments as total_adj_credit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'credit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->get();

        foreach ($unpaidInvoices as $inv) {
            $paid = $inv->total_paid ?? 0;
            $returned = $inv->total_returned ?? 0;
            $totalAdj = ($inv->total_adj_debit ?? 0) - ($inv->total_adj_credit ?? 0);
            
            // Kalkulasi manual tanpa memicu relasi baru
            $balance = max(0, round(($inv->total_amount + $totalAdj) - $paid - $returned, 2));
            
            if ($balance <= 0.01) continue;
            
            $dueDate = Carbon::parse($inv->due_date)->startOfDay();
            $daysOverdue = (int) $dueDate->diffInDays($today, false); 

            if ($status === 'overdue' && $daysOverdue <= 0) continue;
            if ($status === 'belum_jatuh_tempo' && $daysOverdue > 0) continue;

            if ($daysOverdue <= 0) $arAging['current'] += $balance;
            elseif ($daysOverdue <= 30) $arAging['1_30'] += $balance;
            elseif ($daysOverdue <= 60) $arAging['31_60'] += $balance;
            elseif ($daysOverdue <= 90) $arAging['61_90'] += $balance;
            else $arAging['90_plus'] += $balance;

            $arAging['total'] += $balance;
            $arAging['details'][] = [
                'type' => 'invoice',
                'number' => $inv->invoice_number,
                'party' => $inv->client->client_name ?? 'Unknown Client',
                'date' => $inv->order_date->format('Y-m-d'),
                'due_date' => $dueDate->format('Y-m-d'),
                'days_overdue' => $daysOverdue,
                'amount' => $balance,
                'branch_name' => $inv->branch ? $inv->branch->name : 'Pusat (HQ)'
            ];
        }

        $apAging = ['current' => 0, '1_30' => 0, '31_60' => 0, '61_90' => 0, '90_plus' => 0, 'total' => 0, 'details' => []];
        
        // ---------------------------------------------------------
        // PERBAIKAN 2: Optimasi N+1 Query pada Hutang (AP)
        // ---------------------------------------------------------
        $unpaidPOs = PurchaseOrder::with(['supplier', 'branch'])
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->withSum(['payments as total_paid' => fn($q) => $q->where('status', 'completed')], 'amount')
            ->withSum(['deductingReturns as total_returned'], 'total_amount')
            ->withSum(['adjustments as total_adj_debit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'debit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->withSum(['adjustments as total_adj_credit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'credit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->get();

        foreach ($unpaidPOs as $po) {
            $paid = $po->total_paid ?? 0;
            $returned = $po->total_returned ?? 0;
            $totalAdj = ($po->total_adj_debit ?? 0) - ($po->total_adj_credit ?? 0);
            
            // Kalkulasi manual tanpa memicu relasi baru
            $balance = max(0, round(($po->grand_total + $totalAdj) - $paid - $returned, 2));

            if ($balance <= 0.01) continue;
            
            $dueDate = $po->due_date ? Carbon::parse($po->due_date)->startOfDay() : Carbon::parse($po->order_date)->addDays(30)->startOfDay();
            $daysOverdue = (int) $dueDate->diffInDays($today, false); 

            if ($status === 'overdue' && $daysOverdue <= 0) continue;
            if ($status === 'belum_jatuh_tempo' && $daysOverdue > 0) continue;

            if ($daysOverdue <= 0) $apAging['current'] += $balance;
            elseif ($daysOverdue <= 30) $apAging['1_30'] += $balance;
            elseif ($daysOverdue <= 60) $apAging['31_60'] += $balance;
            elseif ($daysOverdue <= 90) $apAging['61_90'] += $balance;
            else $apAging['90_plus'] += $balance;

            $apAging['total'] += $balance;
            $apAging['details'][] = [
                'type' => 'po',
                'number' => $po->po_number,
                'party' => $po->supplier->supplier_name ?? 'Unknown Supplier',
                'date' => $po->order_date->format('Y-m-d'),
                'due_date' => $dueDate->format('Y-m-d'),
                'days_overdue' => $daysOverdue,
                'amount' => $balance,
                'branch_name' => $po->branch ? $po->branch->name : 'Pusat (HQ)'
            ];
        }

        // Urutkan dari yang paling telat
        usort($arAging['details'], fn($a, $b) => $b['days_overdue'] <=> $a['days_overdue']);
        usort($apAging['details'], fn($a, $b) => $b['days_overdue'] <=> $a['days_overdue']);

        return compact('arAging', 'apAging');
    }

    public function agingSchedule(Request $request): Response
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user->isGlobal() ? $request->input('branch_id') : $user->branch_id;
        $month = $request->input('month');
        $year = $request->input('year');
        $status = $request->input('status');

        $data = $this->getAgingData($branchId, $month, $year, $status);
        $data['branches'] = Branch::orderBy('name')->get();
        $data['selectedBranchId'] = $branchId;
        $data['selectedMonth'] = $month;
        $data['selectedYear'] = $year;
        $data['selectedStatus'] = $status;

        // Ambil data tahun yang tersedia secara dinamis dari database
        $minYear = \App\Models\Invoice::min(\Illuminate\Support\Facades\DB::raw('YEAR(order_date)')) ?? \Carbon\Carbon::now()->year;
        $minYearPO = \App\Models\PurchaseOrder::min(\Illuminate\Support\Facades\DB::raw('YEAR(order_date)')) ?? \Carbon\Carbon::now()->year;
        $minYear = min($minYear, $minYearPO);
        
        $currentYear = \Carbon\Carbon::now()->year;
        $availableYears = range(min($minYear, $currentYear), $currentYear);
        rsort($availableYears);
        
        $data['availableYears'] = array_map(function($y) {
            return ['value' => $y, 'label' => (string)$y];
        }, $availableYears);

        return Inertia::render('Reports/AgingSchedule/Index', $data);
    }

    public function exportAgingPdf(Request $request)
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $branchId = $user->isGlobal() ? $request->input('branch_id') : $user->branch_id;
        $month = $request->input('month');
        $year = $request->input('year');
        $status = $request->input('status');

        $data = $this->getAgingData($branchId, $month, $year, $status);
        
        $branchName = 'Semua Cabang';
        if ($branchId) {
            $b = Branch::find($branchId);
            if ($b) $branchName = $b->name;
        }

        $pdfService = app(ReportPdfService::class);
        $pdf = $pdfService->generateAgingSchedulePdf($data['arAging'], $data['apAging'], $branchName);

        $pdf->Output('Aging_Schedule_' . str_replace(' ', '_', $branchName) . '_' . date('Ymd_His') . '.pdf', 'I');
    }
}
