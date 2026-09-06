<script setup>
import { 
    Receipt, Landmark, AlertTriangle, HelpCircle, Info, 
    Store, Users, Percent, CheckCircle2, ArrowRightLeft, DollarSign
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Receipt :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">Modul Invoice Penjualan Resmi</h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Dokumen tagihan resmi ke pelanggan yang memicu pengeluaran persediaan barang dagang, pengakuan piutang usaha, serta pembentukan jurnal akuntansi otomatis.
                </p>
            </div>
        </div>

        <!-- Jurnal Otomatis Akuntansi -->
        <div class="bg-emerald-50/60 dark:bg-emerald-900/10 p-4 rounded-xl border border-emerald-200/80 dark:border-emerald-800/40 space-y-2">
            <h5 class="font-bold text-emerald-900 dark:text-emerald-300 flex items-center gap-1.5 text-xs">
                <Landmark :size="16" class="text-emerald-600" /> Mesin Jurnal Otomatis (Saat Status Confirmed)
            </h5>
            <p class="text-xs text-emerald-800 dark:text-emerald-300">Begitu Invoice dikonfirmasi, robot akuntansi latar belakang otomatis membuat jurnal komprehensif berdasarkan HPP saat itu:</p>
            <div class="bg-white/80 dark:bg-gray-900/60 p-3 rounded-lg border border-emerald-100 dark:border-emerald-800 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">Debit  (+): Piutang Usaha (Total Tagihan Gross)</div>
                <div class="text-blue-700 dark:text-blue-400 font-semibold">Debit  (+): Harga Pokok Penjualan / COGS (Total HPP Barang)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">Kredit (-): Pendapatan Penjualan (Subtotal Penjualan)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">Kredit (-): Persediaan Barang Dagang (Stok Keluar Realtime)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">Kredit (-): Pajak Keluaran (Jika PPN Diterapkan)</div>
            </div>
        </div>

        <!-- Panduan Transaksi Antar-Cabang (Cross-Branch Sales / Skenario Toko Maju Jaya) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <ArrowRightLeft :size="16" class="text-blue-600" /> Transaksi Penjualan Lintas Cabang (Cross-Branch Sales)
            </h5>

            <div class="bg-blue-50/70 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/50 rounded-xl p-3.5 space-y-2">
                <h6 class="font-bold text-blue-900 dark:text-blue-300 text-xs flex items-center gap-1.5">
                    <Store :size="14" /> Skenario Pengambilan Barang Mendesak di Cabang Lain (Direct Sale Option)
                </h6>
                <p class="text-xs text-blue-800 dark:text-blue-300 leading-relaxed">
                    Apabila Klien terdaftar di <b>Cabang Induk A (misal: Brebes)</b> namun mengambil barang langsung di <b>Cabang B (misal: Tegal)</b> karena kebutuhan mendesak atau stok Brebes kosong:
                </p>
                <ul class="list-disc pl-4 space-y-1 text-xs text-blue-950 dark:text-blue-200">
                    <li><b>Penerbitan Invoice:</b> Invoice diterbitkan oleh <b>Cabang B (Tegal)</b> sebagai cabang pengeluar barang. Hal ini memastikan <b>HPP & Stok Gudang Tegal berkurang secara akurat dan real-time</b>.</li>
                    <li><b>Pengelolaan Piutang (AR):</b> Piutang tagihan atas Klien A tetap terpantau di bawah konsolidasi pusat dan diawasi penagihannya oleh <b>Sales Utama Klien (Budi)</b>.</li>
                    <li><b>Tidak Memerlukan Mutasi Ganda:</b> Transaksi dicatat secara <i>Direct Sale</i> oleh cabang melayani tanpa perlu mutasi stok antar cabang terlebih dahulu.</li>
                </ul>
            </div>
        </div>

        <!-- Panduan & Rencana Mekanisme Komisi & Omset (Sales Commission & Revenue Recognition) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <Percent :size="16" class="text-indigo-600" /> Mekanisme Komisi & Pengakuan Omset Penjualan (Sales Attribution)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- Mekanisme Saat Ini (Single Sales) -->
                <div class="bg-gray-50 dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 space-y-1.5">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-gray-200 text-gray-800 dark:bg-gray-700 dark:text-gray-300 uppercase">
                        Kondisi Sistem Saat Ini
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Single Sales Attribution</h6>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        Invoice menyimpan 1 penanggung jawab sales (<code>employee_id_sales</code>). Poin omset & komisi dialokasikan 100% kepada salesman yang tertera pada dokumen tersebut.
                    </p>
                </div>

                <!-- Rencana Peningkatan (Dual Sales / Split Commission) -->
                <div class="bg-indigo-50/70 dark:bg-indigo-950/30 p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-800/50 space-y-1.5">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/50 dark:text-indigo-300 uppercase">
                        Rencana Perbaikan (Dual Sales Attribution)
                    </span>
                    <h6 class="font-bold text-indigo-950 dark:text-indigo-200 text-xs pt-0.5">Bagi Hasil / Split Commission</h6>
                    <p class="text-indigo-900 dark:text-indigo-300 text-[11px] leading-relaxed">
                        Mendukung pemisahan antara <b>Primary Sales</b> (Pembina Akun) & <b>Serving Sales</b> (Pelayan Transaksi), sehingga komisi dapat dibagi adil (misal 60:40).
                    </p>
                </div>
            </div>

            <!-- Detail Rencana Perbaikan Komisi -->
            <div class="bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-2">
                <h6 class="font-bold text-amber-900 dark:text-amber-300 text-xs flex items-center gap-1.5">
                    <Info :size="14" /> Detail Mekanisme Komisi & Omset Yang Akan Diperbaiki
                </h6>
                <div class="text-xs text-amber-900/90 dark:text-amber-300/90 space-y-1.5 leading-relaxed pl-1">
                    <p><b>1. Dual Salesperson Standard:</b> Setiap transaksi *cross-branch* mencatat 2 aktor sales:</p>
                    <ul class="list-disc pl-4 space-y-1 text-[11px]">
                        <li><b>Primary Account Sales (Sales Pembina):</b> Salesman awal yang mendaftarkan Klien (Budi). Mendapatkan bagian Komisi Akuisisi/Pembinaan (misal: 60%).</li>
                        <li><b>Serving Counter Sales (Sales Pelayan):</b> Salesman cabang eksekutor yang melayani transaksi tempat (Andi). Mendapatkan bagian Komisi Pelayanan/Fulfillment (misal: 40%).</li>
                    </ul>
                    <p><b>2. Skema Pengakuan Omset Target (KPI):</b> Omset penjualan pada laporan bulanan dapat diatur opsi pengakuannya: diakui 100% ke Sales Pembina, atau di-split proporsional ke kedua sales agar KPI target cabang tetap adil.</p>
                </div>
            </div>
        </div>

        <!-- Syarat Pembatalan -->
        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-xl border border-red-200 dark:border-red-800/50 space-y-1">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 text-xs">
                <AlertTriangle :size="16" /> Syarat Pembatalan (Cancel Document)
            </h5>
            <p class="text-red-700 dark:text-red-300 text-xs leading-relaxed">
                Untuk menjaga validitas audit, Invoice yang sudah <i>Confirmed</i> hanya bisa dibatalkan JIKA: <b>Belum ada pembayaran masuk</b> dan <b>Belum ada retur/koreksi</b>. Pembatalan akan mengembalikan stok ke gudang dan memposting Jurnal Pembalik (Reversal).
            </p>
        </div>
    </div>
</template>


