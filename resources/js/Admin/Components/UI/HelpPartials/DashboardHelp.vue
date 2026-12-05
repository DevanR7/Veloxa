<script setup>
import { 
    BarChart3, 
    TrendingUp, 
    Droplet, 
    Wallet, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Building2, 
    Sparkles, 
    HelpCircle, 
    Layers, 
    PieChart, 
    FileText, 
    Calendar, 
    Users, 
    Package, 
    Receipt, 
    ShoppingBag, 
    ArrowUpRight, 
    ArrowDownRight, 
    SlidersHorizontal, 
    Download 
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <BarChart3 :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Pusat Kendali Eksekutif & Business Intelligence (Dashboard)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Pusat navigasi strategis dewan direksi dan jajaran manajemen di ERP Trois Dinamika Sentosa. Mengonsolidasikan data ribuan transaksi harian dari 5 modul pilar bisnis (Finance, Sales, Invoices, Purchases, dan Inventory) menjadi visualisasi ringkas, indikator KPI berbobot, deteksi dini kebocoran margin, isolasi multi-cabang, serta sistem peringatan integritas moneter.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Cockpit Eksekutif ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Cockpit Business Intelligence Terpadu</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Antarmuka Business Intelligence (BI) yang merangkum kesehatan finansial dan ritme logistik perusahaan ke dalam metrik moneter, kartu KPI operasional, dan grafik tren analitis yang mudah dicerna.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Keputusan Cepat & Pencegahan Kebocoran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghilangkan kebutaan finansial (<em>financial blindness</em>), mendeteksi kebocoran margin (<em>revenue leakage</em>) sejak dini, menjamin likuiditas kas aman, dan memantau usia piutang agar arus kas tetap lancar.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Direksi, Manajer & Kepala Cabang Terotorisasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat diakses oleh Direktur, GM, Finance Manager, dan Branch Manager dengan visibilitas data yang disaring ketat melalui izin Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">view-dashboard-finance</code>, <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">view-dashboard-sales</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Monitoring Harian, Mingguan, & Tutup Buku</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dipantau setiap pagi oleh pimpinan cabang untuk briefing operasional, setiap akhir pekan oleh Sales Lead untuk evaluasi kuota, dan setiap akhir bulan oleh Finance Director untuk evaluasi laba rugi.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Halaman Awal Navigasi Utama ERP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diakses langsung di rute <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">/admin/dashboard</code>. Rekapitulasi angka dapat dikonsolidasi antar-cabang atau diisolasi per entitas cabang kerja pengguna.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Agregasi Data Real-Time & Caching Cerdas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Query database dioptimasi dengan indexing dan agregasi berkala sehingga ratusan ribu baris transaksi dari buku besar, faktur, dan mutasi kas dapat divisualisasikan dalam hitungan milidetik.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Tiga Metrik Moneter Kunci -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Sparkles :size="14" class="text-indigo-500" /> Trinitas Metrik Moneter Utama: Laba Bersih, Kebocoran, & Likuiditas
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-emerald-700 dark:text-emerald-400 flex items-center gap-1 text-xs">
                            <TrendingUp :size="14" /> Net Profit (Laba Bersih)
                        </span>
                        <ArrowUpRight :size="13" class="text-emerald-500" />
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Total Pemasukan Operasional dikurangi seluruh Pengeluaran (HPP, Biaya Beban Operasional, CapEx, Angsuran Pinjaman).
                    </p>
                    <div class="p-2 bg-emerald-50 dark:bg-emerald-950/30 rounded text-[10px] font-mono text-emerald-800 dark:text-emerald-300 border border-emerald-200/50 dark:border-emerald-900/50">
                        Net Profit = Pendapatan Riil - Total Beban
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-amber-700 dark:text-amber-400 flex items-center gap-1 text-xs">
                            <Droplet :size="14" /> Leakage (Kebocoran)
                        </span>
                        <ArrowDownRight :size="13" class="text-amber-500" />
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mengukur potensi erosi margin kotor akibat Retur Penjualan Klien dan Penyesuaian Diskon Susulan (Invoice Adjustments).
                    </p>
                    <div class="p-2 bg-amber-50 dark:bg-amber-950/30 rounded text-[10px] font-mono text-amber-800 dark:text-amber-300 border border-amber-200/50 dark:border-amber-900/50">
                        Leakage = Retur Jual + Koreksi Diskon
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-blue-700 dark:text-blue-400 flex items-center gap-1 text-xs">
                            <Wallet :size="14" /> Liquidity (Likuiditas)
                        </span>
                        <ShieldCheck :size="13" class="text-blue-500" />
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Total saldo kas riil (uang tunai brankas dan saldo di seluruh rekening bank operasional yang siap dicairkan).
                    </p>
                    <div class="p-2 bg-blue-50 dark:bg-blue-950/30 rounded text-[10px] font-mono text-blue-800 dark:text-blue-300 border border-blue-200/50 dark:border-blue-900/50">
                        Liquidity = Saldo Kas Brankas + Saldo Bank
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Eksplorasi 4 Pilar Kinerja Operasional -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <SlidersHorizontal :size="14" class="text-indigo-500" /> Eksplorasi 4 Dimensi Tab Kinerja Operasional
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Wallet class="text-emerald-500" :size="14" />
                        <span>1. Tab Keuangan & Arus Kas (Finance)</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menampilkan rincian arus kas masuk vs keluar (Cash Flow), tren laba bulanan, belanja modal aset tetap (Capex), cicilan pinjaman bank, serta mutasi setoran modal ekuitas dan prive pemilik usaha.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <ShoppingBag class="text-purple-500" :size="14" />
                        <span>2. Tab Penjualan & Distribusi (Sales)</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menganalisis pipa penjualan (pipeline), rasio konversi Penawaran ke Faktur, serta Dual Sales Attribution (pemecahan komisi berkeadilan antara Primary Sales dan Serving Counter Sales).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Receipt class="text-blue-500" :size="14" />
                        <span>3. Tab Piutang Usaha & Penagihan (Invoices / AR)</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Membedah status pelunasan faktur klien, jadwal umur piutang usaha (AR Aging: lancar, 30 hari, 60 hari, &gt;90 hari), serta radar faktur yang telah jatuh tempo (overdue).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Package class="text-amber-500" :size="14" />
                        <span>4. Tab Pengadaan & Inventaris (Purchases & Inventory)</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mengawasi jadwal jatuh tempo hutang dagang (AP Balance) kepada vendor pemasok, valuasi nilai persediaan barang berdasarkan metode Moving Average HPP, serta deteksi produk slow-moving.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Matriks Filter Cerdas -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Building2 :size="14" class="text-indigo-500" /> Matriks Filter Cerdas: Periode Waktu & Isolasi Cabang
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-indigo-700 dark:text-indigo-400">Rentang Periode Waktu</span>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Pilih <b>YTD</b> (Year-to-Date), <b>QTD</b> (kuartal berjalan), <b>30D</b> (30 hari terakhir), <b>LAST_YEAR</b> (rekap tahun lalu), atau <b>ALL</b> (seluruh riwayat).
                    </p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-indigo-700 dark:text-indigo-400">Isolasi Hak Cabang</span>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Executive Admin dapat membandingkan angka konsolidasian seluruh cabang atau menyaring cabang tertentu. Akun Branch Admin otomatis terkunci pada cabang penempatannya.
                    </p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-indigo-700 dark:text-indigo-400">Filter Wiraniaga (Sales)</span>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Menyaring angka penjualan khusus untuk personil sales tertentu dengan kalkulasi komisi dual attribution otomatis secara transparan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Fitur Ekspor Laporan PDF Eksekutif -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Download :size="14" class="text-indigo-500" /> Fitur Unduh Laporan Eksekutif PDF
            </h5>
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Pengguna dengan hak akses eksekutif dapat mencetak ringkasan visual performa korporasi dalam bentuk berkas PDF beresolusi tinggi dengan mengklik tombol <strong>Unduh Laporan</strong> di bilah filter. Laporan ini mencakup grafik perbandingan kas, perincian laba rugi, dan ringkasan persediaan siap bawa untuk rapat dewan direksi.
                </p>
            </div>
        </div>

        <!-- 7. Tanya Jawab Seputar Dashboard -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Tanya Jawab Seputar Dashboard Eksekutif
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Mengapa Laba Bersih Dashboard berbeda dengan Laporan Laba Rugi Resmi?</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Kartu Laba Bersih di Dashboard merefleksikan <i>Net Cash & Operating Profit</i> berbasis kas masuk dan faktur aktual periode terpilih. Laporan Laba Rugi Resmi Akuntansi menggunakan prinsip akrual penuh (Accrual Basis) yang memperhitungkan jurnal penyusutan aset tetap, amortisasi sewa di muka, dan provisi pajak badan.
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Mengapa tab Penjualan atau Keuangan tidak muncul di akun tertentu?</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Visibilitas setiap tab dilindungi oleh izin granular Spatie (misal: <code>view-dashboard-finance</code> untuk tab keuangan, <code>view-dashboard-sales</code> untuk tab penjualan). Jika tab tidak muncul, administrator belum menyematkan izin tersebut pada peran (role) akun pengguna.
                    </p>
                </div>
            </div>
        </div>

        <!-- 8. Alert / Peringatan Dini Sistem Integritas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Sistem Peringatan Dini Eksekutif (Executive System Alerts):</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Sistem ERP secara otomatis mendeteksi anomali administratif dan menampilkan spanduk peringatan di bagian atas dashboard apabila terdeteksi kondisi: (1) <b>Rekonsiliasi Bank Tertunda</b> pada rekening koran aktif, (2) <b>Tutup Buku Tahunan Belum Tuntas</b> pada tahun buku lampau, atau (3) <b>Faktur Kritis Melampaui Jatuh Tempo</b> (&gt;60 hari).
            </p>
        </div>

    </div>
</template>
