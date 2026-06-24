<script setup>
import { Network } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Bangun dan hancurkan struktur hierarki lokasi geografis bisnis multi-cabang Anda di sini.</p>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-indigo-600 dark:text-indigo-400 text-base mb-2 flex items-center gap-2">
                <Network :size="18" /> Skenario "Inventory Source"
            </h4>
            <p class="text-xs mb-2">Fitur ini dirancang bagi bisnis yang memiliki Kiosk/Outlet etalase kecil di Mall yang tidak memiliki ruang gudang penyimpanan mandiri.</p>
            <p class="text-xs bg-indigo-50 dark:bg-indigo-900/20 p-3 rounded border border-indigo-100 dark:border-indigo-800">Anda bisa mengatur "Inventory Source" (Sumber Stok) Kiosk tersebut menunjuk langsung ke Gudang Pusat. Hasilnya? Setiap kali Kasir Kiosk mencetak Invoice Penjualan, maka tumpukan stok yang berkurang adalah stok di Gudang Pusat, bukan Kiosk tersebut.</p>
        </div>
    </div>
</template>
