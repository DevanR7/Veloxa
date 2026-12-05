<script setup>
import { 
    Ruler, 
    HelpCircle, 
    Layers, 
    ShieldCheck, 
    CheckCircle2, 
    FileText, 
    AlertTriangle, 
    Package,
    Boxes,
    Barcode,
    Scale,
    RotateCcw,
    Trash2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- Overview Header -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-amber-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Ruler :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-950 dark:text-amber-200">
                    Modul Satuan Produk (Units of Measure / UoM)
                </h4>
                <p class="text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                    Pusat standarisasi unit pengukuran barang fisik dan jasa dalam ekosistem ERP Trois Dinamika Sentosa (misal: Pcs, Box, Dus, Pack, Meter, Roll, Kg, Liter, Set). Menjamin keseragaman penghitungan stok gudang, kejelasan fisik saat serah terima pengiriman, serta keakuratan penagihan faktur komersial.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analysis Section -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-amber-500" /> Analisis Konseptual 5W + 1H — Satuan Ukur di ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Master Kamus Satuan Pengukuran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Data acuan unit kuantitas baku yang melekat pada setiap SKU produk untuk menentukan bagaimana stok barang dihitung, ditimbang, atau diukur dalam seluruh alur operasional.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Presisi Stok & Mencegah Salah Tafsir</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghindari ambiguitas kuantitas antara tim Sales, ekspedisi gudang, dan klien. Memastikan tidak terjadi kekeliruan seperti pengiriman 10 Dus padahal klien hanya memesan 10 Pcs.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Inventory Admin, Sales & Tim Logistik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi oleh Administrator / Master Data Controller. Digunakan oleh Tim Sales saat membuat Order, Tim Purchasing saat PO, dan Operator Gudang saat Stock Opname.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Saat Onboarding Produk & Variasi Baru</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Ditetapkan di awal sebelum barang didaftarkan ke katalog produk, atau saat perusahaan mulai mendistribusikan barang dengan kemasan baru yang belum ada di daftar satuan aktif.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Seluruh Rantai Dokumen Bisnis ERP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Terintegrasi di Master Produk, Penawaran (Quotation), Sales Order, Surat Jalan (DO), Faktur Penjualan (Invoice), Purchase Order, Bukti Penerimaan Barang (GRN), dan Bill of Materials.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Foreign Key Relasional & Proteksi Integritas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap produk menyimpan <code class="font-bold">unit_id</code>. Sistem memblokir penghapusan satuan yang sudah memiliki riwayat produk untuk mencegah rusaknya data historis mutasi stok.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4 Pilar Standarisasi Satuan di ERP -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="15" class="text-amber-600 dark:text-amber-400" />
                4 Pilar Standarisasi Satuan di Sistem ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <!-- Pilar 1 -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Package :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                        <span>1. Base Unit of Measure (Satuan Dasar)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Setiap SKU produk wajib memiliki tepat 1 (satu) satuan dasar. Seluruh penghitungan saldo kartu stok, mutasi transfer gudang, dan kalkulasi HPP (Harga Pokok Penjualan) dievaluasi dalam satuan dasar ini.
                    </p>
                    <div class="bg-amber-50/60 dark:bg-amber-950/20 p-2.5 rounded-lg border border-amber-200/60 dark:border-amber-900/40 text-[11px] text-amber-900 dark:text-amber-300">
                        <strong>Tips:</strong> Jika barang berupa cairan, tentukan apakah satuan dasar menggunakan <strong>Liter</strong> atau <strong>Botol</strong> sesuai unit terkecil yang biasa diperjualbelikan.
                    </div>
                </div>

                <!-- Pilar 2 -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Barcode :size="16" class="text-blue-600 dark:text-blue-400 shrink-0" />
                        <span>2. Nomenklatur Baku & Bersih</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Gunakan penamaan yang singkat, baku, dan seragam. Hindari membuat variasi singkatan yang redundan untuk entitas yang sama (contoh: jangan membuat "Pcs", "PCS", "Pieces", dan "Buah" sekaligus).
                    </p>
                    <div class="bg-blue-50/60 dark:bg-blue-950/20 p-2.5 rounded-lg border border-blue-200/60 dark:border-blue-900/40 text-[11px] text-blue-900 dark:text-blue-300">
                        <strong>Contoh Standar:</strong> Pcs, Box, Dus, Pack, Meter, Roll, Kg, Gram, Liter, Set, Rim, Lembar, Pasang.
                    </div>
                </div>

                <!-- Pilar 3 -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Boxes :size="16" class="text-purple-600 dark:text-purple-400 shrink-0" />
                        <span>3. Kemasan Bertingkat (Multi-Packaging)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Jika produk yang sama dijual dalam kemasan eceran dan grosir (misal: 1 Dus = 24 Pcs), buat SKU terpisah atau manfaatkan fitur <strong>Bill of Materials (BOM) / Bundling</strong>. Hal ini menjamin pergerakan fisik barang tetap akurat tanpa merusak kartu stok individual.
                    </p>
                </div>

                <!-- Pilar 4 -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Scale :size="16" class="text-emerald-600 dark:text-emerald-400 shrink-0" />
                        <span>4. Kerapian Dokumen Cetak & Barcode</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Satuan yang rapi akan langsung muncul di label barcode produk, tabel rincian surat jalan (Surat Jalan/DO), dan kolom kuantitas faktur komersial. Memudahkan bagian ekspedisi saat menghitung koli barang dan serah terima ke kurir.
                    </p>
                </div>
            </div>
        </div>

        <!-- Section: Aturan Ketat Integritas Data & Siklus Hidup -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-3">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <ShieldCheck :size="16" class="text-amber-600 dark:text-amber-400" />
                Aturan Integritas Data: Soft Delete vs Nonaktif vs Hard Delete
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Di sistem ERP ini, satuan produk dilindungi oleh mekanisme validasi relasional yang sangat ketat untuk menjamin rekam jejak audit tidak pernah rusak:
            </p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
                <!-- Aturan 1: Satuan Terikat Produk -->
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-red-200 dark:border-red-900/40 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-red-600 dark:text-red-400 text-xs">
                        <AlertTriangle :size="14" />
                        <span>Terikat Produk</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Jika satuan pernah digunakan oleh SKU produk (baik produk aktif maupun yang diarsip), maka satuan <strong>TIDAK BISA DIARSIPKAN</strong> dan <strong>TIDAK BISA DIHAPUS PERMANEN</strong>.
                    </p>
                    <span class="inline-block mt-1 font-mono text-[10px] text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-950/40 px-1.5 py-0.5 rounded">
                        products()->withTrashed()->count() > 0
                    </span>
                </div>

                <!-- Aturan 2: Nonaktifkan Saja -->
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-amber-200 dark:border-amber-900/40 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-amber-600 dark:text-amber-400 text-xs">
                        <RotateCcw :size="14" />
                        <span>Solusi: Nonaktifkan</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Jika satuan tidak lagi diproduksi atau dijual, ubah statusnya menjadi <strong>Nonaktif</strong>. Satuan ini tidak akan muncul lagi di dropdown produk baru, namun data historis transaksi masa lalu tetap aman.
                    </p>
                </div>

                <!-- Aturan 3: Hapus Permanen -->
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-emerald-200 dark:border-emerald-900/40 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-emerald-600 dark:text-emerald-400 text-xs">
                        <Trash2 :size="14" />
                        <span>Force Delete Aman</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Hapus permanen hanya diizinkan untuk satuan yang <strong>belum pernah dikaitkan ke produk apa pun</strong> (misal terjadi salah ketik atau salah input saat baru pertama kali dibuat).
                    </p>
                </div>
            </div>
        </div>

        <!-- Section: Tips Praktis Pengelolaan Satuan -->
        <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-xl flex items-start gap-3">
            <CheckCircle2 :size="20" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-emerald-900 dark:text-emerald-200">
                <span class="font-bold block">Praktek Terbaik Master Data Satuan</span>
                <p class="text-[11px] leading-relaxed">
                    Jangan pernah mengubah makna satuan yang sudah aktif (misal mengedit nama dari "Pcs" menjadi "Box") karena akan menyebabkan seluruh stok dan riwayat kartu stok produk yang memakainya berubah makna secara sepihak. Jika membutuhkan satuan "Box", buatlah entitas data satuan baru.
                </p>
            </div>
        </div>

    </div>
</template>
