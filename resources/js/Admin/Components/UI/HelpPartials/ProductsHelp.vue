<script setup>
import { Network, AlertTriangle, Info, Archive } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Pusat definisi entitas barang dagangan sebelum digunakan pada siklus transaksi (PO, SO, Invoice).</p>
        
        <div class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg border border-purple-200 dark:border-purple-800/50 space-y-3">
            <h5 class="font-bold text-purple-800 dark:text-purple-400 flex items-center gap-1.5">
                <Network :size="16" /> Arsitektur Stok Multi-Cabang
            </h5>
            <p class="text-purple-700 dark:text-purple-300 text-xs">Sistem ini memisahkan data stok berdasarkan cabang (Branch). Jika Anda Administrator, Anda melihat konsolidasi. Jika Anda Admin Cabang, Anda hanya melihat stok gudang Anda.</p>
            <ul class="list-disc list-inside text-purple-800 dark:text-purple-300 text-xs space-y-1">
                <li><b>Stok & Harga Dinamis:</b> Harga jual barang yang sama bisa berbeda antara Cabang Jakarta dan Surabaya.</li>
                <li><b>HPP (Harga Pokok) Pintar:</b> Dihitung otomatis per cabang menggunakan metode <i>Moving Average</i> setiap kali ada penerimaan barang baru dari Supplier atau Transfer antar Cabang.</li>
            </ul>
        </div>

        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg border border-blue-200 dark:border-blue-800/50 space-y-2">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5">
                <Info :size="16" /> Edit Stok vs. Reorder Point
            </h5>
            <p class="text-blue-700 dark:text-blue-300 text-xs">Pahami perbedaan antara Stok Fisik dan Batas Minimum Pemesanan (Reorder Point):</p>
            <ul class="list-disc list-inside text-blue-800 dark:text-blue-300 text-xs space-y-1">
                <li><b>Stok Fisik (Kuantitas Stok):</b> Jumlah riil barang di gudang. Tidak bisa diedit langsung saat edit produk demi keandalan laporan keuangan.</li>
                <li><b>Reorder Point (Batas Minimum):</b> Konfigurasi batas stok minimum untuk memicu pengadaan ulang. Boleh diedit kapan saja karena tidak memengaruhi nilai keuangan/stok fisik.</li>
            </ul>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Dilarang Ubah Stok Manual
            </h5>
            <p class="text-red-700 dark:text-red-300 text-xs">Anda tidak akan menemukan form untuk mengedit angka kuantitas stok di sini! Ini adalah fitur keamanan sistem. Untuk mengubah stok, Anda WAJIB menggunakan modul <b>Stok Opname</b>, <b>Pembelian</b>, atau <b>Mutasi</b> agar tercipta jejak audit dan Jurnal Akuntansi yang valid.</p>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Archive :size="16" /> Aturan Pengarsipan Produk
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs">Produk tidak dapat diarsipkan jika masih memiliki <b>stok fisik (stok > 0)</b> atau sedang dalam <b>transaksi aktif (Invoice/PO yang belum selesai)</b>. Hal ini bertujuan mencegah munculnya <i>ghost stock</i> (stok siluman) yang tidak dapat dilacak secara akuntansi.</p>
        </div>
    </div>
</template>

