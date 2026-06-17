<?php

/**
 * ==========================================================
 * GLOBAL HELPER TROIS DINAMIKA
 * Berisi fungsi-fungsi PHP yang bisa diakses dari mana saja
 * (Blade, Controller, Model, dll)
 * ==========================================================
 */

if (!function_exists('formatRupiah')) {
    /**
     * Format angka ke format Rupiah (Rp 1.000.000)
     */
    function formatRupiah($value, $showPrefix = true)
    {
        // Pastikan nilai berupa angka (menghindari error jika null)
        $value = floatval($value);
        
        $formatted = number_format($value, 0, ',', '.');
        return $showPrefix ? 'Rp ' . $formatted : $formatted;
    }
}

if (!function_exists('formatAngka')) {
    /**
     * Format angka standar dengan titik pemisah ribuan (1.000.000)
     */
    function formatAngka($value)
    {
        $value = floatval($value);
        return number_format($value, 0, ',', '.');
    }
}

if (!function_exists('getStockRecord')) {
    function getStockRecord($productId, $lockForUpdate = false, $explicitBranchId = null) {
        $sourceBranchId = null;

        if ($explicitBranchId !== null) {
            $branch = \App\Models\Branch::find($explicitBranchId);
            $sourceBranchId = $branch ? ($branch->inventory_source_branch_id ?? $branch->id) : $explicitBranchId;
        } else {
            if (app()->runningInConsole() || !\Illuminate\Support\Facades\Auth::check()) {
                if ($explicitBranchId === null) {
                    \Illuminate\Support\Facades\Log::warning("getStockRecord dipanggil dari Job/Console TANPA branch_id untuk produk {$productId}. Fallback ke HQ.");
                    $hq = \App\Models\Branch::where('is_hq', true)->first();
                    $sourceBranchId = $hq ? $hq->id : null; 
                }
            } else {
                // Dijalankan oleh User dari Web
                $user = \Illuminate\Support\Facades\Auth::user();
                if ($user && $user->branch_id) {
                    $branch = \App\Models\Branch::find($user->branch_id);
                    $sourceBranchId = $branch->inventory_source_branch_id ?? $branch->id;
                } else {
                    $hq = \App\Models\Branch::where('is_hq', true)->first();
                    $sourceBranchId = $hq ? $hq->id : null; 
                }
            }
        }

        $query = \App\Models\ProductStock::where('product_id', $productId)
                    ->where('branch_id', $sourceBranchId);

        if ($lockForUpdate) $query->lockForUpdate();

        $stock = $query->first();

        if (!$stock && $sourceBranchId) {
            $product = \App\Models\Product::find($productId);
            $stock = \App\Models\ProductStock::create([
                'product_id'     => $productId,
                'branch_id'      => $sourceBranchId,
                'stock_quantity' => 0,
                'purchase_price' => $product->purchase_price ?? 0, 
                'selling_price'  => $product->selling_price ?? 0,
                'average_cost'   => $product->average_cost ?? 0, 
            ]);
        }

        return $stock;
    }
}
