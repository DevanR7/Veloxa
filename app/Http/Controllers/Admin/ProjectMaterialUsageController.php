<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\ProjectMaterialUsage;
use App\Models\ProjectMaterialUsageItem;
use App\Models\Project;
use App\Models\Product;
use App\Models\ProductStock;
use Illuminate\Support\Facades\DB;

class ProjectMaterialUsageController extends Controller
{
    public function index(Request $request)
    {
        $query = ProjectMaterialUsage::with(['project', 'issuer']);
        
        if ($request->search) {
            $query->where('usage_number', 'like', "%{$request->search}%");
        }
        
        $usages = $query->orderBy('created_at', 'desc')->paginate(request('per_page', 10))->withQueryString();
        
        return Inertia::render('ProjectMaterialUsages/Index', [
            'usages' => $usages,
        ]);
    }

    public function create()
    {
        $projects = Project::where('status', 'active')->get(['project_id', 'name', 'project_number']);
        $products = Product::with('stocks')->where('is_active', true)->where('product_type', 'goods')->get()->map(function ($p) {
            $stock = $p->stocks->first();
            $p->buy_price = $stock ? ($stock->average_cost > 0 ? $stock->average_cost : $stock->purchase_price) : 0;
            return $p;
        });
        
        return Inertia::render('ProjectMaterialUsages/Create', [
            'projects' => $projects,
            'products' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'project_id' => 'required|exists:projects,project_id',
            'usage_date' => 'required|date',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ]);

        DB::beginTransaction();
        try {
            $user = auth()->user();
            $branchId = $user->branch_id ?? 1; // Default fallback

            $usage = ProjectMaterialUsage::create([
                'usage_number' => 'PMU-' . time(),
                'project_id' => $validated['project_id'],
                'branch_id' => $branchId,
                'issued_by' => $user->user_id,
                'usage_date' => $validated['usage_date'],
                'notes' => $validated['notes'],
                'status' => 'posted', // Auto posted for MVP
            ]);

            $totalCost = 0;

            foreach ($validated['items'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                
                // Get unit cost from stock record (average_cost or purchase_price)
                $stock = ProductStock::firstOrCreate(
                    ['product_id' => $product->product_id, 'branch_id' => $branchId],
                    ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                );
                $unitCost = $stock->average_cost > 0 ? $stock->average_cost : $stock->purchase_price;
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

                // Deduct Stock
                $stock->decrement('stock_quantity', $itemData['quantity']);
                
                // Add Stock Movement
                \App\Models\StockMovement::create([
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

            $usage->update(['total_cost' => $totalCost]);

            DB::commit();
            return redirect()->route('admin.project-material-usages.index')->with('success', 'Pemakaian material berhasil dicatat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $usage = ProjectMaterialUsage::with(['project', 'issuer', 'items.product', 'items.unit'])->findOrFail($id);
        
        return Inertia::render('ProjectMaterialUsages/Show', [
            'usage' => $usage,
        ]);
    }
}
