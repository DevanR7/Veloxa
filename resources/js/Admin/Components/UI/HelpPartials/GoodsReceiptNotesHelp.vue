<script setup>
import {
    PackageCheck, ArrowRight, Landmark, AlertTriangle, Info,
    HelpCircle, CheckCircle2, ClipboardList, Scale, Truck
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-900/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <PackageCheck :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">Modul Penerimaan Barang (Goods Receipt Note / GRN)</h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Dokumen resmi yang mencatat <b>penerimaan fisik barang dari Supplier</b> ke gudang perusahaan. GRN adalah pintu masuk resmi stok barang dan pemicu jurnal akuntansi otomatis (Debit Persediaan, Kredit Hutang Usaha).
                </p>
            </div>
        </div>

        <!-- Jurnal Otomatis -->
        <div class="bg-teal-50/60 dark:bg-teal-900/10 p-4 rounded-xl border border-teal-200/80 dark:border-teal-800/40 space-y-2">
            <h5 class="font-bold text-teal-900 dark:text-teal-300 flex items-center gap-1.5 text-xs">
                <Landmark :size="16" class="text-teal-600" /> Mesin Jurnal Otomatis (Saat GRN Di-Approve)
            </h5>
            <p class="text-xs text-teal-800 dark:text-teal-300">Begitu GRN disetujui, sistem secara otomatis membentuk jurnal akuntansi sebagai berikut:</p>
            <div class="bg-white/80 dark:bg-gray-900/60 p-3 rounded-lg border border-teal-100 dark:border-teal-800 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">Debit  (+): Persediaan Barang (Qty × HPP Supplier)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">Kredit (-): Hutang Usaha kepada Supplier</div>
            </div>
            <p class="text-teal-700 dark:text-teal-300 text-[11px]">HPP (Harga Pokok Penjualan) diperbarui otomatis menggunakan metode <b>Moving Average</b> berdasarkan harga beli pada PO terkait.</p>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis 5W + 1H — Penerimaan Barang
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Konfirmasi Fisik Barang Diterima</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dokumen yang merekam item, kuantitas, dan kondisi barang yang diterima dari Supplier sesuai Purchase Order (PO) yang telah dibuat sebelumnya.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemisahan Peran & Akurasi Stok</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Menerapkan prinsip <b>Segregation of Duties</b>: yang memesan (PO) berbeda dengan yang menerima (GRN). Ini mencegah penipuan pengadaan dan memastikan stok gudang hanya bertambah setelah barang tiba secara fisik.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staff Gudang / Logistik Penerima</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat oleh staff gudang atau logistik yang secara fisik menerima barang. Disetujui oleh Kepala Gudang atau Admin (tergantung setting approval).</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Saat Barang Tiba di Gudang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">GRN dibuat pada hari yang sama dengan kedatangan fisik barang dari Supplier. Pencatatan yang terlambat menyebabkan ketidaksesuaian antara stok buku dengan stok fisik gudang.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Alur Penerimaan</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Proses dari PO sampai Stok Bertambah</h6>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        <span class="px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded text-[10px] font-semibold">PO Dikirim ke Supplier</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-orange-100 dark:bg-orange-900/40 text-orange-800 dark:text-orange-300 rounded text-[10px] font-semibold">Barang Tiba Fisik</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-teal-100 dark:bg-teal-900/40 text-teal-800 dark:text-teal-300 rounded text-[10px] font-bold border border-teal-300 dark:border-teal-700">Buat GRN</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-300 rounded text-[10px] font-semibold">Approve → Stok +</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Penerimaan Parsial -->
        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-200 dark:border-blue-800/50 space-y-1.5">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5 text-xs">
                <ClipboardList :size="16" /> Penerimaan Parsial (Partial Receipt)
            </h5>
            <p class="text-blue-700 dark:text-blue-300">Sistem mendukung <b>penerimaan bertahap</b> dari satu PO. Misalnya, dari PO 100 unit, Anda bisa membuat GRN-1 untuk 60 unit dan GRN-2 untuk 40 unit di hari lain. Status PO akan berubah dari <b>"Partial"</b> ke <b>"Fully Received"</b> secara otomatis setelah semua kuantitas diterima.</p>
        </div>

        <!-- Peringatan -->
        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-xl border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> GRN Approved Tidak Bisa Dihapus
            </h5>
            <p class="text-red-700 dark:text-red-300">Setelah GRN disetujui dan stok bertambah serta jurnal terbentuk, dokumen ini <b>tidak dapat dihapus</b> demi integritas audit trail. Jika ada kelebihan atau kesalahan penerimaan, gunakan modul <b>Retur Pembelian</b> atau <b>Penyesuaian PO</b>.</p>
        </div>
    </div>
</template>
