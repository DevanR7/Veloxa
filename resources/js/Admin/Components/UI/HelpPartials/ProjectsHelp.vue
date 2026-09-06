<script setup>
import {
    FolderKanban, ArrowRight, HelpCircle, Users, Landmark,
    AlertTriangle, Info, CheckCircle2, Clock, Banknote, FileText
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <FolderKanban :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">Modul Manajemen Proyek (Projects)</h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Sistem untuk merencanakan, melacak, dan mengelola proyek berbasis job-order atau project-based. Terhubung ke pemakaian material, alokasi biaya, dan dapat dikaitkan dengan Sales Order atau Invoice sebagai referensi keuangan.
                </p>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis 5W + 1H — Manajemen Proyek
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Entitas Pekerjaan Berbasis Proyek</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Setiap Proyek memuat: nama proyek, klien terkait, Sales Order referensi, tanggal mulai-selesai, nilai kontrak, status kemajuan, dan daftar material yang dikonsumsi selama pengerjaan.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Job Costing & Kontrol Proyek</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Memungkinkan perhitungan biaya nyata per proyek (job costing), memantau penggunaan material aktual vs. estimasi, dan menghasilkan laporan profitabilitas per proyek sebagai dasar pengambilan keputusan bisnis.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Project Manager & Tim Lapangan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat dan dikelola oleh Project Manager. Tim lapangan mencatat pemakaian material harian. Finance memantau anggaran proyek vs. realisasi biaya.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Siklus Hidup Proyek</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dimulai saat kontrak proyek ditandatangani (biasanya bersamaan SO). Diperbarui seiring progres pekerjaan. Ditutup setelah pekerjaan selesai dan Invoice terakhir dilunasi.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Integrasi Material</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Relasi Proyek ↔ Pemakaian Material</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Material yang dikonsumsi selama proyek dicatat melalui sub-modul <b>"Pemakaian Material"</b>. Setiap pencatatan pemakaian material mengurangi stok gudang cabang terkait secara real-time dan mencatat biaya ke akun proyek yang sesuai.</p>
                </div>
            </div>
        </div>

        <!-- Status Proyek -->
        <div class="space-y-2">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <Clock :size="16" class="text-indigo-600" /> Status Kemajuan Proyek
            </h5>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-2 text-center">
                <div class="p-2.5 bg-gray-100 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                    <div class="text-[10px] font-bold text-gray-600 dark:text-gray-300">PLANNING</div>
                    <div class="text-[9px] text-gray-500 mt-0.5">Perencanaan awal</div>
                </div>
                <div class="p-2.5 bg-blue-100 dark:bg-blue-900/30 rounded-lg border border-blue-200 dark:border-blue-800">
                    <div class="text-[10px] font-bold text-blue-700 dark:text-blue-300">IN PROGRESS</div>
                    <div class="text-[9px] text-blue-600 dark:text-blue-400 mt-0.5">Pekerjaan berjalan</div>
                </div>
                <div class="p-2.5 bg-amber-100 dark:bg-amber-900/30 rounded-lg border border-amber-200 dark:border-amber-800">
                    <div class="text-[10px] font-bold text-amber-700 dark:text-amber-300">ON HOLD</div>
                    <div class="text-[9px] text-amber-600 dark:text-amber-400 mt-0.5">Ditunda sementara</div>
                </div>
                <div class="p-2.5 bg-green-100 dark:bg-green-900/30 rounded-lg border border-green-200 dark:border-green-800">
                    <div class="text-[10px] font-bold text-green-700 dark:text-green-300">COMPLETED</div>
                    <div class="text-[9px] text-green-600 dark:text-green-400 mt-0.5">Selesai & ditutup</div>
                </div>
            </div>
        </div>

        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-200 dark:border-blue-800/50 space-y-1.5">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5 text-xs">
                <Banknote :size="16" /> Sub-Modul: Pemakaian Material Proyek
            </h5>
            <p class="text-blue-700 dark:text-blue-300">Menu <b>"Pemakaian Material"</b> adalah sub-modul terpisah di bawah Projects yang merekam konsumsi aktual material per sesi kerja. Data ini digunakan untuk menghitung <b>Real Cost</b> proyek dan membandingkannya dengan estimasi anggaran awal yang ditetapkan saat proyek dibuat.</p>
        </div>
    </div>
</template>
