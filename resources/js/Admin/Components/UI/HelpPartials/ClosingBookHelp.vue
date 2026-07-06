<script setup>
import { AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Ritual agung dan paling krusial bagi sebuah sistem Akuntansi di setiap malam pergantian tahun. Proses ini akan menyedot, mengunci, dan mengenolkan seluruh saldo dari gerbong akun PnL (Akun Pendapatan & Beban).</p>
        
        <div class="bg-red-50 dark:bg-red-900/20 p-5 rounded-lg border-2 border-red-200 dark:border-red-800 shadow-inner">
            <h5 class="font-black text-red-700 dark:text-red-400 flex items-center gap-2 mb-3">
                <AlertTriangle :size="20" /> EFEK DESTRUKTIF & PERMANEN
            </h5>
            <p class="text-red-800 dark:text-red-300 text-xs mb-3 font-medium">Jangan tekan tombol Tutup Buku jika audit dan lapor pajak Anda belum selesai! Saat pelatuk ditarik, ini yang terjadi:</p>
            <ul class="list-disc list-inside text-red-900 dark:text-red-200 text-xs space-y-2">
                <li>Seluruh selisih Laba Bersih yang terkumpul dalam satu tahun akan disedot paksa dan dipindahkan permanen ke dalam brankas akun Ekuitas <b>Laba Ditahan (Retained Earnings)</b>.</li>
                <li>Setelah buku digembok, <b>TIDAK ADA SATUPUN FITUR DI SISTEM INI</b> dengan penanggalan di tahun tersebut yang bisa diakses, diubah, atau dihapus untuk selama-lamanya. Data menjadi beton abadi.</li>
            </ul>
        </div>
    </div>
</template>

