<script setup>
import { 
    Receipt, Landmark, AlertTriangle, HelpCircle, Info, 
    Store, Users, Percent, CheckCircle2, ArrowRightLeft, DollarSign, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Receipt :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                    Modul Faktur Penjualan Resmi (Sales Invoices)
                </h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Dokumen tagihan komersial resmi ke pelanggan yang menjadi dasar hukum pengakuan piutang usaha (AR), pengakuan pendapatan penjualan (omzet), pemotongan nilai persediaan barang dagang di gudang, serta pembentukan jurnal buku besar akuntansi otomatis.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis Konseptual 5W + 1H — Faktur Penjualan
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Surat Tagihan Sah & Pengakuan Omzet</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Instrumen penagihan resmi yang memuat rincian kuantitas komoditas, harga jual bersih, potongan diskon, kalkulasi PPN keluaran, syarat jatuh tempo pembayaran, dan rekening bank tujuan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Hak Tagih Legal & Sinkronisasi Finansial</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mengesahkan timbulnya hak tagih piutang perusahaan, mengakui biaya modal HPP pada periode yang tepat (matching principle), serta menjadi basis penerbitan Faktur Pajak e-Faktur.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Billing Officer, Sales & Finance Head</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan oleh Staf Billing/Kasir, diawasi oleh Sales Account Executive pembina klien, dan dipantau status pelunasannya oleh tim Finance & Collection.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Saat Serah Terima Barang / Layanan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan mengacu pada Surat Jalan (DO) yang telah terkonfirmasi diterima atau secara instan pada transaksi penjualan tunai di kasir cabang.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Penjualan > Faktur Penjualan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/invoices</code>. Terintegrasi penuh ke modul Kliring Pembayaran, modul Pajak e-Faktur, dan Buku Besar Kas/Bank.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Draft → Confirmed → Payment Clearance</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Peralihan ke status <em>Confirmed</em> memicu posting otomatis buku besar dan pemotongan stok, kemudian ditutup statusnya menjadi <em>Paid</em> saat pelunasan diterima.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Mesin Jurnal Akuntansi Otomatis -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Landmark :size="16" class="text-emerald-600 dark:text-emerald-400" />
                <span>Mesin Jurnal Otomatis (Saat Status Confirmed)</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Saat Invoice berstatus <b>Confirmed</b>, sistem otomatis membukukan transaksi ke buku besar sesuai parameter akun default:
            </p>
            <div class="bg-gray-50 dark:bg-gray-900/60 p-3 rounded-lg border border-emerald-100 dark:border-emerald-900 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">DEBIT  (+): Akun Piutang Usaha (Total Tagihan Gross Terutang Klien)</div>
                <div class="text-blue-700 dark:text-blue-400 font-semibold">DEBIT  (+): Akun Beban Pokok Penjualan / COGS (Total HPP Aktual Barang)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">KREDIT (-): Akun Pendapatan Penjualan (Subtotal Bersih Penjualan)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">KREDIT (-): Akun Persediaan Barang Dagang (Pengurangan Nilai Stok Gudang)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">KREDIT (-): Akun Hutang PPN Keluaran (Jika Transaksi Dikenakan Pajak PPN)</div>
            </div>
        </div>

        <!-- 4. Penjualan Lintas Cabang & Atribusi Sales -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ArrowRightLeft :size="14" class="text-indigo-500" /> Transaksi Lintas Cabang & Pembagian Omset
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-blue-800 dark:text-blue-300 font-bold">
                        <Store :size="16" /> Pengambilan Barang di Cabang Lain (Direct Sale)
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        Jika pelanggan dari Cabang Induk A mengambil barang mendesak di Cabang B, Invoice diterbitkan oleh Cabang B agar stok dan HPP Cabang B terpotong presisi tanpa perlu mutasi transfer fisik terlebih dahulu.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-indigo-800 dark:text-indigo-300 font-bold">
                        <Percent :size="16" /> Pembagian Komisi & Atribusi Sales
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        Mendukung pemisahan tanggung jawab antara <b>Primary Account Sales</b> (pembina hubungan klien) dan <b>Serving Sales</b> (staf kasir pelayan transaksi fisik) demi transparansi penghitungan insentif KPI.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Kebijakan Pembatalan Faktur & Proteksi Audit
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Faktur yang telah berstatus <b>Confirmed</b> hanya dapat dibatalkan apabila <b>belum memiliki riwayat pembayaran masuk</b> dan <b>belum diterbitkan dokumen retur</b>. Pembatalan dokumen secara otomatis mengembalikan kuantitas stok ke gudang dan memposting Jurnal Pembalik (Reversal Entry) di General Ledger.
            </p>
        </div>
    </div>
</template>
