<script setup>
import { ClipboardCheck, Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Modul ini merupakan rekapitulasi data kehadiran atau log presensi seluruh pegawai. Admin dapat melihat histori jam check-in, jam check-out, serta status keterlambatan masing-masing staf.</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Fitur Utama</h5>
            <ul class="space-y-3 text-xs">
                <li class="flex items-start gap-2">
                    <ClipboardCheck class="text-emerald-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Pemantauan Kehadiran:</b> Melihat detail log presensi setiap pegawai termasuk lokasi atau catatan tambahan, serta melakukan penyesuaian manual jika diperlukan.</span>
                </li>
            </ul>
        </div>
    </div>
</template>

