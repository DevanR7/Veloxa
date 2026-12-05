<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Branch; 
use App\Models\StockMovement;
use App\Models\Setting;
use App\Services\ReportPdfService;
use App\Exports\StockCardExport;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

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

        // OPTIMASI SHARED HOSTING: Ambil kolom esensial saja via DB Query Builder (hindari Eloquent object hydration)
        // dan simpan raw array sederhana untuk menghemat RAM (6.000+ produk hanya butuh ~1MB vs 16MB+ Eloquent)
        $products = Cache::remember('active_products_list_simple', 1800, function () {
            return DB::table('products')
                ->whereNull('deleted_at')
                ->where('is_active', true)
                ->select('product_id', 'product_code', 'product_name')
                ->orderBy('product_name')
                ->get()
                ->map(fn($p) => [
                    'product_id' => $p->product_id,
                    'product_code' => $p->product_code,
                    'product_name' => $p->product_name,
                ])
                ->all();
        });

        $selectedProduct = null;
        $stockCardData = [];
        $openingStock = 0;
        $endingStock = 0;
        $openingValue = 0;
        $endingValue = 0;

        // --- FILTER BRANCH LOGIC ---
        $user = Auth::user();
        $filterBranchId = $user->isGlobal() ? $request->input('branch_id') : $user->branch_id;
        $branches = Branch::select('id', 'name', 'code', 'is_hq')->orderBy('name')->get();

        // Default tanggal: bulan berjalan
        $startDate = $request->input('start_date', Carbon::now()->startOfMonth()->toDateString());
        $endDate = $request->input('end_date', Carbon::now()->endOfMonth()->toDateString());
        $filterType = $request->input('type', 'all');

        $typeMapping = [
            'purchase_order' => 'Pembelian (PO)',
            'invoice' => 'Penjualan (Inv)',
            'stock_transfer' => 'Transfer Gudang',
            'stock_opname' => 'Stock Opname',
            'invoice_return' => 'Retur Jual',
            'purchase_return' => 'Retur Beli',
            'delivery_order' => 'Surat Jalan (DO)',
            'delivery_order_cancellation' => 'Batal Surat Jalan',
            'production_order_usage' => 'Bahan Baku Produksi',
            'production_order_result' => 'Barang Jadi Produksi',
            'production_order_reversal' => 'Batal Produksi',
        ];

        $currentPhysicalStock = 0;
        $transactions = collect();

        if ($request->filled('product_id')) {
            $selectedProduct = Product::with('unit:unit_id,name', 'category:category_id,name', 'brand:brand_id,name')
                ->find($request->product_id);

            if ($selectedProduct) {
                // 1. HITUNG SALDO AWAL (Opening Stock)
                $openingData = $this->calculateStockMovement($selectedProduct->product_id, Carbon::parse($startDate)->toDateString(), $filterBranchId);
                $openingStock = $openingData['qty'];
                $openingValue = $openingData['value'];

                // 2. AMBIL TRANSAKSI PERIODE INI (DETERMINISTIK: tanggal, jam buat, ID)
                $transactions = StockMovement::with('branch:id,name')
                    ->where('product_id', $selectedProduct->product_id)
                    ->when($filterBranchId, fn($q) => $q->where('branch_id', $filterBranchId))
                    ->whereBetween('movement_date', [$startDate, $endDate])
                    ->orderBy('movement_date', 'asc')
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();

                // 3. HITUNG RUNNING BALANCE SECARA KRONOLOGIS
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

                    // Masukkan ke view jika cocok dengan filter tipe
                    if ($filterType === 'all' || $trx->reference_type === $filterType) {
                        $stockCardData[] = (object) [
                            'date' => $trx->movement_date ? $trx->movement_date->toDateString() : $trx->created_at->toDateString(),
                            'type' => $typeMapping[$trx->reference_type] ?? $trx->reference_type,
                            'reference' => $trx->reference_number ?: '-',
                            'description' => $trx->description ?: '-',
                            'branch_name' => $trx->branch ? $trx->branch->name : 'Pusat / HQ',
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

                // 4. HITUNG REKONSILIASI DENGAN STOK FISIK SISTEM
                $stockQuery = ProductStock::where('product_id', $selectedProduct->product_id);
                if ($filterBranchId) {
                    $currentPhysicalStock = (float) ($stockQuery->where('branch_id', $filterBranchId)->value('stock_quantity') ?? 0);
                } else {
                    $currentPhysicalStock = (float) ($stockQuery->sum('stock_quantity') ?? 0);
                }
            }
        }

        // HITUNG TOTAL FILTERED IN & OUT UNTUK STATS SUMMARY CARDS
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

        // TIPE COUNTS UNTUK TAB SWITCHER
        $typeCounts = [
            'all' => $transactions->count(),
            'purchase_order' => $transactions->where('reference_type', 'purchase_order')->count(),
            'invoice' => $transactions->where('reference_type', 'invoice')->count(),
            'stock_transfer' => $transactions->where('reference_type', 'stock_transfer')->count(),
            'stock_opname' => $transactions->where('reference_type', 'stock_opname')->count(),
            'invoice_return' => $transactions->where('reference_type', 'invoice_return')->count(),
            'purchase_return' => $transactions->where('reference_type', 'purchase_return')->count(),
            'delivery_order' => $transactions->whereIn('reference_type', ['delivery_order', 'delivery_order_cancellation'])->count(),
            'production_order' => $transactions->whereIn('reference_type', ['production_order_usage', 'production_order_result', 'production_order_reversal'])->count(),
        ];

        // LOGIKA CETAK PDF
        if ($request->has('print') && $selectedProduct) {
            $branchName = 'Konsolidasi Semua Cabang (Pusat)';
            if ($filterBranchId) {
                $b = Branch::find($filterBranchId);
                if ($b) $branchName = $b->name;
            }

            $pdfService = app(ReportPdfService::class);
            return $pdfService->generateStockCardPdf(
                $selectedProduct,
                $stockCardData,
                $openingStock,
                $endingStock,
                $openingValue,
                $endingValue,
                $startDate,
                $endDate,
                $branchName,
                $request->get('action', 'I'),
                $request->get('template_id')
            );
        }

        // LOGIKA EKSPOR EXCEL (.XLSX) RAPI
        if ($request->has('export') && $request->input('export') === 'excel' && $selectedProduct) {
            $branchName = 'Konsolidasi Semua Cabang (Pusat)';
            if ($filterBranchId) {
                $b = Branch::find($filterBranchId);
                if ($b) $branchName = $b->name;
            }

            $settings = Setting::pluck('value', 'key')->all();
            $companyName = $settings['company_name'] ?? 'TROIS DINAMIKA SENTOSA';

            $cleanCode = preg_replace('/[^A-Za-z0-9_-]/', '', $selectedProduct->product_code ?: $selectedProduct->product_name);
            $fileName = 'Kartu_Stok_' . $cleanCode . '_' . date('Ymd_His') . '.xlsx';

            return Excel::download(
                new StockCardExport(
                    $selectedProduct,
                    $stockCardData,
                    $openingStock,
                    $endingStock,
                    $openingValue,
                    $endingValue,
                    $startDate,
                    $endDate,
                    $branchName,
                    $companyName
                ),
                $fileName
            );
        }

        $printTemplates = app(\App\Services\PrintTemplateService::class)->getTemplatesForModule('stock_card')
            ->map(fn($t) => [
                'value' => $t->id,
                'label' => $t->name . ($t->is_default ? ' (Default)' : ''),
                'is_default' => $t->is_default,
            ]);

        return Inertia::render('Reports/StockCard/Index', [
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'stockCardData' => $stockCardData,
            'typeCounts' => $typeCounts,
            'openingStock' => (float) ($openingStock ?? 0),
            'endingStock' => (float) ($endingStock ?? 0),
            'openingValue' => (float) ($openingValue ?? 0),
            'endingValue' => (float) ($endingValue ?? 0),
            'totalIn' => (float) $totalIn,
            'totalOut' => (float) $totalOut,
            'totalInValue' => (float) $totalInValue,
            'totalOutValue' => (float) $totalOutValue,
            'currentPhysicalStock' => (float) $currentPhysicalStock,
            'reconciliation' => [
                'isReconciled' => abs($currentPhysicalStock - $endingStock) < 0.001,
                'difference' => $currentPhysicalStock - $endingStock,
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'branch_id' => $filterBranchId ? (int)$filterBranchId : null,
                'product_id' => $request->product_id ? (int)$request->product_id : null,
                'type' => $filterType
            ],
            'branches' => $branches,
            'isGlobalUser' => $user->isGlobal(),
            'printTemplates' => $printTemplates,
        ]);
    }

    private function calculateStockMovement($productId, $startDate, $branchId = null)
    {
        // Menggunakan index komposit untuk kecepatan sub-millisecond di shared hosting
        $movements = StockMovement::where('product_id', $productId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('movement_date', '<', $startDate)
            ->selectRaw('SUM(qty_in) as total_in, SUM(qty_out) as total_out, SUM(qty_in * cost_per_unit) as total_in_value, SUM(qty_out * cost_per_unit) as total_out_value')
            ->first();

        $totalIn = (float) ($movements->total_in ?? 0);
        $totalOut = (float) ($movements->total_out ?? 0);
        $totalInVal = (float) ($movements->total_in_value ?? 0);
        $totalOutVal = (float) ($movements->total_out_value ?? 0);

        return [
            'qty' => $totalIn - $totalOut,
            'value' => max(0, $totalInVal - $totalOutVal)
        ];
    }
}
