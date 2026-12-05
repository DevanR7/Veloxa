<script setup>
import { 
    Tags, 
    FolderOpen, 
    Star, 
    HelpCircle, 
    Layers, 
    ShieldCheck, 
    CheckCircle2, 
    AlertTriangle, 
    Package, 
    Search,
    Grid,
    RotateCcw
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- Overview Header -->
        <div class="bg-purple-50 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-purple-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Tags :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-purple-950 dark:text-purple-200">
                    Modul Kategori & Merek Produk (Categories & Brands)
                </h4>
                <p class="text-xs text-purple-800 dark:text-purple-300 mt-1 leading-relaxed">
                    Pusat taksonomi dan pengelompokan produk dalam ekosistem ERP Trois Dinamika Sentosa. Mengatur hierarki klasifikasi barang (Kategori) dan identitas pabrikan/prinsipal (Merek) untuk mempermudah navigasi katalog, analitik penjualan, dan akurasi pencarian produk.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analysis Section -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-purple-500" /> Analisis Konseptual 5W + 1H — Taksonomi Katalog Produk
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Klasifikasi Taksonomi & Identitas Brand</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dua pilar atribut produk: <strong>Kategori</strong> mengelompokkan jenis komoditas berdasarkan kegunaan/rumpun teknis, sedangkan <strong>Merek (Brand)</strong> menandai produsen resmi atau label dagang.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kecepatan Navigasi & Analitik Laba</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah penumpukan SKU tak beraturan, memudahkan tim sales menyaring katalog saat melayani klien, serta memungkinkan pembuatan laporan penjualan terfilter per kelompok merek atau kategori.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Master Data, Sales & Pembelian</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Ditetapkan oleh Admin Inventory. Menjadi filter utama bagi Tim Sales saat menerbitkan Quotation/Order dan Tim Purchasing saat merencanakan pengadaan per prinsipal supplier.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum Registrasi SKU Produk</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib dipersiapkan terlebih dahulu sebelum menginput atau mengimpor daftar produk massal, sehingga setiap produk baru langsung memiliki rumah taksonomi yang teratur.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Katalog Produk & Portal Publik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Muncul pada sidebar filter Master Produk, dropdown formulir transaksi, pencarian cepat (Global Search), hingga katalog etalase pemesanan online portal klien.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Struktur Relasional Bersih & Safeguard</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tersambung via foreign key <code class="font-bold">category_id</code> dan <code class="font-bold">brand_id</code> pada tabel produk. Penghapusan data dilindungi sistem jika kategori/merek telah menaungi produk historis.
                    </p>
                </div>
            </div>
        </div>

        <!-- 2 Pilar Taksonomi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="15" class="text-purple-600 dark:text-purple-400" />
                2 Pilar Taksonomi Katalog Produk
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <!-- Kategori -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-purple-900 dark:text-purple-300 text-xs">
                        <FolderOpen :size="16" class="text-purple-600 dark:text-purple-400 shrink-0" />
                        <span>1. Kategori Produk (Categories)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Klasifikasi fungsional barang (misal: "Bahan Kimia Industri", "Alat Pelindung Diri / APD", "Peralatan Mekanikal", "Sparepart Mesin").
                    </p>
                    <div class="bg-purple-50/60 dark:bg-purple-950/20 p-2.5 rounded-lg border border-purple-200/60 dark:border-purple-900/40 text-[11px] text-purple-900 dark:text-purple-300 space-y-1">
                        <div>• Membantu tim gudang menata penempatan zona rak penyimpanan (zonasi barang berbahaya, barang kering, alat berat).</div>
                        <div>• Menjadi kriteria pengelompokan saat melakukan Stock Opname parsial.</div>
                    </div>
                </div>

                <!-- Merek -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-300 text-xs">
                        <Star :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                        <span>2. Daftar Merek (Brands)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Identitas prinsipal dagang atau manufaktur produsen (misal: "3M", "Schneider", "Bosch", "Philips", atau Merek Dagang Internal TDS).
                    </p>
                    <div class="bg-amber-50/60 dark:bg-amber-950/20 p-2.5 rounded-lg border border-amber-200/60 dark:border-amber-900/40 text-[11px] text-amber-900 dark:text-amber-300 space-y-1">
                        <div>• Menentukan jalur negosiasi diskon prinsipal pada pengadaan Purchase Order.</div>
                        <div>• Membantu sales menjawab permintaan spesifikasi merek khusus dari tender pengadaan klien.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Aturan Integritas Data & Proteksi Hapus -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-3">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <ShieldCheck :size="16" class="text-purple-600 dark:text-purple-400" />
                Aturan Integritas Relasi Produk (Data Safeguard)
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Kategori dan Merek yang sudah pernah digunakan oleh produk aktif maupun arsip dilindungi dari penghapusan sembarangan:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-red-200 dark:border-red-900/40 space-y-1">
                    <span class="text-xs font-bold text-red-600 dark:text-red-400 block">Dilarang Hapus Permanen Bila Berisi Produk</span>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Jika masih ada produk yang menggunakan kategori atau merek tersebut, sistem memblokir tindakan hapus untuk mencegah produk menjadi yatim (*orphan records*) dan merusak laporan stok.
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-emerald-200 dark:border-emerald-900/40 space-y-1">
                    <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 block">Solusi: Nonaktifkan Status</span>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Gunakan tombol switch toggle <strong>Nonaktif</strong>. Kategori atau merek nonaktif tidak akan muncul di dropdown saat menambah produk baru, namun data historis transaksi masa lalu tetap utuh 100%.
                    </p>
                </div>
            </div>
        </div>

        <!-- Section: Tips Praktek Terbaik -->
        <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-xl flex items-start gap-3">
            <CheckCircle2 :size="20" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-emerald-900 dark:text-emerald-200">
                <span class="font-bold block">Praktek Terbaik Taksonomi Katalog</span>
                <p class="text-[11px] leading-relaxed">
                    Pertahankan jumlah kategori utama agar tetap ringkas dan tidak terlalu granular. Untuk membedakan spesifikasi teknis barang secara detail, gunakan kolom deskripsi atau nama produk ketimbang membuat puluhan kategori mikro yang membingungkan staf gudang.
                </p>
            </div>
        </div>

    </div>
</template>
