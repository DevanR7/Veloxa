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
    Clock 
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-sm text-gray-700 dark:text-gray-300">
        <p>Pusat definisi entitas barang dagangan sebelum digunakan pada seluruh siklus transaksi operasional (PO, SO, Invoice, BOM, dan Stok Opname).</p>
        
        <!-- Panduan 5W + 1H Modul Produk -->
        <div class="bg-indigo-50/70 dark:bg-indigo-950/30 p-5 rounded-xl border border-indigo-200 dark:border-indigo-800/60 space-y-4">
            <h5 class="font-bold text-indigo-900 dark:text-indigo-300 flex items-center gap-2 text-base">
                <HelpCircle :size="18" class="text-indigo-600 dark:text-indigo-400" /> Panduan Komprehensif Modul Produk (5W + 1H)
            </h5>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-indigo-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                        <Layers :size="14" /> WHAT (Apa itu Modul Produk?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Modul Master Produk menyimpan seluruh identitas teknis dan finansial barang dagangan, meliputi Kode Produk, Nama, Merek, Kategori, Satuan (Unit), Deskripsi, Status Aktif (`is_active`), Batas Pemesanan Ulang (`reorder_point`), serta Pemetaan Pemasok Terdaftar (`ProductSupplier`).</p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-indigo-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                        <UserCheck :size="14" /> WHO (Siapa yang Mengelola & Melihat?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Dikelola oleh Staff Inventaris/Admin dengan izin khusus (`create-products`, `edit-products`). Pengaksesan stok berskala cabang: <b>Administrator HQ</b> melihat total stok konsolidasi seluruh cabang, sedangkan <b>Staff Cabang</b> hanya mengakses stok di lokasi cabang gudangnya.</p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-indigo-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                        <MapPin :size="14" /> WHERE (Di mana Data Produk Terhubung?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Terintegrasi secara real-time ke Modul Pembelian (PO & GRN), Penjualan (SO & Invoice), Produksi (Bill of Materials/BOM), Surat Jalan (DO), Mutasi Stok antar Cabang, dan Jurnal Otomatis Akuntansi.</p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-indigo-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                        <Clock :size="14" /> WHEN (Kapan Data Diperbarui?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Data master diperbarui saat penambahan/perubahan barang (UI/Import Excel). Kuantitas stok dan Harga Pokok Penjualan (HPP) diperbarui secara otomatis setiap kali ada transaksi fisik (Penerimaan Barang/Penjualan/Opname).</p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-indigo-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                        <ShieldCheck :size="14" /> WHY (Mengapa Aturan Produk Dibuat Ketat?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Untuk mencegah terjadinya <i>ghost stock</i> (stok siluman), ketidakcocokan neraca keuangan, serta keterlambatan pengadaan. Sistem melarang edit stok kuantitas secara manual di menu produk dan mewajibkan alur mutasi/opname resmi.</p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-indigo-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                        <FileSpreadsheet :size="14" /> HOW (Bagaimana Alur Import Data Excel?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Data dapat di-import via file Excel (.xlsx). Sistem otomatis mencocokkan Kode Produk/Nama, mengaitkan Kategori & Merek, mendaftarkan Supplier Utama ke tab Pemasok Terdaftar, serta mencatat stok awal cabang.</p>
                </div>
            </div>
        </div>

        <!-- Penjelasan Perilaku Import is_active & reorder_point -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-xl border border-emerald-200 dark:border-emerald-800/50 space-y-2 text-xs">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5 text-sm">
                <CheckCircle2 :size="16" /> Ketentuan Isian 'is_active' & 'reorder_point' Saat Import Excel
            </h5>
            <p class="text-emerald-700 dark:text-emerald-300">Berikut adalah penjelasan detail mengenai perilakunya jika kolom diisi atau dikosongkan pada template Excel:</p>
            <ul class="list-disc list-inside text-emerald-800 dark:text-emerald-300 space-y-1.5 pl-1">
                <li><b>Produk Baru (Insert):</b> Jika kolom `is_active` <b>tidak diisi / dikosongkan</b>, sistem secara otomatis memberikan nilai default <span class="font-semibold bg-emerald-100 dark:bg-emerald-800/60 px-1 rounded text-emerald-900 dark:text-emerald-100">true (Aktif)</span>.</li>
                <li><b>Produk Lama (Update):</b> Jika mengunggah Excel untuk memperbarui produk yang sudah ada dan kolom `is_active` <b>KOSONG</b>, status aktif sebelumnya <b>TETAP DIPERTAHANKAN</b> (tidak berubah atau ter-overwrite secara tidak sengaja).</li>
                <li><b>Format Nilai `is_active`:</b> Kolom menerima nilai `yes`/`1`/`true`/`aktif` untuk Aktif, atau `no`/`0`/`false`/`tidak`/`nonaktif` untuk Non-Aktif.</li>
                <li><b>Format Nilai `reorder_point`:</b> Jika dikosongkan saat import produk baru, otomatis diisi angka `0`. Jika dikosongkan saat update, nilai lama tetap dipertahankan.</li>
                <li><b>Sinkronisasi Supplier:</b> Supplier yang dicantumkan pada Excel otomatis terdaftar sebagai <b>Pemasok Utama (Primary Supplier)</b> pada tab "Pemasok Terdaftar".</li>
            </ul>
        </div>

        <div class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-lg border border-purple-200 dark:border-purple-800/50 space-y-3 text-xs">
            <h5 class="font-bold text-purple-800 dark:text-purple-400 flex items-center gap-1.5">
                <Network :size="16" /> Arsitektur Stok Multi-Cabang
            </h5>
            <p class="text-purple-700 dark:text-purple-300">Sistem ini memisahkan data stok berdasarkan cabang (Branch). Jika Anda Administrator, Anda melihat konsolidasi. Jika Anda Admin Cabang, Anda hanya melihat stok gudang Anda.</p>
            <ul class="list-disc list-inside text-purple-800 dark:text-purple-300 space-y-1">
                <li><b>Stok & Harga Dinamis:</b> Harga jual barang yang sama bisa berbeda antara Cabang Jakarta dan Surabaya.</li>
                <li><b>HPP (Harga Pokok) Pintar:</b> Dihitung otomatis per cabang menggunakan metode <i>Moving Average</i> setiap kali ada penerimaan barang baru dari Supplier atau Transfer antar Cabang.</li>
            </ul>
        </div>

        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-lg border border-blue-200 dark:border-blue-800/50 space-y-2 text-xs">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5">
                <Info :size="16" /> Edit Stok vs. Reorder Point
            </h5>
            <p class="text-blue-700 dark:text-blue-300">Pahami perbedaan antara Stok Fisik dan Batas Minimum Pemesanan (Reorder Point):</p>
            <ul class="list-disc list-inside text-blue-800 dark:text-blue-300 space-y-1">
                <li><b>Stok Fisik (Kuantitas Stok):</b> Jumlah riil barang di gudang. Tidak bisa diedit langsung saat edit produk demi keandalan laporan keuangan.</li>
                <li><b>Reorder Point (Batas Minimum):</b> Konfigurasi batas stok minimum untuk memicu pengadaan ulang. Boleh diedit kapan saja karena tidak memengaruhi nilai keuangan/stok fisik.</li>
            </ul>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-lg border border-red-200 dark:border-red-800/50 text-xs">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 mb-1.5">
                <AlertTriangle :size="16" /> Dilarang Ubah Stok Manual
            </h5>
            <p class="text-red-700 dark:text-red-300">Anda tidak akan menemukan form untuk mengedit angka kuantitas stok di sini! Ini adalah fitur keamanan sistem. Untuk mengubah stok, Anda WAJIB menggunakan modul <b>Stok Opname</b>, <b>Pembelian</b>, atau <b>Mutasi</b> agar tercipta jejak audit dan Jurnal Akuntansi yang valid.</p>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50 text-xs">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Archive :size="16" /> Aturan Pengarsipan Produk
            </h5>
            <p class="text-amber-700 dark:text-amber-300">Produk tidak dapat diarsipkan jika masih memiliki <b>stok fisik (stok > 0)</b> atau sedang dalam <b>transaksi aktif (Invoice/PO yang belum selesai)</b>. Hal ini bertujuan mencegah munculnya <i>ghost stock</i> (stok siluman) yang tidak dapat dilacak secara akuntansi.</p>
        </div>
    </div>
</template>
