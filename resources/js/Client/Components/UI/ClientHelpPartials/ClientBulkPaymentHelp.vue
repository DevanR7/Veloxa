<script setup>
import { Layers, Info, CreditCard, Upload, CheckSquare, List, AlertTriangle, Wallet } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-violet-50 dark:bg-violet-900/20 border border-violet-200 dark:border-violet-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-violet-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Layers :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-violet-950 dark:text-violet-200">Pembayaran Massal Tagihan (Bulk Payment)</h4>
                <p class="text-xs text-violet-800 dark:text-violet-300 mt-1 leading-relaxed">
                    Fitur efisiensi kas untuk melunasi beberapa faktur invoice sekaligus dalam satu nomor transaksi gabungan. Menghemat biaya transfer administrasi antar bank dan mempercepat rekonsiliasi piutang.
                </p>
            </div>
        </div>

        <!-- Cara Kerja -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-violet-600" /> Tahapan Pelunasan Massal Multi-Invoice
            </h5>

            <div class="space-y-2.5">
                <!-- Step 1 -->
                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-violet-600 text-white font-bold text-[10px]">1</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                            <CheckSquare :size="14" /> Seleksi Daftar Invoice Tertunggak
                        </h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Buka menu <strong>Bayar Tagihan Sekaligus</strong>. Sistem menampilkan seluruh invoice berstatus <em>Unpaid</em> dan <em>Partially Paid</em> yang diurutkan menurut prioritas tanggal jatuh tempo. Centang kotak seleksi invoice yang ingin dilunasi.
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-violet-600 text-white font-bold text-[10px]">2</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                            <CreditCard :size="14" /> Pemilihan Jalur Pembayaran
                        </h6>
                    </div>
                    <div class="text-xs text-gray-600 dark:text-gray-300 pl-7 space-y-1.5 leading-relaxed">
                        <p>Dua opsi pembayaran massal tersedia:</p>
                        <ul class="list-disc pl-4 space-y-1">
                            <li><strong>Midtrans (Instan):</strong> Melunasi seluruh kumpulan tagihan dalam satu nomor Virtual Account atau kode QRIS gabungan. Langsung terverifikasi lunas tanpa upload slip.</li>
                            <li><strong>Transfer Bank Manual:</strong> Transfer ke rekening resmi perusahaan kami sesuai nominal total, lalu unggah bukti transfer untuk diverifikasi staf keuangan.</li>
                        </ul>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-violet-600 text-white font-bold text-[10px]">3</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                            <List :size="14" /> Rekapitulasi Riwayat Pembayaran Massal
                        </h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Setiap transaksi gabungan memiliki nomor referensi unik pada menu <strong>Riwayat Pembayaran Massal</strong>. Anda dapat melihat kembali rincian invoice yang tercakup beserta status persetujuan auditnya.
                    </p>
                </div>
            </div>
        </div>

        <!-- Penggunaan Saldo Deposit -->
        <div class="bg-emerald-50/60 dark:bg-emerald-950/20 p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/40 space-y-1.5 text-xs">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-300 flex items-center gap-1.5">
                <Wallet :size="16" class="text-emerald-600" /> Kombinasi Pemotongan Saldo Deposit
            </h5>
            <p class="text-emerald-700/90 dark:text-emerald-400/90 leading-relaxed">
                Jika perusahaan Anda memiliki deposit kredit dari kelebihan setor atau nota retur, sistem mengizinkan pemotongan saldo deposit terlebih dahulu, dan sisa kekurangannya dilunasi melalui transfer bank.
            </p>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Ketelitian Nominal Pembayaran Gabungan</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Untuk pembayaran manual, pastikan nilai transfer sama persis dengan angka total yang tertera di form pembayaran massal hingga 3 digit terakhir untuk mempermudah pencocokan mutasi bank otomatis.
            </p>
        </div>
    </div>
</template>
