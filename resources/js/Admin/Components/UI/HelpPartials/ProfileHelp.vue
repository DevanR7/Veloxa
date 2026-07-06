<script setup>
import { AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Kelola identitas, foto profil, dan tingkat keamanan akun Anda di sini. Pastikan email dan nomor telepon yang terdaftar selalu aktif untuk kebutuhan komunikasi internal.</p>
        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Zona Bahaya
            </h5>
            <p class="text-red-700 dark:text-red-300 text-xs">Jika Anda melakukan penghapusan akun permanen, seluruh sesi login di perangkat manapun akan terputus seketika. Nama Anda di histori transaksi lama akan tetap dipertahankan demi integritas audit.</p>
        </div>
    </div>
</template>

