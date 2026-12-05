<script setup>
import { 
    Printer, 
    HelpCircle, 
    FileText, 
    Sliders, 
    Layers, 
    CheckCircle2, 
    Eye, 
    RotateCcw, 
    Star, 
    Trash2, 
    Receipt, 
    Truck, 
    ShoppingBag, 
    ClipboardCheck, 
    ShieldCheck, 
    AlertTriangle,
    FileCheck2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-sky-50 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-sky-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Printer :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-sky-950 dark:text-sky-200">
                    Modul Format Cetak Dokumen (Print Templates)
                </h4>
                <p class="text-xs text-sky-800 dark:text-sky-300 mt-1 leading-relaxed">
                    Studio perancang dan tata letak dokumen cetak/PDF resmi ERP Trois Dinamika Sentosa. Mengatur orientasi kertas, margin printer fisik, visibilitas kolom tabel rincian item, stempel pengesahan, hingga pemilihan varian format aktif (<em>Default Template</em>) untuk Invoice, Surat Jalan, PO, Opname Stok, dan Kartu Stok.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-sky-500" /> Analisis Konseptual 5W + 1H — Format Cetak Dokumen
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mesin Desain & Layout PDF Cetak Transaksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem fleksibel penyesuai format kertas dan komponen tampilan visual dokumen transaksi saat diekspor ke format cetak fisik maupun berkas digital PDF resmi.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kesesuaian Printer & Standar Branding</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap printer operasional (Laserjet A4 di kantor, Dot Matrix continuous form di gudang, atau thermal) membutuhkan margin dan layout spesifik agar tidak terpotong saat dicetak.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf Berizin Khusus Desain Dokumen</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh staf operasional atau admin sistem yang mengantongi wewenang <code>view-print-templates</code> dan <code>create-print-templates</code>.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kalibrasi Printer & Pembaruan SOP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Digunakan saat pengadaan tipe printer baru di gudang, penambahan logo baru, pembaruan catatan syarat retur di bagian bawah faktur, atau kustomisasi format penagihan tender.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Konfigurasi > Format Cetak Dokumen</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola terpusat di <code>/velx/print-templates</code> dan diterapkan otomatis pada tombol aksi "Cetak" di modul Invoice, Surat Jalan, PO, dan Gudang.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Editor Parameter Visual & Preview Instan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin memilih modul target, mengatur margin millimeter, memilih ukuran kertas, mencentang kolom yang ingin dimunculkan, lalu menguji hasil cetak via tombol Preview tab baru.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Modul yang Didukung & Fitur Kustomisasi -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-sky-500" /> Modul yang Didukung & Parameter Visual
            </h5>

            <!-- Grid Modul -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <div class="flex items-center gap-1.5 text-sky-600 dark:text-sky-400 font-bold">
                        <Receipt :size="15" /> Faktur Penjualan (Invoice)
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Format penagihan resmi klien dengan rincian PPN, diskon bertingkat, dan rekening pembayaran.</p>
                </div>
                <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <div class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-bold">
                        <Truck :size="15" /> Surat Jalan (Delivery Order)
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Bukti fisik ekspedisi barang logistik lengkap dengan tanda tangan penerima dan sopir.</p>
                </div>
                <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <div class="flex items-center gap-1.5 text-purple-600 dark:text-purple-400 font-bold">
                        <ShoppingBag :size="15" /> Pesanan Pembelian (PO)
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Dokumen pemesanan barang resmi ke vendor/supplier lengkap dengan syarat pembayaran.</p>
                </div>
            </div>

            <!-- Fitur Utama Editor -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
                <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                    <Sliders :size="15" class="text-sky-500" /> Komponen Konfigurasi Template Cetak
                </h6>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="space-y-1">
                        <strong class="text-gray-800 dark:text-gray-200 block">1. Kalibrasi Ukuran Kertas & Margin:</strong>
                        <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                            Mendukung standar A4, Letter, Continuous Form (kertas rangkap bolong-bolong), hingga ukuran custom. Margin atas, bawah, kiri, kanan dapat disesuaikan hingga tingkat millimeter (mm).
                        </p>
                    </div>
                    <div class="space-y-1">
                        <strong class="text-gray-800 dark:text-gray-200 block">2. Multi-Varian & Template Default:</strong>
                        <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                            Satu jenis dokumen dapat memiliki beberapa varian (misal: "Format Standar A4" dan "Format Ringkas Dot Matrix"). Gunakan tombol bintang (<em>Set Default</em>) untuk menentukan varian utama.
                        </p>
                    </div>
                    <div class="space-y-1">
                        <strong class="text-gray-800 dark:text-gray-200 block">3. Visibilitas Kolom & Rincian Item:</strong>
                        <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                            Bebas menampilkan atau menyembunyikan kolom sensitif seperti harga modal, diskon per item, atau catatan teknis barang agar tidak terlihat oleh pengemudi ekspedisi.
                        </p>
                    </div>
                    <div class="space-y-1">
                        <strong class="text-gray-800 dark:text-gray-200 block">4. Blok Tanda Tangan (Signatures):</strong>
                        <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                            Kustomisasi jumlah kotak tanda tangan (Dibuat Oleh, Disetujui Oleh, Dikirim Oleh, Diterima Oleh) lengkap dengan nama jabatan resmi di bawah garis tanda tangan.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Panduan Uji Coba & Reset Aman -->
        <div class="bg-gray-50 dark:bg-gray-800/40 border border-gray-200 dark:border-gray-700 rounded-xl p-4 space-y-2">
            <h5 class="font-bold text-gray-900 dark:text-gray-100 text-xs flex items-center gap-1.5">
                <CheckCircle2 :size="15" class="text-emerald-500" /> Alur Pengujian & Tombol Reset Sistem
            </h5>
            <p class="text-gray-600 dark:text-gray-300 text-xs leading-relaxed">
                Selalu klik tombol <strong>Pratinjau (Preview)</strong> berikon mata setelah melakukan perubahan tata letak untuk melihat tampilan aktual sebelum mencetak massal. Apabila tata letak tidak sengaja rusak atau bergeser, Anda dapat menggunakan tombol <strong>Reset Default</strong> untuk mengembalikan format kembali ke setelan pabrik ERP tanpa menghapus varian lain.
            </p>
        </div>

    </div>
</template>
