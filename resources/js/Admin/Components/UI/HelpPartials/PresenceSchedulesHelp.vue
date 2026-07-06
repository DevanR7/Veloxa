<script setup>
import { CalendarClock, Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Halaman ini digunakan untuk mengatur jadwal presensi rutin pegawai. Anda dapat menentukan hari, jam masuk, dan jam keluar untuk setiap shift atau jadwal reguler perusahaan.</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Fitur Utama</h5>
            <ul class="space-y-3 text-xs">
                <li class="flex items-start gap-2">
                    <CalendarClock class="text-blue-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Pengaturan Shift:</b> Buat nama jadwal dan tentukan hari operasional serta jam masuk/keluar untuk mempermudah pemantauan kehadiran.</span>
                </li>
            </ul>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Tips Cerdas
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs">Pastikan Anda telah mengisi jadwal presensi dengan benar karena data jadwal ini akan menjadi acuan utama saat sistem membuat sesi presensi harian secara otomatis ataupun saat mengevaluasi status keterlambatan pegawai.</p>
        </div>
    </div>
</template>

