<script setup>
import {
    LayoutDashboard, Kanban, ArrowRight, HelpCircle, Users,
    AlertTriangle, Info, Target, TrendingUp, PhoneCall, CheckCircle2, Zap, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-sky-50 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-sky-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <LayoutDashboard :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-sky-950 dark:text-sky-200">
                    Modul CRM — Manajemen Prospek Penjualan (Leads Pipeline)
                </h4>
                <p class="text-xs text-sky-800 dark:text-sky-300 mt-1 leading-relaxed">
                    Papan visualisasi interaktif alur saluran penjualan (<em>sales pipeline</em>) berbasis Kanban Board. Membantu tim sales memetakan setiap peluang bisnis mulai dari kontak pendahuluan, negosiasi komersial, hingga konversi instan menjadi entitas Klien resmi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-sky-500" /> Analisis Konseptual 5W + 1H — CRM Leads Management
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pelacakan Calon Pelanggan & Potensi Deal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Kartu rekaman prospek yang memuat kontak narahubung, asal sumber lead, estimasi nilai nominal transaksi, catatan kebutuhan proyek, dan penunjukan Sales PIC.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Transparansi Pipeline & Pencegahan Kebocoran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah calon pelanggan terbengkalai tanpa tindak lanjut, mengukur tingkat konversi (<em>win rate</em>) tim sales, dan memberikan estimasi perkiraan omzet masa depan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sales Executive & Manajer Penjualan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola harian oleh staf sales untuk mencatat log percakapan/meeting dan dipantau Manajer Penjualan melalui metrik target konversi.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Siklus Awal Interaksi Bisnis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibuat sejak pertama kali pertanyaan atau panggilan telepon masuk dari calon klien, hingga deal berhasil dimenangkan (Won) atau dinyatakan batal (Lost).
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu CRM > Prospek Penjualan (Leads)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/crm-leads</code>. Mendukung tampilan Kanban interaktif dengan fitur drag-and-drop antar kolom status.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Papan Kanban & Konversi Satu Klik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Seret kartu dari tahap <em>New Lead</em> hingga <em>Negotiating</em>, lalu tekan tombol <em>Convert to Client</em> untuk menerbitkan akun Klien baru secara instan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Tahapan Pipeline Kanban -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Kanban :size="16" class="text-sky-600 dark:text-sky-400" />
                <span>Empat Tahapan Saluran Pipeline CRM (Kanban Stages)</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
                <div class="bg-gray-50 dark:bg-gray-900 p-2.5 rounded-lg border border-gray-200 dark:border-gray-800">
                    <span class="text-[10px] font-bold text-gray-500 uppercase block">1. New Lead</span>
                    <p class="text-[11px] text-gray-700 dark:text-gray-300 mt-0.5 font-medium">Prospek Mentah Masuk</p>
                </div>
                <div class="bg-blue-50/60 dark:bg-blue-950/30 p-2.5 rounded-lg border border-blue-200 dark:border-blue-900">
                    <span class="text-[10px] font-bold text-blue-600 uppercase block">2. Contacted</span>
                    <p class="text-[11px] text-blue-800 dark:text-blue-300 mt-0.5 font-medium">Telepon / Pertemuan Awal</p>
                </div>
                <div class="bg-amber-50/60 dark:bg-amber-950/30 p-2.5 rounded-lg border border-amber-200 dark:border-amber-900">
                    <span class="text-[10px] font-bold text-amber-600 uppercase block">3. Negotiating</span>
                    <p class="text-[11px] text-amber-800 dark:text-amber-300 mt-0.5 font-medium">Pengajuan Proposal & Harga</p>
                </div>
                <div class="bg-emerald-50/60 dark:bg-emerald-950/30 p-2.5 rounded-lg border border-emerald-200 dark:border-emerald-900">
                    <span class="text-[10px] font-bold text-emerald-600 uppercase block">4. Converted</span>
                    <p class="text-[11px] text-emerald-800 dark:text-emerald-300 mt-0.5 font-medium">Menjadi Klien Tetap</p>
                </div>
            </div>
        </div>

        <!-- 4. Log Aktivitas & Konversi Otomatis -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <PhoneCall :size="16" class="text-indigo-600 dark:text-indigo-400" />
                    <span>Rekam Jejak Log Interaksi Sales</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Setiap panggilan, pengiriman dokumen penawaran harga, atau jadwal demo dicatat kronologis di kartu Lead, menjamin kontinuitas penanganan bila terjadi pergantian PIC.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Zap :size="16" class="text-emerald-600 dark:text-emerald-400" />
                    <span>Konversi Prefill ke Master Klien</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Saat deal closing, tombol konversi memindahkan nama perusahaan, kontak, dan alamat ke Master Klien tanpa perlu input ulang dari nol, siap untuk penerbitan Invoice.
                </p>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Pemisahan Data Prospek (CRM) vs Entitas Master Klien
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Data di modul CRM Leads berstatus prospek komersial dan belum memiliki akun buku besar akuntansi maupun limit kredit. Faktur Penjualan resmi hanya dapat diterbitkan setelah Lead dikonversi dan disetujui (Approved) pada modul <b>Data Klien (Clients)</b>.
            </p>
        </div>
    </div>
</template>
