<script setup>
import {
    Truck, Package, MapPin, ClipboardCheck, AlertTriangle, Info,
    ArrowRight, CheckCircle2, XCircle, HelpCircle, FileText, Clock, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-orange-50 dark:bg-orange-950/20 border border-orange-200 dark:border-orange-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-orange-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Truck :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-orange-950 dark:text-orange-200">
                    Modul Surat Jalan Pengiriman (Delivery Order / DO)
                </h4>
                <p class="text-xs text-orange-800 dark:text-orange-300 mt-1 leading-relaxed">
                    Dokumen legal resmi bukti serah terima fisik barang dari gudang perusahaan kepada pelanggan atau pihak ekspedisi logistik. Surat Jalan berfungsi sebagai instrumen kontrol inventori riil dan proteksi hukum pelepasan tanggung jawab aset selama perjalanan transit.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-orange-500" /> Analisis Konseptual 5W + 1H — Surat Jalan (DO)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Bukti Serah Terima Aset Fisik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Surat jalan resmi bermaterai/berstempel yang memuat rincian nama komoditas, nomor batch/seri, kuantitas unit, jumlah koli/dus kemasan, serta alamat tujuan pengantaran.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kepastian Hukum & Kontrol Logistik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjamin hak klaim hukum perusahaan bahwa barang telah diserahkan utuh, mencegah sengketa kehilangan di jalan, serta menjadi syarat lampiran mutlak saat penagihan invoice.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf Gudang, Kurir & Penerima Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan oleh Admin Logistik/Gudang, dibawa oleh pengemudi armada (driver) atau kurir ekspedisi, dan ditandatangani oleh pejabat penerima yang berwenang di lokasi klien.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Saat Barang Siap Keluar dari Pintu Gudang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibuat segera setelah pesanan penjualan (Sales Order) berstatus disetujui dan proses pengepakan (packing) selesai diperiksa sebelum armada transportasi berangkat.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Penjualan > Surat Jalan (DO)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/delivery-orders</code>. Terhubung langsung ke modul Sales Order asal, modul Invoice Penjualan, serta modul Pelacakan Ekspedisi API.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tri-Status: Pending → Shipped → Delivered</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Bergerak dari persiapan (Pending), keberangkatan di jalan (Shipped), hingga tanda terima fisik diunggah/dikonfirmasi (Delivered) yang mengunci status pengiriman secara permanen.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Alur Order-to-Cash (O2C) -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <ArrowRight :size="16" class="text-orange-600 dark:text-orange-400" />
                <span>Posisi Surat Jalan dalam Siklus Order-to-Cash (O2C)</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                ERP memisahkan proses pelepasan barang fisik dari proses penagihan piutang dagang sesuai standar akuntansi internasional (IFRS 15):
            </p>
            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <span class="px-2.5 py-1 bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-200 rounded-lg text-[10px] font-semibold">1. Sales Order</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-orange-100 dark:bg-orange-900/40 text-orange-800 dark:text-orange-300 rounded-lg text-[10px] font-bold border border-orange-300 dark:border-orange-700">2. Surat Jalan (DO Fisik)</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300 rounded-lg text-[10px] font-semibold border border-emerald-200 dark:border-emerald-800">3. Faktur Penjualan (Invoice)</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-300 rounded-lg text-[10px] font-semibold border border-blue-200 dark:border-blue-800">4. Pembayaran Kasir / Bank</span>
            </div>
        </div>

        <!-- 4. Karakteristik Pengiriman Parsial & Cetak Dokumen -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <ClipboardCheck :size="16" class="text-emerald-600 dark:text-emerald-400" />
                    <span>Dukungan Pengiriman Bertahap (Partial DO)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Satu dokumen Sales Order dapat dipecah menjadi beberapa Surat Jalan bertahap sesuai ketersediaan armada truk atau kesiapan kapasitas gudang klien. Status pengiriman SO diperbarui otomatis.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <FileText :size="16" class="text-blue-600 dark:text-blue-400" />
                    <span>Cetak PDF Standar Kop Resmi</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Dilengkapi tombol cetak instan yang merender dokumen PDF ukuran A4/A5 resmi lengkap dengan kop perusahaan, detail armada ekspedisi, barcode pelacakan, dan 3 kolom tanda tangan (Gudang, Driver, Klien).
                </p>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Pemisahan Tugas (DO Murni Logistik, Bukan Dokumen Tagihan)
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Surat Jalan (DO) tidak membentuk jurnal piutang usaha dan tidak dapat dijadikan dasar pengakuan omzet komersial atau perpajakan. Selalu pastikan Faktur Penjualan (Invoice) resmi diterbitkan melalui modul Keuangan untuk mencatat piutang dan Pajak Pertambahan Nilai (PPN).
            </p>
        </div>
    </div>
</template>
