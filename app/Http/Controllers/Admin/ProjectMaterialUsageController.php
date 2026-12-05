<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProjectMaterialUsage\StoreProjectMaterialUsageRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\ProjectMaterialUsage;
use App\Models\ProjectMaterialUsageItem;
use App\Models\Project;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;

class ProjectMaterialUsageController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', ProjectMaterialUsage::class);

        $search = $request->search;
        $projectId = $request->project_id;
        $tab = $request->tab ?? 'all';
        $perPage = $request->per_page ?? 10;

        // Base query without tab filter for metrics & tab counts
        $allUsagesQuery = ProjectMaterialUsage::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('usage_number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('project', function ($pq) use ($search) {
                            $pq->where('name', 'like', "%{$search}%")
                               ->orWhere('project_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when($projectId, function ($q) use ($projectId) {
                $q->where('project_id', $projectId);
            });

        // 4 Summary Metrics (Rule 10 design.md)
        $totalUsages = (clone $allUsagesQuery)->count();
        $totalCost = (float) (clone $allUsagesQuery)->where('status', 'posted')->sum('total_cost');
        $postedUsages = (clone $allUsagesQuery)->where('status', 'posted')->count();
        $draftUsages = (clone $allUsagesQuery)->where('status', 'draft')->count();

        $metrics = [
            'total_usages' => $totalUsages,
            'total_cost' => $totalCost,
            'posted_usages' => $postedUsages,
            'draft_usages' => $draftUsages,
        ];

        // Dynamic TabCounts for TabSwitcher (Rule 4 & 5 design.md)
        $tabCounts = [
            'all' => $totalUsages,
            'posted' => $postedUsages,
            'draft' => $draftUsages,
            'cancelled' => (clone $allUsagesQuery)->where('status', 'cancelled')->count(),
        ];

        // Filter by Tab
        $usagesQuery = clone $allUsagesQuery;
        if ($tab !== 'all') {
            $usagesQuery->where('status', $tab);
        }

        $usages = $usagesQuery->with(['project', 'issuer', 'branch'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage)
            ->withQueryString();

        $projects = Project::whereIn('status', ['active', 'draft', 'on_hold'])
            ->orderBy('name')
            ->get(['project_id', 'name', 'project_number']);

        return Inertia::render('ProjectMaterialUsages/Index', [
            'usages' => $usages,
            'projects' => $projects,
            'metrics' => $metrics,
            'tabCounts' => $tabCounts,
            'filters' => [
                'search' => $search ?? '',
                'project_id' => $projectId ?? '',
                'tab' => $tab,
            ],
        ]);
    }

    public function create()
    {
        $this->authorize('create', ProjectMaterialUsage::class);

        $projects = Project::where('status', 'active')
            ->orderBy('name')
            ->get(['project_id', 'name', 'project_number']);

        $user = auth()->user();
        $branchId = $user->branch_id ?? 1;

        $products = Product::with(['stocks', 'unit'])
            ->where('is_active', true)
            ->get()
            ->map(function ($p) use ($branchId) {
                $stock = $p->stocks->where('branch_id', $branchId)->first() ?? $p->stocks->first();
                $p->available_stock = $stock ? (float) $stock->stock_quantity : 0;
                $p->buy_price = $stock ? ($stock->average_cost > 0 ? (float) $stock->average_cost : (float) $stock->purchase_price) : 0;
                $p->unit_name = $p->unit ? $p->unit->name : 'Unit';
                return $p;
            });

        return Inertia::render('ProjectMaterialUsages/Create', [
            'projects' => $projects,
            'products' => $products,
        ]);
    }

    public function store(StoreProjectMaterialUsageRequest $request)
    {
        $this->authorize('create', ProjectMaterialUsage::class);
        $validated = $request->validated();

        $user = auth()->user();
        $branchId = $user->branch_id ?? 1;
        $isDraft = $validated['status'] === 'draft';

        DB::beginTransaction();
        try {
            // SOP Penomoran Dokumen (Late Numbering)
            if ($isDraft) {
                $usageNumber = "DRAFT-PMU-" . now()->format('YmdHis') . "-" . rand(100, 999);
            } else {
                $usageNumber = ProjectMaterialUsage::generateNumber($validated['usage_date'], $branchId);
            }

            $usage = ProjectMaterialUsage::create([
                'usage_number' => $usageNumber,
                'project_id' => $validated['project_id'],
                'branch_id' => $branchId,
                'issued_by' => $user->user_id,
                'usage_date' => $validated['usage_date'],
                'notes' => $validated['notes'] ?? null,
                'status' => $validated['status'],
                'total_cost' => 0,
            ]);

            $totalCost = 0;

            foreach ($validated['items'] as $itemData) {
                $product = Product::with('unit')->findOrFail($itemData['product_id']);

                $stock = ProductStock::firstOrCreate(
                    ['product_id' => $product->product_id, 'branch_id' => $branchId],
                    ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                );

                // Jika status posted, periksa ketersediaan stok
                if (!$isDraft && $stock->stock_quantity < $itemData['quantity']) {
                    throw new \Exception("Stok tidak mencukupi untuk barang '{$product->product_name}'. Stok tersedia: {$stock->stock_quantity}, diminta: {$itemData['quantity']}.");
                }

                $unitCost = $stock->average_cost > 0 ? (float) $stock->average_cost : (float) $stock->purchase_price;
                $subtotal = round($itemData['quantity'] * $unitCost, 2);

                ProjectMaterialUsageItem::create([
                    'project_material_usage_id' => $usage->project_material_usage_id,
                    'product_id' => $itemData['product_id'],
                    'unit_id' => $product->unit_id,
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $unitCost,
                    'subtotal' => $subtotal,
                ]);

                $totalCost += $subtotal;

                // Jika status posted, potong stok dan catat mutasi keluar
                if (!$isDraft) {
                    $stock->decrement('stock_quantity', $itemData['quantity']);

                    StockMovement::create([
                        'product_id' => $product->product_id,
                        'branch_id' => $branchId,
                        'reference_type' => 'project_material_usage',
                        'reference_id' => $usage->project_material_usage_id,
                        'reference_number' => $usage->usage_number,
                        'description' => "Pemakaian material proyek: {$usage->usage_number}",
                        'qty_in' => 0,
                        'qty_out' => $itemData['quantity'],
                        'balance_after' => $stock->stock_quantity,
                        'cost_per_unit' => $unitCost,
                        'movement_date' => $validated['usage_date'],
                        'created_by' => $user->user_id,
                    ]);
                }
            }

            $usage->update(['total_cost' => $totalCost]);

            DB::commit();

            $message = $isDraft 
                ? 'Draf pemakaian material berhasil disimpan (stok belum dipotong).' 
                : 'Pemakaian material berhasil dicatat dan stok telah dipotong.';

            return redirect()->route('admin.project-material-usages.index')->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show($id)
    {
        $usage = ProjectMaterialUsage::with([
            'project.client', 
            'issuer', 
            'branch', 
            'items.product', 
            'items.unit'
        ])->findOrFail($id);

        $this->authorize('view', $usage);

        $totalItems = $usage->items->count();
        $totalQty = (float) $usage->items->sum('quantity');

        return Inertia::render('ProjectMaterialUsages/Show', [
            'usage' => $usage,
            'summary' => [
                'totalItems' => $totalItems,
                'totalQty' => $totalQty,
                'totalCost' => (float) $usage->total_cost,
            ],
        ]);
    }

    public function post($id)
    {
        $usage = ProjectMaterialUsage::with('items.product')->findOrFail($id);
        $this->authorize('post', $usage);

        if ($usage->status !== 'draft') {
            return redirect()->back()->with('error', 'Hanya dokumen draf yang dapat diposting.');
        }

        $user = auth()->user();
        $branchId = $usage->branch_id ?? ($user->branch_id ?? 1);

        DB::beginTransaction();
        try {
            // Periksa ketersediaan stok seluruh item terlebih dahulu
            foreach ($usage->items as $item) {
                $stock = ProductStock::firstOrCreate(
                    ['product_id' => $item->product_id, 'branch_id' => $branchId],
                    ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                );

                if ($stock->stock_quantity < $item->quantity) {
                    $productName = $item->product ? $item->product->product_name : "ID {$item->product_id}";
                    throw new \Exception("Stok tidak mencukupi untuk barang '{$productName}'. Stok tersedia: {$stock->stock_quantity}, diminta: {$item->quantity}.");
                }
            }

            // SOP Late Numbering: Terbitkan nomor resmi ERP
            $officialNumber = ProjectMaterialUsage::generateNumber($usage->usage_date, $branchId);

            // Potong stok dan catat pergerakan
            foreach ($usage->items as $item) {
                $stock = ProductStock::where('product_id', $item->product_id)
                    ->where('branch_id', $branchId)
                    ->first();

                $stock->decrement('stock_quantity', $item->quantity);

                StockMovement::create([
                    'product_id' => $item->product_id,
                    'branch_id' => $branchId,
                    'reference_type' => 'project_material_usage',
                    'reference_id' => $usage->project_material_usage_id,
                    'reference_number' => $officialNumber,
                    'description' => "Posting pemakaian material proyek: {$officialNumber}",
                    'qty_in' => 0,
                    'qty_out' => $item->quantity,
                    'balance_after' => $stock->stock_quantity,
                    'cost_per_unit' => $item->unit_cost,
                    'movement_date' => $usage->usage_date,
                    'created_by' => $user->user_id,
                ]);
            }

            $usage->update([
                'usage_number' => $officialNumber,
                'status' => 'posted',
            ]);

            DB::commit();
            return redirect()->back()->with('success', "Dokumen PMU berhasil diposting dengan nomor {$officialNumber}. Stok telah dipotong.");
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal memposting PMU: ' . $e->getMessage());
        }
    }

    public function cancel(Request $request, $id)
    {
        $usage = ProjectMaterialUsage::with('items.product')->findOrFail($id);
        $this->authorize('cancel', $usage);

        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        if ($usage->status === 'cancelled') {
            return redirect()->back()->with('error', 'Dokumen ini sudah dibatalkan sebelumnya.');
        }

        $user = auth()->user();
        $branchId = $usage->branch_id ?? ($user->branch_id ?? 1);
        $reason = $request->reason;
        $wasPosted = $usage->status === 'posted';

        DB::beginTransaction();
        try {
            // Jika dokumen sebelumnya sudah posted, kembalikan stok (Stock Reversal)
            if ($wasPosted) {
                foreach ($usage->items as $item) {
                    $stock = ProductStock::firstOrCreate(
                        ['product_id' => $item->product_id, 'branch_id' => $branchId],
                        ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                    );

                    $stock->increment('stock_quantity', $item->quantity);

                    StockMovement::create([
                        'product_id' => $item->product_id,
                        'branch_id' => $branchId,
                        'reference_type' => 'project_material_usage',
                        'reference_id' => $usage->project_material_usage_id,
                        'reference_number' => $usage->usage_number,
                        'description' => "Reversal/Pembatalan PMU: {$usage->usage_number} - Alasan: {$reason}",
                        'qty_in' => $item->quantity,
                        'qty_out' => 0,
                        'balance_after' => $stock->stock_quantity,
                        'cost_per_unit' => $item->unit_cost,
                        'movement_date' => now()->toDateString(),
                        'created_by' => $user->user_id,
                    ]);
                }
            }

            // SOP Pembatalan Dokumen: Mutasi nomor ke -VOID-[timestamp] & catat log pembatalan
            ProjectMaterialUsage::cancelDocument($usage, 'usage_number', $reason);

            $usage->update(['status' => 'cancelled']);

            DB::commit();
            return redirect()->back()->with('success', 'Dokumen PMU berhasil dibatalkan (VOID). ' . ($wasPosted ? 'Stok inventori telah dipulihkan.' : ''));
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Gagal membatalkan dokumen: ' . $e->getMessage());
        }
    }
}
