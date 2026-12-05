<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductStock;
use App\Models\ProductSupplier;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class ProductService
{
    /**
     * Store new product with stock, supplier links, and media galleries.
     */
    public function createProduct(array $validated, Request $request): Product
    {
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_published_web'] = $request->boolean('is_published_web', true);
        $validated['is_featured'] = $request->boolean('is_featured', false);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['product_name']);
        }

        if (!array_key_exists('reorder_point', $validated) || is_null($validated['reorder_point'])) {
            $validated['reorder_point'] = 0;
        }

        $stockData = [
            'purchase_price' => $validated['purchase_price'] ?? 0,
            'selling_price'  => $validated['selling_price'] ?? 0,
            'stock_quantity' => $validated['stock_quantity'] ?? 0,
            'average_cost'   => $validated['purchase_price'] ?? 0,
        ];

        unset(
            $validated['purchase_price'],
            $validated['selling_price'],
            $validated['stock_quantity'],
            $validated['average_cost'],
            $validated['image'],
            $validated['gallery']
        );

        $product = Product::create($validated);

        // Process Gallery Uploads
        $this->processGalleryUploads($product, $request);

        // Inisiasi ProductStock pada Cabang User / HQ
        $this->syncInitialStock($product, $stockData);

        // Inisiasi Supplier Utama
        if ($product->supplier_id) {
            ProductSupplier::create([
                'product_id'     => $product->product_id,
                'supplier_id'    => $product->supplier_id,
                'is_primary'     => true,
                'is_active'      => true,
                'is_taxable'     => false,
                'purchase_price' => $stockData['purchase_price'] ?? null,
            ]);
        }

        return $product;
    }

    /**
     * Update existing product data, primary supplier link, stock, and gallery.
     */
    public function updateProduct(Product $product, array $validated, Request $request): Product
    {
        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_published_web'] = $request->boolean('is_published_web', true);
        $validated['is_featured'] = $request->boolean('is_featured', false);

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['product_name']);
        }

        if (!array_key_exists('reorder_point', $validated) || is_null($validated['reorder_point'])) {
            $validated['reorder_point'] = 0;
        }

        $stockData = [];
        if (array_key_exists('purchase_price', $validated)) {
            $stockData['purchase_price'] = $validated['purchase_price'];
        }
        if (array_key_exists('selling_price', $validated)) {
            $stockData['selling_price'] = $validated['selling_price'];
        }

        unset(
            $validated['purchase_price'],
            $validated['selling_price'],
            $validated['image'],
            $validated['gallery']
        );

        $product->update($validated);

        // Process Gallery Uploads
        $this->processGalleryUploads($product, $request);

        // Sync Primary Supplier
        if (!empty($validated['supplier_id'])) {
            $this->syncPrimarySupplier($product, $validated['supplier_id']);
        }

        // Update ProductStock Record
        if (!empty($stockData)) {
            $stockRecord = $product->getCurrentStockRecord();
            if ($stockRecord) {
                $stockRecord->update($stockData);
            } else {
                $this->syncInitialStock($product, $stockData);
            }
        }

        return $product;
    }

    /**
     * Handle single or multi image uploads, resize, and convert to WebP.
     */
    public function processGalleryUploads(Product $product, Request $request): void
    {
        $disk = config('filesystems.default', 'public');
        if ($disk === 'local') $disk = 'public';

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = 'products/' . uniqid() . '.webp';
            
            if (method_exists(Image::getFacadeRoot(), 'decode')) {
                $img = Image::decode($file);
            } elseif (method_exists(Image::getFacadeRoot(), 'read')) {
                $img = Image::read($file);
            } else {
                $img = Image::make($file);
            }

            $img->scaleDown(800, 800);
            Storage::disk($disk)->put($filename, (string) $img->encodeUsingFileExtension('webp', quality: 80));

            $isPrimary = $product->images()->count() === 0;
            ProductImage::create([
                'product_id' => $product->product_id,
                'image_path' => $filename,
                'is_primary' => $isPrimary,
                'sort_order' => $product->images()->count(),
            ]);
        }

        if ($request->hasFile('gallery')) {
            $galleryFiles = $request->file('gallery');
            if (!is_array($galleryFiles)) {
                $galleryFiles = [$galleryFiles];
            }
            foreach ($galleryFiles as $index => $file) {
                $filename = 'products/' . uniqid() . '_' . $index . '.webp';
                
                if (method_exists(Image::getFacadeRoot(), 'decode')) {
                    $img = Image::decode($file);
                } elseif (method_exists(Image::getFacadeRoot(), 'read')) {
                    $img = Image::read($file);
                } else {
                    $img = Image::make($file);
                }

                $img->scaleDown(800, 800);
                Storage::disk($disk)->put($filename, (string) $img->encodeUsingFileExtension('webp', quality: 80));

                $isPrimary = ($product->images()->count() === 0);
                ProductImage::create([
                    'product_id' => $product->product_id,
                    'image_path' => $filename,
                    'is_primary' => $isPrimary,
                    'sort_order' => $product->images()->count(),
                ]);
            }
        }

        $primary = $product->images()->where('is_primary', true)->first() ?? $product->images()->first();
        if ($primary) {
            $product->update(['image_path' => $primary->image_path]);
        }
    }

    /**
     * Delete gallery image and auto-reassign primary image if needed.
     */
    public function deleteGalleryImage(ProductImage $image): void
    {
        $disk = config('filesystems.default', 'public');
        if ($disk === 'local') $disk = 'public';

        $productId = $image->product_id;
        $isPrimary = $image->is_primary;

        if ($image->image_path && Storage::disk($disk)->exists($image->image_path)) {
            Storage::disk($disk)->delete($image->image_path);
        }

        $image->delete();

        $product = Product::find($productId);
        if ($product) {
            if ($isPrimary) {
                $newPrimary = $product->images()->first();
                if ($newPrimary) {
                    $newPrimary->update(['is_primary' => true]);
                    $product->update(['image_path' => $newPrimary->image_path]);
                } else {
                    $product->update(['image_path' => null]);
                }
            }
        }
    }

    /**
     * Set target gallery image as primary.
     */
    public function setPrimaryGalleryImage(ProductImage $image): void
    {
        ProductImage::where('product_id', $image->product_id)->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        $product = Product::find($image->product_id);
        if ($product) {
            $product->update(['image_path' => $image->image_path]);
        }
    }

    /**
     * Synchronize primary supplier link.
     */
    public function syncPrimarySupplier(Product $product, $newSupplierId): void
    {
        $existingPrimary = ProductSupplier::where('product_id', $product->product_id)
            ->where('is_primary', true)
            ->first();

        if ($existingPrimary) {
            if ((string) $existingPrimary->supplier_id !== (string) $newSupplierId) {
                $existingPrimary->update(['is_primary' => false]);

                $newEntry = ProductSupplier::where('product_id', $product->product_id)
                    ->where('supplier_id', $newSupplierId)
                    ->first();

                if ($newEntry) {
                    $newEntry->update(['is_primary' => true, 'is_active' => true]);
                } else {
                    ProductSupplier::create([
                        'product_id'  => $product->product_id,
                        'supplier_id' => $newSupplierId,
                        'is_primary'  => true,
                        'is_active'   => true,
                        'is_taxable'  => false,
                    ]);
                }
            }
        } else {
            $existingLink = ProductSupplier::where('product_id', $product->product_id)
                ->where('supplier_id', $newSupplierId)
                ->first();

            if ($existingLink) {
                $existingLink->update(['is_primary' => true, 'is_active' => true]);
            } else {
                ProductSupplier::create([
                    'product_id'  => $product->product_id,
                    'supplier_id' => $newSupplierId,
                    'is_primary'  => true,
                    'is_active'   => true,
                    'is_taxable'  => false,
                ]);
            }
        }
    }

    /**
     * Initialize product stock on active user branch / HQ branch.
     */
    public function syncInitialStock(Product $product, array $stockData): void
    {
        $user = Auth::user();
        $hqBranch = Branch::where('is_hq', true)->first();

        if (!$hqBranch) {
            $hqBranch = Branch::create(['name' => 'Kantor Pusat (HQ)', 'code' => 'HQ', 'is_hq' => true]);
        }

        $branchId = $hqBranch->id;
        if ($user && $user->branch_id) {
            $branch = $user->branch;
            $branchId = $branch->inventory_source_branch_id ?? $branch->id;
        }

        ProductStock::create(array_merge($stockData, [
            'product_id' => $product->product_id,
            'branch_id'  => $branchId,
        ]));
    }
}
