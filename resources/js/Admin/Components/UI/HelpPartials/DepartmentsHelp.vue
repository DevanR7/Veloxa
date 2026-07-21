<script setup>
import { Building, Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Modul untuk mendefinisikan unit kerja atau Departemen (Divisi) di dalam struktur perusahaan Anda (seperti Keuangan, IT, HRD, Produksi, dll).</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Manfaat Struktur Departemen</h5>
            <ul class="space-y-2 text-xs text-gray-650 dark:text-gray-300">
                <li class="flex items-start gap-2">
                    <Building class="text-indigo-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Pengelompokan Analitik:</b> Mempermudah analisis efisiensi operasional dan pengelompokan biaya (Cost-Center) per divisi dalam laporan akuntansi manajerial.</span>
                </li>
                <li class="flex items-start gap-2">
                    <Building class="text-indigo-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Manajemen Kehadiran:</b> Digunakan sebagai filter cepat saat melihat rekap absensi harian dan bulanan oleh tim supervisor atau HRD.</span>
                </li>
            </ul>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Tips Penghapusan
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs">Untuk menjaga konsistensi database sejarah kepegawaian, pastikan tidak ada Karyawan atau Kontrak aktif yang masih tertaut pada Departemen sebelum Anda melakukan penghapusan.</p>
        </div>
    </div>
</template>
