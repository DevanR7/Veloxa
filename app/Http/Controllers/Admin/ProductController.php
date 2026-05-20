<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\BaseController;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand; // <-- IMPORT BRAND
use App\Models\Unit;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Intervention\Image\Laravel\Facades\Image; 

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Http\Controllers\Controller;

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
    
    public function index(Request $request): View
    {
        // Eager load brand agar nama merek bisa dipanggil di view tanpa query berulang
        $query = Product::with(['unit', 'supplier', 'category', 'brand']);

        // Filter: Sampah (Arsip)
        if ($request->get('status') === 'trash') {
            $query->onlyTrashed();
        }

        // Filter: Pencarian (Kode atau Nama)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        // Filter: Sorting
        if ($request->filled('sort')) {
            switch ($request->sort) {
                case 'A-Z':
                    $query->orderBy('product_name', 'asc');
                    break;
                case 'Z-A':
                    $query->orderBy('product_name', 'desc');
                    break;
                case 'terbaru':
                default:
                    $query->latest('product_id');
            }
        } else {
            $query->latest('product_id');
        }

        $products = $query->paginate(12)->appends($request->query());

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        $categories = Category::pluck('name', 'category_id');
        $brands     = Brand::pluck('name', 'brand_id'); // Tarik data Brand
        $units      = Unit::pluck('name', 'unit_id');
        $suppliers  = Supplier::pluck('supplier_name', 'supplier_id');

        return view('admin.products.create', compact('categories', 'brands', 'units', 'suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id'    => 'required|exists:suppliers,supplier_id',
            'product_code'   => 'required|string|max:50|unique:products,product_code',
            'category_id'    => 'nullable|exists:categories,category_id',
            'brand_id'       => 'nullable|exists:brands,brand_id', // Validasi Brand
            'product_name'   => 'required|string|max:200',
            'purchase_price' => 'nullable|numeric|min:0',
            'selling_price'  => 'nullable|numeric|min:0',
            'stock_quantity' => 'nullable|numeric|min:0',
            'unit_id'        => 'required|exists:units,unit_id',
            'description'    => 'nullable|string',
            'image'          => 'nullable|image|mimes:jpeg,png,jpg|max:10240', 
            'is_active'      => 'nullable', 
        ]);

        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $filename = 'products/' . uniqid() . '.' . $image->getClientOriginalExtension();
            $img = Image::read($image);
            $img->scaleDown(800, 800);
            Storage::disk('public')->put($filename, (string) $img->encode());
            $validated['image_path'] = $filename;
        }

        // Ekstrak Data Stok & Harga untuk tabel product_stocks
        $stockData = [
            'purchase_price' => $validated['purchase_price'] ?? 0,
            'selling_price'  => $validated['selling_price'] ?? 0,
            'stock_quantity' => $validated['stock_quantity'] ?? 0,
            'average_cost'   => $validated['purchase_price'] ?? 0, 
        ];
        
        unset($validated['purchase_price'], $validated['selling_price'], $validated['stock_quantity'], $validated['average_cost']);

        // 1. Simpan Master Produk
        $product = Product::create($validated);

        // 2. Simpan Data Stok ke Cabang User Saat Ini (DENGAN SABUK PENGAMAN HQ)
        $user = \Illuminate\Support\Facades\Auth::user();
        
        // Auto-Create HQ jika database masih kosong
        $hqBranch = \App\Models\Branch::where('is_hq', true)->first();
        if (!$hqBranch) {
            $hqBranch = \App\Models\Branch::create([
                'name' => 'Kantor Pusat (HQ)',
                'code' => 'HQ',
                'is_hq' => true,
            ]);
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

        return redirect()->route('admin.products.index')->with('success', 'Produk baru berhasil ditambahkan!');
    }

    public function show(Product $product): View
    {
        $product->load([
            'unit', 
            'supplier',
            'category',
            'brand', // Eager Load Brand
            'stockOpnameItems.opname.user',
            'invoiceItems'
        ]);

        // Hitung Statistik (Global / Konsolidasi)
        $totalSold = $product->invoiceItems->sum('quantity');
        $totalRevenue = $product->invoiceItems->sum('subtotal');
        
        // Hitung Margin Profit berdasarkan Harga dan Stok Cabang Saat ini
        $stockRecord = $product->getCurrentStockRecord();
        $currentSellingPrice = $stockRecord ? $stockRecord->selling_price : 0;
        $currentAvgCost = $stockRecord ? $stockRecord->average_cost : 0;
        $currentStockQty = $stockRecord ? $stockRecord->stock_quantity : 0;

        $marginPerUnit = $currentSellingPrice - $currentAvgCost;
        $marginPercentage = $currentSellingPrice > 0 ? ($marginPerUnit / $currentSellingPrice) * 100 : 0;
        $markupPercentage = $currentAvgCost > 0 ? ($marginPerUnit / $currentAvgCost) * 100 : 100;
        
        // Potensi Profit dari stok yang ada di cabang ini
        $potentialProfit = $currentStockQty * $marginPerUnit;

        return view('admin.products.show', compact(
            'product', 
            'totalSold', 
            'totalRevenue', 
            'marginPerUnit', 
            'marginPercentage', 
            'markupPercentage',
            'potentialProfit'
        ));
    }

    public function edit(Product $product): View
    {
        $categories = Category::pluck('name', 'category_id');
        $brands     = Brand::pluck('name', 'brand_id');
        $units      = Unit::pluck('name', 'unit_id');
        $suppliers  = Supplier::pluck('supplier_name', 'supplier_id');

        return view('admin.products.edit', compact('product', 'categories', 'brands', 'units', 'suppliers'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'product_code' => ['required', 'string', 'max:50', Rule::unique('products')->ignore($product->product_id, 'product_id')],
            'product_name' => 'required|string|max:200',
            'category_id'  => 'nullable|exists:categories,category_id',
            'brand_id'     => 'nullable|exists:brands,brand_id', // Validasi Brand
            'supplier_id'  => 'required|exists:suppliers,supplier_id',
            'unit_id'      => 'required|exists:units,unit_id',
            'purchase_price' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:10240',
            'is_active' => 'nullable',
        ]);

        $validated['is_active'] = $request->has('is_active');

        if ($request->hasFile('image')) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $image = $request->file('image');
            $filename = 'products/' . uniqid() . '.' . $image->getClientOriginalExtension();
            $img = Image::read($image);
            $img->scaleDown(800, 800);
            Storage::disk('public')->put($filename, (string) $img->encode());
            $validated['image_path'] = $filename;
        }

        // Ekstrak Data Harga
        $stockData = [];
        if (array_key_exists('purchase_price', $validated)) $stockData['purchase_price'] = $validated['purchase_price'];
        if (array_key_exists('selling_price', $validated)) $stockData['selling_price'] = $validated['selling_price'];

        unset($validated['purchase_price'], $validated['selling_price'], $validated['stock_quantity']);

        // 1. Update Master Produk
        $product->update($validated);

        // 2. Update Stok & Harga di Cabang Saat Ini
        if (!empty($stockData)) {
            $hqBranch = \App\Models\Branch::where('is_hq', true)->first();
            if (!$hqBranch) {
                $hqBranch = \App\Models\Branch::create(['name' => 'Kantor Pusat (HQ)', 'code' => 'HQ', 'is_hq' => true]);
            }

            $stockRecord = $product->getCurrentStockRecord();
            if ($stockRecord) {
                $stockRecord->update($stockData);
            } else {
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

    public function destroy(Product $product): RedirectResponse
    {
        // Validasi: Stok harus 0 di cabang saat ini
        $stockRecord = $product->getCurrentStockRecord();
        if ($stockRecord && $stockRecord->stock_quantity > 0) {
            return back()->with('error', 'Gagal: Produk masih memiliki stok fisik di cabang ini.');
        }
        
        // Validasi: Tidak sedang digunakan di transaksi Pending
        $hasPendingInvoice = \App\Models\InvoiceItem::where('product_id', $product->product_id)
            ->whereHas('salesInvoice', function($q) {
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
        return redirect()->route('admin.products.index', ['status' => 'trash'])
            ->with('success', "Produk '{$product->product_name}' berhasil dipulihkan.");
    }

    public function forceDelete($id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        
        $hasHistory = $product->invoiceItems()->exists() || 
                      $product->stockOpnameItems()->exists() ||
                      \Illuminate\Support\Facades\DB::table('purchase_order_items')->where('product_id', $id)->exists();

        if ($hasHistory) {
            return back()->with('error', 'Gagal: Produk ini memiliki riwayat transaksi (Penjualan/Pembelian/Opname). Tidak bisa dihapus permanen demi integritas laporan. Biarkan di sampah (Arsip).');
        }

        // Hapus Gambar Fisik
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->forceDelete();
        return redirect()->route('admin.products.index', ['status' => 'trash'])
            ->with('success', 'Produk berhasil dihapus permanen.');
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update(['is_active' => !$product->is_active]);
    
        $status = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Produk '{$product->product_name}' berhasil {$status}.");
    }

    public function printBarcode(Product $product): View
    {
        return view('admin.products.print-barcode', compact('product'));
    }
}