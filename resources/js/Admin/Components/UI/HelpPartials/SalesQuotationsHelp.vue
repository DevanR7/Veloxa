<script setup>
import {
    FileEdit, CheckCircle2, ArrowRight, AlertTriangle, Info,
    ShoppingCart, Users, Clock, Workflow, HelpCircle, XCircle, RefreshCcw
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-violet-50 dark:bg-violet-900/20 border border-violet-200 dark:border-violet-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-violet-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <FileEdit :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-violet-950 dark:text-violet-200">Modul Sales Quotation (Penawaran Harga)</h4>
                <p class="text-xs text-violet-800 dark:text-violet-300 mt-1 leading-relaxed">
                    Dokumen penawaran harga awal yang dikirim ke calon pelanggan sebelum menjadi pesanan resmi (Sales Order). Quotation adalah <b>komitmen tertulis harga</b> namun belum menggerakkan stok atau jurnal keuangan.
                </p>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-violet-500" /> Analisis Konsep 5W + 1H
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Surat Penawaran Harga Formal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dokumen resmi berisi item, kuantitas, harga satuan, diskon, dan syarat pembayaran yang ditawarkan kepada calon pelanggan. Bisa dicetak/dikirim email sebagai proposal bisnis.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Standarisasi Negosiasi Harga</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Mencegah pemberian harga tidak resmi (verbal), mendokumentasikan riwayat penawaran, dan memastikan harga yang ditetapkan sudah melalui alur persetujuan (Maker-Checker) sebelum dikonversi ke SO.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Sales & Manajer Approver</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat oleh Staff Sales (Tingkat 3), diajukan ke Manajer/Admin (Tingkat 2/1) untuk disetujui, kemudian dikirim ke prospek pelanggan atau dikonversi menjadi Sales Order.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Fase Pra-Pesanan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat saat ada prospek atau permintaan penawaran dari calon pembeli. Memiliki masa berlaku (validity date). Setelah disetujui klien, langsung dikonversi ke Sales Order (SO) dalam satu klik.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Alur Kerja</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Proses Draft → Approved → Convert to SO</h6>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        <span class="px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded text-[10px] font-semibold">Draft</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 rounded text-[10px] font-semibold">Submitted</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-300 rounded text-[10px] font-semibold">Approved</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-300 rounded text-[10px] font-semibold">Convert → Sales Order</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Perbedaan Quotation vs Sales Order -->
        <div class="space-y-2">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <Workflow :size="16" class="text-violet-600" /> Perbedaan Mendasar: Quotation vs Sales Order
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-violet-50 dark:bg-violet-900/10 p-3.5 rounded-xl border border-violet-200 dark:border-violet-800/40 space-y-2">
                    <h6 class="font-bold text-violet-800 dark:text-violet-300 text-xs">Sales Quotation</h6>
                    <ul class="space-y-1">
                        <li class="flex items-center gap-2"><XCircle :size="12" class="text-red-500 shrink-0" /><span>Tidak memotong stok gudang</span></li>
                        <li class="flex items-center gap-2"><XCircle :size="12" class="text-red-500 shrink-0" /><span>Tidak membentuk jurnal akuntansi</span></li>
                        <li class="flex items-center gap-2"><XCircle :size="12" class="text-red-500 shrink-0" /><span>Tidak membuat piutang usaha</span></li>
                        <li class="flex items-center gap-2"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Bisa diedit & direvisi bebas (saat Draft)</span></li>
                        <li class="flex items-center gap-2"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Bisa dikonversi ke SO satu klik</span></li>
                    </ul>
                </div>
                <div class="bg-blue-50 dark:bg-blue-900/10 p-3.5 rounded-xl border border-blue-200 dark:border-blue-800/40 space-y-2">
                    <h6 class="font-bold text-blue-800 dark:text-blue-300 text-xs">Sales Order (Hasil Konversi)</h6>
                    <ul class="space-y-1">
                        <li class="flex items-center gap-2"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Pesanan aktif & mengikat</span></li>
                        <li class="flex items-center gap-2"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Dapat dikonversi ke Invoice</span></li>
                        <li class="flex items-center gap-2"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Terhubung ke sistem approval</span></li>
                        <li class="flex items-center gap-2"><XCircle :size="12" class="text-red-500 shrink-0" /><span>Tidak bisa diedit bebas (butuh revisi resmi)</span></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Aturan & Peringatan -->
        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50 space-y-1.5">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 text-xs">
                <Info :size="16" /> Ketentuan Validasi & Masa Berlaku
            </h5>
            <ul class="list-disc pl-4 space-y-1 text-amber-900/90 dark:text-amber-300/90">
                <li>Quotation yang sudah <b>Approved</b> tidak dapat diedit. Gunakan tombol <b>"Revert to Draft"</b> untuk merevisi sebelum dikonversi.</li>
                <li>Setelah <b>Approved → Convert to SO</b>, dokumen Quotation otomatis terkunci dan tercantum referensinya di Sales Order yang dibuat.</li>
                <li>Quotation yang <b>ditolak (Rejected)</b> dapat di-revert ke Draft dan direvisi ulang untuk diajukan kembali.</li>
                <li>Nomor dokumen Quotation bersifat auto-generate dan unik per cabang/periode.</li>
            </ul>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-xl border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> Catatan Penting: Konversi Bersifat Permanen
            </h5>
            <p class="text-red-700 dark:text-red-300">
                Setelah sebuah Quotation berhasil dikonversi menjadi Sales Order, proses ini <b>tidak dapat dibatalkan</b>. Pastikan semua detail item, harga, dan diskon sudah final dan telah mendapatkan persetujuan klien secara lisan/tertulis sebelum menekan tombol "Convert to SO".
            </p>
        </div>
    </div>
</template>
