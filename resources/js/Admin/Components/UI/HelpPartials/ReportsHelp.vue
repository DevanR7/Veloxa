<script setup>
import { LineChart, BookOpen, SlidersHorizontal, Package } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Menara pantau Anda. Semua data ribuan lembar dokumen yang telah diinput di bawah disuling menjadi angka-angka krusial yang siap diekspor dalam format cetak standar ISO.</p>
        
        <div class="mt-4 grid grid-cols-1 gap-3 text-xs">
            <div class="p-3.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg shadow-sm flex items-start">
                <LineChart :size="16" class="text-blue-500 mr-3 mt-0.5 shrink-0" />
                <div>
                    <span class="font-bold text-gray-900 dark:text-white block">Finansial (Laba Rugi, Neraca, Arus Kas)</span>
                    <span class="text-xs text-gray-500 mt-1 block">Overview kinerja untung/rugi, kekayaan bersih, dan pelacakan uang kas murni.</span>
                </div>
            </div>
            <div class="p-3.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg shadow-sm flex items-start">
                <BookOpen :size="16" class="text-indigo-500 mr-3 mt-0.5 shrink-0" />
                <div>
                    <span class="font-bold text-gray-900 dark:text-white block">General Ledger (Buku Besar)</span>
                    <span class="text-xs text-gray-500 mt-1 block">Buku suci audit. Menyajikan jejak rinci kronologis setiap baris debit/kredit per masing-masing akun.</span>
                </div>
            </div>
            <div class="p-3.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg shadow-sm flex items-start">
                <SlidersHorizontal :size="16" class="text-amber-500 mr-3 mt-0.5 shrink-0" />
                <div>
                    <span class="font-bold text-gray-900 dark:text-white block">Aging Schedule (Umur Hutang/Piutang)</span>
                    <span class="text-xs text-gray-500 mt-1 block">Laporan sadis pendeteksi klien bandel. Ketahui persis siapa yang menunggak bayar 30 hari, 60 hari, atau 90+ hari, lengkap dengan total uang nyangkutnya.</span>
                </div>
            </div>
            <div class="p-3.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-800 rounded-lg shadow-sm flex items-start">
                <Package :size="16" class="text-teal-500 mr-3 mt-0.5 shrink-0" />
                <div>
                    <span class="font-bold text-gray-900 dark:text-white block">Kartu Stok Gudang</span>
                    <span class="text-xs text-gray-500 mt-1 block">Lacak sejarah pergerakan kuantitas masuk/keluar (In/Out) per barang secara forensik, hari demi hari.</span>
                </div>
            </div>
        </div>
    </div>
</template>

