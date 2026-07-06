<script setup>
import { SlidersHorizontal, NotebookPen } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Fitur penyelamat nyawa! Digunakan untuk merevisi/mengoreksi Invoice yang <b>sudah terlanjur Final/Posted</b> tanpa harus menghapusnya. Menghasilkan Nota Debit/Kredit.</p>
        
        <div class="grid grid-cols-1 gap-4 mt-2">
            <div class="bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-lg border border-indigo-200 dark:border-indigo-800/50">
                <h5 class="font-bold text-indigo-800 dark:text-indigo-400 flex items-center gap-1.5 mb-2">
                    <SlidersHorizontal :size="16" /> Mode Otomatis (Rekomendasi)
                </h5>
                <p class="text-indigo-700 dark:text-indigo-300 text-xs">Anda cukup mengedit form Qty atau Harga yang salah. Sistem akan berhitung secara ajaib:<br>1. Menarik/Menambah stok di gudang jika Qty diubah.<br>2. Menghitung selisih uang.<br>3. Menerbitkan Jurnal Debit/Kredit atas selisihnya saja.</p>
            </div>
            
            <div class="bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg border border-teal-200 dark:border-teal-800/50">
                <h5 class="font-bold text-teal-800 dark:text-teal-400 flex items-center gap-1.5 mb-2">
                    <NotebookPen :size="16" /> Mode Manual
                </h5>
                <p class="text-teal-700 dark:text-teal-300 text-xs">Murni operasi finansial. Hanya menambah/mengurangi nominal tagihan akhir <b>tanpa</b> merubah wujud fisik stok barang (Contoh penggunaan: Menambahkan tagihan biaya ongkos kirim susulan, atau memberikan potongan kompensasi keterlambatan layanan).</p>
            </div>
        </div>
    </div>
</template>

