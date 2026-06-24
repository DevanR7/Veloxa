<script setup>
import { CheckCircle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Mekanisme pencocokan antara uang riil di "Buku Bank" (Rekening Koran) dengan pencatatan akuntansi di "Buku Sistem" (Aplikasi) untuk mencari transaksi fiktif atau yang terlewat.</p>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-green-600 dark:text-green-400 text-base mb-2 flex items-center gap-2">
                <CheckCircle :size="18" /> Syarat Persetujuan
            </h4>
            <div class="bg-green-50 dark:bg-green-900/20 p-3 rounded-lg border border-green-100 dark:border-green-800 text-xs">
                Anda harus memasukkan Saldo Akhir Rekening Koran secara akurat. Rekonsiliasi baru bisa di-Approve (Diselesaikan) jika nilai <b>"Difference (Selisih)" = Rp 0</b>.
            </div>
        </div>
    </div>
</template>
