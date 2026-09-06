<script setup>
import {
    FileOutput, ArrowRight, HelpCircle, Receipt, Landmark,
    AlertTriangle, Info, CheckCircle2, FileText, ShieldCheck, Hash
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-slate-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <FileOutput :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-slate-950 dark:text-slate-200">Modul e-Faktur Pajak (e-Faktur NSFP & Export)</h4>
                <p class="text-xs text-slate-800 dark:text-slate-300 mt-1 leading-relaxed">
                    Sistem pengelolaan Nomor Seri Faktur Pajak (NSFP) dan ekspor data e-Faktur Pajak PPN ke format yang dapat diunggah ke aplikasi e-Faktur DJP. Wajib bagi Pengusaha Kena Pajak (PKP) yang memungut PPN.
                </p>
            </div>
        </div>

        <!-- Apa itu NSFP -->
        <div class="bg-slate-50/60 dark:bg-slate-900/10 p-4 rounded-xl border border-slate-200/80 dark:border-slate-800/40 space-y-2">
            <h5 class="font-bold text-slate-900 dark:text-slate-300 flex items-center gap-1.5 text-xs">
                <Hash :size="16" class="text-slate-600" /> Apa itu NSFP (Nomor Seri Faktur Pajak)?
            </h5>
            <p class="text-slate-800 dark:text-slate-300">NSFP adalah nomor unik yang diberikan oleh DJP (Direktorat Jenderal Pajak) melalui sistem e-Faktur kepada PKP untuk digunakan dalam penerbitan Faktur Pajak Keluaran. Setiap Invoice yang dikenai PPN <b>wajib memiliki NSFP yang valid</b> dan bersumber dari jatah nomor yang diberikan DJP.</p>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-slate-500" /> Analisis 5W + 1H — e-Faktur Pajak
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-slate-100 text-slate-800 dark:bg-slate-900/40 dark:text-slate-300 uppercase">WHAT (Apa) — NSFP Range</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Manajemen Rentang Nomor Faktur Pajak</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Menu <b>"e-Faktur NSFP"</b> digunakan untuk mendaftarkan rentang nomor seri yang diberikan DJP. Sistem akan menggunakan nomor-nomor ini secara berurutan setiap kali Invoice berPPN dikonfirmasi.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHAT (Apa) — Export</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Ekspor Data untuk Upload ke DJP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Menu <b>"Export e-Faktur"</b> menghasilkan file CSV/TXT berformat standar DJP yang berisi data Faktur Pajak dari periode tertentu, siap untuk diunggah ke aplikasi e-Faktur desktop DJP.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staff Pajak / Finance PKP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dikelola oleh staff yang bertanggung jawab atas kewajiban perpajakan PPN perusahaan. Diperlukan izin <code>view-taxes</code> untuk mengakses menu ini.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Masa Pajak (Bulanan)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">NSFP baru didaftarkan saat mendapat jatah dari DJP. Ekspor dilakukan tiap akhir masa pajak (bulan) untuk pelaporan SPT Masa PPN, dengan batas waktu pelaporan tanggal 25 bulan berikutnya.</p>
                </div>
            </div>
        </div>

        <!-- Alur e-Faktur -->
        <div class="space-y-2">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <ArrowRight :size="16" class="text-slate-600" /> Alur Lengkap Pengelolaan e-Faktur
            </h5>
            <div class="space-y-2">
                <div class="flex items-start gap-3 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                    <span class="w-5 h-5 bg-slate-600 text-white rounded-full text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <div><b>Minta NSFP ke DJP</b> — Ajukan permohonan nomor seri melalui aplikasi e-Faktur DJP atau KPP terdaftar. DJP akan memberikan rentang nomor (misal: 0001 — 0500).</div>
                </div>
                <div class="flex items-start gap-3 p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800/50">
                    <span class="w-5 h-5 bg-blue-600 text-white rounded-full text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <div><b>Daftarkan Range di Sistem</b> — Masukkan rentang NSFP yang diberikan DJP ke menu <b>"e-Faktur NSFP"</b> agar sistem tahu batas penggunaan nomor yang valid.</div>
                </div>
                <div class="flex items-start gap-3 p-3 bg-emerald-50 dark:bg-emerald-900/20 rounded-lg border border-emerald-200 dark:border-emerald-800/50">
                    <span class="w-5 h-5 bg-emerald-600 text-white rounded-full text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <div><b>Sistem Auto-Assign NSFP</b> — Setiap Invoice berPPN yang dikonfirmasi akan otomatis mendapat nomor seri berikutnya dari rentang yang tersedia.</div>
                </div>
                <div class="flex items-start gap-3 p-3 bg-violet-50 dark:bg-violet-900/20 rounded-lg border border-violet-200 dark:border-violet-800/50">
                    <span class="w-5 h-5 bg-violet-600 text-white rounded-full text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">4</span>
                    <div><b>Export Bulanan</b> — Di akhir masa pajak, buka <b>"Export e-Faktur"</b>, pilih periode, dan unduh file CSV yang siap diupload ke aplikasi e-Faktur DJP.</div>
                </div>
            </div>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-xl border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> Peringatan: NSFP Habis
            </h5>
            <p class="text-red-700 dark:text-red-300">Jika rangkap NSFP hampir habis (kurang dari 10 nomor tersisa), sistem akan menampilkan <b>peringatan otomatis</b>. Segera minta penambahan nomor seri baru ke DJP sebelum nomor habis agar tidak terjadi gagal penerbitan Faktur Pajak.</p>
        </div>
    </div>
</template>
