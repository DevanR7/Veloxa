<script setup>
import {
    MessageSquareQuote, Star, ThumbsUp, ThumbsDown, HelpCircle,
    AlertTriangle, Info, Eye, EyeOff, ShieldCheck, ArrowRight, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-amber-500 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <MessageSquareQuote :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-950 dark:text-amber-200">
                    Modul Ulasan & Penilaian Produk (Product Reviews)
                </h4>
                <p class="text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                    Pusat moderasi testimoni dan penilaian bintang (rating 1–5) yang diberikan oleh pelanggan terverifikasi melalui Portal Klien. Admin memiliki kendali menyeluruh untuk meninjau, menampilkan ke etalase publik, atau menyembunyikan komentar yang tidak pantas demi menjaga reputasi merek.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-amber-500" /> Analisis Konseptual 5W + 1H — Ulasan Produk
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Rating Skor Bintang & Narasi Kepuasan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Data evaluasi kualitas barang dari pembeli riil yang mencakup skor bintang 1 sampai 5, judul ringkasan, dan teks testimoni pengalaman pemakaian komoditas.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Social Proof & Evaluasi Mutu Manufaktur</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Membangun keyakinan calon pembeli baru melalui bukti sosial otentik, sekaligus memberikan umpan balik langsung kepada tim produksi mengenai ketahanan barang.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pembeli Terverifikasi & Admin Moderator</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Ditulis oleh pengguna portal klien yang memiliki riwayat transaksi faktur selesai, dan dimoderasi penayangannya oleh Admin internal toko.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pasca Pengiriman Selesai (Delivered)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat diisi oleh pelanggan setelah barang fisik terkonfirmasi diterima (Delivered) dan tagihan faktur telah terkonfirmasi lunas.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Katalog > Ulasan Produk</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/product-reviews</code>. Ulasan yang disetujui akan tampil pada halaman katalog publik dan detail produk Portal Klien.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Moderasi Kurasi & Saklar Visibilitas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin meninjau antrean ulasan yang masuk dan menekan tombol toggle visibilitas untuk menampilkan bintang dan testimoni secara instan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Alur Siklus Hidup Ulasan -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <ArrowRight :size="16" class="text-amber-600 dark:text-amber-400" />
                <span>Alur Siklus Hidup Ulasan Produk (Review Pipeline)</span>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 pt-1">
                <span class="px-2.5 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 rounded-lg text-[10px] font-semibold border border-blue-200 dark:border-blue-800">1. Klien Submit Ulasan</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 rounded-lg text-[10px] font-semibold border border-amber-300 dark:border-amber-700">2. Antrean Pending Moderasi</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-indigo-100 dark:bg-indigo-900/40 text-indigo-800 dark:text-indigo-300 rounded-lg text-[10px] font-bold border border-indigo-300 dark:border-indigo-700">3. Verifikasi Isi oleh Admin</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2.5 py-1 bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300 rounded-lg text-[10px] font-bold border border-emerald-300 dark:border-emerald-700">4. Tayang di Katalog Publik</span>
            </div>
        </div>

        <!-- 4. Kontrol Moderasi Visibilitas -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Eye :size="16" class="text-emerald-600 dark:text-emerald-400" />
                    <span>Tampilkan ke Publik (Visible)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Testimoni konstruktif yang telah diverifikasi dapat ditayangkan ke etalase untuk membantu meyakinkan calon mitra pembeli lainnya.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <EyeOff :size="16" class="text-rose-600 dark:text-rose-400" />
                    <span>Sembunyikan dari Publik (Hidden)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Ulasan yang mengandung kata kasar, spam iklan, atau sengketa pengiriman yang sedang diselesaikan dapat disembunyikan tanpa menghapus riwayat log.
                </p>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Kebijakan Integritas Ulasan Terverifikasi
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Sistem menerapkan kebijakan <em>Verified Buyer Only</em>. Ulasan hanya dapat diberikan oleh pengguna klien yang memiliki transaksi pembelian nyata atas barang bersangkutan. Setiap satu akun klien hanya diizinkan menerbitkan satu ulasan per komoditas guna mencegah duplikasi manipulasi rating.
            </p>
        </div>
    </div>
</template>
