<script setup>
import {
    MessageSquare, ArrowRight, HelpCircle, Users, Clock,
    AlertTriangle, Info, CheckCircle2, Bell, Zap, ShieldCheck
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <MessageSquare :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">Modul Live Chat Center (Admin)</h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Pusat komunikasi real-time antara tim internal (Admin/Sales) dan klien portal. Juga mendukung percakapan internal antar staf. Semua pesan tersimpan permanen dan dapat dijadikan referensi historis interaksi dengan klien.
                </p>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis 5W + 1H — Live Chat Center
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sistem Pesan Instan Terintegrasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Platform chat berbasis thread yang memungkinkan komunikasi dua arah: antara Admin ↔ Klien, dan antara staf internal ↔ staf internal. Mendukung pengiriman teks, file attachment, dan gambar.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Layanan Pelanggan Terpusat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Menggantikan komunikasi yang tersebar (WhatsApp personal, email acak) dengan satu platform resmi yang terintegrasi, terdokumentasi, dan dapat diaudit. Semua percakapan terhubung dengan data klien di sistem.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Semua Staf & Klien Portal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Staf Admin/Sales dapat memulai thread baru atau merespons pesan dari klien. Klien memulai percakapan dari sisi portal mereka. Percakapan klien masuk sebagai notifikasi badge merah di sidebar admin.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Real-Time selama Jam Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Tersedia 24/7 untuk pengiriman pesan. Notifikasi real-time menggunakan WebSocket (Laravel Echo + Pusher) sehingga pesan masuk muncul langsung tanpa perlu refresh halaman.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Fitur Utama</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kemampuan Live Chat</h6>
                    <ul class="grid grid-cols-2 gap-1.5 mt-1">
                        <li class="flex items-center gap-1.5"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Thread percakapan terorganisir</span></li>
                        <li class="flex items-center gap-1.5"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Kirim file attachment & gambar</span></li>
                        <li class="flex items-center gap-1.5"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Notifikasi badge real-time</span></li>
                        <li class="flex items-center gap-1.5"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Toggle Open/Closed status</span></li>
                        <li class="flex items-center gap-1.5"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Chat internal antar staf</span></li>
                        <li class="flex items-center gap-1.5"><CheckCircle2 :size="12" class="text-green-500 shrink-0" /><span>Riwayat pesan tersimpan permanen</span></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Notifikasi -->
        <div class="bg-rose-50 dark:bg-rose-900/20 p-4 rounded-xl border border-rose-200 dark:border-rose-800/50 space-y-1.5">
            <h5 class="font-bold text-rose-800 dark:text-rose-400 flex items-center gap-1.5 text-xs">
                <Bell :size="16" /> Notifikasi Pesan Belum Dibaca
            </h5>
            <p class="text-rose-700 dark:text-rose-300">Badge merah <b>"unread chat"</b> muncul di sidebar dan di icon chat di navigation bar saat ada pesan dari klien yang belum direspons. Jumlah badge akan berkurang setelah pesan dibaca. Badge ini menggunakan <b>efek pulse</b> untuk menarik perhatian staff yang bertugas.</p>
        </div>

        <!-- Status Thread -->
        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-200 dark:border-blue-800/50 space-y-1.5">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5 text-xs">
                <ShieldCheck :size="16" /> Status Thread: Open vs Closed
            </h5>
            <p class="text-blue-700 dark:text-blue-300">Admin dapat mengubah status thread percakapan:</p>
            <ul class="list-disc pl-4 space-y-1 text-blue-900/90 dark:text-blue-300/90">
                <li><b>Open:</b> Percakapan aktif, klien dapat mengirim pesan baru.</li>
                <li><b>Closed:</b> Masalah terselesaikan. Klien tidak dapat mengirim pesan baru ke thread ini. Thread tersimpan sebagai arsip referensi.</li>
            </ul>
        </div>
    </div>
</template>
