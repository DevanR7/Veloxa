<script setup>
import { ShoppingCart, Info, HelpCircle, Package, FileText, Send, Edit3, Trash2, CheckCircle2, AlertTriangle, Clock, RotateCcw } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ShoppingCart :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">Pesanan Online Mandiri (E-Procurement Klien)</h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Fitur pemesanan mandiri yang memungkinkan Anda memilih produk dari katalog gudang pusat, menyusun daftar belanja, dan mengajukan pesanan pembelian secara langsung ke Tim Sales.
                </p>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konsep Modul (5W + 1H)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemesanan Mandiri dari Portal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen pesanan barang yang diinisiasi langsung oleh Anda melalui portal klien. Sumber pesanan ditandai sebagai <code class="px-1 py-0.5 bg-gray-100 dark:bg-zinc-700 rounded text-[10px]">order_source: client</code>.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Efisiensi & Kepastian Stok</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghilangkan proses order manual via chat atau telepon. Anda dapat memesan kapan saja dengan kepastian ketersediaan stok fisik di gudang pusat.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Purchasing Perusahaan Anda</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pengguna berwenang dari perusahaan Anda bertindak sebagai pembuat draft dan pemohon, sementara Tim Sales internal bertindak sebagai peninjau dan penyetuju.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Fleksibel 24/7 Setiap Saat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Draft pesanan dapat dibuat dan diajukan kapan saja. Verifikasi pemrosesan dan konfirmasi pengiriman dilakukan pada hari dan jam operasional logistik.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">WHERE (Di Mana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Pesanan Online di Portal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui menu <strong>Pesanan Online</strong> di navigasi portal. Menampilkan status tahapan lengkap mulai dari Draft hingga Terkirim.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">HOW (Bagaimana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Alokasi Stok Gudang Pusat (HQ)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Item pesanan diambil langsung dari master stok gudang utama yang aktif dan memiliki kuantitas tersedia saat transaksi dibuat.
                    </p>
                </div>
            </div>
        </div>

        <!-- Alur Kerja Step-by-Step -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-blue-600" /> Alur Kerja Siklus Pesanan Mandiri
            </h5>

            <div class="space-y-2.5">
                <!-- Step 1 -->
                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-600 text-white font-bold text-[10px]">1</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                            <Package :size="14" /> Buat Draft Pesanan Baru
                        </h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Klik <strong>Buat Pesanan Baru</strong>. Pilih produk dari katalog, tentukan kuantitas, dan isi catatan jika diperlukan. Tekan <strong>Simpan Draft</strong> — pesanan masuk dengan status <em>Draft</em> dan belum dikirim ke admin.
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-600 text-white font-bold text-[10px]">2</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                            <Send :size="14" /> Ajukan Pemesanan (Submit)
                        </h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Buka detail draft pesanan lalu tekan <strong>Ajukan Pemesanan</strong>. Status berubah menjadi <em>Pending Review</em> dan nomor pesanan resmi digenerate otomatis untuk ditinjau oleh tim sales.
                    </p>
                </div>

                <!-- Step 3 -->
                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-600 text-white font-bold text-[10px]">3</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                            <CheckCircle2 :size="14" /> Konfirmasi & Pemrosesan Sales Order
                        </h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Tim Sales Admin meninjau kesiapan stok fisik dan harga, lalu dapat menyetujui, meminta revisi, atau menolak. Pesanan yang disetujui otomatis masuk antrian pengemasan logistik.
                    </p>
                </div>
            </div>
        </div>

        <!-- Fitur Tambahan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white border-b border-gray-200 dark:border-zinc-800 pb-2">Fitur Manajemen Pesanan</h5>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <Edit3 :size="14" class="text-blue-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Edit Draft</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Ubah item & kuantitas selama masih berstatus Draft atau Revision Requested.</span>
                    </div>
                </div>
                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <Trash2 :size="14" class="text-red-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Hapus Draft</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Menghapus pesanan secara permanen (hanya berlaku untuk dokumen status Draft).</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Penguncian Harga & Batas Waktu Draft</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Harga produk pada draft pesanan mengikuti harga katalog yang berlaku saat draft disimpan. Apabila terdapat kenaikan harga atau perubahan promo sebelum draft diajukan (submitted), sistem akan memberitahukan penyesuaian nilai sebelum konfirmasi final.
            </p>
        </div>
    </div>
</template>
