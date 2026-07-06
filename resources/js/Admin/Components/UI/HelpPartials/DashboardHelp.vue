<script setup>
import { TrendingUp, Droplet, Wallet, Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Halaman ini menyajikan rangkuman <i>real-time</i> performa perusahaan Anda. Angka yang tampil di sini diisolasi berdasarkan hak akses dan penempatan Cabang Anda.</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Membedah Metrik Utama</h5>
            <ul class="space-y-3 text-xs">
                <li class="flex items-start gap-2">
                    <TrendingUp class="text-green-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Net Profit (Laba Bersih):</b> Total Pemasukan riil dikurangi seluruh Pengeluaran (Operasional, Beli Aset, Bayar Hutang, dll).</span>
                </li>
                <li class="flex items-start gap-2">
                    <Droplet class="text-orange-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Leakage (Kebocoran):</b> Mengukur potensi kerugian bulan ini akibat <i>Retur Barang</i> dan <i>Penyesuaian (Diskon Susulan)</i>. Pantau angka ini agar tidak membesar.</span>
                </li>
                <li class="flex items-start gap-2">
                    <Wallet class="text-blue-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Liquidity:</b> Total saldo uang riil (Kas & Bank) yang siap digunakan hari ini.</span>
                </li>
            </ul>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Tips Cerdas
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs">Di bagian bawah Dashboard terdapat <b>"System Alerts"</b>. Sistem akan mendeteksi otomatis jika Anda belum melakukan Rekonsiliasi Bank atau belum melakukan Tutup Buku tahunan!</p>
        </div>
    </div>
</template>

