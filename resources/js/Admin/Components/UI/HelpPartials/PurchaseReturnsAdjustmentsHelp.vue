<script setup>
import { Settings } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Modul pemadam kebakaran. Gunakan jika faktur tagihan asli dari Supplier ternyata beda harga/qty dengan PO sistem yang sudah terlanjur berstatus "Completed", atau jika ada barang cacat yang harus diretur kembali ke pabrik.</p>
        
        <div class="bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-lg border border-indigo-200 dark:border-indigo-800/50">
            <h5 class="font-bold text-indigo-800 dark:text-indigo-400 flex items-center gap-1.5 mb-1.5">
                <Settings :size="16" /> Kecerdasan Penyesuaian
            </h5>
            <p class="text-indigo-700 dark:text-indigo-300 text-xs">Anda tak perlu pusing memikirkan akuntansi. Sistem akan otomatis menghitung selisih harga/stok, mencabut atau menyuntikkan barang ke gudang secara paksa, dan memposting Jurnal Tambah/Kurang Hutang ke Supplier.</p>
        </div>
    </div>
</template>

