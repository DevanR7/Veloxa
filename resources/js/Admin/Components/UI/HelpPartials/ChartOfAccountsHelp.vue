<script setup>
import { Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Urat nadi dan pondasi tak tergantikan dari seluruh sistem ERP Akuntansi Anda. Struktur ini mendukung hierarki bertingkat (Akun Induk dan Sub-Akun anak). Setiap akun tunduk pada Kategori dan aturan Saldo Normal (Debit/Kredit)-nya.</p>
        <div class="bg-orange-50 dark:bg-orange-900/20 p-4 rounded-lg border border-orange-200 dark:border-orange-800/50 shadow-inner">
            <h5 class="font-bold text-orange-800 dark:text-orange-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Proteksi Sabuk Pengaman Akun
            </h5>
            <p class="text-orange-700 dark:text-orange-300 text-xs text-justify">Akun COA yang telah digunakan sekali saja di dalam Jurnal Umum (General Ledger) or secara krusial diatur sebagai 'Akun Default Utama' di menu Pengaturan, <b>akan dikunci dan TIDAK AKAN PERNAH DAPAT DIHAPUS</b>. Ini demi mencegah kerusakan struktural pada Laporan Keuangan Anda. Ubah statusnya menjadi "Non-Aktif" sebagai solusi penonaktifan.</p>
        </div>
    </div>
</template>

