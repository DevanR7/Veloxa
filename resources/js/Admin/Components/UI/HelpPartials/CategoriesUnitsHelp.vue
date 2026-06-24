<script setup>
import { AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Kelompokkan produk dan tentukan satuan ukurnya (Pcs, Dus, Liter) agar seragam dan rapi dalam pembuatan dokumen faktur.</p>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-orange-600 dark:text-orange-400 text-base mb-2 flex items-center gap-2">
                <AlertTriangle :size="18" /> Hapus Data
            </h4>
            <p>Kategori atau Satuan yang sudah terikat dengan Produk aktif (atau arsip) <b>tidak bisa dihapus permanen</b> untuk menjaga integritas data. Anda cukup me-nonaktifkannya saja.</p>
        </div>
    </div>
</template>
