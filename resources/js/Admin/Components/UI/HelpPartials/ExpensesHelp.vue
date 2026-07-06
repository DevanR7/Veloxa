<script setup>
import { AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Mesin kasir untuk mencatat pengeluaran uang kas harian perusahaan yang bersifat <b>habis pakai (Hangus)</b>. <br><i>Contoh: Bayar Listrik, Tagihan Internet, Gaji Karyawan Mingguan, Pembelian Tinta & Kertas ATK, Biaya Iklan Facebook.</i></p>
        
        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Dilarang Keras Masuk Sini!
            </h5>
            <p class="text-red-700 dark:text-red-300 text-xs mb-2">Haram hukumnya menggunakan modul ini untuk mencatat transaksi berikut:</p>
            <ul class="list-disc list-inside text-red-800 dark:text-red-300 text-xs space-y-1">
                <li><b>Pembelian Inventaris Berumur Panjang:</b> Seperti beli Mobil box operasional, Pasang AC Gudang, Beli Laptop Admin. Ini WAJIB masuk ke modul <b>Aset Tetap</b> agar terkapitalisasi dan nilai penyusutannya bisa dihitung.</li>
                <li><b>Pembelian Stok Barang Dagang:</b> WAJIB masuk ke modul Purchase Order! Jangan merusak sistem HPP Anda.</li>
            </ul>
        </div>
    </div>
</template>

