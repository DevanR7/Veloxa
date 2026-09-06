<script setup>
import {
    MessageSquareQuote, Star, ThumbsUp, ThumbsDown, HelpCircle,
    AlertTriangle, Info, Eye, EyeOff, ShieldCheck, ArrowRight
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-yellow-500 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <MessageSquareQuote :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-yellow-950 dark:text-yellow-200">Modul Ulasan Produk (Product Reviews)</h4>
                <p class="text-xs text-yellow-800 dark:text-yellow-300 mt-1 leading-relaxed">
                    Manajemen ulasan dan penilaian bintang yang diberikan oleh pelanggan (klien portal) terhadap produk yang telah mereka beli. Admin memiliki kontrol penuh untuk memoderasinya sebelum tampil ke publik.
                </p>
            </div>
        </div>

        <!-- Alur Ulasan -->
        <div class="bg-yellow-50/60 dark:bg-yellow-900/10 p-4 rounded-xl border border-yellow-200/80 dark:border-yellow-800/40 space-y-2">
            <h5 class="font-bold text-yellow-900 dark:text-yellow-300 flex items-center gap-1.5 text-xs">
                <ArrowRight :size="16" class="text-yellow-600" /> Alur Hidup Ulasan Produk
            </h5>
            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 rounded text-[10px] font-semibold">Klien Memberi Ulasan</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 rounded text-[10px] font-semibold">Pending (Belum Tampil)</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/40 text-yellow-800 dark:text-yellow-300 rounded text-[10px] font-bold border border-yellow-300 dark:border-yellow-700">Admin Review</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-300 rounded text-[10px] font-semibold">Tampil Publik</span>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-yellow-500" /> Analisis 5W + 1H — Ulasan Produk
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-yellow-100 text-yellow-800 dark:bg-yellow-900/40 dark:text-yellow-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Rating Bintang & Testimoni Tertulis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Ulasan berisi nilai bintang (1–5), judul singkat, dan narasi pengalaman penggunaan produk dari klien portal yang sudah melakukan transaksi nyata.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Meningkatkan Kepercayaan & Kualitas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Testimoni otentik meningkatkan kepercayaan calon pembeli. Data rating juga menjadi feedback berharga bagi tim produksi/procurement untuk meningkatkan kualitas produk.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Klien Portal & Admin Moderator</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Ulasan ditulis oleh Pengguna Portal Klien yang terverifikasi. Dimoderasi oleh Admin Internal yang memiliki izin <code>view-products</code>.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Kontrol Admin</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Toggle Visibilitas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Admin dapat mengubah visibilitas ulasan dengan tombol <b>"Toggle Visibility"</b>. Ulasan yang disembunyikan tidak tampil di katalog publik namun tetap tersimpan dalam sistem untuk keperluan audit.</p>
                </div>
            </div>
        </div>

        <!-- Kontrol Admin -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="bg-green-50 dark:bg-green-900/20 p-3.5 rounded-xl border border-green-200 dark:border-green-800/50 space-y-1.5">
                <h5 class="font-bold text-green-800 dark:text-green-400 flex items-center gap-1.5 text-xs">
                    <Eye :size="14" /> Tampilkan Ulasan
                </h5>
                <p class="text-green-700 dark:text-green-300">Ulasan yang telah diverifikasi dan berkualitas baik dapat ditampilkan ke publik agar terlihat di halaman detail produk.</p>
            </div>
            <div class="bg-red-50 dark:bg-red-900/20 p-3.5 rounded-xl border border-red-200 dark:border-red-800/50 space-y-1.5">
                <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 text-xs">
                    <EyeOff :size="14" /> Sembunyikan Ulasan
                </h5>
                <p class="text-red-700 dark:text-red-300">Ulasan yang mengandung konten tidak sesuai, spam, atau keluhan sensitif dapat disembunyikan tanpa harus dihapus permanen.</p>
            </div>
        </div>

        <!-- Aturan -->
        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50 space-y-1.5">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 text-xs">
                <ShieldCheck :size="16" /> Kebijakan Moderasi
            </h5>
            <ul class="list-disc pl-4 space-y-1 text-amber-900/90 dark:text-amber-300/90">
                <li>Ulasan hanya bisa ditulis oleh klien yang memiliki <b>transaksi nyata</b> (sudah ada Invoice terkonfirmasi untuk produk tersebut).</li>
                <li>Ulasan baru masuk dalam status <b>tidak terlihat (hidden)</b> secara default sampai di-approve oleh Admin.</li>
                <li>Admin dapat <b>menghapus permanen</b> ulasan yang melanggar kebijakan komunitas.</li>
                <li>Satu pengguna klien hanya dapat memberikan <b>satu ulasan per produk</b>.</li>
            </ul>
        </div>
    </div>
</template>
