<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Models\OrderChangeRequest;
use App\Models\SalesInvoice;
use App\Models\InvoiceItem;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $client = Auth::guard('client')->user();
        $clientId = $client->client_id;

        // ========================================================
        // 1. FILTER TAHUN (PERIOD)
        // ========================================================
        $selectedYear = $request->input('year', date('Y'));
        
        // Ambil daftar tahun dari invoice klien
        $availableYears = SalesInvoice::where('client_id', $clientId)
            ->selectRaw('YEAR(order_date) as year')
            ->distinct()
            ->orderBy('year', 'desc')
            ->pluck('year')
            ->toArray();
            
        if (empty($availableYears)) $availableYears = [date('Y')];
        if (!in_array($selectedYear, $availableYears)) $availableYears[] = $selectedYear;
        rsort($availableYears);

        // ========================================================
        // 2. TAGIHAN BERJALAN & OVERDUE (Selalu Global/Bukan YTD)
        // ========================================================
        // FIX PERFORMA: Gunakan withSum() agar tidak terjadi N+1 Query
        $unpaidInvoices = $client->salesInvoices()
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->withSum(['payments as total_paid' => fn($q) => $q->where('status', 'completed')], 'amount')
            ->withSum('deductingReturns as total_returned', 'total_amount')
            ->withSum(['adjustments as total_adj_debit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'debit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->withSum(['adjustments as total_adj_credit' => fn($q) => $q->where('is_calculation_adjustment', true)->where('type', 'credit_note')->where('reason', 'NOT LIKE', 'System: Pindah overpayment%')], 'amount')
            ->get();

        $totalPiutang = 0;
        $overdueCount = 0;
        $overdueAmount = 0;
        $today = Carbon::today();

        $aging = ['not_due' => 0, '1_30' => 0, '31_60' => 0, 'over_60' => 0];

        foreach ($unpaidInvoices as $inv) {
            $paid = $inv->total_paid ?? 0;
            $returned = $inv->total_returned ?? 0;
            $totalAdj = ($inv->total_adj_debit ?? 0) - ($inv->total_adj_credit ?? 0);
            
            // Kalkulasi manual super ringan dari database
            $balance = max(0, round(($inv->total_amount + $totalAdj) - $paid - $returned, 2));
            
            // Simpan nilai balance ke object agar bisa dipakai di Blade (invoicesForCard)
            $inv->sisa_tagihan_cepat = $balance;

            $totalPiutang += $balance;

            $dueDate = Carbon::parse($inv->due_date)->startOfDay();
            $diffDays = $today->diffInDays($dueDate, false); // Negative if past due

            if ($diffDays >= 0) {
                $aging['not_due'] += $balance; // Belum jatuh tempo
            } else {
                $overdueCount++;
                $overdueAmount += $balance;
                
                $lateDays = abs($diffDays);
                if ($lateDays <= 30) {
                    $aging['1_30'] += $balance;
                } elseif ($lateDays <= 60) {
                    $aging['31_60'] += $balance;
                } else {
                    $aging['over_60'] += $balance;
                }
            }
        }

        // ========================================================
        // 3. STATISTIK PEMBAYARAN TAHUN TERPILIH (YTD)
        // ========================================================
        $totalPaidYear = DB::table('payments')
            ->join('sales_invoices', 'payments.invoice_id', '=', 'sales_invoices.invoice_id')
            ->where('sales_invoices.client_id', $clientId)
            ->whereYear('payments.payment_date', $selectedYear)
            ->where('payments.status', 'completed')
            ->sum('payments.amount');

        // ========================================================
        // 4. TREND PEMBELIAN BULANAN (TAHUN TERPILIH)
        // ========================================================
        $monthlyPurchases = array_fill(1, 12, 0);
        $invoicesYear = $client->salesInvoices()
            ->whereYear('order_date', $selectedYear)
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->selectRaw('MONTH(order_date) as month, SUM(total_amount) as total')
            ->groupBy('month')
            ->pluck('total', 'month');
            
        foreach ($invoicesYear as $m => $tot) {
            $monthlyPurchases[$m] = (float) $tot;
        }

        // ========================================================
        // 5. TOP 5 PRODUK YANG SERING DIBELI (TAHUN TERPILIH)
        // ========================================================
        $topProducts = InvoiceItem::join('sales_invoices', 'invoice_items.invoice_id', '=', 'sales_invoices.invoice_id')
            ->join('products', 'invoice_items.product_id', '=', 'products.product_id')
            ->where('sales_invoices.client_id', $clientId)
            ->whereYear('sales_invoices.order_date', $selectedYear)
            ->whereNotIn('sales_invoices.status', ['cancelled', 'draft'])
            ->selectRaw('products.product_name, SUM(invoice_items.quantity) as total_qty')
            ->groupBy('products.product_id', 'products.product_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // ========================================================
        // 6. AKTIVITAS TERTUNDA & DAFTAR TAGIHAN
        // ========================================================
        $availableBalance = $client->balance;
        $pendingBalance = $client->pending_balance;
        $pendingClientOrdersCount = $client->orders()->where('order_source', 'client')->where('status', 'pending_review')->count();
        $activeSalesOrdersCount = $client->orders()->where('order_source', 'sales')->whereIn('status', ['pending', 'approved'])->count();
        $pendingChangeRequestsCount = OrderChangeRequest::where('client_id', $clientId)->where('status', 'pending')->count();
        
        $latestPendingClientOrders = $client->orders()->where('order_source', 'client')->where('status', 'pending_review')->latest('created_at')->take(3)->get();
        $latestPendingChangeRequests = OrderChangeRequest::with('order')->where('client_id', $clientId)->where('status', 'pending')->latest('created_at')->take(3)->get();
        $pendingActivities = $latestPendingClientOrders->concat($latestPendingChangeRequests)->sortByDesc('created_at')->take(5);
        
        // Tagihan diurutkan dari yang paling Mendesak (Jatuh tempo terdekat/terlewat)
        $invoicesForCard = $unpaidInvoices->sortBy('due_date')->take(6);

        // ========================================================
        // 7. SUSUN DATA CHART
        // ========================================================
        $charts = [
            'months' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            'trend_purchases' => array_values($monthlyPurchases),
            'aging_labels' => ['Aman (Belum JT)', 'Telat 1-30 Hari', 'Telat 31-60 Hari', 'Telat > 60 Hari'],
            'aging_data' => [$aging['not_due'], $aging['1_30'], $aging['31_60'], $aging['over_60']],
            'top_products_labels' => $topProducts->pluck('product_name')->toArray(),
            'top_products_data' => $topProducts->pluck('total_qty')->map(fn($v) => (float)$v)->toArray(),
        ];

        return view('client.dashboard', compact(
            'client', 'selectedYear', 'availableYears',
            'totalPiutang', 'overdueCount', 'overdueAmount', 'totalPaidYear',
            'availableBalance', 'pendingBalance',
            'pendingClientOrdersCount', 'activeSalesOrdersCount', 'pendingChangeRequestsCount',
            'pendingActivities', 'invoicesForCard', 'charts'
        ));
    }
}