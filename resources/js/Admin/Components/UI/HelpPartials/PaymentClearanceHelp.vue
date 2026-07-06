<script setup>
import { Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Semua lalu lintas uang masuk (Pelunasan Piutang Klien) dan keluar (Pelunasan Hutang Supplier) divalidasi mutlak oleh Tim Finance di pintu gerbang ini. Mendukung pembayaran eceran (Single) maupun rombongan (Bulk).</p>
        
        <div class="bg-teal-50 dark:bg-teal-900/20 p-4 rounded-lg border border-teal-200 dark:border-teal-800/50">
            <h5 class="font-bold text-teal-800 dark:text-teal-400 flex items-center gap-1.5 mb-2">
                <Info :size="16" /> Kecerdasan Mesin Overpayment
            </h5>
            <p class="text-teal-700 dark:text-teal-300 text-xs mb-1">Sistem kliring pembayaran ini dibangun dengan <i>AI-like Accounting Engine</i>. Jika nominal uang transfer yang masuk <b>jauh lebih besar</b> dari sisa tagihan invoice aslinya, sistem tidak akan menolaknya. Ia akan otomatis:</p>
            <ol class="list-decimal list-inside text-teal-800 dark:text-teal-300 text-xs pl-1 space-y-1.5">
                <li>Menghabisi / melunasi sisa tagihan Invoice tersebut hingga Rp 0.</li>
                <li>Mengamankan selisih uang sisa kelebihan bayar tersebut ke <b>Ledger Titipan/Deposit Klien</b>.</li>
                <li>Menerbitkan Jurnal Akuntansi bercabang (Split Journal) dengan sangat bersih secara transparan tanpa intervensi manusia.</li>
            </ol>
        </div>
    </div>
</template>

