<script setup>
import { Receipt, Info, HelpCircle, CreditCard, Upload, Wallet, FileDown, AlertTriangle, CheckCircle2, Clock, XCircle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Receipt :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">Modul Invoice & Tagihan</h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Pusat pengelolaan tagihan resmi yang diterbitkan untuk perusahaan Anda. Lihat status pembayaran, unduh PDF faktur, dan lakukan pelunasan langsung dari portal ini.
                </p>
            </div>
        </div>

        <!-- Status Invoice -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Status Invoice yang Mungkin Muncul
            </h5>

            <div class="grid grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-lg border border-amber-200/70 dark:border-amber-900/40 bg-amber-50/50 dark:bg-amber-950/20">
                    <span class="font-bold text-amber-700 dark:text-amber-400 block mb-0.5 flex items-center gap-1">
                        <Clock :size="12" /> UNPAID
                    </span>
                    <span class="text-[11px] text-gray-600 dark:text-gray-400">Tagihan diterbitkan dan belum ada pembayaran sama sekali.</span>
                </div>
                <div class="p-3 rounded-lg border border-blue-200/70 dark:border-blue-900/40 bg-blue-50/50 dark:bg-blue-950/20">
                    <span class="font-bold text-blue-700 dark:text-blue-400 block mb-0.5 flex items-center gap-1">
                        <CreditCard :size="12" /> PARTIALLY PAID
                    </span>
                    <span class="text-[11px] text-gray-600 dark:text-gray-400">Sebagian sudah dibayar, masih ada sisa tagihan.</span>
                </div>
                <div class="p-3 rounded-lg border border-emerald-200/70 dark:border-emerald-900/40 bg-emerald-50/50 dark:bg-emerald-950/20">
                    <span class="font-bold text-emerald-700 dark:text-emerald-400 block mb-0.5 flex items-center gap-1">
                        <CheckCircle2 :size="12" /> PAID
                    </span>
                    <span class="text-[11px] text-gray-600 dark:text-gray-400">Tagihan telah lunas dan diverifikasi oleh tim keuangan.</span>
                </div>
                <div class="p-3 rounded-lg border border-red-200/70 dark:border-red-900/40 bg-red-50/50 dark:bg-red-950/20">
                    <span class="font-bold text-red-700 dark:text-red-400 block mb-0.5 flex items-center gap-1">
                        <XCircle :size="12" /> CANCELLED
                    </span>
                    <span class="text-[11px] text-gray-600 dark:text-gray-400">Tagihan dibatalkan oleh admin dan tidak berlaku.</span>
                </div>
            </div>
        </div>

        <!-- Metode Pembayaran -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-emerald-600" /> Cara Melakukan Pembayaran
            </h5>

            <!-- Midtrans -->
            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-600 text-white font-bold text-[10px]">1</span>
                    <h6 class="font-bold text-blue-900 dark:text-blue-200 text-xs flex items-center gap-1.5">
                        <CreditCard :size="14" /> Pembayaran Online Instant (Midtrans)
                    </h6>
                </div>
                <p class="text-xs text-blue-800 dark:text-blue-300 pl-7 leading-relaxed">
                    Klik <strong>Bayar Sekarang</strong> pada halaman detail invoice. Sistem membuat transaksi Midtrans otomatis. Metode yang tersedia: <strong>Virtual Account</strong> (BCA, Mandiri, BRI, BNI), <strong>QRIS</strong>, dan <strong>E-Wallet</strong>. Pembayaran langsung terverifikasi tanpa perlu kirim bukti transfer.
                </p>
            </div>

            <!-- Upload Bukti -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-gray-700 text-white font-bold text-[10px]">2</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <Upload :size="14" /> Konfirmasi Transfer Manual
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Pilih metode pembayaran manual (Transfer Bank, Cash, dll), pilih rekening tujuan perusahaan, masukkan nominal, dan upload bukti transfer (format: JPEG/PNG, maks 2MB). Pembayaran masuk dengan status <em>Pending Verification</em> dan akan diverifikasi oleh tim keuangan.
                </p>
            </div>

            <!-- Saldo Deposit -->
            <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-emerald-600 text-white font-bold text-[10px]">3</span>
                    <h6 class="font-bold text-emerald-900 dark:text-emerald-200 text-xs flex items-center gap-1.5">
                        <Wallet :size="14" /> Gunakan Saldo Deposit (Kredit)
                    </h6>
                </div>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 pl-7 leading-relaxed">
                    Jika perusahaan Anda memiliki saldo deposit (dari kelebihan bayar atau retur kredit), Anda dapat mencentang opsi <strong>Gunakan Saldo</strong> saat pembayaran. Saldo akan dipotong otomatis dari jumlah tagihan, dan sisanya bisa dibayar via transfer atau Midtrans.
                </p>
            </div>
        </div>

        <!-- Unduh PDF -->
        <div class="bg-gray-50 dark:bg-zinc-800/50 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-800 space-y-2 text-xs">
            <h5 class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                <FileDown :size="16" class="text-blue-500" /> Unduh Dokumen PDF
            </h5>
            <p class="text-gray-600 dark:text-gray-400 leading-relaxed">
                Tekan tombol <strong>Cetak / PDF</strong> pada halaman detail invoice untuk mengunduh salinan faktur resmi dalam format PDF. Dokumen ini dapat digunakan sebagai bukti tagihan untuk arsip internal perusahaan Anda.
            </p>
        </div>

        <!-- Sisa Tagihan -->
        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5 text-xs">
                <AlertTriangle :size="16" /> Perhitungan Sisa Tagihan
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs leading-relaxed">
                Sisa tagihan dihitung: <code class="px-1.5 py-0.5 bg-amber-100 dark:bg-amber-900/40 rounded text-[10px]">(Total Invoice + Penyesuaian Debit) - Pembayaran Lunas - Retur - Penyesuaian Kredit</code>. Retur penjualan dan nota penyesuaian yang terbit akan otomatis mengurangi jumlah tagihan Anda.
            </p>
        </div>
    </div>
</template>
