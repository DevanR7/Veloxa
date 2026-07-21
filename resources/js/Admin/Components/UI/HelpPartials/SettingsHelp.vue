<script setup>
import { AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Bilik kontrol utama. Gunakan halaman ini untuk mendefinisikan profil legal perusahaan Anda di faktur cetak, mengatur regulasi Pajak (PPN/PPh) yang berlaku dinamis, serta melakukan <b>Pemetaan Akun Default (COA Mapping)</b>.</p>
        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800 shadow-inner">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Peringatan Tingkat Tinggi (Merah)
            </h5>
            <p class="text-red-700 dark:text-red-300 text-xs text-justify leading-relaxed">Sangat diwajibkan hanya level <b>Chief Accountant</b> atau <b>Administrator/Owner</b> yang diperbolehkan mengubah pemetaan COA Default. Otak otomasi jurnal aplikasi ini (seperti pencatatan Penjualan, HPP, Deposit) berpatokan 100% pada akun-akun yang Anda tunjuk di menu ini. Mengganti akun di tengah periode yang sedang berjalan berisiko besar mengacaukan struktur Laporan Neraca & Laba Rugi Anda ke ruang hampa.</p>
        </div>
    </div>
</template>

