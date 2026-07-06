<script setup>
import { Info, X, CheckCircle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Buku catatan pesanan awal (Booking/PO Klien) sebelum dicetak menjadi tagihan pasti (Invoice).</p>
        
        <div class="bg-gray-100 dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5 mb-2">
                <Info :size="16" /> Karakteristik SO di Sistem Ini
            </h5>
            <ul class="space-y-2 text-xs font-mono">
                <li class="flex items-center gap-2 text-gray-500"><X class="text-red-500" :size="14" /> Memotong Stok Fisik Gudang</li>
                <li class="flex items-center gap-2 text-gray-500"><X class="text-red-500" :size="14" /> Membentuk Jurnal Akuntansi</li>
                <li class="flex items-center gap-2 text-green-700 dark:text-green-400 font-bold"><CheckCircle class="text-green-500" :size="14" /> Murni Pencatatan Draft Internal</li>
            </ul>
            <p class="mt-3 text-xs text-gray-600 dark:text-gray-400"><b>Mengapa demikian?</b> Stok fisik dan Jurnal Pendapatan <b>baru akan tereksekusi secara sah</b> ketika Anda mengonversi Sales Order ini menjadi dokumen Invoice yang dikonfirmasi.</p>
        </div>
    </div>
</template>

