<script setup>
import { LayoutDashboard, TrendingUp, Clock, AlertTriangle, BarChart3, ShoppingBag, Info, Filter } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <LayoutDashboard :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">Dashboard Portal Klien</h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Pusat kendali utama yang menyajikan ringkasan <em>real-time</em> performa pembelian, status tagihan, saldo deposit, serta aktivitas pesanan Anda. Data ditampilkan khusus untuk perusahaan yang sedang aktif.
                </p>
            </div>
        </div>

        <!-- Fitur Utama Dashboard -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Info :size="14" class="text-blue-500" /> Komponen & Metrik pada Dashboard
            </h5>

            <div class="grid grid-cols-1 gap-3 text-xs">
                <!-- Statistik Kartu Utama -->
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <TrendingUp :size="16" class="text-emerald-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Kartu Ringkasan Keuangan</h6>
                    </div>
                    <ul class="space-y-1.5 text-gray-600 dark:text-gray-300 pl-6 list-disc">
                        <li><strong>Total Tagihan Berjalan:</strong> Sisa piutang dari seluruh invoice yang belum lunas (status <em>Unpaid</em> & <em>Partially Paid</em>).</li>
                        <li><strong>Invoice Overdue:</strong> Jumlah tagihan yang sudah melewati tanggal jatuh tempo — memerlukan perhatian segera.</li>
                        <li><strong>Total Pembayaran Tahun Ini:</strong> Akumulasi pembayaran yang sudah Anda selesaikan (status <em>Completed</em>) di tahun terpilih.</li>
                        <li><strong>Saldo Deposit:</strong> Kelebihan bayar atau kredit yang tersedia dan bisa digunakan untuk melunasi tagihan berikutnya.</li>
                    </ul>
                </div>

                <!-- Aging Piutang -->
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <AlertTriangle :size="16" class="text-amber-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Analisis Aging Piutang</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Grafik donat yang memecah tagihan berdasarkan umur keterlambatan: <strong>Aman (Belum JT)</strong>, <strong>Telat 1-30 Hari</strong>, <strong>Telat 31-60 Hari</strong>, dan <strong>Telat &gt; 60 Hari</strong>. Semakin banyak di zona merah, semakin mendesak untuk segera dilunasi.
                    </p>
                </div>

                <!-- Trend Pembelian -->
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <BarChart3 :size="16" class="text-blue-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Grafik Trend Pembelian Bulanan</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Menampilkan nilai transaksi pembelian (dari Invoice yang terbit) per bulan selama tahun terpilih. Gunakan ini untuk memantau pola belanja dan membandingkan antar bulan.
                    </p>
                </div>

                <!-- Top Produk -->
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <ShoppingBag :size="16" class="text-purple-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Top 10 Produk Terlaris</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Daftar 10 produk yang paling banyak Anda beli (berdasarkan kuantitas) selama tahun terpilih. Data ini bersumber dari item-item di Invoice yang sudah diproses.
                    </p>
                </div>

                <!-- Aktivitas Tertunda -->
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <Clock :size="16" class="text-orange-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Aktivitas Tertunda & Tagihan Mendesak</h6>
                    </div>
                    <ul class="space-y-1.5 text-gray-600 dark:text-gray-300 pl-6 list-disc">
                        <li><strong>Pesanan Menunggu Review:</strong> Draft pesanan yang sudah diajukan dan sedang ditinjau oleh Tim Sales.</li>
                        <li><strong>Request Perubahan Pending:</strong> Pengajuan perubahan pesanan yang belum direspon oleh Admin.</li>
                        <li><strong>Tagihan Terdekat Jatuh Tempo:</strong> 6 invoice teratas yang paling mendesak (diurutkan dari jatuh tempo terdekat).</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Filter Periode Tahun & Peringatan Real-Time -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Filter Periode Tahun & Sifat Data Real-Time</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Gunakan dropdown tahun di bagian atas dashboard untuk memfilter data trend pembelian, top produk, dan histori pembayaran. Kartu tagihan berjalan dan aging piutang selalu menampilkan data akumulasi berjalan (real-time) yang belum terselesaikan.
            </p>
        </div>
    </div>
</template>
