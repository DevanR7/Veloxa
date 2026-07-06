<script setup>
import { SlidersHorizontal } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Ritual wajib tim gudang. Proses audit penghitungan fisik untuk mencocokkan stok nyata dengan angka ilusi di sistem komputer.</p>
        
        <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg border border-green-200 dark:border-green-800/50">
            <h5 class="font-bold text-green-800 dark:text-green-400 flex items-center gap-1.5 mb-2">
                <SlidersHorizontal :size="16" /> Rekayasa Jurnal Penyesuaian
            </h5>
            <p class="text-green-700 dark:text-green-300 text-xs mb-2">Sistem mengalikan selisih kuantitas dengan HPP barang saat ini untuk menghukum (Beban) atau menghadiahi (Pendapatan) perusahaan Anda:</p>
            <div class="bg-white/60 dark:bg-gray-900/50 p-2.5 rounded border border-green-100 dark:border-green-800 text-[11px] font-mono space-y-3">
                <div>
                    <span class="font-bold text-red-600 dark:text-red-400 block mb-1">Selisih Kurang (Barang Hilang / Rusak):</span>
                    <span class="text-blue-700 dark:text-blue-400">Debit (+):</span> Akun Penyesuaian Stok (Tercatat sebagai Beban / Kerugian)<br>
                    <span class="text-green-700 dark:text-green-400">Kredit (-):</span> Persediaan Barang Keluar
                </div>
                <div class="border-t border-dashed border-green-200 dark:border-green-700 pt-2">
                    <span class="font-bold text-blue-600 dark:text-blue-400 block mb-1">Selisih Lebih (Barang Nambah / Lupa Input):</span>
                    <span class="text-blue-700 dark:text-blue-400">Debit (+):</span> Persediaan Barang Masuk<br>
                    <span class="text-green-700 dark:text-green-400">Kredit (-):</span> Akun Penyesuaian Stok (Tercatat sebagai Pendapatan Tak Terduga)
                </div>
            </div>
        </div>
    </div>
</template>

