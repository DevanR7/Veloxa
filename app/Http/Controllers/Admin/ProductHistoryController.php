<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Branch; 
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class ProductHistoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-products', only: ['index']),
        ];
    }

    public function index(Request $request): Response
    {
        Gate::authorize('view-reports');

        $products = Product::withTrashed()->orderBy('product_name')->get();
        $selectedProduct = null;
        $history = collect();
        $totalIn = 0;
        $totalOut = 0;
        $totalTransactions = 0;
        $latestActivity = null;

        $user = \Illuminate\Support\Facades\Auth::user();
        $filterBranchId = $user->isGlobal() ? $request->input('branch_id') : $user->branch_id;
        $branches = Branch::orderBy('name')->get();
        $filterType = $request->input('type', 'all'); // 'all', 'purchase', 'sale', 'opname', 'return'

        if ($request->filled('product_id')) {
            $selectedProduct = Product::withTrashed()->find($request->product_id);
            
            if ($selectedProduct) {
                
                // 1. Penjualan (Sales Invoice)
                $invoices = DB::table('invoice_items')
                    ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.invoice_id')
                    ->where('invoice_items.product_id', $selectedProduct->product_id)
                    ->whereNotIn('invoices.status', ['draft', 'cancelled'])
                    ->when($filterBranchId, fn($q) => $q->where('invoices.branch_id', $filterBranchId))
                    ->select(
                        'invoices.order_date as date',
                        'invoices.invoice_number as reference',
                        DB::raw("'invoice' as source"),   
                        DB::raw("'Penjualan' as type"),         
                        DB::raw("'Penjualan ke Klien' as description"),
                        DB::raw('0 as qty_in'),
                        'invoice_items.quantity as qty_out',
                        'invoices.created_at'
                    );

                // 2. Pembelian (Purchase Order)
                $purchases = DB::table('purchase_order_items')
                    ->join('purchase_orders', 'purchase_order_items.po_id', '=', 'purchase_orders.po_id')
                    ->where('purchase_order_items.product_id', $selectedProduct->product_id)
                    ->where('purchase_orders.status', 'completed')
                    ->when($filterBranchId, fn($q) => $q->where('purchase_orders.branch_id', $filterBranchId))
                    ->select(
                        'purchase_orders.order_date as date',
                        'purchase_orders.po_number as reference',
                        DB::raw("'purchase_order' as source"),
                        DB::raw("'Pembelian' as type"),         
                        DB::raw("'Penerimaan dari Supplier' as description"),
                        'purchase_order_items.quantity as qty_in',
                        DB::raw('0 as qty_out'),
                        'purchase_orders.created_at'
                    );

                // 3. Stock Opname
                $opnames = DB::table('stock_opname_items')
                    ->join('stock_opnames', 'stock_opname_items.opname_id', '=', 'stock_opnames.opname_id')
                    ->where('stock_opname_items.product_id', $selectedProduct->product_id)
                    ->where('stock_opnames.status', 'completed')
                    ->when($filterBranchId, fn($q) => $q->where('stock_opnames.branch_id', $filterBranchId))
                    ->select(
                        'stock_opnames.opname_date as date',
                        'stock_opnames.opname_number as reference',
                        DB::raw("'stock_opname' as source"),
                        DB::raw("'Stock Opname' as type"),      
                        DB::raw("'Penyesuaian Stok Fisik' as description"),
                        DB::raw('CASE WHEN stock_opname_items.difference > 0 THEN stock_opname_items.difference ELSE 0 END as qty_in'),
                        DB::raw('CASE WHEN stock_opname_items.difference < 0 THEN ABS(stock_opname_items.difference) ELSE 0 END as qty_out'),
                        'stock_opnames.created_at'
                    );

                // 4. Retur Penjualan
                $InvoiceReturns = DB::table('invoice_return_items')
                    ->join('invoice_returns', 'invoice_return_items.return_id', '=', 'invoice_returns.return_id')
                    ->where('invoice_return_items.product_id', $selectedProduct->product_id)
                    ->when($filterBranchId, fn($q) => $q->where('invoice_returns.branch_id', $filterBranchId))
                    ->select(
                        'invoice_returns.return_date as date',
                        'invoice_returns.return_number as reference',
                        DB::raw("'invoice_return' as source"),
                        DB::raw("'Retur Jual' as type"),        
                        DB::raw("'Retur dari Klien' as description"),
                        'invoice_return_items.quantity as qty_in',
                        DB::raw('0 as qty_out'),
                        'invoice_returns.created_at'
                    );

                // 5. Retur Pembelian
                $purchaseReturns = DB::table('purchase_return_items')
                    ->join('purchase_returns', 'purchase_return_items.return_id', '=', 'purchase_returns.return_id')
                    ->where('purchase_return_items.product_id', $selectedProduct->product_id)
                    ->when($filterBranchId, fn($q) => $q->where('purchase_returns.branch_id', $filterBranchId))
                    ->select(
                        'purchase_returns.return_date as date',
                        'purchase_returns.return_number as reference',
                        DB::raw("'purchase_return' as source"),
                        DB::raw("'Retur Beli' as type"),        
                        DB::raw("'Retur ke Supplier' as description"),
                        DB::raw('0 as qty_in'),
                        'purchase_return_items.quantity as qty_out',
                        'purchase_returns.created_at'
                    );

                // Gabungkan Sesuai Filter
                $queries = [];
                if ($filterType === 'all' || $filterType === 'purchase') {
                    $queries[] = $purchases;
                }
                if ($filterType === 'all' || $filterType === 'sale') {
                    $queries[] = $invoices;
                }
                if ($filterType === 'all' || $filterType === 'opname') {
                    $queries[] = $opnames;
                }
                if ($filterType === 'all' || $filterType === 'return') {
                    $queries[] = $InvoiceReturns;
                    $queries[] = $purchaseReturns;
                }

                if (!empty($queries)) {
                    $baseQuery = array_shift($queries);
                    foreach ($queries as $q) {
                        $baseQuery = $baseQuery->unionAll($q);
                    }
                    $history = $baseQuery->orderBy('date', 'asc')
                        ->orderBy('created_at', 'asc')
                        ->get();
                }

                // Hitung Statistik
                foreach ($history as $row) {
                    $totalIn += $row->qty_in;
                    $totalOut += $row->qty_out;
                }
                $totalTransactions = $history->count();
                $latestActivity = $history->isNotEmpty() ? $history->last()->date : null;
            }
        }

        return Inertia::render('Reports/ProductHistory/Index', [
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'history' => $history,
            'branches' => $branches,
            'totalIn' => (float) $totalIn,
            'totalOut' => (float) $totalOut,
            'totalTransactions' => $totalTransactions,
            'latestActivity' => $latestActivity ? \Carbon\Carbon::parse($latestActivity)->toDateString() : '-',
            'filters' => [
                'branch_id' => $filterBranchId,
                'product_id' => $request->product_id,
                'type' => $filterType
            ],
            'isGlobalUser' => $user->isGlobal()
        ]);
    }
}
