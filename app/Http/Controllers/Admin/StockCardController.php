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
use Inertia\Inertia;
use Inertia\Response;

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
        $startDate = $request->input('start_date', \Carbon\Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', \Carbon\Carbon::now()->endOfMonth()->toDateString());
        $filterType = $request->input('type', 'all');

        if ($request->filled('product_id')) {
            $selectedProduct = Product::find($request->product_id);

            if ($selectedProduct) {
                // 1. HITUNG SALDO AWAL (Opening Stock)
                $openingData = $this->calculateStockMovement($selectedProduct->product_id, \Carbon\Carbon::parse($startDate)->toDateString(), $filterBranchId);
                $openingStock = $openingData['qty'];
                $openingValue = $openingData['value'];

                // 2. AMBIL TRANSAKSI PERIODE INI (JANGAN FILTER TYPE DULU AGAR SALDO BENAR)
                $transactions = \App\Models\StockMovement::where('product_id', $selectedProduct->product_id)
                    ->when($filterBranchId, fn($q) => $q->where('branch_id', $filterBranchId))
                    ->whereBetween('movement_date', [$startDate, $endDate])
                    ->orderBy('movement_date')
                    ->orderBy('created_at')
                    ->get();
                
                $typeMapping = [
                    'purchase_order' => 'Pembelian',
                    'invoice' => 'Penjualan',
                    'stock_opname' => 'Stock Opname',
                    'invoice_return' => 'Retur Jual',
                    'purchase_return' => 'Retur Beli',
                    'transfer' => 'Transfer Gudang'
                ];

                // 3. HITUNG RUNNING BALANCE
                $currentBalance = (float) $openingStock;
                $currentBalanceValue = (float) $openingValue;

                foreach ($transactions as $trx) {
                    $in = (float) $trx->qty_in;
                    $out = (float) $trx->qty_out;
                    $unitCost = (float) $trx->cost_per_unit;

                    $inValue = $in * $unitCost;
                    $outValue = $out * $unitCost;

                    $currentBalance = $currentBalance + $in - $out;
                    $currentBalanceValue = $currentBalanceValue + $inValue - $outValue;
                    
                    $txValue = $in > 0 ? $inValue : ($out > 0 ? $outValue : 0);

                    // HANYA MASUKKAN KE VIEW JIKA TYPE MATCH (ATAU TYPE = ALL)
                    if ($filterType === 'all' || $trx->reference_type === $filterType) {
                        $stockCardData[] = (object) [
                            'date' => $trx->movement_date->toDateString(),
                            'type' => $typeMapping[$trx->reference_type] ?? $trx->reference_type,
                            'reference' => $trx->reference_number,
                            'description' => $trx->description,
                            'in' => $in,
                            'out' => $out,
                            'unit_cost' => $unitCost,
                            'tx_value' => $txValue,
                            'balance' => $currentBalance,
                            'balance_value' => $currentBalanceValue
                        ];
                    }
                }
                $endingStock = $currentBalance;
                $endingValue = $currentBalanceValue;
            }
        }

        // HITUNG TOTAL FILTERED IN & OUT UNTUK STATS
        $totalIn = 0;
        $totalOut = 0;
        $totalInValue = 0;
        $totalOutValue = 0;
        foreach ($stockCardData as $row) {
            $totalIn += $row->in;
            $totalOut += $row->out;
            if ($row->in > 0) $totalInValue += $row->tx_value;
            if ($row->out > 0) $totalOutValue += $row->tx_value;
        }

        // PRINT LOGIC (TCPDF - Memory Efficient)
        if ($request->has('print') && $selectedProduct) {
            $branchName = 'Semua Gudang / Konsolidasi';
            if ($filterBranchId) {
                $b = Branch::find($filterBranchId);
                if ($b) $branchName = $b->name;
            }

            $pdfService = app(\App\Services\ReportPdfService::class);
            $pdf = $pdfService->generateStockCardPdf(
                $selectedProduct,
                $stockCardData,
                $openingStock ?? 0,
                $endingStock ?? 0,
                $openingValue ?? 0,
                $endingValue ?? 0,
                $startDate,
                $endDate,
                $branchName
            );

            $pdf->Output('Kartu_Stok_' . preg_replace('/[^A-Za-z0-9_-]/', '', $selectedProduct->product_code ?: $selectedProduct->product_name) . '.pdf', 'I');
            return;
        }

        return Inertia::render('Reports/StockCard/Index', [
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'stockCardData' => $stockCardData,
            'openingStock' => (float) ($openingStock ?? 0),
            'endingStock' => (float) ($endingStock ?? 0),
            'openingValue' => (float) ($openingValue ?? 0),
            'endingValue' => (float) ($endingValue ?? 0),
            'totalIn' => (float) $totalIn,
            'totalOut' => (float) $totalOut,
            'totalInValue' => (float) $totalInValue,
            'totalOutValue' => (float) $totalOutValue,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'branch_id' => $filterBranchId,
                'product_id' => $request->product_id,
                'type' => $filterType
            ],
            'branches' => $branches,
            'isGlobalUser' => $user->isGlobal()
        ]);
    }

    private function calculateStockMovement($productId, $startDate, $branchId = null)
    {
        $movements = \App\Models\StockMovement::where('product_id', $productId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('movement_date', '<', $startDate)
            ->selectRaw('SUM(qty_in) as total_in, SUM(qty_out) as total_out, SUM(qty_in * cost_per_unit) as total_in_value, SUM(qty_out * cost_per_unit) as total_out_value')
            ->first();

        return [
            'qty' => (float) ($movements->total_in ?? 0) - (float) ($movements->total_out ?? 0),
            'value' => (float) ($movements->total_in_value ?? 0) - (float) ($movements->total_out_value ?? 0)
        ];
    }
}
