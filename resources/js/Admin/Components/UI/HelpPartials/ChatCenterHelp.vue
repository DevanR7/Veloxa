<script setup>
import {
    MessageSquare, ArrowRight, HelpCircle, Users, Clock,
    AlertTriangle, Info, CheckCircle2, Bell, Zap, ShieldCheck, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <MessageSquare :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Pusat Obrolan Langsung (Live Chat Center)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Kanal komunikasi dua arah instan berbasis teknologi WebSocket antara tim internal kantor (Admin, Sales, Kasir) dengan pengguna Portal Klien publik. Memfasilitasi konsultasi teknis produk, konfirmasi ketersediaan stok cepat, pengiriman lampiran dokumen, dan koordinasi staf internal dalam satu antarmuka terpusat.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Pusat Obrolan (Chat Center)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Platform Pesan Instan Korporat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem pesan instan terorganisir per utas (<em>threads</em>) yang mendukung pengiriman teks, gambar, serta lampiran dokumen PDF resmi langsung dari peramban web.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Layanan Terpusat & Jejak Komunikasi Legal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah riwayat kesepakatan dagang tercecer di aplikasi pesan pribadi (WhatsApp personal), memberikan arsip percakapan yang dapat ditelusuri manajemen, dan mempercepat respon klien.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Admin, Sales Support & Pembeli Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh tim Customer Care atau Sales Representative di sisi internal, dan diakses oleh para pembeli berizin dari akun Portal Klien resmi.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Real-Time Siaga Sepanjang Hari</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tersedia 24/7 untuk penampungan pesan masuk dengan notifikasi kilat WebSocket tanpa perlu memuat ulang peramban secara manual.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Komunikasi > Pusat Obrolan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/chat-center</code>. Terintegrasi dengan widget mengambang di pojok kanan bawah Portal Klien mandiri.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Broadcast WebSocket & Manajemen Status</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pesan didorong via Laravel Echo dan Pusher, memicu lencana merah (badge pulse) di navbar, dan ditandai Closed saat permasalahan tuntas.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Fitur Utama & Lencana Notifikasi -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Bell :size="16" class="text-rose-600 dark:text-rose-400" />
                    <span>Lencana Notifikasi Pesan Belum Terbaca</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Lencana merah (badge) berkedip otomatis di bilah menu navigasi ketika ada pesan baru dari pelanggan yang belum dibalas, memastikan kepuasan layanan dengan respon secepat kilat.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <ShieldCheck :size="16" class="text-blue-600 dark:text-blue-400" />
                    <span>Status Utas Percakapan (Open vs Closed)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Admin dapat menandai percakapan sebagai <b>Closed</b> saat kendala terselesaikan. Utas yang ditutup diarsipkan rapi dan dapat dibuka kembali kapan saja bila pelanggan bertanya ulang.
                </p>
            </div>
        </div>

        <!-- 4. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Etika Komunikasi & Riwayat Percakapan Permanen
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Seluruh log pesan, pertukaran file gambar, dan stempel waktu tersimpan permanen dalam database dan terikat pada kartu data Klien bersangkutan. Gunakan kanal komunikasi resmi ini secara profesional karena riwayat percakapan dapat dijadikan rujukan sah saat proses investigasi layanan atau audit komersial.
            </p>
        </div>
    </div>
</template>
