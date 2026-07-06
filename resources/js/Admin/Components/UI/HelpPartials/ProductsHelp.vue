<script setup>
import { Network, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Pusat definisi entitas barang dagangan sebelum digunakan pada siklus transaksi (PO, SO, Invoice).</p>
        
        <div class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg border border-purple-200 dark:border-purple-800/50 space-y-3">
            <h5 class="font-bold text-purple-800 dark:text-purple-400 flex items-center gap-1.5">
                <Network :size="16" /> Arsitektur Stok Multi-Cabang
            </h5>
            <p class="text-purple-700 dark:text-purple-300 text-xs">Sistem ini memisahkan data stok berdasarkan cabang (Branch). Jika Anda Superadmin, Anda melihat konsolidasi. Jika Anda Admin Cabang, Anda hanya melihat stok gudang Anda.</p>
            <ul class="list-disc list-inside text-purple-800 dark:text-purple-300 text-xs space-y-1">
                <li><b>Stok & Harga Dinamis:</b> Harga jual barang yang sama bisa berbeda antara Cabang Jakarta dan Surabaya.</li>
                <li><b>HPP (Harga Pokok) Pintar:</b> Dihitung otomatis per cabang menggunakan metode <i>Moving Average</i> setiap kali ada penerimaan barang baru dari Supplier atau Transfer antar Cabang.</li>
            </ul>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Dilarang Ubah Stok Manual
            </h5>
            <p class="text-red-700 dark:text-red-300 text-xs">Anda tidak akan menemukan form untuk mengedit angka kuantitas stok di sini! Ini adalah fitur keamanan sistem. Untuk mengubah stok, Anda WAJIB menggunakan modul <b>Stok Opname</b>, <b>Pembelian</b>, atau <b>Mutasi</b> agar tercipta jejak audit dan Jurnal Akuntansi yang valid.</p>
        </div>
    </div>
</template>

