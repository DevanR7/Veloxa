<script setup>
import { AlertTriangle, Landmark } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Pusat kendali data Pelanggan (Clients) dan Pemasok (Suppliers). Buka "Detail" (Ikon Mata) untuk melacak seluruh riwayat transaksi, tagihan, dan mutasi deposit secara komprehensif.</p>

        <div class="bg-rose-50 dark:bg-rose-900/20 p-4 rounded-lg border border-rose-200 dark:border-rose-800/50">
            <h5 class="font-bold text-rose-800 dark:text-rose-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Fitur Plafon Piutang (Credit Limit)
            </h5>
            <p class="text-rose-700 dark:text-rose-300 text-xs">Anda bisa menetapkan batas maksimal hutang untuk klien tertentu. Jika diaktifkan, sistem akan <b>Otomatis Memblokir</b> pembuatan Invoice baru apabila total tagihan lama yang belum dibayar ditambah tagihan baru melebihi limit yang ditetapkan!</p>
        </div>

        <div class="bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg border border-teal-200 dark:border-teal-800/50">
            <h5 class="font-bold text-teal-800 dark:text-teal-400 flex items-center gap-1.5 mb-1.5">
                <Landmark :size="16" /> Buku Tabungan Deposit (Titipan)
            </h5>
            <p class="text-teal-700 dark:text-teal-300 text-xs mb-2">Relasi bisnis seringkali melibatkan uang lebih atau deposit. Dari mana angka Saldo Deposit ini berasal?</p>
            <ul class="list-disc list-inside text-teal-800 dark:text-teal-300 text-xs space-y-1">
                <li><b>Overpayment (Kelebihan Bayar):</b> Klien mentransfer uang lebih besar dari total invoice. Mesin akuntansi cerdas kami otomatis memisahkan selisih uang tersebut ke akun deposit.</li>
                <li><b>Retur Tersimpan:</b> Retur barang yang dananya tidak dicairkan tunai, melainkan disimpan (<i>Store as Credit</i>) untuk memotong tagihan berikutnya.</li>
            </ul>
        </div>
    </div>
</template>

