<script setup>
import { 
    Network, 
    AlertTriangle, 
    Info, 
    Archive, 
    HelpCircle, 
    FileSpreadsheet, 
    Layers, 
    ShieldCheck, 
    CheckCircle2, 
    UserCheck, 
    MapPin, 
    Clock,
    Package,
    Tag,
    Boxes
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Package :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Data Induk Produk (Master Products)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Pusat pendefinisian entitas barang dagangan, spesifikasi teknis, merek, kategori, satuan konversi, kuantitas stok multi-cabang, ambang batas pemesanan ulang (Reorder Point), dan pemetaan pemasok utama.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Master Produk
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Katalog Master Barang & Parameter Finansial</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menyimpan identitas teknis dan finansial produk: Kode SKU, Barcode, Nama, Merek, Kategori, Satuan Unit, Status Aktif, Reorder Point, dan Pemasok Utama.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencegahan Ghost Stock & Akurasi HPP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah perbedaan nama barang, menghindari stok siluman (ghost stock), dan menjamin perhitungan Harga Pokok Penjualan (HPP) Moving Average berjalan otomatis.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf Inventaris & Purchasing</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh Staf Inventaris/Admin dengan wewenang <code>create-products</code> dan <code>edit-products</code>. Admin HQ melihat konsolidasi, staf cabang melihat stok lokal.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum Transaksi Operasional Dimulai</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib didaftarkan sebelum digunakan dalam siklus pembelian (PO), penjualan (SO/Invoice), maupun Bill of Material (BOM) perakitan manufaktur.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pusat Rujukan Seluruh Siklus ERP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Terintegrasi ke modul Pembelian (PO & GRN), Penjualan (SO & Invoice), Surat Jalan (DO), Mutasi Antar-Gudang, dan Jurnal Otomatis Buku Besar.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Input Manual Form atau Impor Excel</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat diinput manual per produk atau di-import massal via file spreadsheet Excel (.xlsx) dengan pemetaan kolom otomatis oleh sistem backend.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Ketentuan Impor Massal Excel -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileSpreadsheet :size="14" class="text-indigo-500" /> Ketentuan Isian Saat Impor Excel (.xlsx)
            </h5>

            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                <ul class="list-disc list-inside text-gray-600 dark:text-gray-300 space-y-1 pl-1">
                    <li><b>Produk Baru:</b> Jika kolom <code>is_active</code> dikosongkan, sistem otomatis mengisinya dengan status <b>Aktif (true)</b>. Kolom <code>reorder_point</code> kosong otomatis diisi 0.</li>
                    <li><b>Produk Lama (Pembaruan):</b> Jika kolom status atau reorder point kosong saat update, <b>nilai lama tetap dipertahankan</b> (tidak tertimpa atau ter-reset).</li>
                    <li><b>Nilai Kolom Status:</b> Menerima format <code>yes</code>, <code>1</code>, <code>true</code>, <code>aktif</code> atau <code>no</code>, <code>0</code>, <code>false</code>, <code>nonaktif</code>.</li>
                    <li><b>Pemasok Utama:</b> Pemasok yang dicantumkan pada Excel otomatis terdaftar sebagai <b>Pemasok Utama (Primary Supplier)</b> pada tab Pemasok Terdaftar.</li>
                </ul>
            </div>
        </div>

        <!-- 4. Arsitektur Stok Multi-Cabang & Larangan Ubah Stok Manual -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Boxes :size="14" class="text-indigo-500" /> Arsitektur Stok Multi-Cabang & Proteksi Nilai Persediaan
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <Network :size="14" class="text-blue-500" /> Isolasi Stok & Harga per Cabang
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed text-[11px]">
                        Stok dihitung terpisah per cabang gudang. HPP rata-rata (Moving Average) dihitung independen setiap ada barang masuk dari supplier atau transfer cabang.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <ShieldCheck :size="14" class="text-emerald-500" /> Larangan Edit Kuantitas Manual
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed text-[11px]">
                        Form master produk tidak menyediakan input angka stok langsung. Penambahan atau pengurangan kuantitas <b>wajib melalui transaksi resmi</b> (PO, SO, atau Stock Opname).
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Larangan Pengarsipan Produk dengan Transaksi Aktif atau Stok > 0</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Produk yang masih memiliki <b>stok fisik &gt; 0</b> di gudang mana pun atau sedang terikat pada transaksi berjalan (PO/Invoice yang belum selesai) tidak dapat dihapus atau diarsipkan demi menjaga keseimbangan neraca persediaan dan jejak audit akuntansi.
            </p>
        </div>

    </div>
</template>
