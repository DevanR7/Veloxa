<script setup>
import {
    PackageCheck, ArrowRight, Landmark, AlertTriangle, Info,
    HelpCircle, CheckCircle2, ClipboardList, Scale, Truck, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <PackageCheck :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Penerimaan Barang (Goods Receipt Note / GRN)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Dokumen resmi yang mencatat penerimaan fisik barang dari pemasok (supplier) ke gudang perusahaan berdasarkan Purchase Order (PO). GRN merupakan pintu gerbang bertambahnya kuantitas persediaan fisik dan memicu otomatisasi pencatatan jurnal akuntansi serta kalkulasi HPP Moving Average.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Penerimaan Barang (GRN)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Konfirmasi Fisik & Kualitas Barang Masuk</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pencatatan faktual jumlah item, kondisi kemasan, nomor batch, dan tanggal kadaluarsa dari pengiriman supplier yang diverifikasi terhadap surat pesanan pembelian (PO).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Segregation of Duties & Akurasi Stok</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memisahkan kewenangan pembuat pesanan (Purchasing) dengan penerima fisik (Gudang) untuk mencegah fraud pengadaan fiktif dan memastikan tagihan supplier hanya dibayar untuk barang yang nyata diterima.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Checker Gudang & Kepala Logistik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diinput oleh petugas checker penerimaan gudang saat bongkar muat dan disetujui (approve) oleh Kepala Gudang atau Manajer Logistik yang berwenang.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Hari & Jam Kedatangan Truk Pemasok</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib diinput pada hari yang sama saat bongkar muatan selesai untuk menghindari keterlambatan pembaruan stok sistem yang dapat mengganggu alokasi penjualan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Pembelian > Penerimaan Barang (GRN)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/goods-receipt-notes</code>. Berinteraksi langsung dengan data Purchase Order, kartu stok gudang terpilih, dan buku besar akuntansi.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tarik PO → Hitung Fisik → Auto Jurnal & Stok +</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Checker memilih nomor PO rujukan, memvalidasi kuantitas yang datang (penuh atau parsial), lalu menyimpan data. Saat disetujui, jurnal akuntansi terbit secara otomatis.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Mesin Jurnal Otomatis -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Landmark :size="16" class="text-teal-600 dark:text-teal-400" />
                <span>Mesin Jurnal Akuntansi Otomatis (Saat GRN Disetujui)</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Begitu GRN divalidasi dan berstatus disetujui, mesin akuntansi otomatis membentuk ayat jurnal buku besar:
            </p>
            <div class="bg-gray-50 dark:bg-gray-900/60 p-3 rounded-lg border border-teal-100 dark:border-teal-900 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">DEBIT  (+): Akun Persediaan Barang (Kuantitas Masuk × Harga Satuan PO)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">KREDIT (-): Akun Hutang Usaha Supplier / Hutang Penerimaan Belum Ditagih</div>
            </div>
            <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                HPP rata-rata berjalan (<em>Moving Average Cost</em>) produk otomatis dihitung ulang untuk menjamin margin laba kotor yang presisi saat barang tersebut dijual di kemudian hari.
            </p>
        </div>

        <!-- 4. Penerimaan Parsial & Toleransi Pengiriman -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <ClipboardList :size="16" class="text-blue-600 dark:text-blue-400" />
                    <span>Dukungan Penerimaan Parsial (Multi-GRN)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Sistem mengizinkan satu nomor PO dipenuhi dalam beberapa kali kiriman (parsial). Status PO akan bertransisi dari <em>Partial Received</em> hingga menjadi <em>Fully Received</em> saat total kuantitas terpenuhi.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Scale :size="16" class="text-purple-600 dark:text-purple-400" />
                    <span>Kalkulasi Moving Average Otomatis</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Setiap barang masuk dengan harga beli baru akan otomatis disintesis dengan nilai stok lama yang ada di gudang, membentuk HPP rata-rata tertimbang baru tanpa intervensi manual.
                </p>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: GRN Approved Terkunci Permanen Demi Audit Trail
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Dokumen GRN yang telah disetujui (Approved) <b>tidak dapat diedit atau dihapus</b> karena jurnal keuangan dan mutasi kartu stok telah terbentuk di buku besar. Jika terjadi barang cacat, selisih kuantitas, atau retur pengembalian ke supplier, lakukan melalui modul <b>Retur Pembelian (Purchase Return)</b> untuk menjaga kepatuhan audit.
            </p>
        </div>
    </div>
</template>
