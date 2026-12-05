<script setup>
import { 
    BadgeCheck, 
    Briefcase, 
    Layers, 
    DollarSign, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Clock, 
    Sparkles, 
    FileText, 
    Lock, 
    Users, 
    TrendingUp,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Briefcase :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Jabatan & Jenjang Karir Karyawan (Job Titles)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Pusat standardisasi penamaan posisi kerja dan jenjang kepangkatan internal di ERP Trois Dinamika Sentosa. Mengatur pemetaan 5 tingkatan level grading manajerial (Staff hingga Direktur), batas rentang remunerasi gaji pokok (Salary Range), serta proteksi integritas data kepegawaian aktif.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Jabatan Karyawan
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Definisi Posisi & Nomenklatur Profesi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Gelar penugasan resmi yang melekat pada personel (misal: Staff Akuntansi, Sales Supervisor, HR Manager, Direktur Operasional) beserta ruang lingkup tanggung jawabnya.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Standardisasi Remunerasi & Jenjang Karir</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memberikan acuan baku bagi HRD saat mengajukan surat penawaran kerja (Offering Letter) agar kompensasi tetap berada di dalam rentang gaji (<em>Salary Range</em>) yang sehat dan adil.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">HR Manager & Jajaran Direksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Ditetapkan oleh bagian Kompensasi & Benefit (Comp & Ben) serta disetujui Direktur Utama dengan izin akses Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:create-job-titles</code> dan <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:edit-job-titles</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Perekrutan Awal & Promosi Karir</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Disematkan sejak penerbitan kontrak kerja pertama dan diperbarui saat karyawan mendapatkan promosi kenaikan pangkat atau rotasi tugas ke posisi baru.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Profil Karyawan & Kontrak Kerja</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tercantum pada kartu identitas staf di modul Karyawan dan terikat pada klausul surat perjanjian kerja di modul Kontrak Karyawan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Grading Skala 5 Tingkat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelompokkan secara terstruktur dari Level 1 (Staff Pelaksana) hingga Level 5 (C-Level Executive) dengan rentang pagu gaji minimum dan maksimum.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Lima Tingkatan Level Grading Jabatan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-blue-500" /> Lima Tingkatan Level Manajerial (Grading Levels)
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">Level 1</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Staff / Pelaksana</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Tenaga kerja teknis garis depan / entry-level operasional.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">Level 2</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Senior / Spesialis</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Tenaga ahli dengan spesialisasi teknis mandiri.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300">Level 3</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Supervisor / Lead</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Koordinator tim operasional dan pengawas kerja harian.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300">Level 4</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Manager / Dept Head</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Kepala bagian pemegang wewenang taktis departemen.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300">Level 5</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Director / C-Level</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Pimpinan puncak pengambil kebijakan strategis korporasi.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Rentang Gaji & Proteksi Penghapusan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <DollarSign :size="14" class="text-blue-500" /> Batas Rentang Gaji Pokok & Proteksi Integritas
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-emerald-700 dark:text-emerald-400 text-xs flex items-center gap-1.5">
                        <DollarSign class="text-emerald-500" :size="14" /> Batas Rentang Gaji Pokok (Salary Range)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap jabatan dapat dikonfigurasi batas <strong>Gaji Minimum</strong> dan <strong>Gaji Maksimum</strong> (dengan validasi otomatis <code>max_salary &ge; min_salary</code>). Hal ini menjamin penawaran gaji pada kontrak kerja tidak timpang antar-staf pada posisi setara.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-amber-700 dark:text-amber-400 text-xs flex items-center gap-1.5">
                        <Lock class="text-amber-500" :size="14" /> Proteksi Penghapusan Jabatan Aktif
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem secara mutlak <strong>melarang penghapusan data Jabatan</strong> jika masih ada karyawan aktif yang terhubung pada jabatan tersebut (<code>employees_count &gt; 0</code>). Pindahkan jabatan karyawan bersangkutan terlebih dahulu sebelum menghapus data.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Alert / Tips Cerdas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Tata Kelola Kompensasi & Penjenjangan:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Hindari mengubah level grading suatu jabatan secara drastis saat evaluasi berkala berlangsung. Perubahan level berpengaruh langsung terhadap matriks batas wewenang persetujuan (Approval Matrix) dokumen pengadaan dan pengeluaran kas di divisi terkait.
            </p>
        </div>

    </div>
</template>
