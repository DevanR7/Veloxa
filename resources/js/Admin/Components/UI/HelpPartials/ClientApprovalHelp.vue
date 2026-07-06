<script setup>
import { Package } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Di sinilah Anda menjadi "Hakim" atas segala aktivitas mandiri pelanggan. Filter dan periksa pesanan (SO) atau permintaan pembatalan/revisi yang diajukan mereka lewat Portal Online.</p>
        
        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Package :size="16" /> Fitur Verifikasi Stok Otomatis
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs">Jika klien meminta menambah Qty barang di pesanan mereka, jangan khawatir kebobolan! Saat Anda menekan tombol "Approve", sistem otomatis mengecek brankas stok cabang. Jika stok kurang walau hanya 1 pcs, sistem menolak persetujuan tersebut agar janji ke klien tidak meleset.</p>
        </div>
    </div>
</template>

