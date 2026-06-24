<script setup>
import { ArrowRightLeft } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Mobilisasi logistik internal. Pindahkan fisik barang dari Gudang A ke Gudang B dengan pencatatan HPP yang presisi menyebrang lautan data.</p>
        <hr class="border-gray-200 dark:border-gray-800">
        <div>
            <h4 class="font-bold text-indigo-600 dark:text-indigo-400 text-base mb-2 flex items-center gap-2">
                <ArrowRightLeft :size="18" /> Alur Eksekusi Status
            </h4>
            <ul class="space-y-3 text-xs mt-2">
                <li class="flex gap-2">
                    <span class="bg-gray-100 text-gray-800 px-2 py-0.5 rounded font-bold self-start mt-0.5">DRAFT</span>
                    <span>Tahap persiapan pengepakan. Stok gudang asal belum dipotong sama sekali.</span>
                </li>
                <li class="flex gap-2">
                    <span class="bg-blue-100 text-blue-800 px-2 py-0.5 rounded font-bold self-start mt-0.5">IN TRANSIT</span>
                    <span>Tombol Kirim (Send) ditekan oleh Cabang Asal. Stok berkurang. Sistem membekukan nilai HPP barang saat itu untuk dibawa di perjalanan.</span>
                </li>
                <li class="flex gap-2">
                    <span class="bg-green-100 text-green-800 px-2 py-0.5 rounded font-bold self-start mt-0.5">COMPLETED</span>
                    <span>Truk sampai! Cabang Tujuan mengeklik tombol Terima. Stok tujuan bertambah, dan sistem otomatis melakukan <i>Mix & Match</i> HPP lama gudang tujuan dengan HPP barang yang baru tiba.</span>
                </li>
            </ul>
        </div>
    </div>
</template>
