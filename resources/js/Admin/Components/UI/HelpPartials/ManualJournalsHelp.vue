<script setup>
import { SlidersHorizontal } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Pintu masuk khusus para Akuntan Mahir. Gunakan menu ini untuk menginjeksi pencatatan akuntansi yang spesifik, rumit, dan tidak terfasilitasi oleh form standar operasional aplikasi. <br><br><i>Gunakan untuk: Memasukkan Saldo Awal (Opening Balance), Jurnal Amortisasi Asuransi Dibayar Dimuka, Koreksi Kesalahan Saldo, atau Jurnal Pembalik (Reversing).</i></p>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-green-600 dark:text-green-400 text-base mb-2 flex items-center gap-2">
                <SlidersHorizontal :size="18" /> Syarat Mutlak Double-Entry
            </h4>
            <div class="bg-green-50 dark:bg-green-900/20 p-3 rounded-lg border border-green-100 dark:border-green-800 text-xs">
                Hukum fisika akuntansi berlaku di sini: Total nilai pada lajur <b>DEBIT</b> harus sama ekuivalen (seimbang / balance) dengan total nilai pada lajur <b>KREDIT</b>. Sistem akan mengeras dan menolak untuk menyimpan draft jurnal Anda jika terdeteksi selisih angka sekecil apapun.
            </div>
        </div>
    </div>
</template>
