<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Payment;
use App\Models\PurchaseOrderPayment;
use App\Models\Expense;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\FixedAsset;
use App\Models\EquityTransaction;
use App\Models\Product;
use App\Models\GeneralLedger;
use App\Models\InvoiceReturn;
use App\Models\PurchaseReturn;
use App\Models\InvoiceAdjustment;
use App\Models\PurchaseOrderAdjustment;
use App\Models\CompanyBankAccount;
use App\Models\ClientOrder;
use App\Models\StockTransfer;
use App\Models\StockOpname;
use App\Models\OrderChangeRequest;

class DashboardApiController extends Controller
{
    private function applyDateFilter($query, $column, $f) {
        if (!empty($f['dateStart']) && !empty($f['dateEnd'])) {
            return $query->whereBetween($column, [$f['dateStart'], $f['dateEnd']]);
        }
        return $query->whereYear($column, $f['selectedYear']);
    }
    private function getAttributedAmountSql(string $tablePrefix, $employeeId): string
    {
        if (!$employeeId) {
            return "{$tablePrefix}.total_amount";
        }
        $empId = (int) $employeeId;
        return "(
            CASE 
                WHEN {$tablePrefix}.employee_id_sales = {$empId} AND {$tablePrefix}.serving_employee_id = {$empId} THEN {$tablePrefix}.total_amount
                WHEN {$tablePrefix}.employee_id_sales = {$empId} THEN ({$tablePrefix}.total_amount * COALESCE({$tablePrefix}.primary_commission_percentage, 100) / 100)
                WHEN {$tablePrefix}.serving_employee_id = {$empId} THEN ({$tablePrefix}.total_amount * COALESCE({$tablePrefix}.serving_commission_percentage, 0) / 100)
                ELSE 0 
            END
        )";
    }

    // Filter helper
    private function getFilters(Request $request) {
        $user = Auth::user();
        $isAdmin = $user->hasRole(['executive_admin', 'administrator']);
        
        $period = $request->input('period', 'YTD');
        
        $dateStart = null;
        $dateEnd = null;
        $selectedYear = date('Y');

        switch ($period) {
            case 'YTD':
                $dateStart = Carbon::now()->startOfYear()->format('Y-m-d');
                $dateEnd = Carbon::now()->endOfYear()->format('Y-m-d');
                break;
            case '30D':
                $dateStart = Carbon::now()->subDays(30)->format('Y-m-d');
                $dateEnd = Carbon::now()->format('Y-m-d');
                break;
            case 'QTD':
                $dateStart = Carbon::now()->firstOfQuarter()->format('Y-m-d');
                $dateEnd = Carbon::now()->format('Y-m-d');
                break;
            case 'LAST_YEAR':
                $dateStart = Carbon::now()->subYear()->startOfYear()->format('Y-m-d');
                $dateEnd = Carbon::now()->subYear()->endOfYear()->format('Y-m-d');
                $selectedYear = Carbon::now()->subYear()->year;
                break;
            case 'ALL':
                $dateStart = '2000-01-01'; // Default very early date
                $dateEnd = '2100-12-31';
                break;
        }

        $selectedUserId = $request->input('filter_user_id'); 
        $selectedBranchId = $request->input('filter_branch_id'); 

        if (!$isAdmin) {
            $selectedUserId = $user->user_id;
            $selectedBranchId = $user->branch_id; 
        }

        return [
            'user' => $user,
            'isAdmin' => $isAdmin,
            'period' => $period,
            'selectedYear' => $selectedYear,
            'dateStart' => $dateStart,
            'dateEnd' => $dateEnd,
            'selectedUserId' => $selectedUserId,
            'selectedBranchId' => $selectedBranchId
        ];
    }

    public function getFinanceData(Request $request)
    {
        $user = Auth::user();
        if (!$user->can('view-dashboard-finance') && !$user->hasRole(['executive_admin', 'administrator'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }
        
        $f = $this->getFilters($request);
        $cacheVersion = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);
        $cacheKey = 'dashboard_finance_v' . $cacheVersion . '_' . md5(json_encode($f));

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 60 * 15, function () use ($f) {
            extract($f);

            $employeeIdFilter = \App\Models\Employee::where('user_id', $selectedUserId)->value('id');

            $baseSalesQuery = Invoice::when($selectedBranchId, fn($q) => $q->where('invoices.branch_id', $selectedBranchId))
                ->when(true, fn($q) => $this->applyDateFilter($q, 'invoices.order_date', $f))->where('invoices.status', '!=', 'cancelled');
                
            if ($employeeIdFilter) {
                $baseSalesQuery->where(function($q) use ($employeeIdFilter) {
                    $q->where('invoices.employee_id_sales', $employeeIdFilter)
                      ->orWhere('invoices.serving_employee_id', $employeeIdFilter);
                });
            }

            $attributedAmountSql = $this->getAttributedAmountSql('invoices', $employeeIdFilter);

        // 1. REVENUE & EXPENSES
        $inc_sales = Payment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                        ->when(true, fn($q) => $this->applyDateFilter($q, 'payment_date', $f))->where('status', 'completed')->sum('amount');
        $inc_equity = EquityTransaction::when(true, fn($q) => $this->applyDateFilter($q, 'transaction_date', $f))->where('type', 'investment')->sum('amount');
        $inc_loan = Loan::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                        ->when(true, fn($q) => $this->applyDateFilter($q, 'loan_date', $f))->sum('principal_amount');
        
        $revenue = $inc_sales + $inc_equity + $inc_loan;

        $val_exp_ops = Expense::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->when(true, fn($q) => $this->applyDateFilter($q, 'expense_date', $f))->sum('amount');
        $val_exp_po = PurchaseOrderPayment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->when(true, fn($q) => $this->applyDateFilter($q, 'payment_date', $f))->where('status', 'completed')->sum('amount');
        $val_exp_asset = FixedAsset::when(true, fn($q) => $this->applyDateFilter($q, 'purchase_date', $f))->sum('purchase_cost');
        $val_exp_loan = LoanPayment::when($selectedBranchId, fn($q) => $q->whereHas('loan', fn($sq) => $sq->where('branch_id', $selectedBranchId)))->when(true, fn($q) => $this->applyDateFilter($q, 'payment_date', $f))->sum('total_paid');
        $val_exp_equity = EquityTransaction::when(true, fn($q) => $this->applyDateFilter($q, 'transaction_date', $f))->where('type', 'drawing')->sum('amount');

        $expense = $val_exp_ops + $val_exp_po + $val_exp_asset + $val_exp_loan + $val_exp_equity;
        $net_profit = $revenue - $expense;

        // 2. LIQUIDITY (KAS & BANK AKTIF)
        $cashAccountIds = CompanyBankAccount::whereNotNull('chart_of_account_id')->pluck('chart_of_account_id')->toArray();
        $liquidity_balance = 0;
        if(!empty($cashAccountIds)) {
            $liquidity_balance = GeneralLedger::whereIn('chart_of_account_id', $cashAccountIds)
                ->when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->sum(DB::raw('debit - credit'));
        }

        // 3. LEAKAGE (RETUR & PENYESUAIAN BULAN INI)
        $currMonth = Carbon::now()->month;
        $currYear = Carbon::now()->year;
        
        $srMonth = InvoiceReturn::when($selectedBranchId, fn($q) => $q->whereHas('invoice', fn($sq) => $sq->where('branch_id', $selectedBranchId)))
                        ->whereMonth('return_date', $currMonth)->whereYear('return_date', $currYear)->sum('total_amount');
        $prMonth = PurchaseReturn::when($selectedBranchId, fn($q) => $q->whereHas('purchaseOrder', fn($sq) => $sq->where('branch_id', $selectedBranchId)))
                        ->whereMonth('return_date', $currMonth)->whereYear('return_date', $currYear)->sum('total_amount');
        $adjInvMonth = InvoiceAdjustment::when($selectedBranchId, fn($q) => $q->whereHas('invoice', fn($sq) => $sq->where('branch_id', $selectedBranchId)))
                        ->where('is_calculation_adjustment', false)->whereMonth('adjustment_date', $currMonth)->whereYear('adjustment_date', $currYear)->sum('amount');
        $adjPoMonth = PurchaseOrderAdjustment::when($selectedBranchId, fn($q) => $q->whereHas('purchaseOrder', fn($sq) => $sq->where('branch_id', $selectedBranchId)))
                        ->where('is_calculation_adjustment', false)->whereMonth('adjustment_date', $currMonth)->whereYear('adjustment_date', $currYear)->sum('amount');
        
        $leakage_this_month = $srMonth + $prMonth + $adjInvMonth + $adjPoMonth;

        // 4. GROWTH (% PERTUMBUHAN DIBANDING TAHUN LALU)
        $prevYear = $selectedYear - 1;
        $prevRevenue = Payment::whereYear('payment_date', $prevYear)->where('status', 'completed')->sum('amount') 
                     + EquityTransaction::whereYear('transaction_date', $prevYear)->where('type', 'investment')->sum('amount') 
                     + Loan::whereYear('loan_date', $prevYear)->sum('principal_amount');
                     
        $prevExpense = Expense::whereYear('expense_date', $prevYear)->sum('amount') 
                     + PurchaseOrderPayment::whereYear('payment_date', $prevYear)->where('status', 'completed')->sum('amount') 
                     + FixedAsset::whereYear('purchase_date', $prevYear)->sum('purchase_cost') 
                     + LoanPayment::whereYear('payment_date', $prevYear)->sum('total_paid') 
                     + EquityTransaction::whereYear('transaction_date', $prevYear)->where('type', 'drawing')->sum('amount');
                     
        $prevProfit = $prevRevenue - $prevExpense;

        $growth_revenue = $prevRevenue == 0 ? ($revenue > 0 ? 100 : 0) : round((($revenue - $prevRevenue) / $prevRevenue) * 100, 1);
        $growth_profit = $prevProfit == 0 ? ($net_profit > 0 ? 100 : 0) : round((($net_profit - $prevProfit) / $prevProfit) * 100, 1);

        // 6. CHARTS DATA (Cashflow & Loans)
        $m_sales = \App\Models\DashboardDailySnapshot::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when(!$selectedBranchId, fn($q) => $q->whereNull('branch_id'))
            ->when(true, fn($q) => $this->applyDateFilter($q, 'snapshot_date', $f))
            ->selectRaw("MONTH(snapshot_date) as month, SUM(revenue) as total")->groupBy('month')->pluck('total', 'month')->toArray();

        $m_expense = \App\Models\DashboardDailySnapshot::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when(!$selectedBranchId, fn($q) => $q->whereNull('branch_id'))
            ->when(true, fn($q) => $this->applyDateFilter($q, 'snapshot_date', $f))
            ->selectRaw("MONTH(snapshot_date) as month, SUM(expense) as total")->groupBy('month')->pluck('total', 'month')->toArray();

        $m_cogs = \App\Models\DashboardDailySnapshot::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when(!$selectedBranchId, fn($q) => $q->whereNull('branch_id'))
            ->when(true, fn($q) => $this->applyDateFilter($q, 'snapshot_date', $f))
            ->selectRaw("MONTH(snapshot_date) as month, SUM(cogs) as total")->groupBy('month')->pluck('total', 'month')->toArray();
        
        $m_loan_in = Loan::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
        ->when(true, fn($q) => $this->applyDateFilter($q, 'loan_date', $f))->selectRaw("MONTH(loan_date) as month, SUM(principal_amount) as total")
        ->groupBy('month')->pluck('total', 'month')->toArray();
        $m_loan_out = LoanPayment::when($selectedBranchId, fn($q) => $q->whereHas('loan', fn($sq) => $sq->where('branch_id', $selectedBranchId)))
        ->when(true, fn($q) => $this->applyDateFilter($q, 'payment_date', $f))->selectRaw("MONTH(payment_date) as month, SUM(total_paid) as total")->groupBy('month')->pluck('total', 'month')->toArray();

        $trend_data_income = array_fill(0, 12, 0);
        $trend_data_expense = array_fill(0, 12, 0);
        $trend_data_cogs = array_fill(0, 12, 0);
        $loan_data_in = array_fill(0, 12, 0);
        $loan_data_out = array_fill(0, 12, 0);

        for ($i = 1; $i <= 12; $i++) {
            $trend_data_income[$i-1] = $m_sales[$i] ?? 0;
            $trend_data_expense[$i-1] = $m_expense[$i] ?? 0;
            $trend_data_cogs[$i-1] = $m_cogs[$i] ?? 0;
            $loan_data_in[$i-1] = $m_loan_in[$i] ?? 0;
            $loan_data_out[$i-1] = $m_loan_out[$i] ?? 0;
        }

        $expense_composition = [$val_exp_ops, $val_exp_po, $val_exp_asset, $val_exp_loan, $val_exp_equity];

        // 7. FORECAST
        $forecast = [
            'incoming_30_days' => Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereIn('status', ['unpaid', 'partially_paid'])->where('status', '!=', 'cancelled')
                ->whereBetween('due_date', [Carbon::now(), Carbon::now()->addDays(30)])
                ->sum(DB::raw('total_amount - amount_paid')),

            'outgoing_30_days' => PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereIn('payment_status', ['unpaid', 'partially_paid'])->where('status', '!=', 'cancelled')
                ->whereBetween('due_date', [Carbon::now(), Carbon::now()->addDays(30)])
                ->sum(DB::raw('grand_total - amount_paid - total_returned')),
        ];

        $forecast['net_forecast'] = $forecast['incoming_30_days'] - $forecast['outgoing_30_days'];
        
        $forecast['current_monthly_sales'] = Payment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->whereYear('payment_date', date('Y'))->whereMonth('payment_date', date('m'))->where('status', 'completed')->sum('amount');
            
        $targetRecord = \App\Models\SalesTarget::where('year', date('Y'))
            ->where('month', date('m'))
            ->when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when(!$selectedBranchId, fn($q) => $q->whereNull('branch_id'))
            ->first();

        $forecast['monthly_target'] = $targetRecord ? (int) $targetRecord->target_amount : (int) \App\Models\Setting::getValue('monthly_sales_target', 500000000);
        $forecast['target_percentage'] = 0;
        if ($forecast['monthly_target'] > 0) {
            $forecast['target_percentage'] = min(100, round(($forecast['current_monthly_sales'] / $forecast['monthly_target']) * 100));
        }

        $receivables_global = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->sum(DB::raw('total_amount - amount_paid'));

        $payables = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->sum(DB::raw('grand_total - amount_paid - total_returned'));
            
        $assets = FixedAsset::sum('purchase_cost'); // Global
        
        $loans_total = Loan::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->sum('principal_amount');
        $loans_paid = LoanPayment::when($selectedBranchId, fn($q) => $q->whereHas('loan', fn($sq) => $sq->where('branch_id', $selectedBranchId)))->sum('principal_paid');
        $loans = $loans_total - $loans_paid;

        // --- NEW METRICS (PHASE 2) ---
        // 1. Current Ratio
        // (Cash + AR) / (AP + Short Term Loans)
        // Note: For simplicity, we consider all outstanding loans as short-term here, or we can just use $payables.
        $current_assets = $liquidity_balance + $receivables_global;
        $current_liabilities = $payables + $loans;
        $current_ratio = $current_liabilities > 0 ? round(($current_assets / $current_liabilities) * 100, 1) : ($current_assets > 0 ? 999 : 0);

        // 2. Cash Conversion Cycle (CCC)
        // Days = DateEnd - DateStart + 1
        $daysInPeriod = max(1, Carbon::parse($dateStart)->diffInDays(Carbon::parse($dateEnd)) + 1);
        
        // Total COGS for the period
        $total_cogs_period = \App\Models\InvoiceItem::whereHas('invoice', function($q) use ($selectedBranchId, $f) {
                $q->when($selectedBranchId, fn($sq) => $sq->where('branch_id', $selectedBranchId))
                  ->when(true, fn($sq) => $this->applyDateFilter($sq, 'order_date', $f))
                  ->where('status', '!=', 'cancelled');
            })
            ->sum(DB::raw('quantity * hpp'));
            
        // Total Revenue for the period is $revenue.
        // Current Inventory Value
        $current_inventory_value = \App\Models\ProductStock::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->where('stock_quantity', '>', 0)
            ->sum(DB::raw('stock_quantity * average_cost'));

        $dio = $total_cogs_period > 0 ? ($current_inventory_value / $total_cogs_period) * $daysInPeriod : 0;
        $dso = $revenue > 0 ? ($receivables_global / $revenue) * $daysInPeriod : 0;
        $dpo = $total_cogs_period > 0 ? ($payables / $total_cogs_period) * $daysInPeriod : 0;
        
        $ccc = round($dio + $dso - $dpo);

        // 8. FINANCIAL HEALTH RADAR (0-100 scale)
        $h_liquidity = $payables > 0 ? max(0, min(100, round(($liquidity_balance / $payables) * 100))) : 100;
        $h_profitability = $revenue > 0 ? max(0, min(100, round(($net_profit / $revenue) * 100))) : 0;
        $h_efficiency = $revenue > 0 ? max(0, min(100, 100 - round(($expense / $revenue) * 100))) : 0;
        $h_growth = max(0, min(100, $growth_revenue));
        $h_solvency = $loans > 0 ? max(0, min(100, round(($assets / $loans) * 100))) : 100;
        $financial_health = [$h_liquidity, $h_profitability, $h_growth, $h_efficiency, $h_solvency];

        // 9. AR AGING & DEBTOR ANALYSIS
        $ar_aging = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->select('client_id', DB::raw('SUM(total_amount) as total_revenue'), DB::raw('SUM(total_amount - amount_paid) as outstanding_ar'), DB::raw('AVG(DATEDIFF(CURRENT_DATE(), due_date)) as avg_aging_days'))
            ->groupBy('client_id')
            ->orderByDesc('outstanding_ar')
            ->limit(15)
            ->with('client:client_id,client_name')
            ->get()
            ->map(function($inv) {
                return [
                    'client_name' => $inv->client ? $inv->client->client_name : 'Unknown',
                    'total_revenue' => (float) $inv->total_revenue,
                    'outstanding_ar' => (float) $inv->outstanding_ar,
                    'avg_aging_days' => round((float) $inv->avg_aging_days, 1)
                ];
            })->toArray();

        // 10. BUDGET VS ACTUAL UTILIZATION (BY CHART OF ACCOUNT)
        $budget_utilization = [];
        $budgets = \App\Models\Budget::with(['account'])
            ->where('year', $selectedYear)
            ->when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->select('chart_of_account_id', DB::raw('SUM(amount) as total_budget'))
            ->groupBy('chart_of_account_id')
            ->get();
            
        foreach ($budgets as $b) {
            if (!$b->chart_of_account_id) continue;
            
            $actual_expense = \App\Models\Expense::where('chart_of_account_id', $b->chart_of_account_id)
                ->whereYear('expense_date', $selectedYear)
                ->when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->sum('amount');
                
            $percentage = $b->total_budget > 0 ? round(($actual_expense / $b->total_budget) * 100, 1) : 0;
            
            $budget_utilization[] = [
                'cost_center_name' => $b->account ? $b->account->account_name : 'Unknown',
                'budget' => (float) $b->total_budget,
                'actual' => (float) $actual_expense,
                'percentage' => $percentage
            ];
        }
        usort($budget_utilization, fn($a, $b) => $b['percentage'] <=> $a['percentage']);

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

            return [
                'stats' => [
                    'revenue' => $revenue,
                    'expense' => $expense,
                    'net_profit' => $net_profit,
                    'liquidity_balance' => $liquidity_balance,
                    'leakage_this_month' => $leakage_this_month,
                    'growth_revenue' => $growth_revenue,
                    'growth_profit' => $growth_profit,
                    'prevYear' => $prevYear,
                    'receivables_global' => $receivables_global,
                    'payables' => $payables,
                    'assets' => $assets,
                    'loans' => $loans,
                    'current_ratio' => $current_ratio,
                    'ccc' => $ccc,
                    'dio' => round($dio, 1),
                    'dso' => round($dso, 1),
                    'dpo' => round($dpo, 1),
                ],
                'charts' => compact('months', 'trend_data_income', 'trend_data_expense', 'trend_data_cogs', 'loan_data_in', 'loan_data_out', 'expense_composition', 'financial_health', 'ar_aging', 'budget_utilization'),
                'forecast' => $forecast
            ];
        });

        $data['timestamp'] = now()->format('H:i') . ' WIB';
        return response()->json($data);
    }

    public function getSalesData(Request $request)
    {
        $user = Auth::user();
        if (!$user->can('view-dashboard-sales') && !$user->hasRole(['executive_admin', 'administrator'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $f = $this->getFilters($request);
        $cacheVersion = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);
        $cacheKey = 'dashboard_sales_v' . $cacheVersion . '_' . md5(json_encode($f));

        $data = \Illuminate\Support\Facades\Cache::remember($cacheKey, 60 * 15, function () use ($f) {
            extract($f);

        $employeeId = null;
        if ($selectedUserId) {
            $employeeId = \App\Models\Employee::where('user_id', $selectedUserId)->value('id');
        }

        $baseSoQuery = ClientOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when($employeeId, function($q) use ($employeeId) {
                $q->where(function($q2) use ($employeeId) {
                    $q2->where('employee_id_sales', $employeeId)
                       ->orWhere('serving_employee_id', $employeeId);
                });
            })
            ->when(true, fn($q) => $this->applyDateFilter($q, 'order_date', $f));

        $attributedSoAmountSql = $this->getAttributedAmountSql('orders', $employeeId);
        $attributedInvoiceAmountSql = $this->getAttributedAmountSql('invoices', $employeeId);

        $soStatsRaw = (clone $baseSoQuery)->selectRaw("
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved,
                COUNT(CASE WHEN status = 'processing' THEN 1 END) as processing,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected,
                COUNT(*) as total, SUM({$attributedSoAmountSql}) as total_value
            ")->first();

        $so_breakdown = [
            'pending' => $soStatsRaw->pending,
            'approved' => $soStatsRaw->approved,
            'processing' => $soStatsRaw->processing,
            'completed' => $soStatsRaw->completed,
            'rejected' => $soStatsRaw->rejected,
            'total' => $soStatsRaw->total,
            'total_value' => $soStatsRaw->total_value ?? 0,
        ];

        // TOP PRODUCTS CHART
        $employeeIdFilter = \App\Models\Employee::where('user_id', $selectedUserId)->value('id');
        $topProducts = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.invoice_id')
            ->join('products', 'invoice_items.product_id', '=', 'products.product_id')
            ->when(true, fn($q) => $this->applyDateFilter($q, 'invoices.order_date', $f))
            ->where('invoices.status', '!=', 'cancelled')
            ->when($employeeIdFilter, fn($q) => $q->where(function($q2) use ($employeeIdFilter) {
                $q2->where('invoices.employee_id_sales', $employeeIdFilter)
                   ->orWhere('invoices.serving_employee_id', $employeeIdFilter);
            }))
            ->when($selectedBranchId, fn($q) => $q->where('invoices.branch_id', $selectedBranchId))
            ->select('products.product_name', DB::raw('SUM(invoice_items.quantity) as total_qty'))
            ->groupBy('products.product_id', 'products.product_name')->orderByDesc('total_qty')->limit(15)->get();

        $top_products_labels = $topProducts->pluck('product_name')->toArray();
        $top_products_data = $topProducts->pluck('total_qty')->toArray();

        $recentClientOrders = ClientOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when($employeeIdFilter, fn($q) => $q->where(function($q2) use ($employeeIdFilter) {
                $q2->where('employee_id_sales', $employeeIdFilter)
                   ->orWhere('serving_employee_id', $employeeIdFilter);
            }))
            ->with(['client', 'salesperson', 'servingSalesperson'])
            ->latest('order_date')->take(5)->get();

        // PARETO CLIENTS (Top 80% Revenue Contributors)
        $total_sales_revenue = $soStatsRaw->total_value > 0 ? (float) $soStatsRaw->total_value : 1;
        $clientsRevenue = DB::table('invoices')
            ->join('clients', 'invoices.client_id', '=', 'clients.client_id')
            ->when(true, fn($q) => $this->applyDateFilter($q, 'invoices.order_date', $f))
            ->where('invoices.status', '!=', 'cancelled')
            ->when($employeeIdFilter, fn($q) => $q->where(function($q2) use ($employeeIdFilter) {
                $q2->where('invoices.employee_id_sales', $employeeIdFilter)
                   ->orWhere('invoices.serving_employee_id', $employeeIdFilter);
            }))
            ->when($selectedBranchId, fn($q) => $q->where('invoices.branch_id', $selectedBranchId))
            ->select('clients.client_name', DB::raw("SUM({$attributedInvoiceAmountSql}) as total_revenue"))
            ->groupBy('clients.client_id', 'clients.client_name')
            ->orderByDesc('total_revenue')
            ->limit(10)
            ->get();

        $pareto_labels = [];
        $pareto_data = [];
        $pareto_cumulative = [];
        $cumulative = 0;
        foreach ($clientsRevenue as $cr) {
            $pareto_labels[] = $cr->client_name;
            $pareto_data[] = (float) $cr->total_revenue;
            $cumulative += (float) $cr->total_revenue;
            $pareto_cumulative[] = round(($cumulative / $total_sales_revenue) * 100, 1);
        }

            return [
                'stats' => compact('so_breakdown'),
                'charts' => compact('top_products_labels', 'top_products_data', 'pareto_labels', 'pareto_data', 'pareto_cumulative'),
                'recent' => $recentClientOrders
            ];
        });

        $data['timestamp'] = now()->format('H:i') . ' WIB';
        return response()->json($data);
    }

    public function getInvoiceData(Request $request)
    {
        $user = Auth::user();
        if (!$user->can('view-dashboard-invoices') && !$user->hasRole(['executive_admin', 'administrator'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $f = $this->getFilters($request);
        extract($f);

        $employeeIdFilter = \App\Models\Employee::where('user_id', $selectedUserId)->value('id');

        $baseSalesQuery = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when(true, fn($q) => $this->applyDateFilter($q, 'order_date', $f))->where('status', '!=', 'cancelled');
            
        if ($employeeIdFilter) {
            $baseSalesQuery->where(function($q) use ($employeeIdFilter) {
                $q->where('employee_id_sales', $employeeIdFilter)
                  ->orWhere('serving_employee_id', $employeeIdFilter);
            });
        }

        $empId = $employeeIdFilter ? (int) $employeeIdFilter : null;
        $attributedAmountSql = "total_amount";
        if ($empId) {
            $attributedAmountSql = "(
                CASE 
                    WHEN employee_id_sales = {$empId} AND serving_employee_id = {$empId} THEN total_amount
                    WHEN employee_id_sales = {$empId} THEN (total_amount * COALESCE(primary_commission_percentage, 100) / 100)
                    WHEN serving_employee_id = {$empId} THEN (total_amount * COALESCE(serving_commission_percentage, 0) / 100)
                    ELSE 0 
                END
            )";
        }

        $salesStatsRaw = (clone $baseSalesQuery)->selectRaw("
            COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid,
            SUM(CASE WHEN status = 'paid' THEN total_amount ELSE 0 END) as paid_nominal,
            
            COUNT(CASE WHEN status = 'partially_paid' THEN 1 END) as partial,
            SUM(CASE WHEN status = 'partially_paid' THEN total_amount ELSE 0 END) as partial_nominal,
            
            COUNT(CASE WHEN status = 'unpaid' AND due_date >= CURRENT_DATE THEN 1 END) as unpaid_current,
            SUM(CASE WHEN status = 'unpaid' AND due_date >= CURRENT_DATE THEN total_amount ELSE 0 END) as unpaid_current_nominal,
            
            COUNT(CASE WHEN status IN ('unpaid', 'partially_paid') AND due_date < CURRENT_DATE THEN 1 END) as overdue,
            SUM(CASE WHEN status IN ('unpaid', 'partially_paid') AND due_date < CURRENT_DATE THEN (total_amount - amount_paid) ELSE 0 END) as overdue_nominal,

            COUNT(CASE WHEN status IN ('unpaid', 'partially_paid') AND DATEDIFF(due_date, CURRENT_DATE) BETWEEN 0 AND 7 THEN 1 END) as approaching_due,
            SUM(CASE WHEN status IN ('unpaid', 'partially_paid') AND DATEDIFF(due_date, CURRENT_DATE) BETWEEN 0 AND 7 THEN (total_amount - amount_paid) ELSE 0 END) as approaching_due_nominal,

            COUNT(CASE WHEN status IN ('unpaid', 'partially_paid') AND DATEDIFF(due_date, CURRENT_DATE) > 7 THEN 1 END) as safe_due,
            SUM(CASE WHEN status IN ('unpaid', 'partially_paid') AND DATEDIFF(due_date, CURRENT_DATE) > 7 THEN (total_amount - amount_paid) ELSE 0 END) as safe_due_nominal,

            COUNT(*) as total, SUM({$attributedAmountSql}) as total_value, COUNT(DISTINCT client_id) as distinct_clients
        ")->first();

        $invoice_breakdown = [
            'paid' => $salesStatsRaw->paid,
            'paid_nominal' => $salesStatsRaw->paid_nominal,
            'partial' => $salesStatsRaw->partial,
            'partial_nominal' => $salesStatsRaw->partial_nominal,
            'unpaid_current' => $salesStatsRaw->unpaid_current,
            'unpaid_current_nominal' => $salesStatsRaw->unpaid_current_nominal,
            'overdue' => $salesStatsRaw->overdue,
            'overdue_nominal' => $salesStatsRaw->overdue_nominal,
            'approaching_due' => $salesStatsRaw->approaching_due,
            'approaching_due_nominal' => $salesStatsRaw->approaching_due_nominal,
            'safe_due' => $salesStatsRaw->safe_due,
            'safe_due_nominal' => $salesStatsRaw->safe_due_nominal,
            'total_value' => $salesStatsRaw->total_value,
        ];
        
        $total_invoices = $salesStatsRaw->total;
        $paid_invoices = $salesStatsRaw->paid;
        $total_sales_value = $salesStatsRaw->total_value ?? 0;
        $active_clients = $salesStatsRaw->distinct_clients;
        $success_rate = $total_invoices > 0 ? round(($paid_invoices / $total_invoices) * 100) : 0;
        $receivables_filtered = (clone $baseSalesQuery)->whereIn('status', ['unpaid', 'partially_paid'])->sum(DB::raw('total_amount - amount_paid'));

        $recentInvoices = (clone $baseSalesQuery)->with(['client', 'salesperson'])->latest('order_date')->take(5)->get();

        $topClients = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->when($employeeIdFilter, fn($q) => $q->where(function($q2) use ($employeeIdFilter) {
                    $q2->where('employee_id_sales', $employeeIdFilter)
                       ->orWhere('serving_employee_id', $employeeIdFilter);
                }))
                ->when(true, fn($q) => $this->applyDateFilter($q, 'order_date', $f))->where('status', '!=', 'cancelled')
                ->select('client_id', DB::raw("SUM({$attributedAmountSql}) as total_spent"))
                ->with('client:client_id,client_name')->groupBy('client_id')->orderByDesc('total_spent')->take(5)->get();

        // 7. AGING SCHEDULE AR (Optimized)
        $arAgingQuery = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when($employeeIdFilter, fn($q) => $q->where('employee_id_sales', $employeeIdFilter))
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->selectRaw("
                SUM(CASE WHEN DATEDIFF(CURRENT_DATE, due_date) <= 30 THEN (total_amount - amount_paid) ELSE 0 END) as '0_30',
                SUM(CASE WHEN DATEDIFF(CURRENT_DATE, due_date) > 30 AND DATEDIFF(CURRENT_DATE, due_date) <= 60 THEN (total_amount - amount_paid) ELSE 0 END) as '31_60',
                SUM(CASE WHEN DATEDIFF(CURRENT_DATE, due_date) > 60 THEN (total_amount - amount_paid) ELSE 0 END) as 'over_60'
            ")->first();
        
        $ar_aging = [
            $arAgingQuery->{'0_30'} ?? 0,
            $arAgingQuery->{'31_60'} ?? 0,
            $arAgingQuery->{'over_60'} ?? 0
        ];

        return response()->json([
            'stats' => compact('invoice_breakdown', 'total_invoices', 'paid_invoices', 'total_sales_value', 'active_clients', 'success_rate', 'receivables_filtered'),
            'charts' => compact('ar_aging'),
            'recent' => $recentInvoices,
            'topClients' => $topClients
        ]);
    }

    public function getPurchaseData(Request $request)
    {
        $user = Auth::user();
        if (!$user->can('view-dashboard-purchases') && !$user->hasRole(['executive_admin', 'administrator'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $f = $this->getFilters($request);
        extract($f);

        $employeeIdFilter = \App\Models\Employee::where('user_id', $selectedUserId)->value('id');

        $poStatsRaw = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when($employeeIdFilter, fn($q) => $q->where('requester_employee_id', $employeeIdFilter))
            ->when(true, fn($q) => $this->applyDateFilter($q, 'order_date', $f))->where('status', '!=', 'cancelled')->selectRaw("
            COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) as paid,
            SUM(CASE WHEN payment_status = 'paid' THEN grand_total ELSE 0 END) as paid_nominal,
            
            COUNT(CASE WHEN payment_status = 'partially_paid' THEN 1 END) as partial,
            SUM(CASE WHEN payment_status = 'partially_paid' THEN grand_total ELSE 0 END) as partial_nominal,
            
            COUNT(CASE WHEN payment_status = 'unpaid' AND due_date >= CURRENT_DATE THEN 1 END) as unpaid_current,
            SUM(CASE WHEN payment_status = 'unpaid' AND due_date >= CURRENT_DATE THEN grand_total ELSE 0 END) as unpaid_current_nominal,
            
            COUNT(CASE WHEN payment_status IN ('unpaid', 'partially_paid') AND due_date < CURRENT_DATE THEN 1 END) as overdue,
            SUM(CASE WHEN payment_status IN ('unpaid', 'partially_paid') AND due_date < CURRENT_DATE THEN (grand_total - amount_paid - total_returned) ELSE 0 END) as overdue_nominal,

            COUNT(CASE WHEN payment_status IN ('unpaid', 'partially_paid') AND DATEDIFF(due_date, CURRENT_DATE) BETWEEN 0 AND 7 THEN 1 END) as approaching_due,
            SUM(CASE WHEN payment_status IN ('unpaid', 'partially_paid') AND DATEDIFF(due_date, CURRENT_DATE) BETWEEN 0 AND 7 THEN (grand_total - amount_paid - total_returned) ELSE 0 END) as approaching_due_nominal,

            COUNT(CASE WHEN payment_status IN ('unpaid', 'partially_paid') AND DATEDIFF(due_date, CURRENT_DATE) > 7 THEN 1 END) as safe_due,
            SUM(CASE WHEN payment_status IN ('unpaid', 'partially_paid') AND DATEDIFF(due_date, CURRENT_DATE) > 7 THEN (grand_total - amount_paid - total_returned) ELSE 0 END) as safe_due_nominal,

            COUNT(CASE WHEN status = 'draft' THEN 1 END) as draft_count,
            SUM(CASE WHEN status = 'draft' THEN grand_total ELSE 0 END) as draft_nominal,

            COUNT(*) as total_po,
            SUM(grand_total) as total_po_value
        ")->first();

        $purchase_breakdown = [
            'paid' => $poStatsRaw->paid ?? 0,
            'paid_nominal' => $poStatsRaw->paid_nominal ?? 0,
            'partial' => $poStatsRaw->partial ?? 0,
            'partial_nominal' => $poStatsRaw->partial_nominal ?? 0,
            'unpaid_current' => $poStatsRaw->unpaid_current ?? 0,
            'unpaid_current_nominal' => $poStatsRaw->unpaid_current_nominal ?? 0,
            'overdue' => $poStatsRaw->overdue ?? 0,
            'overdue_nominal' => $poStatsRaw->overdue_nominal ?? 0,
            'approaching_due' => $poStatsRaw->approaching_due ?? 0,
            'approaching_due_nominal' => $poStatsRaw->approaching_due_nominal ?? 0,
            'safe_due' => $poStatsRaw->safe_due ?? 0,
            'safe_due_nominal' => $poStatsRaw->safe_due_nominal ?? 0,
            'draft_count' => $poStatsRaw->draft_count ?? 0,
            'draft_nominal' => $poStatsRaw->draft_nominal ?? 0,
            'total_po' => $poStatsRaw->total_po ?? 0,
            'total_po_value' => $poStatsRaw->total_po_value ?? 0,
        ];
        
        $total_po = $poStatsRaw->total_po ?? 0;
        $paid_po = $poStatsRaw->paid ?? 0;
        $po_success_rate = $total_po > 0 ? round(($paid_po / $total_po) * 100) : 0;

        // AGING SCHEDULE AP (Optimized)
        $apAgingQuery = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when($employeeIdFilter, fn($q) => $q->where('requester_employee_id', $employeeIdFilter))
            ->whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->selectRaw("
                SUM(CASE WHEN DATEDIFF(CURRENT_DATE, COALESCE(due_date, DATE_ADD(order_date, INTERVAL 30 DAY))) <= 30 THEN (grand_total - amount_paid - total_returned) ELSE 0 END) as '0_30',
                SUM(CASE WHEN DATEDIFF(CURRENT_DATE, COALESCE(due_date, DATE_ADD(order_date, INTERVAL 30 DAY))) > 30 AND DATEDIFF(CURRENT_DATE, COALESCE(due_date, DATE_ADD(order_date, INTERVAL 30 DAY))) <= 60 THEN (grand_total - amount_paid - total_returned) ELSE 0 END) as '31_60',
                SUM(CASE WHEN DATEDIFF(CURRENT_DATE, COALESCE(due_date, DATE_ADD(order_date, INTERVAL 30 DAY))) > 60 THEN (grand_total - amount_paid - total_returned) ELSE 0 END) as 'over_60'
            ")->first();

        $ap_aging = [
            $apAgingQuery->{'0_30'} ?? 0,
            $apAgingQuery->{'31_60'} ?? 0,
            $apAgingQuery->{'over_60'} ?? 0
        ];

        $recentPurchases = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when($employeeIdFilter, fn($q) => $q->where('requester_employee_id', $employeeIdFilter))
            ->with(['supplier', 'requester'])
            ->latest('order_date')->take(5)->get();

        return response()->json([
            'stats' => compact('purchase_breakdown', 'po_success_rate'),
            'charts' => compact('ap_aging'),
            'recent' => $recentPurchases
        ]);
    }

    public function getInventoryData(Request $request)
    {
        $user = Auth::user();
        if (!$user->can('view-dashboard-inventory') && !$user->hasRole(['executive_admin', 'administrator'])) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $f = $this->getFilters($request);
        extract($f);

        // LOW STOCK ALERT
        $lowStockQuery = Product::where('is_active', true)
            ->join('product_stocks', function($join) use ($selectedBranchId) {
                $join->on('products.product_id', '=', 'product_stocks.product_id');
                if ($selectedBranchId) {
                    $join->where('product_stocks.branch_id', '=', $selectedBranchId);
                }
            })
            ->where(function($q) {
                $q->whereRaw('product_stocks.stock_quantity <= COALESCE(products.reorder_point, 0)')
                  ->orWhere('product_stocks.stock_quantity', '<=', 0);
            });

        $lowStockCount = (clone $lowStockQuery)->count();

        $lowStockProducts = (clone $lowStockQuery)
            ->select('products.*', 'product_stocks.stock_quantity as current_stock', 'product_stocks.branch_id as stock_branch_id')
            ->take(15)
            ->get();

        $recentStockTransfers = StockTransfer::when($selectedBranchId, function($q) use ($selectedBranchId) {
                return $q->where('origin_branch_id', $selectedBranchId)->orWhere('destination_branch_id', $selectedBranchId);
            })
            ->with(['originBranch', 'destinationBranch', 'creator'])
            ->latest('transfer_date')->take(5)->get();

        // DEAD STOCK (No sales in last 90 days, but stock > 0)
        $deadStockProducts = \App\Models\ProductStock::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->where('stock_quantity', '>', 0)
            ->whereDoesntHave('product.invoiceItems', function($query) use ($selectedBranchId) {
                $query->whereHas('invoice', function($q) use ($selectedBranchId) {
                    $q->where('order_date', '>=', now()->subDays(90))
                      ->when($selectedBranchId, fn($sq) => $sq->where('branch_id', $selectedBranchId));
                });
            })
            ->with('product')
            ->get()
            ->map(function($ps) {
                return [
                    'product_code' => $ps->product->product_code,
                    'product_name' => $ps->product->product_name,
                    'stock' => $ps->stock_quantity,
                    'held_value' => $ps->stock_quantity * $ps->average_cost,
                ];
            });

        return response()->json([
            'lowStockProducts' => $lowStockProducts,
            'lowStockCount' => $lowStockCount,
            'recentStockTransfers' => $recentStockTransfers,
            'deadStockProducts' => $deadStockProducts
        ]);
    }

    public function getSystemAlerts(Request $request)
    {
        $f = $this->getFilters($request);
        $cacheVersion = \Illuminate\Support\Facades\Cache::get('dashboard_cache_version', 1);
        $cacheKey = 'dashboard_system_alerts_v' . $cacheVersion . '_' . md5(json_encode($f));

        $data = \Illuminate\Support\Facades\Cache::remember($cacheKey, 60 * 15, function () use ($f) {
            extract($f);

            $pendingSalesPayments = Payment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->whereIn('status', ['pending_clearance', 'pending_verification'])->get();
            $pendingPoPayments = PurchaseOrderPayment::when($selectedBranchId, fn($q) => $q->whereHas('purchaseOrder', fn($sq) => $sq->where('branch_id', $selectedBranchId)))->whereIn('status', ['pending_clearance', 'pending_verification'])->get();
        
        $employeeIdFilter = \App\Models\Employee::where('user_id', $selectedUserId)->value('id');
        
        $lowStockCount = Product::where('is_active', true)
            ->join('product_stocks', function($join) use ($selectedBranchId) {
                $join->on('products.product_id', '=', 'product_stocks.product_id');
                if ($selectedBranchId) {
                    $join->where('product_stocks.branch_id', '=', $selectedBranchId);
                }
            })
            ->where(function($q) {
                $q->whereRaw('product_stocks.stock_quantity <= COALESCE(products.reorder_point, 0)')
                  ->orWhere('product_stocks.stock_quantity', '<=', 0);
            })
            ->count();

        $pendingActions = [
            'invoice_draft' => Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->where('status', 'draft')->when($employeeIdFilter, fn($q) => $q->where('employee_id_sales', $employeeIdFilter))->count(),
            'po_draft' => ($isAdmin) ? PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->where('status', 'draft')->count() : 0,
            'pending_clearance_count' => $pendingSalesPayments->count() + $pendingPoPayments->count(),
            'pending_clearance_amount' => $pendingSalesPayments->sum('amount') + $pendingPoPayments->sum('amount'),
            'so_change_requests_pending' => OrderChangeRequest::when($selectedBranchId, fn($q) => $q->whereHas('order', fn($sq) => $sq->where('branch_id', $selectedBranchId)))->whereHas('order', fn($q) => $q->where('order_source', 'sales'))->where('status', 'pending')->count(),
            'stock_transfers_pending' => StockTransfer::when($selectedBranchId, fn($q) => $q->where(function($q2) use ($selectedBranchId) { $q2->where('origin_branch_id', $selectedBranchId)->orWhere('destination_branch_id', $selectedBranchId); }))->whereIn('status', ['pending_approval', 'in_transit'])->count(),
            'stock_opnames_draft' => StockOpname::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->where('status', 'draft')->count(),
            'so_pending_count' => ClientOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->where('status', 'pending')->count(),
            'so_pending_review_count' => ClientOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->where('status', 'pending_review')->count(),
            'low_stock_count' => $lowStockCount,
        ];

        // CREDIT EXPOSURE ALERTS
        $creditExposureAlerts = [];
        if ($isAdmin) {
            $clientsWithLimit = \App\Models\Client::where('has_credit_limit', true)->where('credit_limit', '>', 0)->get();
            foreach ($clientsWithLimit as $client) {
                $exposure = $client->getCreditExposure();
                if ($exposure >= (0.8 * $client->credit_limit)) {
                    $creditExposureAlerts[] = [
                        'client_id' => $client->client_id,
                        'client_name' => $client->client_name,
                        'exposure' => $exposure,
                        'credit_limit' => $client->credit_limit,
                        'percentage' => round(($exposure / $client->credit_limit) * 100, 1)
                    ];
                }
            }
            usort($creditExposureAlerts, fn($a, $b) => $b['percentage'] <=> $a['percentage']);
        }

        // CLOSING BOOK & RECON ALERTS (Smart Detection)
        $prevMonthDate = Carbon::now()->subMonth();
        
        $cashAccountIds = CompanyBankAccount::whereNotNull('chart_of_account_id')->pluck('chart_of_account_id')->toArray();
        $unreconciledCount = 0;
        
        if (!empty($cashAccountIds)) {
            $unreconciledCount = GeneralLedger::whereIn('chart_of_account_id', $cashAccountIds)
                ->whereNull('bank_reconciliation_id')
                ->where('entry_date', '<=', $prevMonthDate->copy()->endOfMonth())
                ->when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->count();
        }
        $needsRecon = $unreconciledCount > 0;
        
        $isPrevYearClosed = true;
        if (Carbon::now()->month <= 2) {
            $prevYear = Carbon::now()->subYear()->year;
            $hasTransactionsLastYear = GeneralLedger::whereYear('entry_date', $prevYear)->exists();
            
            if ($hasTransactionsLastYear) {
                $isPrevYearClosed = \App\Models\ManualJournal::where('description', 'LIKE', "Jurnal Penutup Tahun $prevYear")->exists();
            }
        }

        $latestClosedPeriod = \App\Models\ManualJournal::where('description', 'LIKE', 'Jurnal Penutup Bulan%')
            ->orderBy('entry_date', 'desc')
            ->first();
        if ($latestClosedPeriod) {
            $activePeriod = Carbon::parse($latestClosedPeriod->entry_date)->addMonth()->isoFormat('MMMM YYYY');
        } else {
            // Jika belum pernah tutup buku, ambil bulan transaksi pertama atau default bulan ini
            $firstGL = GeneralLedger::orderBy('entry_date', 'asc')->first();
            $activePeriod = $firstGL ? Carbon::parse($firstGL->entry_date)->isoFormat('MMMM YYYY') : Carbon::now()->isoFormat('MMMM YYYY');
        }

        $systemAlerts = [
            'needs_recon' => $needsRecon,
            'unreconciled_count' => $unreconciledCount,
            'needs_closing' => !$isPrevYearClosed, // Bisa dibiarkan untuk alert yearly, tapi period utamanya pakai activePeriod
            'prev_month_name' => $prevMonthDate->isoFormat('MMMM YYYY'),
            'prev_year' => Carbon::now()->subYear()->year,
            'active_period' => $activePeriod
        ];

        // EMPLOYEE CONTRACTS REMINDERS (<= 45 days)
        $expiringContracts = [];
        if ($isAdmin) {
            $expiringContracts = \App\Models\EmployeeContract::with('employee')
                ->where('status', 'active')
                ->whereNotNull('end_date')
                ->where('end_date', '<=', Carbon::now()->addDays(45)->endOfDay())
                ->orderBy('end_date', 'asc')
                ->get();
        }

            return [
                'pendingActions' => $pendingActions,
                'systemAlerts' => $systemAlerts,
                'expiringContracts' => $expiringContracts,
                'creditExposureAlerts' => $creditExposureAlerts
            ];
        });

        $data['timestamp'] = now()->format('H:i') . ' WIB';
        return response()->json($data);
    }

    public function getDrilldownData(Request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->hasRole(['executive_admin', 'administrator']);
        if (!$user->can('view-dashboard-finance') && !$isAdmin) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $type = $request->input('type'); // 'income' or 'expense'
        $month = $request->input('month');
        $year = $request->input('year');
        $branchId = $request->input('filter_branch_id');

        $data = [];

        if ($type === 'income') {
            $payments = \App\Models\Payment::with(['invoice.client'])
                ->whereMonth('payment_date', $month)
                ->whereYear('payment_date', $year)
                ->where('status', 'completed')
                ->when($branchId, fn($q) => $q->whereHas('invoice', fn($sq) => $sq->where('branch_id', $branchId)))
                ->get()
                ->map(function ($p) {
                    return [
                        'date' => $p->payment_date,
                        'reference' => $p->payment_number,
                        'description' => 'Pembayaran Invois: ' . ($p->invoice->invoice_number ?? '-'),
                        'entity' => $p->invoice->client->name ?? '-',
                        'amount' => $p->amount,
                    ];
                });
            $data = $payments->sortByDesc('date')->values()->all();
        } elseif ($type === 'expense') {
            $expenses = \App\Models\Expense::with(['category'])
                ->whereMonth('expense_date', $month)
                ->whereYear('expense_date', $year)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->get()
                ->map(function ($e) {
                    return [
                        'date' => $e->expense_date,
                        'reference' => $e->expense_number,
                        'description' => 'Beban: ' . ($e->category->name ?? 'Lainnya'),
                        'entity' => '-',
                        'amount' => $e->amount,
                    ];
                });

            $poPayments = \App\Models\PurchaseOrderPayment::with(['purchaseOrder.supplier'])
                ->whereMonth('payment_date', $month)
                ->whereYear('payment_date', $year)
                ->where('status', 'completed')
                ->when($branchId, fn($q) => $q->whereHas('purchaseOrder', fn($sq) => $sq->where('branch_id', $branchId)))
                ->get()
                ->map(function ($p) {
                    return [
                        'date' => $p->payment_date,
                        'reference' => $p->payment_number,
                        'description' => 'Pembayaran PO: ' . ($p->purchaseOrder->po_number ?? '-'),
                        'entity' => $p->purchaseOrder->supplier->name ?? '-',
                        'amount' => $p->amount,
                    ];
                });

            $data = $expenses->concat($poPayments)->sortByDesc('date')->values()->all();
        }

        return response()->json([
            'success' => true,
            'data' => $data
        ]);
    }
}
