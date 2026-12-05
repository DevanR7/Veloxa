<script setup>
import { 
    ShoppingCart, 
    Users, 
    Percent, 
    PackageCheck, 
    FileText, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    XCircle, 
    Sparkles, 
    Clock, 
    ArrowRight, 
    DollarSign, 
    Layers, 
    Truck, 
    Receipt,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ShoppingCart :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Pesanan Penjualan Komersial (Sales Orders / SO)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Pusat pencatatan pesanan komersial resmi (Booking / PO Pelanggan) di ERP Trois Dinamika Sentosa sebelum diturunkan menjadi Surat Jalan (Delivery Order) dan Faktur Penjualan (Invoice). Dilengkapi mekanisme pembagian atribusi ganda komisi tim sales (Dual Sales Attribution 100%), reservasi kuota persediaan, dan kontrol limit kredit piutang klien.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Sales Orders di ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kesepakatan Pemesanan Internal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen komitmen komersial yang mengonfirmasi pesanan barang dari pembeli. Mengunci kesepakatan harga, spesifikasi item, dan termin pembayaran sebelum barang diberangkatkan dari gudang.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemisahan Stok Fisik & Akuntansi Fiskal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah sistem dari mengakui pendapatan (Revenue) atau memotong fisik gudang sebelum barang benar-benar dikirim via Surat Jalan dan ditagihkan secara sah melalui Faktur Penjualan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sales Executive & Operasional Manager</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibuat oleh wiraniaga (Primary / Serving Sales) dan disetujui Manajer Operasional / Admin Penjualan yang memiliki izin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">approve-sales-orders</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pasca Surat Penawaran (Quotation)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan segera setelah Purchase Order (PO) resmi dari pelanggan diterima atau setelah penawaran harga (Sales Quotation) disetujui klien melalui portal persetujuan digital.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Cabang Pemenuhan & Gudang Logistik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Terikat ke cabang penerima order, yang kelak menjadi basis pemenuhan barang pada saat tim gudang menerbitkan Surat Jalan (Delivery Order) untuk pengiriman armada.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Approval Otomatis & Konversi Cepat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setelah disetujui supervisor, dokumen SO dikunci (Locked) dan dapat langsung dikonversi menjadi Surat Jalan (DO) logistik atau menjadi Faktur Penjualan (Invoice) dengan satu klik.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Karakteristik Operasional SO -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <PackageCheck :size="14" class="text-blue-500" /> Karakteristik Operasional SO: Mengapa Tidak Memotong Stok & Jurnal?
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-rose-600 dark:text-rose-400 font-bold text-xs">
                        <XCircle :size="14" /> Tidak Memotong Stok Gudang
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Stok di gudang tetap utuh sampai barang diberangkatkan via Surat Jalan (DO). Ini mencegah selisih fisik jika order tiba-tiba dibatalkan klien sebelum kirim.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-rose-600 dark:text-rose-400 font-bold text-xs">
                        <XCircle :size="14" /> Tidak Membentuk Jurnal Akuntansi
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Piutang Usaha (AR) dan Pendapatan Penjualan belum diakui secara fiskal. Jurnal baru akan terbentuk sah saat dikonversi menjadi Faktur Penjualan (Invoice).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-bold text-xs">
                        <CheckCircle2 :size="14" /> Reservasi Komersial & Kuota
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        SO mengunci harga dan kuantitas produk yang dipesan sehingga tim gudang dapat menyiapkan proses pengemasan barang tanpa risiko perubahan harga mendadak.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Mekanisme Dual Sales Attribution & Split Komisi 100% -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center justify-between">
                <span class="flex items-center gap-1.5"><Percent :size="14" class="text-blue-500" /> Mekanisme Dual Sales Attribution & Split Komisi 100%</span>
                <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300 font-bold">Total Wajib: 100%</span>
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <Users class="text-blue-500" :size="14" /> Sales Utama (Primary Sales)
                    </h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Pihak yang membuka akun pelanggan (Lead Acquirer), mengelola hubungan kontrak bisnis jangka panjang, atau menjadi penanggung jawab resmi akun klien bersangkutan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <Users class="text-emerald-500" :size="14" /> Sales Melayani (Serving Sales)
                    </h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Staf cabang yang mendampingi di lapangan, menginput rincian item ke sistem, atau melayani kunjungan klien secara langsung saat order dibuat di counter kasir.
                    </p>
                </div>
            </div>

            <!-- Dampak Dashboard Box -->
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-indigo-100 dark:border-indigo-800/40 shadow-sm space-y-1 text-xs">
                <div class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <ShieldCheck class="w-4 h-4 text-indigo-500" /> Dampak Perhitungan Omset Dashboard Eksekutif
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Statistik pencapaian omset di <strong>Dashboard Eksekutif</strong> dibagi secara proporsional sesuai persentase split komisi masing-masing sales. Tidak ada klaim omset ganda atau monopoli penjualan sepihak jika transaksi digarap bersama.
                </p>
            </div>
        </div>

        <!-- 5. Siklus Hidup Status SO -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Clock :size="14" class="text-blue-500" /> Alur Siklus Status Pesanan (Sales Order Lifecycle)
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">Draft</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">1. Pengusulan Sales</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Pesanan dirancang oleh wiraniaga. Bebas diedit atau disesuaikan dengan negosiasi pembeli.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300">Pending Review</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">2. Menunggu Approval</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Diajukan ke supervisor untuk memeriksa limit kredit piutang klien dan ketersediaan stok barang.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300">Approved</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">3. Disetujui (Locked)</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Telah disetujui manajer. Siap diproses logistik untuk penerbitan DO atau penagihan Invoice.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-300">Invoiced / Done</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">4. Terpenuhi Sepenuhnya</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Faktur resmi telah terbit dan barang telah diberangkatkan dari gudang. Siklus komersial tuntas.
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Alert / Tips Konversi Cepat -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Tips Efisiensi Operasional: Alur Konversi Otomatis</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Anda tidak perlu menginput ulang daftar produk saat menerbitkan Faktur Penjualan atau Surat Jalan. Cukup buka SO yang telah berstatus <b>Approved</b>, lalu klik tombol <b>Konversi ke Invoice</b> atau <b>Buat Surat Jalan</b>. Seluruh rincian item, harga diskon, dan PPN akan disalin otomatis ke dokumen downstream terkait.
            </p>
        </div>

    </div>
</template>
