<script setup>
import { 
    LineChart, 
    TrendingDown, 
    Calculator, 
    Building2, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Scale, 
    Clock, 
    HelpCircle, 
    FileText, 
    PieChart,
    ArrowUpRight,
    ArrowDownRight,
    Save,
    Filter
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-cyan-50 dark:bg-cyan-950/20 border border-cyan-200 dark:border-cyan-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-cyan-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <LineChart :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-cyan-950 dark:text-cyan-200">
                    Modul Anggaran Operasional (Budgets)
                </h4>
                <p class="text-xs text-cyan-800 dark:text-cyan-300 mt-1 leading-relaxed">
                    Pusat perumusan plafon pagu belanja operasional per akun Beban, evaluasi varians anggaran versus realisasi belanja aktual (<em>Budget vs Actual</em>), serta pemantauan efisiensi finansial multi-cabang.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-cyan-500" /> Analisis Konseptual 5W + 1H — Anggaran Operasional
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-cyan-100 text-cyan-800 dark:bg-cyan-900/40 dark:text-cyan-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Plafon Maksimum Pengeluaran Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Rencana kuantitatif moneter yang menetapkan batas atas pengeluaran untuk setiap akun kategori Beban Operasional (Opex) pada periode bulan dan tahun fiskal tertentu.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencegahan Pemborosan (Overspending)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghindari kebocoran kas akibat belanja tak terencana, mengukur efisiensi kerja unit cabang, dan menjaga agar margin laba bersih perusahaan tercapai sesuai target.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Budget Planner & Financial Controller</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dirancang oleh Manajer Keuangan bersama Kepala Cabang dengan otorisasi <code>can:view-budgets</code> dan <code>can:create-budgets</code>.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum Periode Dimulai & Review Rutin</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dialokasikan menjelang awal tahun fiskal atau akhir bulan sebelum periode anggaran berjalan, lalu dievaluasi kinerjanya secara mingguan dan bulanan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Dimensi Spesifik Cabang & Akun Beban</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Ditetapkan per unit kerja cabang (Branch) dan terpetakan langsung ke akun Buku Besar kategori Beban (misal: Beban Gaji, Listrik/Air, Pemasaran, ATK).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Fast Batch Grid Matrix Input</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diisi langsung pada matriks form interaktif per akun dan disimpan sekaligus secara instan ke database menggunakan mekanisme <code>updateOrCreate</code>.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Formula Analisis Varians Anggaran (Budget vs Actual) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Calculator :size="14" class="text-cyan-500" /> Formula Analisis Varians Anggaran (Budget vs Actual)
            </h5>

            <p class="text-gray-600 dark:text-gray-300">
                Manajemen mengevaluasi performa operasional dengan membandingkan angka yang dianggarkan terhadap belanja aktual dari modul <b>Biaya Operasional (Expenses)</b> dan <b>Jurnal Umum</b>:
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                        <Scale :size="15" class="text-cyan-500" />
                        <span>1. Varians Nominal Rupiah (Sisa Anggaran)</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400">
                        Menghitung surplus atau defisit sisa dana yang masih diperbolehkan untuk dibelanjakan:
                    </p>
                    <div class="p-2.5 bg-cyan-50/70 dark:bg-cyan-950/40 rounded-lg border border-cyan-100 dark:border-cyan-900/50 font-mono text-[11px] text-cyan-900 dark:text-cyan-200 space-y-1">
                        <div class="font-bold">Sisa Anggaran = Plafon Anggaran - Realisasi Aktual</div>
                        <div class="text-[10px] text-cyan-700 dark:text-cyan-300 bg-white/60 dark:bg-gray-900/60 p-1.5 rounded">
                            &bull; Nilai Positif (&gt; 0): Sisa Dana Aman (Favorable)<br>
                            &bull; Nilai Negatif (&lt; 0): Overbudget / Defisit (Unfavorable)
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                        <PieChart :size="15" class="text-emerald-500" />
                        <span>2. Rasio Penyerapan Anggaran (%)</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400">
                        Persentase penyerapan dana terhadap target pagu plafon bulanan:
                    </p>
                    <div class="p-2.5 bg-emerald-50/70 dark:bg-emerald-950/40 rounded-lg border border-emerald-100 dark:border-emerald-900/50 font-mono text-[11px] text-emerald-900 dark:text-emerald-200 space-y-1">
                        <div class="font-bold">Penyerapan (%) = (Realisasi Aktual &divide; Anggaran) &times; 100%</div>
                        <div class="text-[10px] text-emerald-700 dark:text-emerald-300 bg-white/60 dark:bg-gray-900/60 p-1.5 rounded">
                            Contoh: Realisasi Rp 8.500.000 &divide; Anggaran Rp 10.000.000 = 85,0%
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Indikator Ambang Batas Pengendalian (Traffic Light) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-cyan-500" /> Indikator Ambang Batas Pengendalian (Traffic Light)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-green-200 dark:border-green-800/60 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-green-100 dark:bg-green-900/50 text-green-700 dark:text-green-300">&lt; 80%</span>
                        <span class="text-green-600 dark:text-green-400 font-bold text-xs">Aman</span>
                    </div>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Efisiensi Terjaga</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Penyerapan masih jauh di bawah batas. Pengeluaran operasional cabang berjalan sangat hemat dan terkendali.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-amber-200 dark:border-amber-800/60 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300">80% - 100%</span>
                        <span class="text-amber-600 dark:text-amber-400 font-bold text-xs">Peringatan</span>
                    </div>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Mendekati Plafon</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Sisa dana menipis. Manajer cabang wajib memperketat persetujuan pengeluaran baru hingga akhir periode buku.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-rose-200 dark:border-rose-800/60 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300">&gt; 100%</span>
                        <span class="text-rose-600 dark:text-rose-400 font-bold text-xs">Overbudget</span>
                    </div>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Defisit / Pembengkakan</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Pengeluaran telah melebihi batas yang disetujui. Memerlukan audit evaluasi khusus dan persetujuan direksi untuk addendum.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Panduan Operasional Pengisian Cepat -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileText :size="14" class="text-cyan-500" /> Panduan Operasional Pengisian Anggaran Cepat
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-cyan-100 dark:bg-cyan-900 text-cyan-600 dark:text-cyan-300 text-[10px] font-bold flex items-center justify-center shrink-0">1</span>
                        <span class="font-bold text-xs text-gray-900 dark:text-white">Pilih Tahun, Bulan, & Cabang</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Gunakan panel filter di atas untuk menetapkan target tahun, bulan, dan unit cabang yang akan dikonfigurasi anggarannya.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-cyan-100 dark:bg-cyan-900 text-cyan-600 dark:text-cyan-300 text-[10px] font-bold flex items-center justify-center shrink-0">2</span>
                        <span class="font-bold text-xs text-gray-900 dark:text-white">Input Nominal Plafon per Akun</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Ketik nominal batas maksimum pada form input masing-masing akun Beban. Total anggaran kumulatif terhitung otomatis.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 rounded-full bg-cyan-100 dark:bg-cyan-900 text-cyan-600 dark:text-cyan-300 text-[10px] font-bold flex items-center justify-center shrink-0">3</span>
                        <span class="font-bold text-xs text-gray-900 dark:text-white">Simpan Anggaran Sekaligus</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Klik tombol <b>Simpan Anggaran</b>. Sistem secara batch akan memperbarui atau membuat rekam pagu seluruh akun secara instan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Realisasi Anggaran & Pusat Biaya (Cost Centers)</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Realisasi aktual dihitung otomatis dari transaksi di modul <b>Biaya Operasional (Expenses)</b> dan <b>Jurnal Umum</b> yang dialokasikan ke cabang bersangkutan. Pastikan setiap pengeluaran kas atau faktur pembelian biaya ditautkan ke akun Beban dan Pusat Biaya (Cost Center) yang tepat agar data komparasi varians anggaran tetap valid dan akurat.
            </p>
        </div>

    </div>
</template>
