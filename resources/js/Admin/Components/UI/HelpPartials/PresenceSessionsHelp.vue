<script setup>
import { Clock, Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Halaman ini menampilkan daftar sesi presensi harian yang sedang aktif atau yang sudah berlalu. Sesi presensi dapat dibuat secara otomatis berdasarkan jadwal atau dibuat secara manual (overtime/shift tambahan).</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Fitur Utama</h5>
            <ul class="space-y-3 text-xs">
                <li class="flex items-start gap-2">
                    <Clock class="text-purple-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Sesi Aktif:</b> Mengelola sesi saat ini di mana para pegawai dapat melakukan check-in dan check-out. Admin dapat memantau status sesi, waktu mulai, dan waktu selesai.</span>
                </li>
            </ul>
        </div>

        <div class="bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-lg border border-indigo-200 dark:border-indigo-800/50">
            <h5 class="font-bold text-indigo-800 dark:text-indigo-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Otomatisasi (Cron Job) & Pembuatan Manual
            </h5>
            <div class="text-indigo-700 dark:text-indigo-300 text-xs space-y-2">
                <p>Alur logika otomatisasi sistem untuk pembuatan sesi presensi berjalan pada <b>tengah malam (pukul 00:00 setiap harinya)</b>. Sistem dijadwalkan secara otomatis untuk memeriksa semua jadwal aktif dan membuatkan Sesi Presensi untuk hari tersebut.</p>
                <ul class="list-disc pl-4 space-y-1">
                    <li>Jika Anda membuat jadwal baru di tengah hari, otomatisasi tersebut sudah terlewat untuk hari ini.</li>
                    <li>Untuk mengatasi hal tersebut di hari H, Anda bisa langsung membuat sesi dadakan/manual dengan mengklik tombol <b>Tambah Sesi Manual</b>. Sesi otomatisnya baru akan berjalan pada tengah malam berikutnya.</li>
                    <li>Di server <i>production</i>, otomatisasi ini berjalan mandiri. Namun jika Anda menggunakan <i>local development</i>, perintah penjadwalan <code>php artisan schedule:work</code> harus dijalankan agar sistem bisa memicu cron job.</li>
                    <li><b>Sesi Bertarget Cabang:</b> Jika Anda menargetkan sesi presensi ke cabang tertentu (misal: Cabang TDS-HQ), sesi tersebut hanya akan tampil untuk karyawan di bawah Cabang TDS-HQ. Akun global/HQ yang tidak terikat cabang (branch_id = null) tidak akan melihat sesi ini di halaman "Presensi Saya" mereka.</li>
                </ul>
            </div>
        </div>
    </div>
</template>

