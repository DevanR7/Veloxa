<script setup>
import { 
    Clock, 
    ShieldAlert, 
    SlidersHorizontal, 
    CheckCircle2, 
    AlertCircle, 
    HelpCircle, 
    FileText, 
    UserCheck, 
    Building2, 
    Calendar, 
    Settings, 
    Calculator, 
    DownloadCloud, 
    ArrowRightLeft,
    Layers,
    RotateCcw,
    Sparkles,
    AlertTriangle,
    CheckCircle,
    Package
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-sky-50 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-sky-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <SlidersHorizontal :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-sky-950 dark:text-sky-200">
                    Modul Stock Opname & Audit Fisik Persediaan
                </h4>
                <p class="text-xs text-sky-800 dark:text-sky-300 mt-1 leading-relaxed">
                    Instrumen audit fisik berkala untuk menyelaraskan kuantitas stok riil di gudang dengan catatan buku besar persediaan, mendeteksi penyusutan aset (shrinkage), serta menerbitkan jurnal penyesuaian otomatis berbasis HPP Moving Average.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-sky-500" /> Analisis Konseptual 5W + 1H — Audit Stock Opname
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Penghitungan Fisik & Rekonsiliasi Sistem</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Penghitungan fisik faktual seluruh barang di rak gudang untuk dibandingkan dengan saldo komputer, mencatat selisih fisik vs sistem secara transparan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Deteksi Selisih & Presisi Neraca Aset</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah distorsi nilai persediaan di Neraca, mendeteksi barang hilang atau rusak (shrinkage), serta memenuhi kepatuhan audit internal dan perpajakan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf Gudang & Reviewer Keuangan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dihitung fisik oleh Tim Gudang/Auditor Lapangan, divalidasi oleh Kepala Gudang, dan disetujui untuk adjustment oleh Finance Manager.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Periode Berkala & Cycle Counting</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dilakukan bulanan, triwulanan, akhir tahun fiskal, atau secara parsial per kategori produk (Cycle Counting) tanpa menghentikan total operasional toko.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Spesifik Unit Gudang & Rak Fisik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibatasi pada gudang atau cabang tertentu yang dipilih pada saat pembuatan draf, sehingga stok cabang lain tidak ikut terpengaruh pembekuan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Stock Freeze & Auto Adjustment Journal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem membekukan mutasi barang terpilih, staf menginput jumlah fisik, sistem menghitung varians, dan saat disetujui jurnal penyesuaian otomatis diposting.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Empat Tahapan SOP Siklus Stock Opname -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Clock :size="14" class="text-sky-500" /> Empat Tahapan SOP Siklus Stock Opname
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                        1. DRAFT
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Persiapan Kertas Kerja</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Memilih cabang dan kategori produk. Mencetak lembar kerja fisik tanpa menampilkan stok sistem (*blind count*) agar petugas menghitung jujur.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-sky-200 dark:border-sky-800 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-100 dark:bg-sky-900/40 text-sky-800 dark:text-sky-300">
                        2. COUNTING
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Penghitungan & Input</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Petugas menghitung fisik barang dan menginput angka riil ke sistem melalui form grid atau pemindaian barcode scanner.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-amber-200 dark:border-amber-800 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300">
                        3. RECONCILE
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Tinjauan Varians & Selisih</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Manajer memeriksa baris yang memiliki selisih (discrepancy). Jika ada ketidakwajaran, diperintahkan hitung ulang (recount) pada SKU terkait.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300">
                        4. COMPLETED
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Posting Penyesuaian</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Menyetujui hasil audit. Sistem secara instan menyesuaikan stok master gudang dan menerbitkan jurnal penyesuaian otomatis ke buku besar.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Dampak Akuntansi & Jurnal Penyesuaian -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Calculator :size="14" class="text-sky-500" /> Logika Penjurnalan Otomatis Selisih Stok
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="font-bold text-xs text-emerald-600 dark:text-emerald-400 flex items-center gap-1.5">
                        <CheckCircle2 :size="14" /> Kasus 1: Selisih Lebih (Surplus Stok)
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Kuantitas fisik riil &gt; stok sistem. Sistem menambah stok buku dan mengkredit pos pendapatan penyesuaian:
                    </p>
                    <div class="p-2 bg-gray-50 dark:bg-gray-900 rounded-lg font-mono text-[11px] border border-gray-200 dark:border-gray-800 space-y-1">
                        <div class="text-blue-600 dark:text-blue-400">[D] Persediaan Barang Dagang (+Aset)</div>
                        <div class="text-emerald-600 dark:text-emerald-400 pl-3">[K] Pendapatan Selisih Stok (+Revenue)</div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="font-bold text-xs text-rose-600 dark:text-rose-400 flex items-center gap-1.5">
                        <AlertCircle :size="14" /> Kasus 2: Selisih Kurang (Defisit / Hilang)
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Kuantitas fisik riil &lt; stok sistem. Sistem memotong stok buku dan mendebit beban kerugian persediaan:
                    </p>
                    <div class="p-2 bg-gray-50 dark:bg-gray-900 rounded-lg font-mono text-[11px] border border-gray-200 dark:border-gray-800 space-y-1">
                        <div class="text-rose-600 dark:text-rose-400">[D] Beban Kerugian Selisih Persediaan (+Beban)</div>
                        <div class="text-red-600 dark:text-red-400 pl-3">[K] Persediaan Barang Dagang (-Aset)</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Pembekuan Mutasi Selama Audit Fisik Berlangsung</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Selama sesi stock opname berlangsung (status Counting / Reconcile), dilarang menerbitkan Surat Jalan (DO) keluar atau Bukti Penerimaan Barang (GRN) masuk untuk produk-produk yang sedang dihitung pada gudang terkait. Pelanggaran mutasi fisik saat audit berjalan akan menyebabkan selisih buku dan mendistorsi nilai HPP.
            </p>
        </div>

    </div>
</template>
