<script setup>
import { NotebookPen } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Sistem ini dilindungi gembok standar perbankan dengan menerapkan Role-Based Access Control (RBAC). Daftarkan Staf, pasang mereka di titik Cabang (Branch) tertentu, dan kalungkan Jabatan (Role) pada leher mereka untuk melumpuhkan menu-menu yang tidak berhak mereka akses.</p>
        
        <div class="bg-gray-100 dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5 mb-2">
                <NotebookPen :size="16" /> Perekam Jejak Audit (Audit Logs)
            </h5>
            <p class="text-gray-600 dark:text-gray-400 text-xs text-justify leading-relaxed">Sistem ini berdarah dingin dan tanpa ampun. Sama sekali tidak ada penghapusan data secara sejati. Seluruh klik dan aksi manipulasi user (Create, Update, Delete, Force Delete, Restore) akan diserap permanen menjadi prasasti digital di tabel <b>Audit Logs</b>. Rekaman ini sangat intim mencakup IP Address, waktu tepat letupan kejadian (timestamp), hingga sidik jari data perbandingan (Before & After) yang diedit.</p>
        </div>
    </div>
</template>

