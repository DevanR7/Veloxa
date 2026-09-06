<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

        // OPTIMASI SHARED HOSTING: Ambil kolom esensial saja via DB Query Builder (hindari Eloquent object hydration)
        // dan simpan raw array sederhana untuk menghemat RAM (6.000+ produk hanya butuh ~1MB vs 16MB+ Eloquent)
        $products = Cache::remember('active_products_with_trashed_list_simple', 1800, function () {
            return DB::table('products')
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
        $history = collect();

        $user = Auth::user();
        
        $filterAction = $request->input('action', 'all'); // 'all', 'created', 'updated', 'deleted'
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $actionCounts = [
            'all' => 0,
            'created' => 0,
            'updated' => 0,
            'deleted' => 0,
        ];

        if ($request->filled('product_id')) {
            $selectedProduct = Product::withTrashed()
                ->with('unit:unit_id,name', 'category:category_id,name', 'brand:brand_id,name')
                ->find($request->product_id);
            
            if ($selectedProduct) {
                // Ambil juga ID ProductStock untuk melacak perubahan harga & stok per cabang
                $stockRecords = ProductStock::where('product_id', $selectedProduct->product_id)
                    ->with('branch:id,name')
                    ->get()
                    ->keyBy('id');
                $stockIds = $stockRecords->keys()->toArray();

                // Ambil semua aktivitas untuk Produk ini dan stok cabangnya
                $logQuery = AuditLog::with(['user.branch'])
                    ->where(function ($q) use ($selectedProduct, $stockIds) {
                        $q->where(function ($q1) use ($selectedProduct) {
                            $q1->where('subject_type', Product::class)
                               ->where('subject_id', $selectedProduct->product_id);
                        });
                        if (!empty($stockIds)) {
                            $q->orWhere(function ($q2) use ($stockIds) {
                                $q2->where('subject_type', ProductStock::class)
                                   ->whereIn('subject_id', $stockIds);
                            });
                        }
                    });

                if ($startDate) {
                    $logQuery->whereDate('created_at', '>=', $startDate);
                }
                if ($endDate) {
                    $logQuery->whereDate('created_at', '<=', $endDate);
                }

                $allLogs = $logQuery->latest()->get();
                
                $actionCounts = [
                    'all' => $allLogs->count(),
                    'created' => $allLogs->where('action', 'created')->count(),
                    'updated' => $allLogs->where('action', 'updated')->count(),
                    'deleted' => $allLogs->where('action', 'deleted')->count(),
                ];

                $filteredLogs = $filterAction !== 'all' ? $allLogs->where('action', $filterAction) : $allLogs;

                $attributeLabels = [
                    'product_name' => 'Nama Produk',
                    'product_code' => 'Kode SKU',
                    'category_id' => 'Kategori',
                    'brand_id' => 'Merek',
                    'unit_id' => 'Satuan',
                    'supplier_id' => 'Pemasok Utama',
                    'is_active' => 'Status Aktif',
                    'is_published_web' => 'Tayang di Web',
                    'reorder_point' => 'Batas Min. Stok (ROP)',
                    'selling_price' => 'Harga Jual',
                    'purchase_price' => 'Harga Beli',
                    'average_cost' => 'HPP Rata-rata',
                    'stock_quantity' => 'Stok Fisik',
                    'description' => 'Deskripsi',
                ];

                $history = $filteredLogs->values()->map(function ($log) use ($stockRecords, $attributeLabels) {
                    $isStockLog = ($log->subject_type === ProductStock::class);
                    $targetBranchName = null;

                    if ($isStockLog && isset($stockRecords[$log->subject_id])) {
                        $stockObj = $stockRecords[$log->subject_id];
                        $targetBranchName = $stockObj->branch ? $stockObj->branch->name : 'Pusat / HQ';
                    }

                    // Bersihkan dan format properti perubahan
                    $cleanProperties = [];
                    if (is_array($log->properties)) {
                        foreach ($log->properties as $key => $val) {
                            if (in_array($key, ['updated_at', 'created_at', 'deleted_at'])) continue;
                            $label = $attributeLabels[$key] ?? ucwords(str_replace('_', ' ', $key));
                            $displayVal = is_bool($val) ? ($val ? 'Aktif / Ya' : 'Nonaktif / Tidak') : (string)$val;
                            $cleanProperties[] = [
                                'key' => $key,
                                'label' => $label,
                                'value' => $displayVal,
                            ];
                        }
                    }

                    $actorBranch = $log->user && $log->user->branch ? $log->user->branch->name : 'Pusat / HQ';
                    $description = $log->description;
                    if ($isStockLog && $targetBranchName) {
                        $description = $description . ' (' . $targetBranchName . ')';
                    }

                    return [
                        'id' => $log->id,
                        'date' => $log->created_at->toDateTimeString(),
                        'user_name' => $log->user ? ($log->user->full_name ?? $log->user->name ?? 'User') : 'Sistem / Otomatis',
                        'user_branch' => $actorBranch,
                        'action' => $log->action,
                        'description' => $description,
                        'properties' => $cleanProperties,
                        'ip_address' => $log->ip_address ?: '-',
                        'is_stock_log' => $isStockLog,
                        'target_branch' => $targetBranchName,
                    ];
                });
            }
        }

        // Hitung statistik
        $totalCreated = $actionCounts['created'];
        $totalUpdated = $actionCounts['updated'];
        $totalDeleted = $actionCounts['deleted'];
        $totalActivities = $actionCounts['all'];
        $latestActivity = $history->first() ? $history->first()['date'] : null;

        return Inertia::render('Reports/ProductHistory/Index', [
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'history' => $history,
            'actionCounts' => $actionCounts,
            'stats' => [
                'totalCreated' => $totalCreated,
                'totalUpdated' => $totalUpdated,
                'totalDeleted' => $totalDeleted,
                'totalActivities' => $totalActivities,
                'latestActivity' => $latestActivity ? Carbon::parse($latestActivity)->translatedFormat('d M Y, H:i') : '-',
            ],
            'filters' => [
                'product_id' => $request->product_id ? (int)$request->product_id : null,
                'action' => $filterAction,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'isGlobalUser' => $user->isGlobal()
        ]);
    }
}
