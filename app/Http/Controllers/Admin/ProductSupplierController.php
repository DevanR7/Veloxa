<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSupplier;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ProductSupplierController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:edit-products'),
        ];
    }
    /**
     * Tambahkan supplier baru ke dalam katalog produk.
     */
    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id'            => 'required|exists:suppliers,supplier_id',
            'is_primary'             => 'boolean',
            'is_taxable'             => 'boolean',
            'is_active'              => 'boolean',
            'supplier_product_code'  => 'nullable|string|max:50',
            'supplier_product_name'  => 'nullable|string|max:200',
            'purchase_price'         => 'nullable|numeric|min:0',
            'minimum_order_qty'      => 'nullable|numeric|min:0',
            'lead_time_days'         => 'nullable|integer|min:0',
            'notes'                  => 'nullable|string',
        ]);

        // Cek apakah relasi sudah ada
        $exists = ProductSupplier::where('product_id', $product->product_id)
            ->where('supplier_id', $validated['supplier_id'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'Supplier ini sudah terdaftar untuk produk tersebut.');
        }

        DB::beginTransaction();
        try {
            $isPrimary = (bool) ($validated['is_primary'] ?? false);

            // Jika ini adalah entri pertama, jadikan primary secara otomatis
            $hasAny = ProductSupplier::where('product_id', $product->product_id)->exists();
            if (!$hasAny) {
                $isPrimary = true;
            }

            $productSupplier = ProductSupplier::create([
                'product_id'             => $product->product_id,
                'supplier_id'            => $validated['supplier_id'],
                'is_primary'             => $isPrimary,
                'is_taxable'             => (bool) ($validated['is_taxable'] ?? false),
                'is_active'              => (bool) ($validated['is_active'] ?? true),
                'supplier_product_code'  => $validated['supplier_product_code'] ?? null,
                'supplier_product_name'  => $validated['supplier_product_name'] ?? null,
                'purchase_price'         => $validated['purchase_price'] ?? null,
                'minimum_order_qty'      => $validated['minimum_order_qty'] ?? null,
                'lead_time_days'         => $validated['lead_time_days'] ?? null,
                'notes'                  => $validated['notes'] ?? null,
            ]);

            // Jika set sebagai primary, sinkronkan ke kolom supplier_id di tabel products
            if ($isPrimary) {
                $this->syncPrimarySupplier($product, $validated['supplier_id']);
            }

            DB::commit();
            return back()->with('success', 'Supplier berhasil ditambahkan ke katalog produk.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menambahkan supplier: ' . $e->getMessage());
        }
    }

    /**
     * Update data relasi product-supplier.
     */
    public function update(Request $request, Product $product, ProductSupplier $productSupplier): RedirectResponse
    {
        // Pastikan productSupplier memang milik produk ini
        if ($productSupplier->product_id !== $product->product_id) {
            abort(403, 'Akses ditolak.');
        }

        $validated = $request->validate([
            'is_primary'             => 'boolean',
            'is_taxable'             => 'boolean',
            'is_active'              => 'boolean',
            'supplier_product_code'  => 'nullable|string|max:50',
            'supplier_product_name'  => 'nullable|string|max:200',
            'purchase_price'         => 'nullable|numeric|min:0',
            'minimum_order_qty'      => 'nullable|numeric|min:0',
            'lead_time_days'         => 'nullable|integer|min:0',
            'notes'                  => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $isPrimary = (bool) ($validated['is_primary'] ?? $productSupplier->is_primary);

            $productSupplier->update([
                'is_primary'             => $isPrimary,
                'is_taxable'             => (bool) ($validated['is_taxable'] ?? $productSupplier->is_taxable),
                'is_active'              => (bool) ($validated['is_active'] ?? $productSupplier->is_active),
                'supplier_product_code'  => $validated['supplier_product_code'] ?? null,
                'supplier_product_name'  => $validated['supplier_product_name'] ?? null,
                'purchase_price'         => $validated['purchase_price'] ?? null,
                'minimum_order_qty'      => $validated['minimum_order_qty'] ?? null,
                'lead_time_days'         => $validated['lead_time_days'] ?? null,
                'notes'                  => $validated['notes'] ?? null,
            ]);

            if ($isPrimary) {
                $this->syncPrimarySupplier($product, $productSupplier->supplier_id);
            }

            DB::commit();
            return back()->with('success', 'Data supplier produk berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui: ' . $e->getMessage());
        }
    }

    /**
     * Hapus supplier dari katalog produk.
     */
    public function destroy(Product $product, ProductSupplier $productSupplier): RedirectResponse
    {
        if ($productSupplier->product_id !== $product->product_id) {
            abort(403, 'Akses ditolak.');
        }

        if ($productSupplier->is_primary) {
            return back()->with('error', 'Tidak dapat menghapus Supplier Utama. Jadikan supplier lain sebagai utama terlebih dahulu.');
        }

        $productSupplier->delete();
        return back()->with('success', 'Supplier berhasil dihapus dari katalog produk.');
    }

    /**
     * Set supplier ini sebagai supplier utama (primary) untuk produk.
     */
    public function setPrimary(Product $product, ProductSupplier $productSupplier): RedirectResponse
    {
        if ($productSupplier->product_id !== $product->product_id) {
            abort(403, 'Akses ditolak.');
        }

        DB::beginTransaction();
        try {
            // Reset semua is_primary ke false untuk produk ini
            ProductSupplier::where('product_id', $product->product_id)
                ->update(['is_primary' => false]);

            // Set yang dipilih menjadi primary
            $productSupplier->update(['is_primary' => true]);

            // Sinkronkan ke kolom supplier_id di tabel products
            $this->syncPrimarySupplier($product, $productSupplier->supplier_id);

            DB::commit();
            return back()->with('success', 'Supplier utama berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    /**
     * Helper: sinkronkan supplier_id utama ke tabel products.
     * Memastikan products.supplier_id selalu konsisten dengan is_primary.
     */
    private function syncPrimarySupplier(Product $product, int $supplierId): void
    {
        // Reset semua is_primary lain untuk produk ini
        ProductSupplier::where('product_id', $product->product_id)
            ->where('supplier_id', '!=', $supplierId)
            ->update(['is_primary' => false]);

        // Update kolom products.supplier_id
        $product->update(['supplier_id' => $supplierId]);
    }
}
