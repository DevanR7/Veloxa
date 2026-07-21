<script setup>
import { SlidersHorizontal, ShieldAlert, Clock } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-5 text-xs text-slate-600 dark:text-slate-300">
        <p class="leading-relaxed">
            Stock Opname adalah proses audit persediaan untuk mencocokkan stok fisik nyata di gudang dengan pencatatan sistem komputer.
        </p>

        <!-- 3-Step Workflow -->
        <div class="bg-slate-50 dark:bg-slate-900/60 p-4 rounded-lg border border-slate-200 dark:border-slate-800 space-y-2">
            <h5 class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5 text-xs uppercase tracking-wider">
                <Clock :size="15" class="text-sky-500" /> Alur 3-Step Approval
            </h5>
            <ol class="space-y-1.5 list-decimal list-inside leading-relaxed text-[11px]">
                <li><strong>Draft:</strong> Tentukan lokasi & kunci snapshot stok.</li>
                <li><strong>Hitung Fisik:</strong> Input hasil fisik & ajukan approval.</li>
                <li><strong>Posting & Jurnal:</strong> Manajer menyetujui, stok ter-update.</li>
            </ol>
        </div>

        <!-- Freeze Stock Warning -->
        <div class="bg-amber-50 dark:bg-amber-950/30 p-4 rounded-lg border border-amber-200 dark:border-amber-900/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5 text-xs uppercase tracking-wider">
                <ShieldAlert :size="15" class="text-amber-500" /> Efek Stock Freeze
            </h5>
            <p class="text-amber-800 dark:text-amber-300 text-[11px] leading-relaxed">
                Selama dokumen berstatus <strong>Draft</strong> atau <strong>Pending Approval</strong>, mutasi stok fisik barang dibekukan sementara untuk menjamin akurasi perhitungan.
            </p>
        </div>
        
        <!-- Accounting Journal Section -->
        <div class="bg-emerald-50 dark:bg-emerald-950/30 p-4 rounded-lg border border-emerald-200 dark:border-emerald-900/50">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5 mb-2 text-xs uppercase tracking-wider">
                <SlidersHorizontal :size="15" /> Jurnal Penyesuaian
            </h5>
            <p class="text-emerald-700 dark:text-emerald-300 text-[11px] mb-2 leading-relaxed">
                Selisih kuantitas dikalikan dengan **Average Cost (HPP)** barang saat snapshot dibuat:
            </p>
            <div class="bg-white/70 dark:bg-slate-900/70 p-3 rounded-md border border-emerald-100 dark:border-emerald-900/50 font-mono space-y-2 text-[11px]">
                <div>
                    <span class="font-bold text-red-600 dark:text-red-400 block mb-0.5">Selisih Kurang (Loss):</span>
                    <span class="text-sky-700 dark:text-sky-400">Debit (+):</span> Akun Penyesuaian Stok<br>
                    <span class="text-emerald-700 dark:text-emerald-400">Kredit (-):</span> Persediaan Barang
                </div>
                <div class="border-t border-dashed border-emerald-200 dark:border-emerald-800 pt-2">
                    <span class="font-bold text-emerald-600 dark:text-emerald-400 block mb-0.5">Selisih Lebih (Gain):</span>
                    <span class="text-sky-700 dark:text-sky-400">Debit (+):</span> Persediaan Barang<br>
                    <span class="text-emerald-700 dark:text-emerald-400">Kredit (-):</span> Akun Penyesuaian Stok
                </div>
            </div>
        </div>
    </div>
</template>
