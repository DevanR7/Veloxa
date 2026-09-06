<script setup>
import {
    Truck, Package, MapPin, ClipboardCheck, AlertTriangle, Info,
    ArrowRight, CheckCircle2, XCircle, HelpCircle, FileText, Clock
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-orange-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Truck :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-orange-950 dark:text-orange-200">Modul Surat Jalan (Delivery Order / DO)</h4>
                <p class="text-xs text-orange-800 dark:text-orange-300 mt-1 leading-relaxed">
                    Dokumen pengiriman fisik barang dari gudang ke lokasi pelanggan. DO adalah <b>bukti serah terima barang</b> yang terpisah dari Invoice dan merupakan alat kontrol logistik yang sah secara hukum.
                </p>
            </div>
        </div>

        <!-- Posisi DO dalam alur Order-to-Cash -->
        <div class="bg-orange-50/60 dark:bg-orange-900/10 p-4 rounded-xl border border-orange-200/80 dark:border-orange-800/40 space-y-2">
            <h5 class="font-bold text-orange-900 dark:text-orange-300 flex items-center gap-1.5 text-xs">
                <ArrowRight :size="16" class="text-orange-600" /> Posisi DO dalam Siklus Order-to-Cash (O2C)
            </h5>
            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                <span class="px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded text-[10px] font-semibold">Sales Order</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-orange-100 dark:bg-orange-900/40 text-orange-800 dark:text-orange-300 rounded text-[10px] font-bold border border-orange-300 dark:border-orange-700">DO (Surat Jalan)</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300 rounded text-[10px] font-semibold">Invoice Penjualan</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-300 rounded text-[10px] font-semibold">Pembayaran</span>
            </div>
            <p class="text-orange-800 dark:text-orange-300 mt-2">DO <b>tidak</b> membentuk jurnal akuntansi secara langsung, namun berfungsi sebagai bukti pengeluaran barang dari gudang dan dapat digunakan sebagai dokumen pendamping Invoice.</p>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-orange-500" /> Analisis 5W + 1H — Surat Jalan
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Bukti Serah Terima Barang Fisik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Surat resmi yang ditandatangani pengirim dan penerima sebagai bukti bahwa barang-barang tertentu telah dikirimkan dari gudang ke alamat tujuan. Memuat daftar item, kuantitas, dan nomor referensi ke SO/Invoice.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kontrol Logistik & Bukti Hukum</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Melindungi perusahaan secara hukum bahwa barang sudah diterima. Memisahkan proses pengiriman fisik dari proses penagihan (Invoice), sesuai praktik tata kelola bisnis yang baik dan standar akuntansi.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staff Logistik, Sopir & Penerima Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat oleh Staff Admin/Sales. Dibawa oleh kurir/sopir pengiriman. Ditandatangani oleh penerima di pihak klien sebagai konfirmasi penerimaan barang.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum / Bersamaan Pengiriman Fisik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">DO dibuat segera setelah SO disetujui dan barang siap dikirim. Dicetak sebelum kendaraan pengiriman berangkat. Status diperbarui ke "Delivered" saat barang terkonfirmasi diterima pelanggan.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Alur Status</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Status Surat Jalan</h6>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        <span class="px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded text-[10px] font-semibold">Pending</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 rounded text-[10px] font-semibold">Shipped (Dalam Perjalanan)</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300 rounded text-[10px] font-semibold">Delivered (Tiba & Diterima)</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Fitur Print -->
        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-200 dark:border-blue-800/50 space-y-1.5">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5 text-xs">
                <FileText :size="16" /> Fitur Cetak (Print DO)
            </h5>
            <p class="text-blue-700 dark:text-blue-300">Setiap Surat Jalan memiliki tombol <b>"Print"</b> yang menghasilkan PDF resmi berformat standar dengan kop perusahaan, tanda tangan pengirim, dan kolom tanda tangan penerima. File PDF dapat langsung diunduh atau dikirim via email.</p>
        </div>

        <!-- Relasi ke Invoice -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-xl border border-emerald-200 dark:border-emerald-800/50 space-y-1.5">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5 text-xs">
                <ClipboardCheck :size="16" /> Relasi DO ke Invoice Penjualan
            </h5>
            <ul class="list-disc pl-4 space-y-1 text-emerald-900/90 dark:text-emerald-300/90">
                <li>Satu Invoice dapat memiliki <b>beberapa DO</b> (pengiriman parsial/bertahap).</li>
                <li>Satu DO mengacu pada <b>satu Sales Order</b> sumber sebagai referensi.</li>
                <li>Nomor DO tertera pada Invoice sebagai bukti pengiriman fisik sudah terjadi sebelum penagihan.</li>
                <li>Status pengiriman di Invoice (kolom <code>delivery_status</code>) diperbarui otomatis berdasarkan status DO terkait.</li>
            </ul>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> Perhatian: DO Bukan Pengganti Invoice
            </h5>
            <p class="text-amber-700 dark:text-amber-300">Surat Jalan <b>tidak memiliki nilai keuangan</b> dan tidak dapat dijadikan dasar penagihan atau pengakuan pendapatan. Selalu pastikan Invoice resmi diterbitkan terpisah untuk keperluan akuntansi dan perpajakan.</p>
        </div>
    </div>
</template>
