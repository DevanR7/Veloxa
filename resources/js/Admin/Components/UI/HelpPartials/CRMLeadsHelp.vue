<script setup>
import {
    LayoutDashboard, Kanban, ArrowRight, HelpCircle, Users,
    AlertTriangle, Info, Target, TrendingUp, PhoneCall, CheckCircle2, Zap
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-sky-50 dark:bg-sky-900/20 border border-sky-200 dark:border-sky-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-sky-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <LayoutDashboard :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-sky-950 dark:text-sky-200">Modul CRM — Lead Management (Kanban Board)</h4>
                <p class="text-xs text-sky-800 dark:text-sky-300 mt-1 leading-relaxed">
                    Sistem manajemen prospek penjualan (leads) berbasis Kanban yang memvisualisasikan pipeline penjualan dari tahap pertama kontak hingga konversi menjadi Klien aktif. Dirancang untuk membantu tim sales memantau dan mengelola peluang bisnis secara real-time.
                </p>
            </div>
        </div>

        <!-- Pipeline Visual -->
        <div class="bg-sky-50/60 dark:bg-sky-900/10 p-4 rounded-xl border border-sky-200/80 dark:border-sky-800/40 space-y-3">
            <h5 class="font-bold text-sky-900 dark:text-sky-300 flex items-center gap-1.5 text-xs">
                <ArrowRight :size="16" class="text-sky-600" /> Tahapan Pipeline CRM (Kanban Stages)
            </h5>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2">
                <div class="bg-gray-100 dark:bg-gray-800 rounded-lg p-2.5 text-center border border-gray-200 dark:border-gray-700">
                    <div class="text-[10px] font-bold text-gray-600 dark:text-gray-300 uppercase">NEW LEAD</div>
                    <div class="text-[9px] text-gray-500 dark:text-gray-400 mt-0.5">Prospek baru masuk</div>
                </div>
                <div class="bg-blue-100 dark:bg-blue-900/40 rounded-lg p-2.5 text-center border border-blue-200 dark:border-blue-700">
                    <div class="text-[10px] font-bold text-blue-700 dark:text-blue-300 uppercase">CONTACTED</div>
                    <div class="text-[9px] text-blue-600 dark:text-blue-400 mt-0.5">Sudah dihubungi</div>
                </div>
                <div class="bg-amber-100 dark:bg-amber-900/40 rounded-lg p-2.5 text-center border border-amber-200 dark:border-amber-700">
                    <div class="text-[10px] font-bold text-amber-700 dark:text-amber-300 uppercase">NEGOTIATING</div>
                    <div class="text-[9px] text-amber-600 dark:text-amber-400 mt-0.5">Tahap negosiasi</div>
                </div>
                <div class="bg-green-100 dark:bg-green-900/40 rounded-lg p-2.5 text-center border border-green-200 dark:border-green-700">
                    <div class="text-[10px] font-bold text-green-700 dark:text-green-300 uppercase">CONVERTED</div>
                    <div class="text-[9px] text-green-600 dark:text-green-400 mt-0.5">Jadi Klien</div>
                </div>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-sky-500" /> Analisis 5W + 1H — CRM Lead Management
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Manajemen Prospek Penjualan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Sistem pencatatan dan pelacakan prospek/calon klien. Setiap Lead berisi: nama kontak, perusahaan, nilai estimasi deal, Sales PIC yang bertanggung jawab, riwayat aktivitas (log telepon, email, meeting), dan tahap pipeline saat ini.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Visibilitas Pipeline & Akuntabilitas Sales</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Mencegah leads "jatuh" tanpa tindak lanjut, memberikan visibilitas kepada manajer tentang pipeline tim sales, dan menyediakan data historis interaksi untuk strategi closing yang lebih efektif.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Sales & Manajer Sales</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Staff Sales mengelola leads mereka sendiri. Manajer Sales memiliki akses visibilitas ke seluruh leads tim untuk coaching dan monitoring KPI. Diperlukan izin <code>view-leads</code>.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Konversi Lead ke Klien</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Convert Lead → Client (Satu Klik)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Saat Lead berhasil dikonversi, sistem otomatis membuat record <b>Klien baru</b> di Modul Master Klien menggunakan data Lead sebagai prefill. Tim Admin kemudian melengkapi informasi bisnis (NPWP, limit kredit, dll).</p>
                </div>
            </div>
        </div>

        <!-- Fitur Log Aktivitas -->
        <div class="bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-xl border border-indigo-200 dark:border-indigo-800/50 space-y-1.5">
            <h5 class="font-bold text-indigo-800 dark:text-indigo-400 flex items-center gap-1.5 text-xs">
                <PhoneCall :size="16" /> Log Aktivitas Interaksi
            </h5>
            <p class="text-indigo-700 dark:text-indigo-300">Setiap Lead memiliki log aktivitas yang merekam setiap interaksi: telepon, email, pertemuan, proposal dikirim, dll. Log ini memberikan konteks kepada sales pengganti jika ada pergantian PIC, memastikan kelanjutan follow-up tanpa kehilangan informasi.</p>
        </div>

        <!-- Drag & Drop -->
        <div class="bg-sky-50 dark:bg-sky-900/20 p-4 rounded-xl border border-sky-200 dark:border-sky-800/50 space-y-1.5">
            <h5 class="font-bold text-sky-800 dark:text-sky-400 flex items-center gap-1.5 text-xs">
                <Zap :size="16" /> Fitur Drag & Drop Kanban
            </h5>
            <p class="text-sky-700 dark:text-sky-300">Anda dapat <b>menyeret kartu Lead</b> dari satu kolom ke kolom lain untuk memperbarui tahap pipeline secara visual dan intuitif. Perubahan tahap langsung tersimpan ke database secara real-time.</p>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> Catatan: CRM vs Modul Klien
            </h5>
            <p class="text-amber-700 dark:text-amber-300">Data Lead di CRM bersifat <b>prospek/calon klien</b> dan terpisah dari Modul Master Klien. Setelah Lead berhasil dikonversi menjadi Klien aktif, ia akan muncul di modul <b>Data Klien (Clients)</b> dan dapat menerima Invoice, melakukan pemesanan, serta mengakses portal klien.</p>
        </div>
    </div>
</template>
