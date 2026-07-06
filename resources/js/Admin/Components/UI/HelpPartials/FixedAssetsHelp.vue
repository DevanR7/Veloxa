<script setup>
import { TrendingDown } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Tempat mendaftarkan dan memantau sisa umur inventaris operasional berumur panjang perusahaan Anda (Misal: Pembelian Tanah, Gedung Pabrik, Mesin Ekstrusi, Kendaraan Truk, Laptop Direksi).</p>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-indigo-600 dark:text-indigo-400 text-base mb-2 flex items-center gap-2">
                <TrendingDown :size="18" /> Otomatisasi Beban Penyusutan
            </h4>
            <div class="bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-lg border border-indigo-200 dark:border-indigo-800/50">
                <p class="text-indigo-700 dark:text-indigo-300 text-xs mb-2">Aset Anda dibeli hari ini, nilainya tidak akan sama di tahun depan. Aset Tetap tidak boleh dibiarkan menggelembung utuh di Neraca. Atur umur pakainya, dan robot sistem akan:</p>
                <ul class="list-disc list-inside text-indigo-800 dark:text-indigo-300 text-xs space-y-1.5">
                    <li>Mengkalkulasi secara algoritmik.</li>
                    <li>Membuat Jurnal <b>Beban Penyusutan (Depresiasi)</b> diam-diam setiap akhir bulan.</li>
                    <li>Menggerus Nilai Buku aset sedikit demi sedikit hingga menyentuh Nilai Sisa (Salvage Value) di akhir umurnya.</li>
                </ul>
            </div>
            <div class="mt-4 bg-gray-50 dark:bg-gray-900/30 p-4 rounded-lg border border-gray-200 dark:border-gray-800">
                <h4 class="font-bold text-gray-700 dark:text-gray-300 text-sm mb-2 flex items-center gap-2">
                    Fitur Baru
                </h4>
                <ul class="list-disc list-inside text-gray-600 dark:text-gray-400 text-xs space-y-1.5">
                    <li><b>Sistem Draft</b>: Anda bisa menyusun draft aset tanpa mempostingnya ke laporan keuangan (Jurnal). Jurnal baru akan terbentuk jika aset berstatus Aktif.</li>
                    <li><b>Penomoran Otomatis & Gapless</b>: Dokumen akan otomatis menggunakan format <code>FA-YYMM-0001</code>. Jika sebuah aset dibatalkan (void), urutan nomor tersebut tidak akan hangus (gapless), sehingga mencegah hilangnya jejak dokumen (Audit Trail).</li>
                </ul>
            </div>
        </div>
    </div>
</template>

