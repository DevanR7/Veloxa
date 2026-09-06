<script setup>
import { ShoppingCart, Info, HelpCircle, Package, FileText, Send, Edit3, Trash2, CheckCircle2 } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <ShoppingCart :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">Modul Pesanan Online Klien (E-Procurement)</h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Fitur pemesanan mandiri yang memungkinkan Anda membuat pesanan barang secara langsung dari Portal Klien. Pesanan masuk sebagai Draft, lalu diajukan untuk ditinjau oleh Tim Sales Admin.
                </p>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konsep Modul
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemesanan Mandiri dari Portal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen pesanan barang yang dibuat langsung oleh Anda (klien) melalui portal ini. Sumber pesanan ditandai sebagai <code class="px-1 py-0.5 bg-gray-100 dark:bg-zinc-700 rounded text-[10px]">order_source: client</code>.
                    </p>
                </div>

                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Efisiensi & Transparansi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghilangkan kebutuhan menghubungi sales via telepon/chat. Anda bisa memesan kapan saja, memilih produk dari katalog yang sudah terverifikasi stoknya.
                    </p>
                </div>

                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Produk dari Stok Gudang Pusat (HQ)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Katalog produk yang tersedia diambil dari stok cabang Pusat (HQ) yang memiliki harga jual dan stok > 0. Sistem memvalidasi ketersediaan stok saat Anda membuat atau mengubah pesanan.
                    </p>
                </div>
            </div>
        </div>

        <!-- Alur Kerja Step-by-Step -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-blue-600" /> Alur Kerja Pesanan Online
            </h5>

            <!-- Step 1 -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-600 text-white font-bold text-[10px]">1</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <Package :size="14" /> Buat Draft Pesanan Baru
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Klik <strong>Buat Pesanan Baru</strong> pada halaman daftar pesanan. Pilih produk dari katalog, tentukan kuantitas, dan isi catatan jika diperlukan. Tekan <strong>Simpan Draft</strong> — pesanan masuk dengan status <em>Draft</em> dan belum dikirim ke admin.
                </p>
            </div>

            <!-- Step 2 -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-600 text-white font-bold text-[10px]">2</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <Send :size="14" /> Ajukan Pesanan (Submit)
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Buka detail draft pesanan lalu tekan <strong>Ajukan Pemesanan</strong>. Status berubah menjadi <em>Pending Review</em> dan nomor pesanan resmi digenerate otomatis. Pesanan masuk ke antrian review Tim Sales.
                </p>
            </div>

            <!-- Step 3 -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-600 text-white font-bold text-[10px]">3</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <CheckCircle2 :size="14" /> Review & Persetujuan Admin
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Tim Sales Admin meninjau ketersediaan stok dan kesesuaian harga, lalu dapat <strong>Menyetujui (Approve)</strong>, <strong>Meminta Revisi</strong>, atau <strong>Menolak</strong> pesanan Anda. Notifikasi status akan muncul di dashboard.
                </p>
            </div>
        </div>

        <!-- Fitur Tambahan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white border-b border-gray-200 dark:border-zinc-800 pb-2">Fitur yang Tersedia</h5>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-lg border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-800/40 flex items-start gap-2">
                    <Edit3 :size="14" class="text-blue-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Edit Draft</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Ubah item & kuantitas selama masih berstatus Draft atau Revision Requested.</span>
                    </div>
                </div>
                <div class="p-3 rounded-lg border border-gray-200 dark:border-zinc-700 bg-white dark:bg-zinc-800/40 flex items-start gap-2">
                    <Trash2 :size="14" class="text-red-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Hapus Draft</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Menghapus pesanan secara permanen (hanya berlaku untuk status Draft).</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Sorting -->
        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5 text-xs">
                <Info :size="16" /> Filter & Pencarian
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs leading-relaxed">
                Gunakan kolom pencarian untuk mencari berdasarkan <strong>nomor pesanan</strong>. Filter tersedia berdasarkan <strong>bulan/tahun</strong> dan <strong>status</strong> pesanan. Opsi sorting <em>Terbaru</em> atau <em>Terlama</em> berdasarkan tanggal pesanan.
            </p>
        </div>
    </div>
</template>
