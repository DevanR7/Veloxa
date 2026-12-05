<script setup>
import {
    FileEdit, CheckCircle2, ArrowRight, AlertTriangle, Info,
    ShoppingCart, Users, Clock, Workflow, HelpCircle, XCircle, RefreshCcw, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-violet-50 dark:bg-violet-950/20 border border-violet-200 dark:border-violet-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-violet-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FileEdit :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-violet-950 dark:text-violet-200">
                    Modul Penawaran Harga Penjualan (Sales Quotations)
                </h4>
                <p class="text-xs text-violet-800 dark:text-violet-300 mt-1 leading-relaxed">
                    Dokumen penawaran harga komersial resmi yang diterbitkan kepada prospek atau pelanggan tetap sebelum transaksi mengikat diterbitkan. Quotation mengunci kesepakatan harga, termin pembayaran, dan spesifikasi produk tanpa mempengaruhi stok fisik maupun buku besar akuntansi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-violet-500" /> Analisis Konseptual 5W + 1H — Penawaran Harga (Quotation)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Proposal Penawaran Resmi & Syarat Bisnis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Surat penawaran formal yang mencantumkan rincian produk, volume, harga satuan, skema diskon bertingkat, ongkos kirim estimasi, dan masa berlaku dokumen.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Standardisasi Harga & Pencegahan Sengketa</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah pemberian janji harga lisan di luar wewenang sales, merekam riwayat negosiasi, dan memastikan margin laba kotor telah disetujui manajer sebelum pesanan dikunci.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sales Executive & Approver Bertingkat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibuat oleh Sales Representative (Maker), diajukan ke Supervisor/Manajer Penjualan (Checker) untuk disetujui, dan dikirimkan kepada calon pembeli (Client).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Fase Negosiasi Pra-Transaksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan segera saat calon pelanggan meminta rincian penawaran harga, dan berlaku hingga tanggal kedaluwarsa (<em>validity date</em>) yang tertera pada dokumen.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Penjualan > Penawaran Harga</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/sales-quotations</code>. Terhubung ke data master Klien/Leads, katalog Produk, dan dapat dikonversi ke Sales Order dalam satu klik.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Draft → Submitted → Approved → Convert SO</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Disusun dalam status Draft, diajukan (Submitted), disetujui pimpinan (Approved), lalu dikonversi langsung menjadi Pesanan Penjualan resmi saat klien sepakat (PO terbit).
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Perbedaan Mendasar: Quotation vs Sales Order -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Workflow :size="14" class="text-violet-500" /> Komparasi Penawaran (Quotation) vs Pesanan (Sales Order)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-violet-800 dark:text-violet-300 font-bold">
                        <FileEdit :size="16" /> Sales Quotation (Pra-Pesanan)
                    </div>
                    <ul class="space-y-1.5 text-gray-600 dark:text-gray-300 text-[11px]">
                        <li class="flex items-center gap-2"><XCircle :size="13" class="text-rose-500 shrink-0" /> Tidak memotong saldo persediaan stok gudang</li>
                        <li class="flex items-center gap-2"><XCircle :size="13" class="text-rose-500 shrink-0" /> Tidak menghasilkan ayat jurnal pembukuan akuntansi</li>
                        <li class="flex items-center gap-2"><XCircle :size="13" class="text-rose-500 shrink-0" /> Tidak menciptakan kewajiban piutang dagang bagi klien</li>
                        <li class="flex items-center gap-2"><CheckCircle2 :size="13" class="text-emerald-500 shrink-0" /> Bebas direvisi atau dibatalkan saat berstatus Draft</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-blue-800 dark:text-blue-300 font-bold">
                        <ShoppingCart :size="16" /> Sales Order (Pesanan Resmi Mengikat)
                    </div>
                    <ul class="space-y-1.5 text-gray-600 dark:text-gray-300 text-[11px]">
                        <li class="flex items-center gap-2"><CheckCircle2 :size="13" class="text-emerald-500 shrink-0" /> Mengunci reservasi stok gudang untuk klien</li>
                        <li class="flex items-center gap-2"><CheckCircle2 :size="13" class="text-emerald-500 shrink-0" /> Menjadi rujukan resmi pembuatan Surat Jalan (DO)</li>
                        <li class="flex items-center gap-2"><CheckCircle2 :size="13" class="text-emerald-500 shrink-0" /> Menjadi dasar penagihan Faktur Penjualan (Invoice)</li>
                        <li class="flex items-center gap-2"><XCircle :size="13" class="text-rose-500 shrink-0" /> Terikat komitmen hukum kontrak bisnis komersial</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Ketentuan Alur Kerja & Masa Berlaku -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
            <h5 class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5 text-xs">
                <Info :size="15" class="text-indigo-500" />
                Ketentuan Validasi & Masa Berlaku Penawaran
            </h5>
            <ul class="list-disc pl-4 space-y-1 text-gray-600 dark:text-gray-300">
                <li>Quotation yang sudah <b>Approved</b> tidak dapat diedit langsung. Gunakan fungsi <em>Revert to Draft</em> jika memerlukan revisi diskon atau kuantitas sebelum konversi.</li>
                <li>Setelah tombol <b>Convert to SO</b> ditekan, dokumen Quotation otomatis terkunci dan nomor referensinya tersemat di header Sales Order baru.</li>
                <li>Jika penawaran kedaluwarsa melewati <em>validity date</em>, sistem akan menandainya sebagai nonaktif untuk mencegah klaim harga lama yang telah berubah.</li>
            </ul>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Konversi Quotation ke Sales Order Bersifat Permanen
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Konversi sebuah Quotation menjadi Sales Order tidak dapat dibatalkan secara sepihak. Pastikan seluruh detail harga, syarat pembayaran (TOP), alokasi cabang, dan persetujuan tertulis dari klien telah lengkap sebelum menekan tombol <b>Convert to SO</b>.
            </p>
        </div>
    </div>
</template>
