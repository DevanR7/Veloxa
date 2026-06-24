<script setup>
import { Receipt } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Catat perolehan aliran dana segar berupa pinjaman uang tunai/kredit dari pihak eksternal (Misal: Pinjaman KUR Bank BRI, atau Suntikan dari Kolega) ke dalam modul ini.</p>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-indigo-600 dark:text-indigo-400 text-base mb-2 flex items-center gap-2">
                <Receipt :size="18" /> Anatomi Pembayaran Cicilan Bulanan
            </h4>
            <p class="text-xs text-gray-600 dark:text-gray-400 mb-2">Sistem ini anti-ribet. Saat Anda membuat input pembayaran cicilan bulanan, Anda cukup memasukkan porsi Pokok dan Bunga. Sistem di belakang layar akan memecah jurnalnya dengan sangat akurat:</p>
            <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-700 text-xs font-mono space-y-1">
                <div class="text-blue-600 dark:text-blue-400">Debit (+): Hutang Pinjaman (Secara nyata mengurangi Pokok Hutang)</div>
                <div class="text-blue-600 dark:text-blue-400">Debit (+): Beban Bunga (Dianggap sebagai pengeluaran / Masuk ke Laba Rugi)</div>
                <div class="text-green-600 dark:text-green-400 ml-4">Kredit (-): Kas/Bank (Total Uang yang Keluar dari rekening)</div>
            </div>
        </div>
    </div>
</template>
