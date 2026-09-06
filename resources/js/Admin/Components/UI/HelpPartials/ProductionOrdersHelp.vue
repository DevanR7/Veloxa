<script setup>
import {
    ClipboardList, ArrowRight, Landmark, HelpCircle, Package,
    AlertTriangle, Info, CheckCircle2, Settings, Clock, XCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-rose-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <ClipboardList :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-rose-950 dark:text-rose-200">Modul Perintah Produksi (Production Orders)</h4>
                <p class="text-xs text-rose-800 dark:text-rose-300 mt-1 leading-relaxed">
                    Instruksi resmi kepada lantai produksi untuk menghasilkan sejumlah produk jadi berdasarkan Bill of Material (BOM). Saat selesai, sistem otomatis mengurangi stok komponen dan menambah stok produk jadi dengan kalkulasi HPP yang presisi.
                </p>
            </div>
        </div>

        <!-- Jurnal Otomatis -->
        <div class="bg-rose-50/60 dark:bg-rose-900/10 p-4 rounded-xl border border-rose-200/80 dark:border-rose-800/40 space-y-2">
            <h5 class="font-bold text-rose-900 dark:text-rose-300 flex items-center gap-1.5 text-xs">
                <Landmark :size="16" class="text-rose-600" /> Jurnal Akuntansi Otomatis (Saat Status Selesai)
            </h5>
            <p class="text-xs text-rose-800 dark:text-rose-300">Saat Perintah Produksi diselesaikan, sistem otomatis mencatat:</p>
            <div class="bg-white/80 dark:bg-gray-900/60 p-3 rounded-lg border border-rose-100 dark:border-rose-800 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">Debit  (+): Persediaan Barang Jadi (Qty Jadi × HPP Kalkulasi)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">Kredit (-): Persediaan Bahan Baku / Komponen (setiap komponen)</div>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-rose-500" /> Analisis 5W + 1H — Perintah Produksi
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Instruksi Resmi Proses Produksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dokumen yang berisi: produk jadi yang akan dibuat, kuantitas target output, referensi BOM yang digunakan, tanggal rencana mulai dan selesai, serta status progress produksi.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kontrol Proses & Akurasi Biaya</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Memberikan visibilitas real-time status produksi kepada manajemen, memastikan konsumsi bahan baku tercatat akurat, dan menghitung HPP produk jadi berdasarkan biaya aktual komponen.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Manajer & Staff Produksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat oleh Manajer Produksi (izin <code>view-production-orders</code>). Status diperbarui oleh Staff Lantai Produksi seiring progres aktual. Diselesaikan setelah QC (Quality Control) lulus.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Saat Ada Kebutuhan Produksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat ketika ada demand dari Sales Order, atau saat stok produk jadi mendekati batas minimum (reorder point). Validasi ketersediaan stok komponen dilakukan otomatis sebelum produksi dimulai.</p>
                </div>
            </div>
        </div>

        <!-- Status Lifecycle -->
        <div class="space-y-2">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <Settings :size="16" class="text-rose-600" /> Siklus Status Perintah Produksi
            </h5>
            <div class="space-y-2">
                <div class="flex items-start gap-3 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                    <span class="px-2 py-0.5 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded text-[10px] font-bold shrink-0 mt-0.5">DRAFT</span>
                    <p>Perintah produksi baru dibuat. Komponen belum dikurangi dari stok. Masih bisa diedit dan dibatalkan.</p>
                </div>
                <div class="flex items-start gap-3 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800/50">
                    <span class="px-2 py-0.5 bg-blue-500 text-white rounded text-[10px] font-bold shrink-0 mt-0.5">IN PROGRESS</span>
                    <p>Produksi berjalan. Komponen sudah di-reserve/dicatat sebagai Work In Process (WIP). Tidak bisa diedit unit output.</p>
                </div>
                <div class="flex items-start gap-3 p-3 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800/50">
                    <span class="px-2 py-0.5 bg-green-600 text-white rounded text-[10px] font-bold shrink-0 mt-0.5">DONE</span>
                    <p>Produksi selesai. <b>Stok komponen berkurang, stok produk jadi bertambah, jurnal akuntansi terbentuk otomatis.</b> Status bersifat final dan tidak dapat diubah.</p>
                </div>
            </div>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-xl border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> Validasi Stok Sebelum Produksi
            </h5>
            <p class="text-red-700 dark:text-red-300">Sistem akan memblokir perubahan status ke <b>"In Progress"</b> jika stok komponen bahan baku tidak mencukupi untuk memenuhi kuantitas target produksi. Pastikan stok semua komponen dalam BOM tersedia sebelum memulai produksi.</p>
        </div>
    </div>
</template>
