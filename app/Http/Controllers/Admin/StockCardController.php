<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Branch; 
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate; // FIX: Pastikan ini ada!

class StockCardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-reports', only: ['index']),
        ];
    }

    public function index(Request $request)
    {
        // 1. Authorize User
        Gate::authorize('view-reports');

        $products = Product::orderBy('product_name')->get();
        $selectedProduct = null;
        $stockCardData = [];
        $openingStock = 0;
        $endingStock = 0;

        // --- FILTER BRANCH LOGIC ---
        $user = \Illuminate\Support\Facades\Auth::user();
        $filterBranchId = $user->isGlobal() ? $request->input('branch_id') : $user->branch_id;
        $branches = Branch::orderBy('name')->get();

        // Default tanggal: bulan ini
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());

        if ($request->filled('product_id')) {
            $selectedProduct = Product::find($request->product_id);

            if ($selectedProduct) {
                // 1. HITUNG SALDO AWAL (Opening Stock)
                $openingStock = $this->calculateStockMovement($selectedProduct->product_id, '1970-01-01', Carbon::parse($startDate)->subDay()->toDateString(), $filterBranchId);

                // 2. AMBIL TRANSAKSI PERIODE INI
                $transactions = $this->getTransactions($selectedProduct->product_id, $startDate, $endDate, $filterBranchId);
                
                // 3. HITUNG RUNNING BALANCE
                $currentBalance = $openingStock;
                foreach ($transactions as $trx) {
                    $in = 0;
                    $out = 0;

                    switch ($trx->source) {
                        case 'purchase_order': // Beli = Masuk
                            $in = $trx->qty;
                            break;
                        case 'sales_invoice': // Jual = Keluar
                            $out = $trx->qty;
                            break;
                        case 'sales_return': // Retur Jual = Masuk Kembali
                            $in = $trx->qty;
                            break;
                        case 'purchase_return': // Retur Beli = Keluar Kembali
                            $out = $trx->qty;
                            break;
                        case 'stock_opname': // Opname = Selisih (Bisa + atau -)
                            if ($trx->qty >= 0) $in = $trx->qty;
                            else $out = abs($trx->qty);
                            break;
                    }

                    $currentBalance = $currentBalance + $in - $out;

                    $stockCardData[] = (object) [
                        'date' => $trx->date,
                        'reference' => $trx->reference,
                        'description' => $trx->description,
                        'in' => $in,
                        'out' => $out,
                        'balance' => $currentBalance
                    ];
                }
                $endingStock = $currentBalance;
            }
        }

        // PRINT LOGIC
        if ($request->has('print') && $selectedProduct) {
            $branchName = 'Semua Gudang / Konsolidasi';
            if ($filterBranchId) {
                $b = Branch::find($filterBranchId);
                if ($b) $branchName = $b->name;
            }

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.reports.stock-card.print', compact(
                'selectedProduct', 'stockCardData', 
                'openingStock', 'endingStock', 'startDate', 'endDate', 'branchName'
            ))->setPaper('a4', 'portrait');
            
            return $pdf->stream('Kartu_Stok_' . $selectedProduct->product_code . '.pdf');
        }

        return view('admin.reports.stock-card.index', compact(
            'products', 'selectedProduct', 'stockCardData', 
            'openingStock', 'endingStock', 'startDate', 'endDate',
            'branches', 'filterBranchId'
        ));
    }

    private function getTransactions($productId, $start, $end, $branchId = null)
    {
        $purchases = DB::table('purchase_order_items as poi')
            ->join('purchase_orders as po', 'poi.po_id', '=', 'po.po_id')
            ->where('poi.product_id', $productId)
            ->where('po.status', 'completed')
            ->whereBetween('po.order_date', [$start, $end])
            ->when($branchId, fn($q) => $q->where('po.branch_id', $branchId))
            ->selectRaw("'purchase_order' as source, po.order_date as date, po.po_number as reference, 'Pembelian Barang' as description, poi.quantity as qty, po.created_at");

        $sales = DB::table('invoice_items as ii')
            ->join('sales_invoices as si', 'ii.invoice_id', '=', 'si.invoice_id')
            ->where('ii.product_id', $productId)
            ->whereNotIn('si.status', ['draft', 'cancelled'])
            ->whereBetween('si.order_date', [$start, $end])
            ->when($branchId, fn($q) => $q->where('si.branch_id', $branchId))
            ->selectRaw("'sales_invoice' as source, si.order_date as date, si.invoice_number as reference, 'Penjualan Barang' as description, ii.quantity as qty, si.created_at");

        $salesReturns = DB::table('sales_return_items as sri')
            ->join('sales_returns as sr', 'sri.return_id', '=', 'sr.return_id')
            ->where('sri.product_id', $productId)
            ->whereBetween('sr.return_date', [$start, $end])
            ->when($branchId, fn($q) => $q->where('sr.branch_id', $branchId))
            ->selectRaw("'sales_return' as source, sr.return_date as date, sr.return_number as reference, 'Retur Penjualan' as description, sri.quantity as qty, sr.created_at");

        $purchaseReturns = DB::table('purchase_return_items as pri')
            ->join('purchase_returns as pr', 'pri.return_id', '=', 'pr.return_id')
            ->where('pri.product_id', $productId)
            ->whereBetween('pr.return_date', [$start, $end])
            ->when($branchId, fn($q) => $q->where('pr.branch_id', $branchId))
            ->selectRaw("'purchase_return' as source, pr.return_date as date, pr.return_number as reference, 'Retur Pembelian' as description, pri.quantity as qty, pr.created_at");

        $opnames = DB::table('stock_opname_items as soi')
            ->join('stock_opnames as so', 'soi.opname_id', '=', 'so.opname_id')
            ->where('soi.product_id', $productId)
            ->where('so.status', 'completed')
            ->whereBetween('so.opname_date', [$start, $end])
            ->when($branchId, fn($q) => $q->where('so.branch_id', $branchId))
            ->selectRaw("'stock_opname' as source, so.opname_date as date, so.opname_number as reference, 'Penyesuaian Stok' as description, soi.difference as qty, so.created_at");

        return $purchases
            ->unionAll($sales)
            ->unionAll($salesReturns)
            ->unionAll($purchaseReturns)
            ->unionAll($opnames)
            ->orderBy('date')
            ->orderBy('created_at')
            ->get();
    }

    private function calculateStockMovement($productId, $start, $end, $branchId = null)
    {
        $transactions = $this->getTransactions($productId, $start, $end, $branchId);
        $balance = 0;

        foreach ($transactions as $trx) {
            if ($trx->source == 'purchase_order') $balance += $trx->qty;
            elseif ($trx->source == 'sales_invoice') $balance -= $trx->qty;
            elseif ($trx->source == 'sales_return') $balance += $trx->qty;
            elseif ($trx->source == 'purchase_return') $balance -= $trx->qty;
            elseif ($trx->source == 'stock_opname') $balance += $trx->qty; 
        }

        return $balance;
    }
}