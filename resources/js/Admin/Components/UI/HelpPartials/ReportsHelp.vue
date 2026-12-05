<script setup>
import { 
    FileBarChart, LineChart, BookOpen, SlidersHorizontal, Package, 
    Layers, CheckCircle2, FileText, Download, Scale, ArrowRightLeft,
    TrendingUp, ShieldCheck, DollarSign, Calendar, HelpCircle, AlertTriangle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FileBarChart :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Pusat Laporan Finansial & Analitik Bisnis (Executive Reports)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Pusat intelijen data yang menyuling jutaan baris transaksi operasional menjadi laporan resmi berstandar akuntansi nasional (Neraca Keuangan, Laba Rugi Komprehensif, Arus Kas, Buku Besar, Aging Piutang, dan Kartu Stok Fisik Gudang).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Pusat Laporan Finansial
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Rangkaian Laporan Keuangan & Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Laporan primer (Laba Rugi, Neraca, Arus Kas), laporan manajerial (Jadwal Umur Piutang/Hutang), serta audit logistik (Kartu Stok Gudang) yang disajikan interaktif.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Keputusan Strategis & Kepatuhan Audit</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menyediakan data komprehensif mengenai laba bersih riil, likuiditas kas, kesehatan piutang dagang, dan kepatuhan pajak bagi manajemen, perbankan, dan auditor.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Direksi, Kepala Cabang & Tim Akuntan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diakses oleh jajaran eksekutif, manajer keuangan, dan auditor berwenang dengan cakupan data yang dapat difilter per cabang maupun konsolidasi seluruh grup usaha.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Real-Time On-Demand & Tutup Periode</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat dipantau setiap hari secara real-time mengikuti mutasi harian, serta dicetak resmi pada akhir bulan atau akhir tahun buku setelah rekonsiliasi tuntas.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Laporan & Berkas Ekspor PDF/Excel</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/reports/*</code>. Mendukung penelusuran detail (<em>drill-down</em>) baris transaksi dan ekspor berkas ber-kop surat resmi.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Query Agregasi SQL Berindeks Kilat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghitung saldo debit/kredit jutaan baris jurnal secara instan dalam hitungan milidetik dengan filter fleksibel berdasarkan cabang, periode tanggal, dan kategori akun.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Spektrum Lima Laporan Utama ERP -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileText :size="14" class="text-blue-500" /> Katalog Menu Laporan Finansial & Operasional
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- Laba Rugi -->
                <div class="p-3.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <TrendingUp :size="16" class="text-emerald-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Laporan Laba Rugi (Profit & Loss)</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghitung Penjualan Bersih dikurangi Beban Pokok Penjualan (HPP) menghasilkan Laba Kotor, lalu dikurangi seluruh Beban Operasional untuk memotret Laba Bersih periode berjalan.
                    </p>
                </div>

                <!-- Neraca -->
                <div class="p-3.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <Scale :size="16" class="text-blue-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Neraca Keuangan (Balance Sheet)</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menyajikan persamaan dasar akuntansi: Total Aset = Liabilitas (Hutang) + Ekuitas (Modal). Menunjukkan kondisi kekayaan bersih, saldo kas bank, dan posisi modal perusahaan.
                    </p>
                </div>

                <!-- Buku Besar -->
                <div class="p-3.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <BookOpen :size="16" class="text-indigo-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Buku Besar (General Ledger)</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Buku suci audit akuntansi. Menampilkan kronologi mutasi debit, kredit, dan saldo berjalan per akun COA lengkap dengan nomor referensi dokumen sumber transaksi.
                    </p>
                </div>

                <!-- Aging Schedule -->
                <div class="p-3.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <SlidersHorizontal :size="16" class="text-amber-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Jadwal Umur Piutang (Aging Schedule)</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mengelompokkan invoice tertunggak klien ke dalam kurun waktu: Belum Jatuh Tempo, 1–30 hari, 31–60 hari, 61–90 hari, hingga 90+ hari macet untuk penagihan intensif.
                    </p>
                </div>

                <!-- Kartu Stok -->
                <div class="p-3.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5 md:col-span-2">
                    <div class="flex items-center gap-2">
                        <Package :size="16" class="text-teal-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Kartu Stok Gudang (Stock Card)</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pelacakan forensik kuantitas barang masuk (Penerimaan GRN, Retur Penjualan) dan barang keluar (Surat Jalan DO, Pemakaian Material, Penyesuaian Opname) per SKU produk beserta nilai saldo akhir.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Fitur Ekspor Cetak Dokumen Resmi -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Download :size="16" class="text-blue-600 dark:text-blue-400" />
                <span>Standar Ekspor Berkas Resmi (PDF & Excel Spreadsheet)</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Seluruh laporan keuangan dan operasional dilengkapi mesin generator ekspor PDF ber-kop surat resmi yang memuat logo perusahaan, alamat domisili cabang, stempel korporat, dan kolom tanda tangan pimpinan keuangan yang sah untuk rapat RUPS maupun audit perpajakan.
            </p>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Integritas Laporan & Sinkronisasi Ritual Tutup Buku
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Laporan keuangan memproses seluruh transaksi yang telah berstatus <b>Confirmed</b> atau <b>Paid</b>. Untuk penerbitan laporan final tahunan yang diaudit, pastikan ritual <b>Tutup Buku Tahunan (Yearly Closing)</b> telah dijalankan agar saldo laba ditahan (Retained Earnings) dan saldo awal periode buku berikutnya terakumulasi secara sah di General Ledger.
            </p>
        </div>
    </div>
</template>
