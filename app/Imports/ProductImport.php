<?php

namespace App\Imports;

use App\Models\Product;
use App\Models\Unit;
use App\Models\Supplier;
use App\Models\Category; 
use App\Models\Brand; // <-- TAMBAHAN: Import Model Brand
use App\Models\ProductStock;
use App\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class ProductImport implements ToModel, WithHeadingRow
{
    public function model(array $row): ?Model
    {
        $productName = isset($row['product_name']) ? trim($row['product_name']) : '';

        if (empty($productName)) {
            return null;
        }

        // 1. Handle Unit (Membersihkan garis miring dan spasi)
        $rawUnitInput = isset($row['unit_id']) ? $row['unit_id'] : null;
        $unitInput = $rawUnitInput ? strtoupper(trim(str_replace('/', '', $rawUnitInput))) : null;
        
        $unit = null;
        if (is_numeric($unitInput)) {
            $unit = Unit::find($unitInput);
        }
        if (!$unit) {
            $unitName = !empty($unitInput) && !is_numeric($unitInput) ? $unitInput : 'PCS';
            $unit = Unit::firstOrCreate(['name' => $unitName]);
        }

        // 2. Handle Supplier
        $supplierInput = isset($row['supplier_id']) ? trim($row['supplier_id']) : null;
        $supplier = null;
        if (is_numeric($supplierInput)) {
            $supplier = Supplier::find($supplierInput);
        }
        if (!$supplier) {
            $supplierName = !empty($supplierInput) && !is_numeric($supplierInput) ? $supplierInput : 'Supplier Umum';
            $supplier = Supplier::firstOrCreate(
                ['supplier_name' => $supplierName],
                ['address' => '-', 'phone_number' => '-']
            );
        }

        // 3. Handle Category (SMART AUTO-CREATE DENGAN SLUG)
        $categoryInput = isset($row['category_id']) ? trim($row['category_id']) : null;
        $category = null;
        
        if (!empty($categoryInput)) {
            if (is_numeric($categoryInput)) {
                $category = Category::find($categoryInput);
            }
            
            if (!$category) {
                $category = Category::where('name', $categoryInput)->first();
                if (!$category) {
                    $slug = Str::slug($categoryInput);
                    $count = Category::where('slug', 'LIKE', "{$slug}%")->withTrashed()->count();
                    $finalSlug = $count ? "{$slug}-{$count}" : $slug;

                    $category = Category::create([
                        'name' => $categoryInput,
                        'slug' => $finalSlug,
                        'is_active' => true,
                    ]);
                }
            }
        }

        // 4. Handle Brand (SAMA DENGAN LOGIKA UNIT/KATEGORI)
        $brandInput = isset($row['brand_id']) ? trim($row['brand_id']) : null;
        $brand = null;

        if (!empty($brandInput)) {
            if (is_numeric($brandInput)) {
                $brand = Brand::find($brandInput);
            }
            
            if (!$brand) {
                $brand = Brand::where('name', $brandInput)->first();
                if (!$brand) {
                    $brand = Brand::create([
                        'name' => $brandInput,
                        'is_active' => true,
                    ]);
                }
            }
        }

        // 5. Handle Product Code & Cek Keberadaan Produk (MENCEGAH DUPLIKASI)
        $rawProductCode = isset($row['product_code']) ? trim($row['product_code']) : '';
        $existingProduct = null;

        if (!empty($rawProductCode)) {
            $existingProduct = Product::where('product_code', $rawProductCode)->first();
            $productCode = $rawProductCode;
        } else {
            $existingProduct = Product::where('product_name', $productName)->first();
            if ($existingProduct) {
                $productCode = $existingProduct->product_code;
            } else {
                $productCode = $this->generateSmartProductCode($productName);
            }
        }

        $purchasePrice = isset($row['purchase_price']) ? (float) $row['purchase_price'] : 0;
        $sellingPrice  = isset($row['selling_price']) ? (float) $row['selling_price'] : 0;
        $stockQuantity = isset($row['stock_quantity']) ? (float) $row['stock_quantity'] : 0;
        $reorderPoint  = isset($row['reorder_point']) ? (float) $row['reorder_point'] : 0;

        $hasIsActiveInRow = array_key_exists('is_active', $row) && $row['is_active'] !== null && $row['is_active'] !== '';
        $isActive = true;
        if ($hasIsActiveInRow) {
            $rawVal = $row['is_active'];
            if ($rawVal === false || $rawVal === 0 || $rawVal === '0' || $rawVal === 0.0) {
                $isActive = false;
            } else {
                $val = strtolower(trim((string) $rawVal));
                if (in_array($val, ['no', '0', 'false', 'tidak', 'nonaktif', 'non-aktif', 'off', 'inaktif', 'disabled', '0.0', 'n'])) {
                    $isActive = false;
                }
            }
        }

        // 6. Identifikasi Cabang Peng-import (Untuk memasukkan stok)
        $user = Auth::user();
        $branchId = $user && $user->branch_id ? $user->branch_id : (Branch::where('is_hq', true)->first()->id ?? null);

        if ($existingProduct) {
            // JIKA UPDATE: HANYA UPDATE DATA MASTER
            $existingProduct->update([
                'product_name'   => $productName,
                'supplier_id'    => $supplier->supplier_id,
                'unit_id'        => $unit->unit_id,
                'category_id'    => $category ? $category->category_id : $existingProduct->category_id,
                'brand_id'       => $brand ? $brand->brand_id : $existingProduct->brand_id, // Update Merek
                'description'    => $row['description'] ?? $existingProduct->description,
                'reorder_point'  => isset($row['reorder_point']) ? $reorderPoint : $existingProduct->reorder_point,
                'is_active'      => $hasIsActiveInRow ? $isActive : $existingProduct->is_active,
            ]);

            // Sinkronkan supplier ke tabel product_suppliers
            $this->syncProductSupplier($existingProduct, $supplier->supplier_id, $purchasePrice);

            // Jika ada cabang, update harga jual di cabang tersebut, TAPI BIARKAN STOK & HPP LAMA
            if ($branchId) {
                $stockRecord = ProductStock::firstOrCreate(
                    ['product_id' => $existingProduct->product_id, 'branch_id' => $branchId],
                    ['stock_quantity' => 0, 'average_cost' => $purchasePrice, 'purchase_price' => $purchasePrice]
                );
                $stockRecord->update([
                    'selling_price' => $sellingPrice,
                    'purchase_price' => $purchasePrice
                ]);
            }
            
            return $existingProduct;
        } else {
            // Generate unique slug
            $baseSlug = Str::slug($productName);
            if (empty($baseSlug)) {
                $baseSlug = 'product-' . strtolower(Str::random(6));
            }
            $finalSlug = $baseSlug;
            $slugCounter = 1;
            while (Product::where('slug', $finalSlug)->withTrashed()->exists()) {
                $finalSlug = substr($baseSlug, 0, 200) . '-' . $slugCounter;
                $slugCounter++;
            }

            // JIKA BARU: BUAT MASTER PRODUK
            $newProduct = Product::create([
                'product_code'     => $productCode,
                'product_name'     => $productName,
                'slug'             => $finalSlug,
                'supplier_id'      => $supplier->supplier_id,
                'unit_id'          => $unit->unit_id,
                'category_id'      => $category ? $category->category_id : null, 
                'brand_id'         => $brand ? $brand->brand_id : null,
                'description'      => $row['description'] ?? null,
                'is_active'        => $hasIsActiveInRow ? $isActive : true,
                'is_published_web' => true,
                'is_featured'      => false,
                'rating_avg'       => isset($row['rating_avg']) && $row['rating_avg'] !== '' ? (float) $row['rating_avg'] : 0.00,
                'rating_count'     => isset($row['rating_count']) && $row['rating_count'] !== '' ? (int) $row['rating_count'] : 0,
                'reorder_point'    => $reorderPoint,
                'weight_gram'      => isset($row['weight_gram']) ? (int) $row['weight_gram'] : 0,
            ]);

            // Sinkronkan supplier ke tabel product_suppliers
            $this->syncProductSupplier($newProduct, $supplier->supplier_id, $purchasePrice);

            // BUAT RECORD STOK UNTUK CABANG INI
            if ($branchId) {
                ProductStock::create([
                    'product_id'     => $newProduct->product_id,
                    'branch_id'      => $branchId,
                    'stock_quantity' => $stockQuantity,
                    'purchase_price' => $purchasePrice,
                    'selling_price'  => $sellingPrice,
                    'average_cost'   => $purchasePrice,
                ]);
            }

            return $newProduct;
        }
    }

    /**
     * SINKRONISASI RELASI MANY-TO-MANY SUPPLIER
     */
    private function syncProductSupplier(Product $product, $supplierId, $purchasePrice)
    {
        if (empty($supplierId)) {
            return;
        }

        $existingPrimary = \App\Models\ProductSupplier::where('product_id', $product->product_id)
            ->where('is_primary', true)
            ->first();

        if ($existingPrimary) {
            if ((string) $existingPrimary->supplier_id !== (string) $supplierId) {
                // Supplier utama berubah: non-primary yang lama
                $existingPrimary->update(['is_primary' => false]);

                $newEntry = \App\Models\ProductSupplier::where('product_id', $product->product_id)
                    ->where('supplier_id', $supplierId)
                    ->first();

                if ($newEntry) {
                    $newEntry->update([
                        'is_primary' => true,
                        'is_active' => true,
                        'purchase_price' => $purchasePrice > 0 ? $purchasePrice : $newEntry->purchase_price
                    ]);
                } else {
                    \App\Models\ProductSupplier::create([
                        'product_id'  => $product->product_id,
                        'supplier_id' => $supplierId,
                        'is_primary'  => true,
                        'is_active'   => true,
                        'is_taxable'  => false,
                        'purchase_price' => $purchasePrice > 0 ? $purchasePrice : null,
                    ]);
                }
            } else {
                // Supplier utama sama, update purchase_price jika ada yang baru
                $existingPrimary->update([
                    'purchase_price' => $purchasePrice > 0 ? $purchasePrice : $existingPrimary->purchase_price
                ]);
            }
        } else {
            // Belum ada entri primary sama sekali -> buat baru
            $existingLink = \App\Models\ProductSupplier::where('product_id', $product->product_id)
                ->where('supplier_id', $supplierId)
                ->first();

            if ($existingLink) {
                $existingLink->update([
                    'is_primary' => true, 
                    'is_active' => true,
                    'purchase_price' => $purchasePrice > 0 ? $purchasePrice : $existingLink->purchase_price
                ]);
            } else {
                \App\Models\ProductSupplier::create([
                    'product_id'  => $product->product_id,
                    'supplier_id' => $supplierId,
                    'is_primary'  => true,
                    'is_active'   => true,
                    'is_taxable'  => false,
                    'purchase_price' => $purchasePrice > 0 ? $purchasePrice : null,
                ]);
            }
        }
    }

    /**
     * MESIN SMART PRODUCT CODE GENERATOR
     */
    private function generateSmartProductCode($name)
    {
        $cleanName = preg_replace('/[^A-Za-z0-9\s\-]/', '', strtoupper($name));
        $words = explode(' ', preg_replace('!\s+!', ' ', $cleanName));

        $codeParts = [];
        foreach ($words as $index => $word) {
            if (empty($word)) continue;

            if ($index < 2) {
                $codeParts[] = substr($word, 0, 10);
            } elseif (preg_match('/[0-9]/', $word)) {
                $codeParts[] = $word;
            } elseif (strlen($word) <= 2) {
                $codeParts[] = $word;
            } else {
                $codeParts[] = substr($word, 0, 1);
            }
        }

        $baseCode = implode('-', $codeParts);
        $baseCode = substr($baseCode, 0, 40);
        $baseCode = trim($baseCode, '-');

        if (empty($baseCode)) {
            $baseCode = 'PRD-' . strtoupper(Str::random(6));
        }

        $finalCode = $baseCode;
        $counter = 1;
        while (Product::where('product_code', $finalCode)->withTrashed()->exists()) {
            $finalCode = substr($baseCode, 0, 35) . '-' . $counter;
            $counter++;
        }

        return $finalCode;
    }
}
