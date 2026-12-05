<script setup>
import { Receipt, Info, HelpCircle, CreditCard, Upload, Wallet, FileDown, AlertTriangle, CheckCircle2, Clock, XCircle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Receipt :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">Modul Invoice & Tagihan Resmi</h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Pusat pengelolaan dan pemantauan faktur tagihan resmi yang diterbitkan untuk perusahaan Anda. Dilengkapi sarana pelunasan digital instan, konfirmasi transfer manual, dan unduhan salinan PDF legal.
                </p>
            </div>
        </div>

        <!-- Status Invoice -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Status Pembayaran Tagihan
            </h5>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                <div class="p-3 rounded-xl border border-amber-200 dark:border-amber-800/40 bg-amber-50/60 dark:bg-amber-950/20 space-y-1">
                    <span class="font-bold text-amber-700 dark:text-amber-400 block flex items-center gap-1">
                        <Clock :size="12" /> UNPAID
                    </span>
                    <span class="text-[11px] text-gray-600 dark:text-gray-400">Tagihan terbit dan belum ada pembayaran masuk.</span>
                </div>

                <div class="p-3 rounded-xl border border-blue-200 dark:border-blue-800/40 bg-blue-50/60 dark:bg-blue-950/20 space-y-1">
                    <span class="font-bold text-blue-700 dark:text-blue-400 block flex items-center gap-1">
                        <CreditCard :size="12" /> PARTIAL
                    </span>
                    <span class="text-[11px] text-gray-600 dark:text-gray-400">Telah dibayar sebagian, menyisakan saldo sisa.</span>
                </div>

                <div class="p-3 rounded-xl border border-emerald-200 dark:border-emerald-800/40 bg-emerald-50/60 dark:bg-emerald-950/20 space-y-1">
                    <span class="font-bold text-emerald-700 dark:text-emerald-400 block flex items-center gap-1">
                        <CheckCircle2 :size="12" /> PAID
                    </span>
                    <span class="text-[11px] text-gray-600 dark:text-gray-400">Lunas 100% dan diverifikasi oleh keuangan.</span>
                </div>

                <div class="p-3 rounded-xl border border-red-200 dark:border-red-800/40 bg-red-50/60 dark:bg-red-950/20 space-y-1">
                    <span class="font-bold text-red-700 dark:text-red-400 block flex items-center gap-1">
                        <XCircle :size="12" /> CANCELLED
                    </span>
                    <span class="text-[11px] text-gray-600 dark:text-gray-400">Dibatalkan resmi karena retur atau koreksi data.</span>
                </div>
            </div>
        </div>

        <!-- Metode Pembayaran -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-emerald-600" /> Metode & Pilihan Pelunasan Tagihan
            </h5>

            <!-- Midtrans -->
            <div class="bg-blue-50/60 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/40 rounded-xl p-3.5 space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-600 text-white font-bold text-[10px]">1</span>
                    <h6 class="font-bold text-blue-900 dark:text-blue-200 text-xs flex items-center gap-1.5">
                        <CreditCard :size="14" /> Pembayaran Online Instan (Midtrans)
                    </h6>
                </div>
                <p class="text-xs text-blue-800 dark:text-blue-300 pl-7 leading-relaxed">
                    Klik <strong>Bayar Sekarang</strong> pada halaman detail invoice. Sistem membangkitkan transaksi Midtrans otomatis. Metode yang tersedia mencakup <strong>Virtual Account Bank</strong> (BCA, Mandiri, BRI, BNI), <strong>QRIS</strong>, dan <strong>E-Wallet</strong>. Status tagihan otomatis terupdate lunas seketika tanpa perlu unggah bukti transfer.
                </p>
            </div>

            <!-- Upload Bukti -->
            <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-gray-700 text-white font-bold text-[10px]">2</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <Upload :size="14" /> Konfirmasi Transfer Bank Manual
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Pilih metode transfer manual, pilih rekening tujuan perusahaan kami, input nominal bayar, dan lampirkan berkas foto bukti setoran (JPEG/PNG/PDF, maks 2MB). Transaksi akan diverifikasi oleh bagian akuntansi dalam kurun waktu 1x24 jam kerja.
                </p>
            </div>

            <!-- Saldo Deposit -->
            <div class="bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/40 rounded-xl p-3.5 space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-emerald-600 text-white font-bold text-[10px]">3</span>
                    <h6 class="font-bold text-emerald-900 dark:text-emerald-200 text-xs flex items-center gap-1.5">
                        <Wallet :size="14" /> Pemanfaatan Saldo Deposit (Kredit Retur)
                    </h6>
                </div>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 pl-7 leading-relaxed">
                    Jika perusahaan Anda memiliki deposit dari kelebihan transfer terdahulu atau nota kredit retur, Anda dapat mencentang opsi <strong>Gunakan Saldo</strong> untuk langsung memotong nilai tagihan berjalan.
                </p>
            </div>
        </div>

        <!-- Unduh PDF -->
        <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1.5 text-xs">
            <h5 class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                <FileDown :size="16" class="text-blue-500" /> Pengunduhan Dokumen Faktur Pajak & Invoice PDF
            </h5>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Tekan tombol <strong>Cetak / PDF</strong> pada halaman detail invoice untuk mengunduh salinan faktur ber-watermark resmi. Dokumen ini sah digunakan untuk keperluan verifikasi pajak dan arsip keuangan internal Anda.
            </p>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Formulasi Perhitungan Saldo Sisa Tagihan</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Sisa tagihan dihitung: <code class="px-1.5 py-0.5 bg-amber-100 dark:bg-amber-900/40 rounded text-[10px]">(Total Nilai Invoice + Penyesuaian Debit) - Pembayaran Terverifikasi - Retur Kredit - Penyesuaian Kredit</code>. Seluruh penyesuaian yang disetujui admin akan langsung memotong sisa kewajiban pembayaran Anda secara otomatis.
            </p>
        </div>
    </div>
</template>
