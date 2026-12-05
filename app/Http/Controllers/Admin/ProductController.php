<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Product\StoreProductRequest;
use App\Http\Requests\Admin\Product\UpdateProductRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Unit;
use App\Models\Supplier;
use App\Services\ProductService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Milon\Barcode\Facades\DNS1DFacade as DNS1D;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller implements HasMiddleware
{
    public function __construct(
        protected ProductService $productService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,App\Models\Product', only: ['index']),
            new Middleware('can:view,product', only: ['show', 'printBarcode']),
            new Middleware('can:create,App\Models\Product', only: ['create', 'store']),
            new Middleware('can:update,product', only: ['edit', 'update', 'toggleStatus', 'deleteGalleryImage', 'setPrimaryGalleryImage']),
            new Middleware('can:delete,product', only: ['destroy']),
        ];
    }

    public function index(Request $request): Response
    {
        $filters = $request->only([
            'search', 'status', 'sort', 'category_id', 'brand_id', 'unit_id', 'supplier_id', 'stock_status'
        ]);

        $products = Product::with(['unit', 'supplier', 'category', 'brand'])
            ->filter($filters)
            ->paginate(request('per_page', 12))
            ->withQueryString()
            ->through(function ($product) {
                $product->append(['selling_price', 'stock_quantity']);
                return $product;
            });

        $categories = Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);
        $units      = Unit::orderBy('name')->get()->map(fn($item) => ['value' => $item->unit_id, 'label' => $item->name]);
        $suppliers  = Supplier::orderBy('supplier_name')->get()->map(fn($item) => ['value' => $item->supplier_id, 'label' => $item->supplier_name]);

        return Inertia::render('Products/Index', [
            'products'   => $products,
            'categories' => $categories,
            'brands'     => $brands,
            'units'      => $units,
            'suppliers'  => $suppliers,
            'filters'    => $filters,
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

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $product = $this->productService->createProduct($request->validated(), $request);

        return redirect()->route('admin.products.show', $product->product_id)
            ->with('success', 'Produk baru berhasil ditambahkan! Silakan lengkapi detail harga & galeri foto di tab Pemasok & Galeri.');
    }

    public function show(Product $product): Response
    {
        $product->load([
            'unit', 'supplier', 'category', 'brand', 'images',
            'stockOpnameItems.opname.user',
            'invoiceItems',
            'supplierLinks.supplier',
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

        $barcodeSVG = null;
        $barcodePNG = null;
        try {
            if (!empty($product->product_code)) {
                $barcodeSVG = DNS1D::getBarcodeSVG($product->product_code, 'C128', 1.0, 40, 'black', false);
                $barcodePNG = DNS1D::getBarcodePNG($product->product_code, 'C128', 1.2, 45, [0, 0, 0], true);
            }
        } catch (\Throwable $e) {
            $barcodeSVG = null;
            $barcodePNG = null;
        }

        $activities = method_exists($product, 'activities')
            ? $product->activities()->latest()->take(20)->with('user')->get()
            : [];

        $allSuppliers = Supplier::orderBy('supplier_name')
            ->get(['supplier_id', 'supplier_name', 'supplier_code']);

        return Inertia::render('Products/Show', compact(
            'product', 'totalSold', 'totalRevenue', 'marginPerUnit',
            'marginPercentage', 'markupPercentage', 'potentialProfit',
            'barcodeSVG', 'barcodePNG', 'activities', 'allSuppliers'
        ));
    }

    public function printBarcode(Product $product)
    {
        $barcodeSVG = null;
        try {
            if (!empty($product->product_code)) {
                $barcodeSVG = DNS1D::getBarcodeSVG($product->product_code, 'C128', 1.4, 50, 'black', false);
            }
        } catch (\Throwable $e) {
            $barcodeSVG = null;
        }

        $stock = $product->getCurrentStockRecord();
        $sellingPrice = $stock ? $stock->selling_price : $product->selling_price;

        return view('admin.products.barcode-print', compact('product', 'barcodeSVG', 'sellingPrice'));
    }

    public function edit(Product $product): Response
    {
        $product->load(['images']);

        $categories = Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);
        $units      = Unit::orderBy('name')->get()->map(fn($item) => ['value' => $item->unit_id, 'label' => $item->name]);
        $suppliers  = Supplier::orderBy('supplier_name')->get()->map(fn($item) => ['value' => $item->supplier_id, 'label' => $item->supplier_name]);

        $product->append(['selling_price', 'purchase_price']);

        return Inertia::render('Products/Edit', compact('product', 'categories', 'brands', 'units', 'suppliers'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $this->productService->updateProduct($product, $request->validated(), $request);

        return redirect()->route('admin.products.show', $product->product_id)
            ->with('success', 'Produk berhasil diperbarui!');
    }

    public function deleteGalleryImage(ProductImage $image): RedirectResponse
    {
        $this->productService->deleteGalleryImage($image);

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }

    public function setPrimaryGalleryImage(ProductImage $image): RedirectResponse
    {
        $this->productService->setPrimaryGalleryImage($image);

        return back()->with('success', 'Foto utama produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $stockRecord = $product->getCurrentStockRecord();
        if ($stockRecord && $stockRecord->stock_quantity > 0) {
            return back()->with('error', 'Gagal: Produk masih memiliki stok fisik di cabang ini.');
        }

        $hasPendingInvoice = \App\Models\InvoiceItem::where('product_id', $product->product_id)
            ->whereHas('invoice', function ($q) {
                $q->whereIn('status', ['draft', 'unpaid', 'partially_paid']);
            })->exists();

        $hasPendingPO = \App\Models\PurchaseOrderItem::where('product_id', $product->product_id)
            ->whereHas('purchaseOrder', function ($q) {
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
        $this->authorize('restore', $product);
        $product->restore();
        return redirect()->route('admin.products.index', ['status' => 'trash'])->with('success', 'Produk berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $this->authorize('forceDelete', $product);

        $hasHistory = $product->invoiceItems()->exists() ||
                      $product->stockOpnameItems()->exists() ||
                      DB::table('purchase_order_items')->where('product_id', $id)->exists();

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
