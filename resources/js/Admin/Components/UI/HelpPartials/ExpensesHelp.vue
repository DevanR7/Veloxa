<script setup>
import { 
    WalletCards, 
    AlertTriangle, 
    CheckCircle2, 
    ShieldCheck, 
    Layers, 
    DollarSign, 
    Ban, 
    FileText, 
    Network, 
    ArrowRightLeft,
    Paperclip, 
    FileSpreadsheet, 
    Lock,
    HelpCircle,
    CheckCircle,
    XCircle,
    Clock
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-red-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <WalletCards :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-red-950 dark:text-red-200">
                    Modul Biaya Operasional (Operating Expenses / OPEX)
                </h4>
                <p class="text-xs text-red-800 dark:text-red-300 mt-1 leading-relaxed">
                    Pencatatan pengeluaran dana kas/bank perusahaan untuk membiayai operasional rutin yang bersifat habis pakai, dilengkapi lampiran nota fisik, alokasi pusat biaya (Cost Center), serta alur otorisasi manajerial bertingkat.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-red-500" /> Analisis Konseptual 5W + 1H — Biaya Operasional
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Voucher Kas Keluar Beban Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen voucher pembayaran pengeluaran rutin: listrik PLN, air, internet kantor, ATK printer, bensin armada, jamuan dinas klien, sewa gudang, dan pemeliharaan gedung.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pengendalian Anggaran & Pencegahan Bocor</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memastikan setiap rupiah kas yang keluar memiliki penanggung jawab jelas, didukung nota kwitansi fisik yang sah, dan dialokasikan ke Pusat Biaya (Cost Center) terkait.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemohon (Claimant) & Kasir Finance</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diajukan oleh staf divisi pemohon belanja (<code>create-expenses</code>), diverifikasi oleh kepala bagian, dan dicairkan oleh kasir treasury dengan wewenang pencairan dana.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Segera Saat Transaksi Pengeluaran Terjadi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diinput pada tanggal pembayaran riil dengan mengunggah foto nota/struk asli agar tidak tercecer dan memudahkan rekonsiliasi bank serta audit pajak bulanan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Akuntansi > Biaya Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola pada rute <code>admin.expenses.*</code> dan mengalir otomatis memotong saldo akun kas/bank serta menambah beban pada Laporan Laba Rugi (P&L).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Alokasi COA & Otorisasi Bertingkat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memilih Akun Beban (6-XXXX), Akun Kas Pembayar (1-1XXX), mengisi nominal, mengunggah file bukti nota, lalu memicu persetujuan pejabat berwenang sebelum dicairkan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Batasan Mutlak Penggunaan Modul Biaya -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Ban :size="14" class="text-red-500" /> Batasan Penggunaan Modul Biaya (Strict Boundaries)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-red-600 dark:text-red-400 font-bold text-xs">
                        <Ban :size="14" /> Dilarang untuk Barang Dagang (Inventori)
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Pembelian stok produk untuk dijual kembali <b>WAJIB</b> melalui modul <i>Purchase Orders</i> agar nilai HPP rata-rata (Moving Average) dan kartu stok gudang tercatat secara presisi.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-amber-600 dark:text-amber-400 font-bold text-xs">
                        <Ban :size="14" /> Dilarang untuk Aset Tetap (> 1 Tahun)
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Pembelian mesin, laptop, kendaraan operasional, atau renovasi permanen berumur &gt; 1 tahun <b>WAJIB</b> dicatat pada modul <i>Brankas Aset Tetap</i> agar terkapitalisasi dan disusutkan bertahap.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Tahapan Siklus Voucher Beban -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileText :size="14" class="text-red-500" /> Tahapan Siklus Voucher Beban
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                        Draft / Pending
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Pengajuan Staf</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Pengajuan biaya beserta lampiran nota fisik, menunggu tinjauan dan persetujuan pejabat berwenang.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/60 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300">
                        Completed
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Disetujui & Cair</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Dana telah diserahkan, saldo kas/bank terpotong riil, dan jurnal otomatis diposting ke Buku Besar.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-rose-200 dark:border-rose-800/60 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold rounded bg-rose-100 dark:bg-rose-900/40 text-rose-800 dark:text-rose-300">
                        Cancelled / Void
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Dibatalkan</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Pengajuan ditolak oleh pimpinan atau dibatalkan dengan jejak audit alasan pembatalan utuh.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Validasi Bukti Nota & Pajak Penghasilan (PPh)</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Setiap transaksi biaya yang dibayarkan wajib melampirkan berkas bukti struk/kwitansi asli. Untuk biaya jasa profesi, sewa gedung, atau sub-kontraktor pihak ketiga, pastikan bagian pajak memeriksa kewajiban pemotongan PPh Pasal 21 atau PPh Pasal 23 agar perusahaan terhindar dari sanksi administrasi perpajakan.
            </p>
        </div>

    </div>
</template>
