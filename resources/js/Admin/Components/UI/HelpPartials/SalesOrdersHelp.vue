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

        <div class="bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-lg border border-indigo-200 dark:border-indigo-800">
            <h5 class="font-bold text-indigo-800 dark:text-indigo-300 flex items-center gap-1.5 mb-2">
                <Info :size="16" /> Mekanisme Omset & Split Komisi Sales
            </h5>
            <p class="text-xs text-indigo-700 dark:text-indigo-400 mb-2 leading-relaxed">
                Sistem kini mendukung atribusi ganda untuk pencatatan 2 (dua) pihak sales dalam satu transaksi, yaitu <b>Sales Utama (Primary)</b> dan <b>Sales Melayani (Serving)</b>.
            </p>
            <ul class="space-y-1.5 text-xs text-indigo-700 dark:text-indigo-400 list-disc list-inside ml-1">
                <li>Total persentase komisi antara Sales Utama dan Melayani <b>wajib bernilai total 100%</b> (otomatis dihitung).</li>
                <li>Statistik performa Omset/Penjualan di modul <b>Dashboard (Command Center)</b> tidak lagi dihitung 100% ke satu pihak. Sistem secara cerdas akan membagi nilai transaksi secara proporsional berdasarkan persentase komisi masing-masing Sales.</li>
            </ul>
        </div>
    </div>
</template>

