<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Unit;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Intervention\Image\Laravel\Facades\Image; 
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Milon\Barcode\Facades\DNS1DFacade as DNS1D; // <-- Pastikan class ini valid di project Anda
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-products', only: ['index', 'show']),
            new Middleware('can:create-products', only: ['create', 'store']),
            new Middleware('can:edit-products', only: ['edit', 'update']),
            new Middleware('can:delete-products', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }
    
    public function index(Request $request): Response
    {
        $query = Product::with(['unit', 'supplier', 'category', 'brand']);

        $status = $request->get('status', 'active');
        if ($status === 'trash') {
            $query->onlyTrashed();
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } else {
            $query->where('is_active', true);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('sort')) {
            switch ($request->sort) {
                case 'A-Z': $query->orderBy('product_name', 'asc'); break;
                case 'Z-A': $query->orderBy('product_name', 'desc'); break;
                case 'terbaru': default: $query->latest('product_id'); break;
            }
        } else {
            $query->latest('product_id');
        }

        // Tambahkan append getSellingPriceAttribute() ke setiap item agar terbaca di tabel
        $products = $query->paginate(12)->withQueryString()->through(function($product) {
            $product->append(['selling_price', 'stock_quantity']);
            return $product;
        });

        return Inertia::render('Products/Index', [
            'products' => $products,
            'filters' => $request->only(['search', 'status', 'sort'])
        ]);
    }

    public function create(): Response
    {
        $categories = Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);
        $units      = Unit::orderBy('name')->get()->map(fn($item) => ['value' => $item->unit_id, 'label' => $item->name]);
        $suppliers  = Supplier::orderBy('supplier_name')->get()->map(fn($item) => ['value' => $item->supplier_id, 'label' => $item->supplier_name]);

        return Inertia::render('Products/Create', compact('categories', 'brands', 'units', 'suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id'    => 'required|exists:suppliers,supplier_id',
            'product_code'   => 'required|string|max:50|unique:products,product_code',
            'category_id'    => 'nullable|exists:categories,category_id',
            'brand_id'       => 'nullable|exists:brands,brand_id',
            'product_name'   => 'required|string|max:200',
            'purchase_price' => 'nullable|numeric|min:0',
            'selling_price'  => 'nullable|numeric|min:0',
            'stock_quantity' => 'nullable|numeric|min:0',
            'unit_id'        => 'required|exists:units,unit_id',
            'description'    => 'nullable|string',
            'image'          => 'nullable|image|mimes:jpeg,png,jpg|max:10240', 
            'is_active'      => 'nullable|boolean', 
            'reorder_point'  => 'nullable|numeric|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        if (!array_key_exists('reorder_point', $validated) || is_null($validated['reorder_point'])) {
            $validated['reorder_point'] = 0;
        }

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $filename = 'products/' . uniqid() . '.' . $image->getClientOriginalExtension();
            $img = Image::decode($image);
            $img->scaleDown(800, 800);
            Storage::disk('public')->put($filename, (string) $img->encode());
            $validated['image_path'] = $filename;
        }

        $stockData = [
            'purchase_price' => $validated['purchase_price'] ?? 0,
            'selling_price'  => $validated['selling_price'] ?? 0,
            'stock_quantity' => $validated['stock_quantity'] ?? 0,
            'average_cost'   => $validated['purchase_price'] ?? 0, 
        ];
        
        unset($validated['purchase_price'], $validated['selling_price'], $validated['stock_quantity'], $validated['average_cost'], $validated['image']);

        $product = Product::create($validated);

        $user = \Illuminate\Support\Facades\Auth::user();
        $hqBranch = \App\Models\Branch::where('is_hq', true)->first();
        
        if (!$hqBranch) {
            $hqBranch = \App\Models\Branch::create(['name' => 'Kantor Pusat (HQ)', 'code' => 'HQ', 'is_hq' => true]);
        }
        
        $branchId = $hqBranch->id;
        if ($user && $user->branch_id) {
            $branch = $user->branch;
            $branchId = $branch->inventory_source_branch_id ?? $branch->id;
        }

        \App\Models\ProductStock::create(array_merge($stockData, [
            'product_id' => $product->product_id,
            'branch_id'  => $branchId,
        ]));

        // Otomatis buat entri product_suppliers sebagai supplier utama
        // agar langsung muncul di tab "Pemasok Terdaftar" di halaman Show
        if ($product->supplier_id) {
            \App\Models\ProductSupplier::create([
                'product_id'   => $product->product_id,
                'supplier_id'  => $product->supplier_id,
                'is_primary'   => true,
                'is_active'    => true,
                'is_taxable'   => false,
                'purchase_price' => $stockData['purchase_price'] ?? null,
            ]);
        }

        return redirect()->route('admin.products.show', $product->product_id)->with('success', 'Produk baru berhasil ditambahkan! Silakan lengkapi detail harga & pajak per supplier di tab Pemasok Terdaftar.');
    }

    public function show(Product $product): Response
    {
        $product->load([
            'unit', 'supplier', 'category', 'brand',
            'stockOpnameItems.opname.user',
            'invoiceItems',
            'supplierLinks.supplier', // Load semua relasi product-supplier untuk Tab Pemasok
        ]);

        $product->append(['selling_price', 'purchase_price', 'average_cost', 'stock_quantity']);

        $totalSold = $product->invoiceItems->sum('quantity');
        $totalRevenue = $product->invoiceItems->sum('subtotal');
        
        $stockRecord = $product->getCurrentStockRecord();
        $currentSellingPrice = $stockRecord ? $stockRecord->selling_price : 0;
        $currentAvgCost = $stockRecord ? $stockRecord->average_cost : 0;
        $currentStockQty = $stockRecord ? $stockRecord->stock_quantity : 0;

        $marginPerUnit = $currentSellingPrice - $currentAvgCost;
        $marginPercentage = $currentSellingPrice > 0 ? ($marginPerUnit / $currentSellingPrice) * 100 : 0;
        $markupPercentage = $currentAvgCost > 0 ? ($marginPerUnit / $currentAvgCost) * 100 : 100;
        $potentialProfit = $currentStockQty * $marginPerUnit;

        // Generate Barcode Server-side untuk dikirim ke Vue
        $barcodeSVG = DNS1D::getBarcodeSVG($product->product_code, 'C128', 1.5, 45, 'black', false);
        $barcodePNG = DNS1D::getBarcodePNG($product->product_code, 'C128', 1.8, 50, array(0,0,0), true);

        // Ambil Log Aktivitas (Aman jika trait tidak dimuat)
        $activities = method_exists($product, 'activities') 
            ? $product->activities()->latest()->take(20)->with('user')->get() 
            : [];

        // Daftar semua supplier untuk dropdown modal "Tambah Pemasok"
        $allSuppliers = Supplier::orderBy('supplier_name')
            ->get(['supplier_id', 'supplier_name', 'supplier_code']);

        return Inertia::render('Products/Show', compact(
            'product', 'totalSold', 'totalRevenue', 'marginPerUnit', 
            'marginPercentage', 'markupPercentage', 'potentialProfit',
            'barcodeSVG', 'barcodePNG', 'activities', 'allSuppliers'
        ));
    }


    public function edit(Product $product): Response
    {
        $categories = Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);
        $units      = Unit::orderBy('name')->get()->map(fn($item) => ['value' => $item->unit_id, 'label' => $item->name]);
        $suppliers  = Supplier::orderBy('supplier_name')->get()->map(fn($item) => ['value' => $item->supplier_id, 'label' => $item->supplier_name]);

        $product->append(['selling_price', 'purchase_price']);

        return Inertia::render('Products/Edit', compact('product', 'categories', 'brands', 'units', 'suppliers'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'product_code' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($product->product_id, 'product_id')],
            'product_name' => 'required|string|max:200',
            'category_id'  => 'nullable|exists:categories,category_id',
            'brand_id'     => 'nullable|exists:brands,brand_id',
            'supplier_id'  => 'required|exists:suppliers,supplier_id',
            'unit_id'      => 'required|exists:units,unit_id',
            'purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
            'is_active' => 'nullable|boolean',
            'reorder_point' => 'nullable|numeric|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        if (!array_key_exists('reorder_point', $validated) || is_null($validated['reorder_point'])) {
            $validated['reorder_point'] = 0;
        }

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $image = $request->file('image');
            $filename = 'products/' . uniqid() . '.' . $image->getClientOriginalExtension();
            $img = Image::decode($image);
            $img->scaleDown(800, 800);
            Storage::disk('public')->put($filename, (string) $img->encode());
            $validated['image_path'] = $filename;
        }

        $stockData = [];
        if (array_key_exists('purchase_price', $validated)) $stockData['purchase_price'] = $validated['purchase_price'];
        if (array_key_exists('selling_price', $validated)) $stockData['selling_price'] = $validated['selling_price'];

        unset($validated['purchase_price'], $validated['selling_price'], $validated['image']);

        $product->update($validated);

        // Sinkronkan supplier_id ke product_suppliers
        // Jika supplier berubah atau belum ada entri primary, buat/update entry
        if (!empty($validated['supplier_id'])) {
            $newSupplierId = $validated['supplier_id'];
            $existingPrimary = \App\Models\ProductSupplier::where('product_id', $product->product_id)
                ->where('is_primary', true)
                ->first();

            if ($existingPrimary) {
                if ((string) $existingPrimary->supplier_id !== (string) $newSupplierId) {
                    // Supplier utama berubah: non-primary yang lama, set/buat yang baru
                    $existingPrimary->update(['is_primary' => false]);

                    $newEntry = \App\Models\ProductSupplier::where('product_id', $product->product_id)
                        ->where('supplier_id', $newSupplierId)
                        ->first();

                    if ($newEntry) {
                        $newEntry->update(['is_primary' => true, 'is_active' => true]);
                    } else {
                        \App\Models\ProductSupplier::create([
                            'product_id'  => $product->product_id,
                            'supplier_id' => $newSupplierId,
                            'is_primary'  => true,
                            'is_active'   => true,
                            'is_taxable'  => false,
                        ]);
                    }
                }
            } else {
                // Belum ada entri primary sama sekali → buat baru
                $existingLink = \App\Models\ProductSupplier::where('product_id', $product->product_id)
                    ->where('supplier_id', $newSupplierId)
                    ->first();

                if ($existingLink) {
                    $existingLink->update(['is_primary' => true, 'is_active' => true]);
                } else {
                    \App\Models\ProductSupplier::create([
                        'product_id'  => $product->product_id,
                        'supplier_id' => $newSupplierId,
                        'is_primary'  => true,
                        'is_active'   => true,
                        'is_taxable'  => false,
                    ]);
                }
            }
        }

        if (!empty($stockData)) {
            $stockRecord = $product->getCurrentStockRecord();
            if ($stockRecord) {
                $stockRecord->update($stockData);
            } else {
                $hqBranch = \App\Models\Branch::where('is_hq', true)->first();
                if (!$hqBranch) $hqBranch = \App\Models\Branch::create(['name' => 'Kantor Pusat (HQ)', 'code' => 'HQ', 'is_hq' => true]);
                
                $branchId = $hqBranch->id;
                $user = \Illuminate\Support\Facades\Auth::user();
                if ($user && $user->branch_id) {
                    $branch = $user->branch;
                    $branchId = $branch->inventory_source_branch_id ?? $branch->id;
                }
                \App\Models\ProductStock::create(array_merge($stockData, [
                    'product_id' => $product->product_id,
                    'branch_id'  => $branchId,
                ]));
            }
        }

        return redirect()->route('admin.products.show', $product->product_id)->with('success', 'Produk berhasil diperbarui!');
    }

    // ... sisa method (destroy, restore, forceDelete, toggleStatus) biarkan sama seperti blade lama ...
    // (Karena method tersebut hanya mengembalikan RedirectResponse, mereka sudah Inertia-Ready).
    
    public function destroy(Product $product): RedirectResponse
    {
        $stockRecord = $product->getCurrentStockRecord();
        if ($stockRecord && $stockRecord->stock_quantity > 0) {
            return back()->with('error', 'Gagal: Produk masih memiliki stok fisik di cabang ini.');
        }
        
        $hasPendingInvoice = \App\Models\InvoiceItem::where('product_id', $product->product_id)
            ->whereHas('invoice', function($q) {
                $q->whereIn('status', ['draft', 'unpaid', 'partially_paid']);
            })->exists();
        
        $hasPendingPO = \App\Models\PurchaseOrderItem::where('product_id', $product->product_id)
            ->whereHas('purchaseOrder', function($q) {
                $q->whereIn('status', ['draft', 'ordered']);
            })->exists();

        if ($hasPendingInvoice || $hasPendingPO) {
            return back()->with('error', 'Gagal: Produk sedang digunakan dalam transaksi aktif (Invoice/PO) yang belum selesai.');
        }

        $product->delete();
        return redirect()->route('admin.products.index')->with('success', 'Produk berhasil dipindahkan ke sampah.');
    }

    public function restore($id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();
        return redirect()->route('admin.products.index', ['status' => 'trash'])->with('success', "Produk berhasil dipulihkan.");
    }

    public function forceDelete($id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        
        $hasHistory = $product->invoiceItems()->exists() || 
                      $product->stockOpnameItems()->exists() ||
                      \Illuminate\Support\Facades\DB::table('purchase_order_items')->where('product_id', $id)->exists();

        if ($hasHistory) {
            return back()->with('error', 'Gagal: Produk ini memiliki riwayat transaksi (Penjualan/Pembelian/Opname). Tidak bisa dihapus permanen demi integritas laporan.');
        }

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->forceDelete();
        return redirect()->route('admin.products.index', ['status' => 'trash'])->with('success', 'Produk berhasil dihapus permanen.');
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update(['is_active' => !$product->is_active]);
        $status = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Status produk berhasil {$status}.");
    }
}
