<script setup>
import { TrendingUp, TrendingDown } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Zona eksklusif. Modul ini digunakan HANYA dan HANYA UNTUK mencatat arus uang yang berkaitan dengan aliran darah <b>Pemilik Bisnis (Owner)</b>, <b>Pemegang Saham</b>, atau <b>Investor</b>.</p>
        
        <div class="grid grid-cols-1 gap-4 mt-2">
            <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg border border-green-200 dark:border-green-800/50">
                <h5 class="font-bold text-green-800 dark:text-green-400 flex items-center gap-1.5 mb-1.5">
                    <TrendingUp :size="16" /> Setoran Modal (Investment)
                </h5>
                <p class="text-green-700 dark:text-green-300 text-xs mb-2">Momen bahagia ketika pemilik rela menyuntikkan dana pribadinya ke brankas kas perusahaan untuk ekspansi.</p>
                <div class="bg-white/60 dark:bg-gray-900/50 p-2 rounded text-[11px] font-mono border border-green-100 dark:border-green-800">
                    <span class="text-blue-700 dark:text-blue-400">Debit (+):</span> Akun Kas/Bank<br>
                    <span class="text-green-700 dark:text-green-400">Kredit (+):</span> Akun Modal Pemilik
                </div>
            </div>
            
            <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800/50">
                <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                    <TrendingDown :size="16" /> Prive (Penarikan Pribadi)
                </h5>
                <p class="text-red-700 dark:text-red-300 text-xs mb-2">Terjadi ketika pemilik mengambil haknya dengan menarik uang kas perusahaan untuk belanja atau keperluan pribadi di luar bisnis.</p>
                <div class="bg-white/60 dark:bg-gray-900/50 p-2 rounded text-[11px] font-mono border border-red-100 dark:border-red-800">
                    <span class="text-blue-700 dark:text-blue-400">Debit (-):</span> Akun Prive Pemilik<br>
                    <span class="text-green-700 dark:text-green-400">Kredit (-):</span> Akun Kas/Bank
                </div>
            </div>
        </div>
    </div>
</template>

