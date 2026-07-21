<script setup>
import { FileSignature, AlertTriangle, Bell } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Modul untuk mencatat, memantau, dan mengelola riwayat kontrak kerja karyawan (PKWT / PKWTT). Sistem ini memantau masa berlaku dan nilai kompensasi dasar karyawan secara otomatis.</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Pengawasan & Alert Masa Berlaku</h5>
            <div class="text-xs text-gray-650 dark:text-gray-300 space-y-2">
                <p>Sistem memiliki scheduler otomatis yang berjalan harian untuk memeriksa kontrak-kontrak yang mendekati masa tenggang habis:</p>
                <ul class="list-disc pl-4 space-y-1">
                    <li><b>Notifikasi H-30:</b> Sistem akan memicu notifikasi peringatan di dashboard serta mengirimkan email pemberitahuan ke bagian HRD saat kontrak tersisa 30 hari lagi.</li>
                    <li><b>Pembaruan/Adendum:</b> Kontrak baru atau adendum harus segera ditambahkan di modul ini agar hak akses presensi dan gaji karyawan tetap berjalan normal.</li>
                </ul>
            </div>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Dampak Kontrak Habis
            </h5>
            <p class="text-red-700 dark:text-red-300 text-xs">Jika masa kontrak karyawan habis dan tidak diperpanjang, karyawan tidak akan bisa melakukan absen presensi mandiri dan nama mereka akan masuk ke daftar status Kontrak Kedaluwarsa secara otomatis.</p>
        </div>
    </div>
</template>
