<script setup>
import { 
    ShoppingBag, 
    Store, 
    Calculator, 
    TrendingUp, 
    PackageCheck, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Layers, 
    Scale, 
    Lock, 
    Clock, 
    Sparkles, 
    FileText, 
    Truck, 
    Receipt,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ShoppingBag :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                    Modul Pesanan Pembelian & Pengadaan (Purchase Orders / PO)
                </h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Pusat pengadaan barang dan kontrak pemesanan ke pemasok (Supplier) di ERP Trois Dinamika Sentosa. Bertindak sebagai pelatuk utama penambahan persediaan fisik gudang, rekalkulasi matematis HPP Rata-Rata Bergerak (Moving Average), pengakuan kewajiban Hutang Usaha (Accounts Payable), serta proteksi pembekuan stok saat Stock Opname.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis Konseptual 5W + 1H — Purchase Orders
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Surat Kontrak Pengadaan Resmi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Surat kontrak belanja resmi yang diterbitkan kepada pihak vendor/supplier untuk mengikat harga perolehan, kuantitas item, diskon grosir, dan tempo pembayaran (Terms of Payment).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Presisi Biaya HPP & Valuasi Persediaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjamin harga beli tercatat presisi ke dalam HPP produk. Tanpa PO terstruktur, nilai persediaan di neraca keuangan dan kalkulasi laba kotor penjualan akan terdistorsi.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Purchasing & Staf Penerima Gudang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibuat oleh staf pengadaan (Purchasing) dan diterima fisiknya oleh petugas gudang cabang berizin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">receive-purchase-orders</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mendekati Reorder Point (ROP)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan saat stok produk mendekati batas minimum pemesanan kembali (Reorder Point) atau saat ada pesanan <i>back-to-back</i> dari klien yang memerlukan pengadaan mendesak.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Gudang Cabang Tujuan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap PO secara spesifik menunjuk cabang pemesan. Saat barang tiba, mutasi penambahan stok hanya terjadi pada gudang cabang bersangkutan tanpa bercampur dengan unit lain.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tiga Efek Seketika "Terima Barang"</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Saat tombol <b>Terima Barang</b> ditekan: stok fisik bertambah, HPP Moving Average dihitung ulang, dan jurnal Hutang Usaha otomatis tercatat di Buku Besar.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Tiga Efek Seketika Terima Barang -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Store :size="14" class="text-emerald-500" /> Anatomi Proses "Terima Barang" (Goods Receipt Accounting Execution)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-bold text-xs">
                        <PackageCheck :size="14" /> 1. Penambahan Stok Fisik
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Kuantitas fisik produk pada gudang cabang tujuan langsung bertambah seketika. Barang berstatus siap dijual atau siap dipakai produksi.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-blue-600 dark:text-blue-400 font-bold text-xs">
                        <Calculator :size="14" /> 2. Rekalkulasi HPP Moving Average
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mengalkulasi rata-rata tertimbang antara sisa stok lama dengan pasokan baru untuk menetapkan HPP produk terbaru secara otomatis.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-purple-600 dark:text-purple-400 font-bold text-xs">
                        <Layers :size="14" /> 3. Pembentukan Jurnal Otomatis
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tercatat otomatis di Buku Besar:<br>
                        <code class="text-[11px] font-mono text-indigo-600 dark:text-indigo-400">[D] Persediaan Barang<br>[K] Hutang Usaha (AP)</code>
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Formula Matematis HPP Rata-Rata Bergerak -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Calculator :size="14" class="text-emerald-500" /> Formula Matematis HPP Rata-Rata Bergerak (Moving Average)
            </h5>
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-emerald-100 dark:border-emerald-800/40 shadow-sm space-y-2 text-xs">
                <div class="p-2.5 bg-emerald-50 dark:bg-emerald-950/30 rounded font-mono text-emerald-800 dark:text-emerald-200 font-bold text-center border border-emerald-200 dark:border-emerald-900/50">
                    HPP Baru = [ (Stok Lama &times; HPP Lama) + (Qty Masuk &times; Harga Beli Baru) ] &divide; (Stok Lama + Qty Masuk)
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    <strong>Contoh Kasus:</strong> Anda memiliki 10 unit produk di gudang dengan HPP Rp 10.000. Masuk PO baru sebanyak 20 unit dengan harga Rp 13.000. Maka HPP baru produk tersebut menjadi: [ (10 &times; 10.000) + (20 &times; 13.000) ] &divide; 30 = <b>Rp 12.000 / unit</b>.
                </p>
            </div>
        </div>

        <!-- 5. Siklus Hidup Status PO -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Clock :size="14" class="text-emerald-500" /> Siklus Hidup Status Purchase Order
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">Draft</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">1. Pengusulan PO</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Disusun oleh tim purchasing. Masih dapat direvisi harga satuan dan kuantitasnya sebelum disetujui.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300">Ordered</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">2. Dikirim ke Vendor</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        PO resmi telah dikirim ke supplier. Menunggu supplier mengirimkan barang fisik ke gudang cabang.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-300">Completed</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">3. Barang Diterima</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Staf gudang mengklik <b>Terima Barang</b>. Stok masuk, HPP diperbarui, dan Hutang Usaha diakui.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-purple-100 dark:bg-purple-900 text-purple-700 dark:text-purple-300">Paid / Lunas</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">4. Pelunasan Hutang</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Hutang supplier dilunasi melalui modul pembayaran tunggal atau pembayaran massal (Bulk Payments).
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Alert / Proteksi Pembekuan Stok -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Proteksi Pembekuan Stok (Stock Freeze Middleware):</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Jika cabang yang ditunjuk sedang berada dalam masa audit fisik persediaan (Stock Opname berlangsung), sistem secara otomatis memblokir eksekusi tombol <b>Terima Barang</b> pada cabang tersebut hingga sesi opname diselesaikan oleh auditor, demi mencegah terjadinya selisih stok fisik.
            </p>
        </div>

    </div>
</template>
