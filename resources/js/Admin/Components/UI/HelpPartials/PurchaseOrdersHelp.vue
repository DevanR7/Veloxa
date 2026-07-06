<script setup>
import { Store } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Dokumen sakti untuk kulakan/pemesanan barang ke Supplier. Pantau status alurnya dari <b>Draft -> Ordered -> Completed</b>.</p>
        
        <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-lg border border-emerald-200 dark:border-emerald-800/50">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5 mb-2">
                <Store :size="16" /> Anatomi Proses "Terima Barang"
            </h5>
            <p class="text-emerald-700 dark:text-emerald-300 text-xs mb-2">Tombol <b>Terima Barang</b> adalah pelatuk ajaib. Saat ditekan, 3 proses berat akuntansi terjadi dalam kedipan mata:</p>
            <ol class="list-decimal list-inside space-y-2 text-emerald-800 dark:text-emerald-300 text-xs pl-1">
                <li>Stok produk fisik di cabang tujuan divakum dan langsung bertambah.</li>
                <li><b>HPP Diacak Ulang (Moving Average):</b> Sistem mencari nilai tengah antara sisa stok lama dan stok baru untuk menentukan nilai HPP terbaru hari ini secara mutlak.</li>
                <li><b>Jurnal Terekam:</b> Debit: Persediaan Barang | Kredit: Hutang Usaha (AP).</li>
            </ol>
        </div>
    </div>
</template>

