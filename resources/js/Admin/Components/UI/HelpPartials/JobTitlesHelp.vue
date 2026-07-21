<script setup>
import { BadgeCheck, Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Modul untuk mengelola master data Jabatan dalam struktur organisasi perusahaan. Setiap karyawan wajib dikaitkan dengan satu Jabatan tertentu.</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Logika Jabatan</h5>
            <ul class="space-y-2 text-xs text-gray-650 dark:text-gray-300">
                <li class="flex items-start gap-2">
                    <BadgeCheck class="text-blue-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Definisi Standar:</b> Membantu tim HR memetakan wewenang dan job description standar bagi masing-masing tingkatan posisi (misal: Staff, Supervisor, Manager, Director).</span>
                </li>
                <li class="flex items-start gap-2">
                    <BadgeCheck class="text-blue-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Penggajian & Tunjangan:</b> Di masa mendatang, klasifikasi jabatan ini dapat diintegrasikan dengan modul Payroll untuk menentukan basis struktur penggajian (Grade) dan remunerasi.</span>
                </li>
            </ul>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Keterkaitan Data
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs">Anda tidak diperbolehkan menghapus data Jabatan yang masih aktif digunakan oleh Karyawan. Pindahkan atau perbarui posisi karyawan yang bersangkutan terlebih dahulu sebelum menghapus jenis Jabatan tersebut.</p>
        </div>
    </div>
</template>
