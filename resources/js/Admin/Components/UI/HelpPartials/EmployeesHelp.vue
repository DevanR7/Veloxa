<script setup>
import { Users, Info, Link2 } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Hub data utama karyawan. Halaman ini digunakan untuk mengelola profil lengkap personal staf, informasi kontak, detail rekening penggajian, dan menghubungkan data fisik karyawan dengan akun pengguna sistem.</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Logika Integrasi Akun</h5>
            <div class="text-xs text-gray-650 dark:text-gray-300 space-y-2">
                <p>Setiap entitas fisik Karyawan (Employee) dapat dihubungkan ke satu Akun Pengguna Sistem (User Account). Hal ini penting untuk:</p>
                <ul class="list-disc pl-4 space-y-1">
                    <li><b>Presensi Mandiri:</b> Memungkinkan karyawan melakukan presensi mandiri (Check-in/Check-out) pada modul "Presensi Saya".</li>
                    <li><b>Otoritas Kerja:</b> Membatasi tindakan transaksi sesuai dengan peran (role) akun yang terhubung.</li>
                </ul>
            </div>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Status Karyawan & Kontrak Kerja
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs">Menonaktifkan karyawan di sini otomatis akan menangguhkan hak akses login akun sistem yang terhubung. Seluruh histori kehadiran dan transaksi karyawan tersebut akan tetap tersimpan secara aman demi integritas audit keuangan.</p>
        </div>
    </div>
</template>
