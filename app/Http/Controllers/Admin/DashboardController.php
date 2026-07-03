<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia; // TAMBAHKAN INI
use Inertia\Response; // TAMBAHKAN INI
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

// Import Semua Model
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
use App\Models\User;
use App\Models\Branch;
use App\Models\CompanyBankAccount;
use App\Models\GeneralLedger;
use App\Models\InvoiceReturn;
use App\Models\PurchaseReturn;
use App\Models\InvoiceAdjustment;
use App\Models\PurchaseOrderAdjustment;
use App\Models\BankReconciliation;
use App\Models\ManualJournal;
use App\Models\ClientOrder;
use App\Models\StockTransfer;
use App\Models\StockOpname;
use App\Models\OrderChangeRequest;

class DashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-dashboard', only: ['index']),
        ];
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $selectedYear = $request->input('year', date('Y'));
        $selectedUserId = $request->input('filter_user_id'); 
        $selectedBranchId = $request->input('filter_branch_id'); 
        
        $isAdmin = $user->hasRole(['executive_admin', 'administrator']);
        $canViewFinancials = $user->can('view-reports'); 
        $canViewInventory = $user->can('view-products');

        if (!$isAdmin) {
            $selectedUserId = $user->user_id;
            $selectedBranchId = $user->branch_id; 
        }

        $branches = Branch::orderBy('name')->get();
        // Eager load roles untuk Optgroup TomSelect di View
        $allUsers = $isAdmin ? User::with('roles')->orderBy('full_name')->get() : collect([]);

        $availableYears = DB::table('invoices')
            ->selectRaw('YEAR(order_date) as year')
            ->union(DB::table('purchase_orders')->selectRaw('YEAR(order_date) as year'))
            ->distinct()->orderByDesc('year')->pluck('year');
        
        if ($availableYears->isEmpty()) $availableYears = collect([date('Y')]);

        // --- INIT VARIABLES ---
        $stats = [
            'revenue' => 0, 'expense' => 0, 'net_profit' => 0,
            'growth_revenue' => 0, 'growth_profit' => 0, 'prev_year_label' => $selectedYear - 1,
            'payables' => 0, 'loans' => 0, 'assets' => 0, 'receivables_global' => 0,
            'total_invoices' => 0, 'paid_invoices' => 0, 'total_sales_value' => 0,
            'active_clients' => 0, 'success_rate' => 0, 'receivables_filtered' => 0,
            'sales_breakdown' => [], 
            'purchase_breakdown' => [],
            'liquidity_balance' => 0,  
            'leakage_this_month' => 0, 
        ];

        $forecast = [
            'incoming_30_days' => 0, 'outgoing_30_days' => 0, 'net_forecast' => 0, 
            'monthly_target' => 500000000, 'current_monthly_sales' => 0, 'target_percentage' => 0
        ];
        
        $charts = [
            'months' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            'trend_data_income' => array_fill(0, 12, 0),
            'trend_data_expense' => array_fill(0, 12, 0),
            'expense_composition' => [0, 0, 0, 0, 0],
            'loan_data_in' => array_fill(0, 12, 0),
            'loan_data_out' => array_fill(0, 12, 0),
            'ar_aging' => [0, 0, 0],
            'ap_aging' => [0, 0, 0],
            'top_products_labels' => [],
            'top_products_data' => []
        ];

        $topClients = collect([]);
        $lowStockProducts = collect([]);
        $recentInvoices = collect([]);
        $recentPurchases = collect([]);

        // =========================================================================
        // BAGIAN 1: FINANCIALS (AUTHORIZATION CHECK)
        // =========================================================================
        if ($canViewFinancials) {
            
            // 1. REVENUE & EXPENSES
            $inc_sales = Payment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                            ->whereYear('payment_date', $selectedYear)->where('status', 'completed')->sum('amount');
            $inc_equity = EquityTransaction::whereYear('transaction_date', $selectedYear)->where('type', 'investment')->sum('amount');
            $inc_loan = Loan::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                            ->whereYear('loan_date', $selectedYear)->sum('principal_amount');
            
            $stats['revenue'] = $inc_sales + $inc_equity + $inc_loan;

            $val_exp_ops = Expense::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->whereYear('expense_date', $selectedYear)->sum('amount');
            $val_exp_po = PurchaseOrderPayment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->whereYear('payment_date', $selectedYear)->where('status', 'completed')->sum('amount');
            $val_exp_asset = FixedAsset::whereYear('purchase_date', $selectedYear)->sum('purchase_cost');
            $val_exp_loan = LoanPayment::when($selectedBranchId, fn($q) => $q->whereHas('loan', fn($sq) => $sq->where('branch_id', $selectedBranchId)))->whereYear('payment_date', $selectedYear)->sum('total_paid');
            $val_exp_equity = EquityTransaction::whereYear('transaction_date', $selectedYear)->where('type', 'drawing')->sum('amount');

            $stats['expense'] = $val_exp_ops + $val_exp_po + $val_exp_asset + $val_exp_loan + $val_exp_equity;
            $stats['net_profit'] = $stats['revenue'] - $stats['expense'];

            // 2. LIQUIDITY (KAS & BANK AKTIF)
            $cashAccountIds = CompanyBankAccount::whereNotNull('chart_of_account_id')->pluck('chart_of_account_id')->toArray();
            if(!empty($cashAccountIds)) {
                $stats['liquidity_balance'] = GeneralLedger::whereIn('chart_of_account_id', $cashAccountIds)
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
            
            $stats['leakage_this_month'] = $srMonth + $prMonth + $adjInvMonth + $adjPoMonth;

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

            $stats['growth_revenue'] = $prevRevenue == 0 ? ($stats['revenue'] > 0 ? 100 : 0) : round((($stats['revenue'] - $prevRevenue) / $prevRevenue) * 100, 1);
            $stats['growth_profit'] = $prevProfit == 0 ? ($stats['net_profit'] > 0 ? 100 : 0) : round((($stats['net_profit'] - $prevProfit) / $prevProfit) * 100, 1);

            // 5. GLOBAL ASSETS, PAYABLES, RECEIVABLES
            $stats['payables'] = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereIn('payment_status', ['unpaid', 'partially_paid'])
                ->where('status', '!=', 'cancelled')->sum(DB::raw('grand_total - amount_paid - total_returned'));
                
            $stats['loans'] = Loan::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->where('status', 'active')->sum('remaining_balance');
                
            $stats['assets'] = FixedAsset::sum('current_book_value'); 
            
            $stats['receivables_global'] = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereIn('status', ['unpaid', 'partially_paid'])
                ->where('status', '!=', 'cancelled')->sum(DB::raw('total_amount - amount_paid'));

            // 6. CHARTS DATA (Cashflow & Loans)
            $m_sales = Payment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereYear('payment_date', $selectedYear)
                ->where('status', 'completed')->selectRaw("MONTH(payment_date) as month, SUM(amount) as total")->groupBy('month')->pluck('total', 'month')->toArray();
            $m_exp = Expense::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereYear('expense_date', $selectedYear)->selectRaw("MONTH(expense_date) as month, SUM(amount) as total")
                ->groupBy('month')->pluck('total', 'month')->toArray();
            $m_po = PurchaseOrderPayment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereYear('payment_date', $selectedYear)->where('status', 'completed')->selectRaw("MONTH(payment_date) as month, SUM(amount) as total")
                ->groupBy('month')->pluck('total', 'month')->toArray();
            
            $m_loan_in = Loan::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->whereYear('loan_date', $selectedYear)->selectRaw("MONTH(loan_date) as month, SUM(principal_amount) as total")
            ->groupBy('month')->pluck('total', 'month')->toArray();
            $m_loan_out = LoanPayment::when($selectedBranchId, fn($q) => $q->whereHas('loan', fn($sq) => $sq->where('branch_id', $selectedBranchId)))
            ->whereYear('payment_date', $selectedYear)->selectRaw("MONTH(payment_date) as month, SUM(total_paid) as total")->groupBy('month')->pluck('total', 'month')->toArray();

            for ($i = 1; $i <= 12; $i++) {
                $charts['trend_data_income'][$i-1] = $m_sales[$i] ?? 0;
                $charts['trend_data_expense'][$i-1] = ($m_exp[$i] ?? 0) + ($m_po[$i] ?? 0);
                $charts['loan_data_in'][$i-1] = $m_loan_in[$i] ?? 0;
                $charts['loan_data_out'][$i-1] = $m_loan_out[$i] ?? 0;
            }

            $charts['expense_composition'] = [$val_exp_ops, $val_exp_po, $val_exp_asset, $val_exp_loan, $val_exp_equity];

            // 7. AGING SCHEDULE AR & AP
            $today = Carbon::now()->startOfDay();
            
            $arInvoices = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->whereIn('status', ['unpaid', 'partially_paid'])->where('status', '!=', 'cancelled')->get();
            foreach($arInvoices as $inv) {
                $bal = max(0, $inv->total_amount - $inv->amount_paid);
                if ($bal <= 0.01) continue;
                $days = Carbon::parse($inv->due_date)->startOfDay()->diffInDays($today, false);
                if ($days <= 30) $charts['ar_aging'][0] += $bal; 
                elseif ($days <= 60) $charts['ar_aging'][1] += $bal; 
                else $charts['ar_aging'][2] += $bal;
            }

            $apOrders = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->whereIn('payment_status', ['unpaid', 'partially_paid'])->where('status', '!=', 'cancelled')->get();
            foreach($apOrders as $po) {
                $bal = max(0, $po->grand_total - $po->amount_paid - $po->total_returned);
                if ($bal <= 0.01) continue;
                $dueDate = $po->due_date ? Carbon::parse($po->due_date) : Carbon::parse($po->order_date)->addDays(30);
                $days = $dueDate->startOfDay()->diffInDays($today, false);
                if ($days <= 30) $charts['ap_aging'][0] += $bal; 
                elseif ($days <= 60) $charts['ap_aging'][1] += $bal; 
                else $charts['ap_aging'][2] += $bal;
            }

            // 8. FORECAST
            $forecast['incoming_30_days'] = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereIn('status', ['unpaid', 'partially_paid'])->where('status', '!=', 'cancelled')
                ->whereBetween('due_date', [Carbon::now(), Carbon::now()->addDays(30)])
                ->sum(DB::raw('total_amount - amount_paid'));

            $forecast['outgoing_30_days'] = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereIn('payment_status', ['unpaid', 'partially_paid'])->where('status', '!=', 'cancelled')
                ->whereBetween('due_date', [Carbon::now(), Carbon::now()->addDays(30)])
                ->sum(DB::raw('grand_total - amount_paid - total_returned'));

            $forecast['net_forecast'] = $forecast['incoming_30_days'] - $forecast['outgoing_30_days'];
            
            $forecast['current_monthly_sales'] = Payment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereYear('payment_date', date('Y'))->whereMonth('payment_date', date('m'))->where('status', 'completed')->sum('amount');
                
            if ($forecast['monthly_target'] > 0) {
                $forecast['target_percentage'] = min(100, round(($forecast['current_monthly_sales'] / $forecast['monthly_target']) * 100));
            }

            // 9. TOP CLIENTS
            $topClients = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereYear('order_date', $selectedYear)->where('status', '!=', 'cancelled')
                ->select('client_id', DB::raw('SUM(total_amount) as total_spent'))
                ->with('client:client_id,client_name')->groupBy('client_id')->orderByDesc('total_spent')->take(5)->get();
        }

        // =========================================================================
        // BAGIAN 2: OPERATIONAL & ALERTS (SEMUA USER BISA MELIHAT)
        // =========================================================================
        
        $baseSalesQuery = Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->whereYear('order_date', $selectedYear)->where('status', '!=', 'cancelled');
            
        if ($selectedUserId) $baseSalesQuery->where('user_id_sales', $selectedUserId);

        $salesStatsRaw = (clone $baseSalesQuery)->selectRaw("
            COUNT(CASE WHEN status = 'paid' THEN 1 END) as paid,
            COUNT(CASE WHEN status = 'partially_paid' THEN 1 END) as partial,
            COUNT(CASE WHEN status = 'unpaid' AND due_date >= CURRENT_DATE THEN 1 END) as unpaid_current,
            COUNT(CASE WHEN status IN ('unpaid', 'partially_paid') AND due_date < CURRENT_DATE THEN 1 END) as overdue,
            COUNT(*) as total, SUM(total_amount) as total_value, COUNT(DISTINCT client_id) as distinct_clients
        ")->first();

        $stats['invoice_breakdown'] = [
            'paid' => $salesStatsRaw->paid,
            'partial' => $salesStatsRaw->partial,
            'unpaid_current' => $salesStatsRaw->unpaid_current,
            'overdue' => $salesStatsRaw->overdue,
            'total_value' => $salesStatsRaw->total_value,
        ];
        $stats['total_invoices'] = $salesStatsRaw->total;
        $stats['paid_invoices'] = $salesStatsRaw->paid;
        $stats['total_sales_value'] = $salesStatsRaw->total_value ?? 0;
        $stats['active_clients'] = $salesStatsRaw->distinct_clients;
        $stats['success_rate'] = $stats['total_invoices'] > 0 ? round(($stats['paid_invoices'] / $stats['total_invoices']) * 100) : 0;
        $stats['receivables_filtered'] = (clone $baseSalesQuery)->whereIn('status', ['unpaid', 'partially_paid'])->sum(DB::raw('total_amount - amount_paid'));

        if ($isAdmin || $canViewFinancials) {
            $poStatsRaw = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
                ->whereYear('order_date', $selectedYear)->where('status', '!=', 'cancelled')->selectRaw("
                COUNT(CASE WHEN payment_status = 'paid' THEN 1 END) as paid,
                COUNT(CASE WHEN payment_status = 'partially_paid' THEN 1 END) as partial,
                COUNT(CASE WHEN payment_status = 'unpaid' AND due_date >= CURRENT_DATE THEN 1 END) as unpaid_current,
                COUNT(CASE WHEN payment_status IN ('unpaid', 'partially_paid') AND due_date < CURRENT_DATE THEN 1 END) as overdue
            ")->first();
            $stats['purchase_breakdown'] = [
                'paid' => $poStatsRaw->paid, 'partial' => $poStatsRaw->partial, 
                'unpaid_current' => $poStatsRaw->unpaid_current, 'overdue' => $poStatsRaw->overdue
            ];
        }

        // SALES ORDERS (CLIENT ORDERS) METRICS
        $soStatsRaw = ClientOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->whereYear('order_date', $selectedYear)
            ->selectRaw("
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved,
                COUNT(CASE WHEN status = 'processing' THEN 1 END) as processing,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed,
                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected,
                COUNT(*) as total, SUM(total_amount) as total_value
            ")->first();
        $stats['so_breakdown'] = [
            'pending' => $soStatsRaw->pending,
            'approved' => $soStatsRaw->approved,
            'processing' => $soStatsRaw->processing,
            'completed' => $soStatsRaw->completed,
            'rejected' => $soStatsRaw->rejected,
            'total' => $soStatsRaw->total,
            'total_value' => $soStatsRaw->total_value ?? 0,
        ];

        // TOP PRODUCTS CHART
        $topProducts = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.invoice_id')
            ->join('products', 'invoice_items.product_id', '=', 'products.product_id')
            ->whereYear('invoices.order_date', $selectedYear)
            ->where('invoices.status', '!=', 'cancelled')
            ->when($selectedUserId, fn($q) => $q->where('invoices.user_id_sales', $selectedUserId))
            ->when($selectedBranchId, fn($q) => $q->where('invoices.branch_id', $selectedBranchId))
            ->select('products.product_name', DB::raw('SUM(invoice_items.quantity) as total_qty'))
            ->groupBy('products.product_id', 'products.product_name')->orderByDesc('total_qty')->limit(15)->get();

        $charts['top_products_labels'] = $topProducts->pluck('product_name')->toArray();
        $charts['top_products_data'] = $topProducts->pluck('total_qty')->toArray();

        // PENDING ACTIONS & ALERTS
        $pendingSalesPayments = Payment::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->whereIn('status', ['pending_clearance', 'pending_verification'])->get();
        $pendingPoPayments = PurchaseOrderPayment::when($selectedBranchId, fn($q) => $q->whereHas('purchaseOrder', fn($sq) => $sq->where('branch_id', $selectedBranchId)))->whereIn('status', ['pending_clearance', 'pending_verification'])->get();
        
        $pendingActions = [
            'invoice_draft' => Invoice::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->where('status', 'draft')->when($selectedUserId, fn($q) => $q->where('user_id_sales', $selectedUserId))->count(),
            'po_draft' => ($isAdmin) ? PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->where('status', 'draft')->count() : 0,
            'pending_clearance_count' => $pendingSalesPayments->count() + $pendingPoPayments->count(),
            'pending_clearance_amount' => $pendingSalesPayments->sum('amount') + $pendingPoPayments->sum('amount'),
            'so_change_requests_pending' => OrderChangeRequest::where('status', 'pending')->count(),
            'stock_transfers_pending' => StockTransfer::where('status', 'pending')->count(),
            'stock_opnames_draft' => StockOpname::where('status', 'draft')->count(),
            'so_pending_count' => ClientOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))->where('status', 'pending')->count(),
        ];

        // LOW STOCK ALERT
        if ($canViewInventory) {
            $lowStockProducts = Product::where('is_active', true)
                ->whereNotNull('reorder_point')
                ->where('reorder_point', '>', 0)
                ->join('product_stocks', function($join) use ($selectedBranchId) {
                    $join->on('products.product_id', '=', 'product_stocks.product_id');
                    if ($selectedBranchId) {
                        $join->where('product_stocks.branch_id', '=', $selectedBranchId);
                    }
                })
                ->whereRaw('product_stocks.stock_quantity <= products.reorder_point')
                ->select('products.*', 'product_stocks.stock_quantity as current_stock', 'product_stocks.branch_id as stock_branch_id')
                ->take(10)
                ->get();
        }

        // RECENT TRANSACTIONS
        $recentInvoices = (clone $baseSalesQuery)->with(['client', 'salesperson'])->latest('order_date')->take(5)->get();
        
        $recentPurchases = PurchaseOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->when($selectedUserId, fn($q) => $q->where('requester_user_id', $selectedUserId))
            ->with(['supplier', 'requester'])
            ->latest('order_date')->take(5)->get();

        $recentClientOrders = ClientOrder::when($selectedBranchId, fn($q) => $q->where('branch_id', $selectedBranchId))
            ->with(['client', 'salesperson'])
            ->latest('order_date')->take(5)->get();

        $recentStockTransfers = StockTransfer::when($selectedBranchId, function($q) use ($selectedBranchId) {
                return $q->where('origin_branch_id', $selectedBranchId)->orWhere('destination_branch_id', $selectedBranchId);
            })
            ->with(['originBranch', 'destinationBranch', 'creator'])
            ->latest('transfer_date')->take(5)->get();

        // =========================================================================
        // CLOSING BOOK & RECON ALERTS (Smart Detection)
        // =========================================================================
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
                $isPrevYearClosed = ManualJournal::where('description', 'LIKE', "Jurnal Penutup Tahun $prevYear")->exists();
            }
        }

        $systemAlerts = [
            'needs_recon' => $needsRecon,
            'unreconciled_count' => $unreconciledCount,
            'needs_closing' => !$isPrevYearClosed,
            'prev_month_name' => $prevMonthDate->isoFormat('MMMM YYYY'),
            'prev_year' => Carbon::now()->subYear()->year
        ];

        // 10. EMPLOYEE CONTRACTS REMINDERS (<= 45 days)
        $expiringContracts = [];
        if ($isAdmin) {
            $expiringContracts = \App\Models\EmployeeContract::with('employee')
                ->where('status', 'active')
                ->whereNotNull('end_date')
                ->where('end_date', '<=', Carbon::now()->addDays(45)->endOfDay())
                ->orderBy('end_date', 'asc')
                ->get();
        }

        return Inertia::render('Dashboard/Index', [
            'user' => $user,
            'availableYears' => $availableYears,
            'allUsers' => $allUsers,
            'selectedYear' => $selectedYear,
            'selectedUserId' => $selectedUserId,
            'isAdmin' => $isAdmin,
            'stats' => $stats,
            'charts' => $charts,
            'pendingActions' => $pendingActions,
            'recentInvoices' => $recentInvoices,
            'recentPurchases' => $recentPurchases,
            'recentClientOrders' => $recentClientOrders,
            'recentStockTransfers' => $recentStockTransfers,
            'lowStockProducts' => $lowStockProducts,
            'canViewFinancials' => $canViewFinancials,
            'canViewInventory' => $canViewInventory,
            'topClients' => $topClients,
            'forecast' => $forecast,
            'branches' => $branches,
            'selectedBranchId' => $selectedBranchId,
            'systemAlerts' => $systemAlerts,
            'expiringContracts' => $expiringContracts
        ]);
    }
}
