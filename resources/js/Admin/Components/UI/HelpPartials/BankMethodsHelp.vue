<script setup>
import { Network } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Daftarkan nomor rekening bank perusahaan yang menampung perputaran uang masuk dan keluar.</p>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-teal-600 dark:text-teal-400 text-base mb-2 flex items-center gap-2">
                <Network :size="18" /> Integrasi Payment Gateway (Midtrans)
            </h4>
            <p class="text-xs bg-teal-50 dark:bg-teal-900/20 p-3 rounded-lg border border-teal-100 dark:border-teal-800">Sistem ini sudah terkoneksi langsung dengan <b>Midtrans</b>! Jika Anda mengaktifkannya, buat satu Metode Pembayaran baru, ubah tipenya menjadi "Gateway". Dengan ini, ketika klien mengklik tombol bayar di portal, sistem akan meng-<i>generate</i> QRIS/VA otomatis, dan ketika dibayar, server Midtrans akan mengirim sinyal <i>Webhook</i> gaib yang langsung mengubah tagihan menjadi LUNAS detik itu juga tanpa perlu disetujui Admin!</p>
        </div>
    </div>
</template>
