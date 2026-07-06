<script setup>
import { Landmark, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Dokumen ujung tombak perusahaan untuk penagihan ke pelanggan. Status berjalan mulai dari <b>Draft -> Unpaid -> Partially Paid -> Paid</b>.</p>
        
        <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-lg border border-emerald-200 dark:border-emerald-800/50">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5 mb-2">
                <Landmark :size="16" /> Mesin Jurnal Otomatis (Saat Dikonfirmasi)
            </h5>
            <p class="text-emerald-700 dark:text-emerald-300 text-xs mb-2">Begitu Anda mengonfirmasi Invoice, robot akuntansi di latar belakang otomatis memposting 4-5 baris jurnal sekaligus berdasarkan HPP saat itu:</p>
            <div class="bg-white/60 dark:bg-gray-900/50 p-2.5 rounded border border-emerald-100 dark:border-emerald-800 text-[11px] font-mono space-y-1">
                <div class="text-blue-700 dark:text-blue-400">Debit &nbsp;(+): Piutang Usaha (Total Tagihan)</div>
                <div class="text-blue-700 dark:text-blue-400">Debit &nbsp;(+): Harga Pokok Penjualan (Total HPP)</div>
                <div class="text-green-700 dark:text-green-400 ml-4">Kredit (-): Pendapatan Penjualan</div>
                <div class="text-green-700 dark:text-green-400 ml-4">Kredit (-): Persediaan Barang Dagang (Stok Hilang)</div>
                <div class="text-green-700 dark:text-green-400 ml-4">Kredit (-): Pajak Keluaran (Jika PPN diterapkan)</div>
            </div>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Syarat Pembatalan (Cancel)
            </h5>
            <p class="text-red-700 dark:text-red-300 text-xs">Untuk menjaga validitas audit, Invoice yang sudah dikonfirmasi hanya bisa dibatalkan JIKA: <b>Belum ada sepeserpun pembayaran masuk</b> dan <b>Belum ada riwayat Retur/Koreksi</b>. Jika syarat terpenuhi, membatalkan Invoice akan membuat stok kembali ke gudang dan sistem otomatis meracik Jurnal Pembalik (Reversal).</p>
        </div>
    </div>
</template>

