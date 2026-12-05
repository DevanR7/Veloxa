<script setup>
import {
    FileSpreadsheet, ArrowRight, Landmark, HelpCircle, Wrench,
    AlertTriangle, Info, CheckCircle2, Package, Network, Clock, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-cyan-50 dark:bg-cyan-950/20 border border-cyan-200 dark:border-cyan-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-cyan-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FileSpreadsheet :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-cyan-950 dark:text-cyan-200">
                    Modul Bill of Materials (BOM / Resep Produksi)
                </h4>
                <p class="text-xs text-cyan-800 dark:text-cyan-300 mt-1 leading-relaxed">
                    Resep dan formula baku daftar komponen material yang dibutuhkan untuk menghasilkan satu unit produk jadi (<em>finished goods</em>). BOM merupakan fondasi utama modul manufaktur ERP yang menentukan alokasi material, kebutuhan kuantitas bahan, serta perhitungan otomatis Harga Pokok Produksi (HPP).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-cyan-500" /> Analisis Konseptual 5W + 1H — Bill of Materials
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-cyan-100 text-cyan-800 dark:bg-cyan-900/40 dark:text-cyan-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Daftar Komponen & Formula Takaran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen master yang mendefinisikan produk jadi output, daftar seluruh bahan baku mentah (<em>raw materials</em>), kuantitas rasio per 1 unit output, serta estimasi persentase toleransi penyusutan (<em>scrap loss</em>).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Presisi Bahan Baku & Kalkulasi HPP Otomatis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah pemborosan material di lantai pabrik, memastikan ketersediaan bahan sebelum mesin dijalankan, serta mengakumulasi biaya modal produksi secara akurat ke buku besar persediaan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim R&D, PPIC & Supervisor Pabrik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dirumuskan oleh tim Litbang (R&D) atau Product Engineer, disetujui Manajer Produksi/PPIC, dan menjadi acuan mutlak bagi operator pabrik saat memproses Perintah Produksi (SPK/PO).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum Perintah Kerja Produksi Diterbitkan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        BOM wajib dibuat dan berstatus aktif sebelum surat perintah kerja pabrik dirilis, serta diperbarui saat terjadi pergantian spesifikasi bahan mentah atau optimasi efisiensi resep.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Manufaktur > Bill of Materials</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/bill-of-materials</code>. Data formula ini terhubung langsung dengan modul Perintah Produksi (Production Orders) dan modul Inventori Gudang Bahan Baku.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">BOM → Work Order → Mutasi Persediaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Saat Work Order dieksekusi, sistem secara otomatis mengalokasikan stok bahan baku (reservasi), memotong saldo fisik komponen, dan mengkreditkan stok barang jadi saat selesai.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Alur Siklus Produksi & Analogi Resep -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Wrench :size="16" class="text-cyan-600 dark:text-cyan-400" />
                <span>Analogi & Mekanisme Alur Kerja Bill of Materials</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Seperti <b>"Resep Kuliner Profesional"</b>, BOM menentukan bahan mentah apa saja yang harus disiapkan dan berapa takaran pasti per porsinya. Dalam manufaktur Trois Dinamika Sentosa, alurnya berjalan sebagai berikut:
            </p>
            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <span class="px-2.5 py-1 bg-cyan-100 dark:bg-cyan-900/40 text-cyan-800 dark:text-cyan-300 rounded-lg text-[10px] font-bold border border-cyan-300 dark:border-cyan-700">1. Master Resep (BOM)</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-300 rounded-lg text-[10px] font-semibold border border-blue-200 dark:border-blue-800">2. Perintah Produksi (SPK)</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-rose-100 dark:bg-rose-900/40 text-rose-800 dark:text-rose-300 rounded-lg text-[10px] font-semibold border border-rose-200 dark:border-rose-800">3. Potong Stok Komponen (-)</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300 rounded-lg text-[10px] font-bold border border-emerald-300 dark:border-emerald-700">4. Tambah Stok Produk Jadi (+)</span>
            </div>
        </div>

        <!-- 4. Kalkulasi HPP Otomatis -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Landmark :size="16" class="text-indigo-600 dark:text-indigo-400" />
                <span>Kalkulasi Otomatis HPP (Harga Pokok Produksi)</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Sistem menghitung nilai modal barang jadi secara otomatis berdasarkan rumus:
            </p>
            <div class="p-3 bg-indigo-50/60 dark:bg-indigo-950/30 rounded-lg border border-indigo-200 dark:border-indigo-800/60 font-mono text-center text-xs font-bold text-indigo-900 dark:text-indigo-300">
                HPP Produk Jadi = Σ (Kuantitas Komponen × HPP Moving Average Komponen) + Biaya Konversi (Jika Ada)
            </div>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                Nilai ini secara otomatis mendebit akun <em>Persediaan Barang Jadi</em> dan mengkredit akun <em>Persediaan Bahan Baku</em> pada General Ledger akuntansi saat produksi dinyatakan rampung (Finished).
            </p>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Aturan Versi BOM Tunggal & Larangan Edit SPK Aktif
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Setiap satu produk jadi hanya boleh memiliki <b>satu versi BOM yang aktif</b> dalam satu waktu. Mengubah formula BOM tidak akan mengubah kuantitas pada Perintah Produksi yang telah berstatus <em>In Progress</em> demi menjaga konsistensi audit trail dan mencegah selisih fisik persediaan di lantai pabrik.
            </p>
        </div>
    </div>
</template>
