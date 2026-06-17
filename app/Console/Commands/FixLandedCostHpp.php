<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\ProductStock;

class FixLandedCostHpp extends Command
{
    protected $signature = 'erp:fix-hpp';
    protected $description = 'Mengkalkulasi ulang HPP secara paksa berdasarkan Landed Cost dari PO terakhir (V2).';

    public function handle()
    {
        $this->warn('Memulai Operasi Perbaikan HPP Landed Cost (V2)...');
        
        if (!$this->confirm('Apakah Anda sudah mem-backup database Production?')) {
            $this->error('Operasi dibatalkan.');
            return;
        }

        $stocks = ProductStock::with('product')->get();
        $totalSelisih = 0;
        $barisDiperbaiki = 0;

        $bar = $this->output->createProgressBar(count($stocks));
        $bar->start();

        DB::beginTransaction();
        try {
            foreach ($stocks as $stock) {
                // 1. Cari PO TERAKHIR yang sudah "Completed" (Diterima) untuk produk ini
                // FIX: Sengaja HAPUS filter branch_id agar PO dari Pusat (Null) tetap terbaca!
                $lastPoItem = DB::table('purchase_order_items')
                    ->join('purchase_orders', 'purchase_order_items.po_id', '=', 'purchase_orders.po_id')
                    ->where('purchase_order_items.product_id', $stock->product_id)
                    ->where('purchase_orders.status', 'completed')
                    ->orderBy('purchase_orders.order_date', 'desc')
                    ->orderBy('purchase_orders.po_id', 'desc')
                    ->select(
                        'purchase_orders.subtotal as po_subtotal', 
                        'purchase_orders.grand_total as po_grand_total', 
                        'purchase_order_items.subtotal as item_subtotal', 
                        'purchase_order_items.quantity',
                        'purchase_orders.po_number'
                    )
                    ->first();

                if ($lastPoItem && $lastPoItem->quantity > 0) {
                    
                    // 2. Harga Beli Bersih (Setelah Diskon) -> Contoh: 20.352,2
                    $netItemPrice = $lastPoItem->item_subtotal / $lastPoItem->quantity;
                    
                    // 3. Rasio Pajak / Biaya Tambahan (Landed Cost Ratio) -> Contoh: 1.11
                    $landedRatio = $lastPoItem->po_subtotal > 0 ? ($lastPoItem->po_grand_total / $lastPoItem->po_subtotal) : 1;
                    
                    // 4. HPP Aktual Sebenarnya -> 20.352,2 x 1.11 = 22.590,942
                    $trueHpp = round($netItemPrice * $landedRatio, 4);
                    
                    $oldHpp = (float) $stock->average_cost;

                    // 5. Eksekusi Perubahan Jika Selisih Lebih dari Rp 1
                    if (abs($trueHpp - $oldHpp) > 1) {
                        if ($stock->stock_quantity > 0) {
                            $totalSelisih += ($trueHpp - $oldHpp) * $stock->stock_quantity;
                        }

                        // Tembakkan HPP baru ke Database!
                        $stock->update(['average_cost' => $trueHpp]);
                        $barisDiperbaiki++;
                    }
                }
                
                $bar->advance();
            }

            DB::commit();
            $bar->finish();
            
            $this->newLine(2);
            $this->info("Bulls-eye! {$barisDiperbaiki} produk telah dikalibrasi ulang ke HPP Landed Cost secara akurat.");
            
            if ($totalSelisih != 0) {
                $this->warn("Terdapat penyesuaian Nilai Total Persediaan Gudang sebesar: Rp " . number_format($totalSelisih, 2, ',', '.'));
            }

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("\nError: " . $e->getMessage());
        }
    }
}
