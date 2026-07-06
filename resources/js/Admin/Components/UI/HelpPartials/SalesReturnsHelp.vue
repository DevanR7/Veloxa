<script setup>
import { Network } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Pencatatan pengembalian fisik barang dagang dari pelanggan kembali ke gudang kita (alasan rusak, tidak sesuai spesifikasi, dll).</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm mt-2">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5 mb-3">
                <Network :size="16" /> Opsi Penanganan Dana (Kompensasi)
            </h5>
            <div class="space-y-3">
                <div class="p-3 rounded-lg border border-blue-100 bg-blue-50/50 dark:border-blue-800 dark:bg-blue-900/10 text-xs">
                    <span class="font-bold text-blue-800 dark:text-blue-400 block mb-1">1. Potong Tagihan Utama (Deduct Invoice)</span>
                    Sangat cocok jika Invoice <b>belum lunas dibayar</b>. Nilai retur ini akan langsung digunakan untuk memotong (mengurangi) sisa kewajiban hutang klien di invoice tersebut secara instan.
                </div>
                <div class="p-3 rounded-lg border border-teal-100 bg-teal-50/50 dark:border-teal-800 dark:bg-teal-900/10 text-xs">
                    <span class="font-bold text-teal-800 dark:text-teal-400 block mb-1">2. Simpan sebagai Deposit Klien (Store as Credit)</span>
                    Jika invoice ternyata sudah Lunas (Paid), uang klien tidak hangus. Nilai retur akan diselamatkan dan dimasukkan ke <b>Buku Deposit Klien</b>, yang mana bisa ia gunakan untuk berbelanja/memotong tagihan invoice lain di kemudian hari.
                </div>
            </div>
        </div>
    </div>
</template>

