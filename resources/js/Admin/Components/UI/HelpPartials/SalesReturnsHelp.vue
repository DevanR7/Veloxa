<script setup>
import {
    Undo2, ArrowRight, HelpCircle, Landmark, Package,
    AlertTriangle, Info, CheckCircle2, FileText, ShieldCheck, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-rose-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Undo2 :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-rose-950 dark:text-rose-200">
                    Modul Retur Penjualan (Sales Returns / Credit Notes)
                </h4>
                <p class="text-xs text-rose-800 dark:text-rose-300 mt-1 leading-relaxed">
                    Dokumen resmi untuk mencatat pengembalian barang dari pelanggan akibat cacat fisik, ketidaksesuaian spesifikasi, atau pembatalan sah. Retur Penjualan memicu pengembalian saldo stok fisik ke gudang serta membentuk jurnal pembalik akuntansi guna mengurangi piutang usaha atau menerbitkan nota kredit (Credit Note).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-rose-500" /> Analisis Konseptual 5W + 1H — Retur Penjualan
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencatatan Fisik & Finansial Barang Kembali</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen yang merekam detail nomor faktur asal, komoditas yang dikembalikan, kuantitas unit, alasan retur, serta metode penyelesaiannya (Nota Kredit, Pengembalian Dana, atau Tukar Guling).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akurasi Nilai Neraca & Kepuasan Pelanggan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghindari saldo piutang mengambang yang tidak tertagih, memulihkan nilai aset fisik persediaan ke buku besar, serta memberikan perlindungan garansi resmi bagi reputasi perusahaan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Customer Care, Gudang & Accounting</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diajukan oleh staf penjualan/layanan pelanggan, diverifikasi kondisi fisiknya oleh tim gudang, dan disetujui oleh Manajer Keuangan untuk penerbitan jurnal penyesuaian.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Masa Garansi & Klaim Kerusakan Aktif</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan segera saat barang diterima kembali di fasilitas logistik perusahaan, mengacu pada nomor Invoice Penjualan yang telah berstatus <em>Confirmed</em> sebelumnya.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Penjualan > Retur Penjualan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/sales-returns</code>. Terhubung langsung dengan modul Invoice Penjualan, kartu persediaan gudang cabang, dan buku besar akuntansi.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Inspeksi Fisik → Approval → Auto Reversal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pemeriksaan fisik barang dilakukan di gudang, pengajuan retur disetujui di sistem, dan robot pembukuan seketika memposting jurnal pembalik persediaan dan piutang.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Mesin Jurnal Akuntansi Pembalik -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Landmark :size="16" class="text-rose-600 dark:text-rose-400" />
                <span>Mesin Jurnal Akuntansi Pembalik Otomatis</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Saat dokumen retur disetujui, ERP membalik saldo komersial dan fisik tanpa perlu input manual:
            </p>
            <div class="bg-gray-50 dark:bg-gray-900/60 p-3 rounded-lg border border-rose-100 dark:border-rose-900 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">DEBIT  (+): Akun Retur Penjualan / Pengurang Omset (Nilai Komersial Retur)</div>
                <div class="text-blue-700 dark:text-blue-400 font-semibold">DEBIT  (+): Akun Persediaan Barang Dagang (HPP Barang Masuk Kembali ke Gudang)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">KREDIT (-): Akun Piutang Usaha / Kas (Saldo Tagihan Pelanggan Berkurang)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">KREDIT (-): Akun Beban Pokok Penjualan / HPP (Pembalikan Biaya Pokok)</div>
            </div>
        </div>

        <!-- 4. Tiga Opsi Resolusi Retur -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-rose-500" /> Tiga Skema Resolusi Pengembalian
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="p-3.5 rounded-xl border border-blue-200 dark:border-blue-800/60 bg-blue-50/40 dark:bg-blue-950/20 space-y-1.5">
                    <h6 class="font-bold text-blue-900 dark:text-blue-300 text-xs">1. Credit Note (Nota Kredit)</h6>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        Mengurangi total tagihan piutang berjalan klien atau dicadangkan sebagai deposit saldo kredit untuk pemotongan invoice di masa depan.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/40 dark:bg-emerald-950/20 space-y-1.5">
                    <h6 class="font-bold text-emerald-900 dark:text-emerald-300 text-xs">2. Refund Kas / Transfer</h6>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        Pengembalian uang tunai langsung ke rekening bank pelanggan dengan melampirkan slip transfer bank resmi pada transaksi pengeluaran kas.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl border border-amber-200 dark:border-amber-800/60 bg-amber-50/40 dark:bg-amber-950/20 space-y-1.5">
                    <h6 class="font-bold text-amber-900 dark:text-amber-300 text-xs">3. Tukar Barang (Exchange)</h6>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        Barang rusak ditukar dengan unit pengganti sejenis yang normal. Surat jalan pengiriman baru diterbitkan untuk penyerahan barang baru.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Validasi Faktur Asal & Plafon Maksimum Kuantitas
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Retur Penjualan hanya dapat diproses untuk Invoice yang telah berstatus <b>Confirmed</b>. Kuantitas unit yang diretur tidak boleh melebihi sisa kuantitas barang yang belum pernah diretur sebelumnya demi mencegah terjadinya manipulasi persediaan fisik dan kelebihan kredit tagihan.
            </p>
        </div>
    </div>
</template>
