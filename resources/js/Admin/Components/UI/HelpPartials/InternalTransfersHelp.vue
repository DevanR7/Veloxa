<script setup>
import { Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Fitur sapu jagat untuk memindahkan fisik dan catatan uang antar rekening bank/kas milik perusahaan sendiri. <br><br><i>Contoh penggunaan harian: Membawa setor uang tunai puluhan juta hasil penjualan laci Kasir Cabang, untuk dimasukkan ke Rekening Giro Bank BCA Pusat.</i></p>
        <div class="bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg border border-blue-100 dark:border-blue-800 text-xs flex items-start gap-2">
            <Info :size="14" class="text-blue-800 dark:text-blue-400 shrink-0 mt-0.5" />
            <span><span class="font-bold text-blue-800 dark:text-blue-400">Fakta Akuntansi:</span> Transaksi ini murni hanya pergeseran dompet harta (Aset ke Aset). Sistem menjamin transaksi ini <b>sama sekali tidak mempengaruhi Laporan Laba/Rugi (Profit/Loss)</b> perusahaan Anda.</span>
        </div>
    </div>
</template>
