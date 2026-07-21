<script setup>
import { UserCheck, Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Halaman khusus untuk pegawai mencatat dan memantau kehadiran mereka sendiri (self-service). Pegawai dapat melakukan Check-in saat datang dan Check-out saat pulang kerja.</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Fitur Utama</h5>
            <ul class="space-y-3 text-xs">
                <li class="flex items-start gap-2">
                    <UserCheck class="text-teal-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Check-In/Out Mandiri:</b> Akses mudah bagi pegawai untuk mengkonfirmasi kehadiran mereka pada sesi aktif, lengkap dengan histori presensi pribadi dari waktu ke waktu.</span>
                </li>
            </ul>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Tips Cerdas & Aturan Cabang
            </h5>
            <ul class="list-disc list-inside text-amber-700 dark:text-amber-300 text-xs space-y-1.5">
                <li>Sebagai staf, pastikan Anda melakukan check-in tepat waktu sesuai batas jam masuk untuk menghindari flag status Terlambat di sistem.</li>
                <li><b>Isolasi Cabang:</b> Daftar sesi presensi disaring berdasarkan cabang profil Karyawan Anda. Jika Anda adalah Administrator Global dengan profil karyawan Global (tanpa cabang), sesi presensi khusus cabang (seperti TDS-HQ atau Jogja) tidak akan muncul di halaman presensi mandiri Anda.</li>
            </ul>
        </div>
    </div>
</template>

