<script setup>
import { FileText, Info, Send, RotateCcw, Edit3, Trash2, XCircle, CheckCircle2, Clock, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <FileText :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">Halaman Detail Pesanan Klien</h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Halaman ini menampilkan informasi lengkap satu pesanan: rincian item, harga, total, status terkini, log aktivitas sistem, dan aksi yang tersedia sesuai kondisi pesanan.
                </p>
            </div>
        </div>

        <!-- Informasi yang Ditampilkan -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-indigo-600" /> Informasi yang Ditampilkan
            </h5>

            <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-2 text-xs">
                <ul class="space-y-1.5 text-gray-600 dark:text-gray-300 list-disc pl-4">
                    <li><strong>Header Pesanan:</strong> Nomor pesanan, tanggal, status badge berwarna, nama salesperson (jika ada).</li>
                    <li><strong>Tabel Rincian Item:</strong> Daftar produk yang dipesan beserta kuantitas, harga satuan, dan subtotal per item.</li>
                    <li><strong>Total Keseluruhan:</strong> Akumulasi nilai seluruh item dalam pesanan.</li>
                    <li><strong>Catatan Pesanan:</strong> Catatan opsional yang Anda tambahkan saat membuat pesanan.</li>
                    <li><strong>Riwayat Perubahan (Change Requests):</strong> Daftar pengajuan perubahan yang pernah diajukan beserta status dan respon admin.</li>
                    <li><strong>Log Sistem:</strong> Catatan kronologis aktivitas otomatis (submit, revisi, persetujuan, dll).</li>
                </ul>
            </div>
        </div>

        <!-- Aksi Berdasarkan Status -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <AlertTriangle :size="16" class="text-amber-500" /> Aksi yang Tersedia per Status Pesanan
            </h5>

            <!-- Draft -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-gray-200 text-gray-700 dark:bg-zinc-700 dark:text-gray-300">DRAFT</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Masih dalam penyusunan</h6>
                </div>
                <div class="flex flex-wrap gap-2 pl-2 text-[11px]">
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                        <Send :size="12" /> Ajukan Pemesanan
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                        <Edit3 :size="12" /> Edit Draft
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300 border border-red-200 dark:border-red-800">
                        <Trash2 :size="12" /> Hapus Draft
                    </span>
                </div>
            </div>

            <!-- Pending Review -->
            <div class="bg-amber-50/50 dark:bg-amber-900/10 border border-amber-200 dark:border-amber-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-200 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300">PENDING REVIEW</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Menunggu tinjauan Admin Sales</h6>
                </div>
                <div class="flex flex-wrap gap-2 pl-2 text-[11px]">
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-gray-50 text-gray-700 dark:bg-zinc-700 dark:text-gray-300 border border-gray-200 dark:border-zinc-600">
                        <RotateCcw :size="12" /> Batalkan Pengajuan (Undo Submit)
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-orange-50 text-orange-700 dark:bg-orange-900/30 dark:text-orange-300 border border-orange-200 dark:border-orange-800">
                        <FileText :size="12" /> Ajukan Perubahan
                    </span>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 pl-2">
                    <strong>Undo Submit</strong> mengembalikan pesanan ke status Draft sehingga Anda dapat mengeditnya kembali.
                </p>
            </div>

            <!-- Revision Requested -->
            <div class="bg-purple-50/50 dark:bg-purple-900/10 border border-purple-200 dark:border-purple-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-purple-200 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300">REVISION REQUESTED</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Admin meminta revisi</h6>
                </div>
                <div class="flex flex-wrap gap-2 pl-2 text-[11px]">
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                        <Edit3 :size="12" /> Edit & Kirim Ulang
                    </span>
                    <span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300 border border-red-200 dark:border-red-800">
                        <XCircle :size="12" /> Tolak Revisi (Kembalikan ke Asli)
                    </span>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 pl-2">
                    Jika Anda <strong>Tolak Revisi</strong>, item pesanan akan dikembalikan ke rincian asli sebelum admin mengubahnya, dan pesanan kembali ke status <em>Pending Review</em>.
                </p>
            </div>

            <!-- Approved / Completed -->
            <div class="bg-emerald-50/50 dark:bg-emerald-900/10 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-200 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">APPROVED / COMPLETED</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Pesanan telah disetujui atau selesai</h6>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 pl-2">
                    Pesanan bersifat <strong>read-only</strong>. Tidak ada aksi edit atau perubahan yang dapat dilakukan. Informasi ditampilkan sebagai arsip.
                </p>
            </div>
        </div>
    </div>
</template>
