<template>
    <div class="space-y-6">
        <div>
            <h4 class="text-lg font-bold text-gray-900 dark:text-white mb-2">Jurnal Berulang (Recurring Journals)</h4>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Jurnal Berulang memungkinkan sistem untuk secara otomatis membuat dan mencatat Jurnal Umum (Manual Journal) secara berkala (misal: harian, mingguan, bulanan) tanpa perlu input manual setiap kali jadwal tiba.
            </p>
        </div>
        
        <div class="bg-emerald-50 dark:bg-emerald-900/30 p-4 rounded-lg border border-emerald-100 dark:border-emerald-800">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 mb-2">Cara Kerja:</h5>
            <ol class="list-decimal list-inside text-sm text-emerald-700 dark:text-emerald-300 space-y-2">
                <li>Buat Jurnal Berulang dengan menentukan frekuensi (Bulanan, Tahunan) dan batas akhir.</li>
                <li>Tentukan pemetaan Akun Debit dan Kredit seperti membuat Jurnal Umum biasa.</li>
                <li>Sistem scheduler akan berjalan di belakang layar (cron job) setiap hari dan men-generate Manual Journal otomatis jika tanggal jadwal terpenuhi.</li>
                <li>Jurnal yang digenerate bisa dilihat di menu Jurnal Umum.</li>
            </ol>
        </div>
    </div>
</template>

