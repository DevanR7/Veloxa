<script setup>
import {
    Undo2, ArrowRight, HelpCircle, Landmark, Package,
    AlertTriangle, Info, CheckCircle2, FileText, ShieldCheck
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-red-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Undo2 :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-red-950 dark:text-red-200">Modul Retur Penjualan (Sales Returns)</h4>
                <p class="text-xs text-red-800 dark:text-red-300 mt-1 leading-relaxed">
                    Dokumen resmi untuk mencatat pengembalian barang dari pelanggan. Retur Penjualan memicu pembalikan stok (stok bertambah kembali ke gudang) dan membentuk jurnal <b>Credit Note</b> yang mengurangi piutang atau memicu pengembalian dana ke pelanggan.
                </p>
            </div>
        </div>

        <!-- Jurnal Otomatis -->
        <div class="bg-red-50/60 dark:bg-red-900/10 p-4 rounded-xl border border-red-200/80 dark:border-red-800/40 space-y-2">
            <h5 class="font-bold text-red-900 dark:text-red-300 flex items-center gap-1.5 text-xs">
                <Landmark :size="16" class="text-red-600" /> Jurnal Akuntansi Otomatis (Saat Retur Disetujui)
            </h5>
            <p class="text-xs text-red-800 dark:text-red-300">Jurnal pembalik otomatis terbentuk saat retur disetujui:</p>
            <div class="bg-white/80 dark:bg-gray-900/60 p-3 rounded-lg border border-red-100 dark:border-red-800 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">Debit  (+): Retur Penjualan / Pendapatan (nilai barang dikembalikan)</div>
                <div class="text-blue-700 dark:text-blue-400 font-semibold">Debit  (+): Persediaan Barang (HPP barang kembali ke gudang)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">Kredit (-): Piutang Usaha (jika retur ke pengurangan tagihan)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">Kredit (-): HPP Penjualan (pembalikan biaya pokok)</div>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-red-500" /> Analisis 5W + 1H — Retur Penjualan
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencatatan Pengembalian Barang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dokumen yang merekam pengembalian barang dari klien, berisi: referensi Invoice asal, item yang dikembalikan, kuantitas, alasan retur (cacat, salah kirim, kelebihan), dan metode resolusi (kredit/refund/tukar).</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akurasi Stok & Integritas Keuangan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Tanpa retur resmi, stok tidak akan kembali dan piutang tidak akan berkurang, menyebabkan laporan keuangan tidak akurat. Retur juga menjadi dasar hukum untuk penerbitan Credit Note ke klien.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sales / Admin dengan Izin Retur</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat oleh Staff Admin/Sales atas permintaan klien. Disetujui oleh Manajer. Stok fisik dikembalikan oleh staff gudang setelah dokumen retur disetujui secara sistem.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Saat Klien Mengajukan Komplain/Retur</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat saat barang secara fisik diterima kembali di gudang. Invoice asal harus sudah berstatus <b>Confirmed</b>. Retur harus mengacu pada Invoice yang valid.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Opsi Resolusi</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">3 Cara Penyelesaian Retur</h6>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2 mt-1.5">
                        <div class="bg-blue-50 dark:bg-blue-900/20 p-3 rounded-xl border border-blue-200 dark:border-blue-800/50">
                            <h6 class="font-bold text-blue-800 dark:text-blue-300 text-xs mb-1">Credit Note</h6>
                            <p class="text-blue-700 dark:text-blue-400 text-[11px]">Mengurangi nilai piutang klien sebagai kredit untuk transaksi berikutnya tanpa pengembalian uang tunai.</p>
                        </div>
                        <div class="bg-green-50 dark:bg-green-900/20 p-3 rounded-xl border border-green-200 dark:border-green-800/50">
                            <h6 class="font-bold text-green-800 dark:text-green-300 text-xs mb-1">Refund Tunai/Bank</h6>
                            <p class="text-green-700 dark:text-green-400 text-[11px]">Pengembalian uang penuh atau sebagian ke rekening bank klien. Memerlukan bukti transfer sebagai lampiran.</p>
                        </div>
                        <div class="bg-amber-50 dark:bg-amber-900/20 p-3 rounded-xl border border-amber-200 dark:border-amber-800/50">
                            <h6 class="font-bold text-amber-800 dark:text-amber-300 text-xs mb-1">Tukar Barang (Exchange)</h6>
                            <p class="text-amber-700 dark:text-amber-400 text-[11px]">Barang rusak/cacat ditukar dengan produk yang sama. Invoice baru dibuat untuk selisih nilai jika ada.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> Retur Hanya Bisa dari Invoice Confirmed
            </h5>
            <p class="text-amber-700 dark:text-amber-300">Retur Penjualan hanya dapat dibuat untuk Invoice berstatus <b>"Confirmed"</b> dan nilainya <b>tidak boleh melebihi</b> total Invoice asal. Retur parsial (sebagian item) diizinkan selama kuantitas tidak melebihi yang tertera di Invoice.</p>
        </div>
    </div>
</template>
