<script setup>
import { ref } from 'vue';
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
    ChevronDown,
    ChevronUp
} from 'lucide-vue-next';

const activeTab = ref('5w1h'); // '5w1h', 'sop', 'accounting', 'faq'

// Accordion open states for 5W1H
const openSections = ref({
    what: true,
    why: false,
    who: false,
    where: false,
    when: false,
    how: false
});

const toggleSection = (key) => {
    openSections.value[key] = !openSections.value[key];
};
</script>

<template>
    <div class="space-y-4 text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
        
        <!-- Header Banner -->
        <div class="bg-gradient-to-br from-sky-50 to-indigo-50/60 dark:from-sky-950/40 dark:to-indigo-950/20 p-4 rounded-xl border border-sky-100 dark:border-sky-900/50 space-y-1.5">
            <div class="flex items-center gap-2 text-sky-900 dark:text-sky-200 font-bold text-xs uppercase tracking-wider">
                <Sparkles :size="15" class="text-sky-600 dark:text-sky-400" />
                <span>Pusat Panduan & SOP Stock Opname ERP</span>
            </div>
            <p class="text-[11px] text-sky-800/90 dark:text-sky-300 leading-relaxed">
                Stock Opname adalah instrumen audit berkala untuk menyelaraskan kuantitas stok fisik riil di gudang dengan catatan akuntansi buku sistem, mencegah penyusutan aset, dan menerbitkan jurnal penyesuaian otomatis.
            </p>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex flex-wrap gap-1.5 p-1 bg-slate-100 dark:bg-slate-800/80 rounded-lg border border-slate-200 dark:border-slate-700/60 text-[11px] font-medium">
            <button 
                type="button"
                @click="activeTab = '5w1h'" 
                :class="[
                    'px-3 py-1.5 rounded-md transition-all flex items-center gap-1.5',
                    activeTab === '5w1h' 
                        ? 'bg-white dark:bg-slate-900 text-sky-600 dark:text-sky-400 font-bold shadow-sm' 
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
                ]"
            >
                <HelpCircle :size="13" /> Kerangka 5W + 1H
            </button>
            <button 
                type="button"
                @click="activeTab = 'sop'" 
                :class="[
                    'px-3 py-1.5 rounded-md transition-all flex items-center gap-1.5',
                    activeTab === 'sop' 
                        ? 'bg-white dark:bg-slate-900 text-sky-600 dark:text-sky-400 font-bold shadow-sm' 
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
                ]"
            >
                <Clock :size="13" /> Alur SOP Dokumen
            </button>
            <button 
                type="button"
                @click="activeTab = 'accounting'" 
                :class="[
                    'px-3 py-1.5 rounded-md transition-all flex items-center gap-1.5',
                    activeTab === 'accounting' 
                        ? 'bg-white dark:bg-slate-900 text-sky-600 dark:text-sky-400 font-bold shadow-sm' 
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
                ]"
            >
                <SlidersHorizontal :size="13" /> Jurnal Akuntansi & HPP
            </button>
            <button 
                type="button"
                @click="activeTab = 'faq'" 
                :class="[
                    'px-3 py-1.5 rounded-md transition-all flex items-center gap-1.5',
                    activeTab === 'faq' 
                        ? 'bg-white dark:bg-slate-900 text-sky-600 dark:text-sky-400 font-bold shadow-sm' 
                        : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'
                ]"
            >
                <DownloadCloud :size="13" /> Kinerja & Cetak 6.000+ SKU
            </button>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 1: FRAMEWORK 5W + 1H                                                  -->
        <!-- ========================================================================= -->
        <div v-show="activeTab === '5w1h'" class="space-y-3">
            
            <!-- 1. WHAT -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900/40">
                <button 
                    type="button"
                    @click="toggleSection('what')"
                    class="w-full px-4 py-3 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800/60 transition text-left"
                >
                    <span class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-sky-100 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300 font-black text-[10px]">WHAT</span>
                        Apa itu Stock Opname & Fitur Utama di Veloxa?
                    </span>
                    <component :is="openSections.what ? ChevronUp : ChevronDown" :size="15" class="text-slate-400" />
                </button>
                <div v-show="openSections.what" class="p-4 space-y-2.5 text-[11px] border-t border-slate-100 dark:border-slate-800">
                    <p>
                        <strong>Stock Opname</strong> adalah kegiatan operasional penghitungan fisik barang dagang di rak/gudang secara faktual guna dibandingkan dengan saldo stok buku sistem komputer.
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 pt-1">
                        <div class="p-2.5 bg-sky-50/50 dark:bg-sky-950/20 rounded-lg border border-sky-100 dark:border-sky-900/40">
                            <span class="font-bold text-sky-800 dark:text-sky-300 block mb-1 flex items-center gap-1">
                                <ShieldAlert :size="12" /> Stock Freeze (Pembekuan Mutasi)
                            </span>
                            Saat draf dibuat, mutasi keluar/masuk barang yang sedang dihitung dikunci sementara agar penghitungan fisik akurat dan tidak terdistorsi transaksi penjualan/pembelian berjalan.
                        </div>
                        <div class="p-2.5 bg-emerald-50/50 dark:bg-emerald-950/20 rounded-lg border border-emerald-100 dark:border-emerald-900/40">
                            <span class="font-bold text-emerald-800 dark:text-emerald-300 block mb-1 flex items-center gap-1">
                                <Layers :size="12" /> Cycle Counting (Hitung Sebagian)
                            </span>
                            Mendukung pemilihan per Kategori atau per Merek produk tertentu sehingga audit stok dapat dilakukan berkala tanpa perlu meliburkan seluruh aktivitas gudang.
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. WHY -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900/40">
                <button 
                    type="button"
                    @click="toggleSection('why')"
                    class="w-full px-4 py-3 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800/60 transition text-left"
                >
                    <span class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300 font-black text-[10px]">WHY</span>
                        Mengapa Stock Opname Wajib Dilaksanakan Secara Ketat?
                    </span>
                    <component :is="openSections.why ? ChevronUp : ChevronDown" :size="15" class="text-slate-400" />
                </button>
                <div v-show="openSections.why" class="p-4 space-y-2 text-[11px] border-t border-slate-100 dark:border-slate-800">
                    <ul class="space-y-1.5 list-disc list-inside">
                        <li><strong>Menjaga Akurasi Laporan Keuangan:</strong> Saldo persediaan pada Neraca (Balance Sheet) harus merefleksikan nilai aset riil yang dapat diperjualbelikan.</li>
                        <li><strong>Deteksi Penyusutan & Kehilangan (Shrinkage):</strong> Mengetahui secara dini barang yang tercecer, rusak (damaged), kedaluwarsa, atau potensi selisih akibat salah pencatatan faktur.</li>
                        <li><strong>Pemisahan Tugas (Segregation of Duties):</strong> Menegakkan prinsip tata kelola internal (Internal Control) di mana staf yang menghitung fisik di lapangan tidak berhak mengeksekusi jurnal penyesuaian sendiri tanpa persetujuan manajer.</li>
                        <li><strong>Kepatuhan Standar Akuntansi (PSAK/SAK):</strong> Menggunakan metode penilaian HPP berjalan (Moving Average Cost) dalam menghitung nilai penyesuaian kerugian/keuntungan stok.</li>
                    </ul>
                </div>
            </div>

            <!-- 3. WHO -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900/40">
                <button 
                    type="button"
                    @click="toggleSection('who')"
                    class="w-full px-4 py-3 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800/60 transition text-left"
                >
                    <span class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 font-black text-[10px]">WHO</span>
                        Siapa Saja yang Berperan & Wewenang Masing-Masing?
                    </span>
                    <component :is="openSections.who ? ChevronUp : ChevronDown" :size="15" class="text-slate-400" />
                </button>
                <div v-show="openSections.who" class="p-4 space-y-2.5 text-[11px] border-t border-slate-100 dark:border-slate-800">
                    <div class="space-y-2">
                        <div class="flex gap-2 items-start">
                            <UserCheck :size="14" class="text-sky-600 shrink-0 mt-0.5" />
                            <div>
                                <strong class="text-slate-800 dark:text-slate-200">Staff Gudang / Auditor Lapangan (Counter 1 & 2):</strong>
                                <p class="text-slate-500 dark:text-slate-400">Mencetak lembar kerja fisik, menghitung barang di rak gudang, dan mengisi lembar kerja fisik bertandatangan.</p>
                            </div>
                        </div>
                        <div class="flex gap-2 items-start">
                            <FileText :size="14" class="text-amber-600 shrink-0 mt-0.5" />
                            <div>
                                <strong class="text-slate-800 dark:text-slate-200">Admin Gudang / Data Entry:</strong>
                                <p class="text-slate-500 dark:text-slate-400">Membuat draf opname, menginput angka fisik ke sistem, dan mengajukan draf untuk persetujuan (Submit Approval).</p>
                            </div>
                        </div>
                        <div class="flex gap-2 items-start">
                            <CheckCircle2 :size="14" class="text-emerald-600 shrink-0 mt-0.5" />
                            <div>
                                <strong class="text-slate-800 dark:text-slate-200">Kepala Gudang / Supervisor / Manajer Keuangan:</strong>
                                <p class="text-slate-500 dark:text-slate-400">Memegang hak akses <code>approve-stock-opnames</code> & <code>reject-stock-opnames</code>. Berhak menyetujui (posting stok & jurnal), menolak (minta hitung ulang), atau membatalkan draf.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. WHERE -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900/40">
                <button 
                    type="button"
                    @click="toggleSection('where')"
                    class="w-full px-4 py-3 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800/60 transition text-left"
                >
                    <span class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 font-black text-[10px]">WHERE</span>
                        Di Mana Proses Berlangsung & Dampak Pencatatannya?
                    </span>
                    <component :is="openSections.where ? ChevronUp : ChevronDown" :size="15" class="text-slate-400" />
                </button>
                <div v-show="openSections.where" class="p-4 space-y-2 text-[11px] border-t border-slate-100 dark:border-slate-800">
                    <p>
                        <strong>Di Lokasi Fisik:</strong> Di area rak, palet, dan lorong gudang cabang terkait (HQ, Cabang Djansen, Cabang Kelvin, dll).
                    </p>
                    <p>
                        <strong>Di Modul ERP Veloxa:</strong> Menu <code>Inventori &rsaquo; Stock Opname</code>. Setiap dokumen terisolasi ketat pada 1 Cabang/Gudang terpilih (multi-cabang terlindungi dari tumpang tindih data).
                    </p>
                    <p>
                        <strong>Di Buku Besar Akuntansi:</strong> Transaksi tercatat pada Buku Besar cabang bersangkutan pada akun Persediaan Barang dan Akun Beban/Pendapatan Penyesuaian Persediaan.
                    </p>
                </div>
            </div>

            <!-- 5. WHEN -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900/40">
                <button 
                    type="button"
                    @click="toggleSection('when')"
                    class="w-full px-4 py-3 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800/60 transition text-left"
                >
                    <span class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-rose-100 dark:bg-rose-900/50 text-rose-700 dark:text-rose-300 font-black text-[10px]">WHEN</span>
                        Kapan Dilakukan & Kapan Perubahan Status Terjadi?
                    </span>
                    <component :is="openSections.when ? ChevronUp : ChevronDown" :size="15" class="text-slate-400" />
                </button>
                <div v-show="openSections.when" class="p-4 space-y-2 text-[11px] border-t border-slate-100 dark:border-slate-800">
                    <ul class="space-y-1.5 list-disc list-inside">
                        <li><strong>Jadwal Berkala:</strong> Dilakukan pada akhir bulan (Cycle Counting), setiap kuartal, atau akhir tahun (Tutup Buku Tahunan).</li>
                        <li><strong>Kapan Nomor Resmi Terbit:</strong> Nomor dokumen resmi <code>SO-CABANG-YYMMDD-XXXX</code> terbit saat diajukan ke manajer (Pending Approval) atau disetujui, bukan saat masih Draf. Ini menerapkan standar <em>Late Numbering</em>.</li>
                        <li><strong>Kapan Mutasi Kembali Dibuka (Unfreeze):</strong> Pembekuan stok otomatis dilepas segera setelah manajer menyetujui dokumen (Approved) atau membatalkan dokumen (Void).</li>
                    </ul>
                </div>
            </div>

            <!-- 6. HOW -->
            <div class="border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900/40">
                <button 
                    type="button"
                    @click="toggleSection('how')"
                    class="w-full px-4 py-3 flex items-center justify-between bg-slate-50/80 dark:bg-slate-800/40 hover:bg-slate-100 dark:hover:bg-slate-800/60 transition text-left"
                >
                    <span class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-2 text-xs">
                        <span class="px-1.5 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 font-black text-[10px]">HOW</span>
                        Bagaimana Alur & Rumus Matematisnya?
                    </span>
                    <component :is="openSections.how ? ChevronUp : ChevronDown" :size="15" class="text-slate-400" />
                </button>
                <div v-show="openSections.how" class="p-4 space-y-2 text-[11px] border-t border-slate-100 dark:border-slate-800">
                    <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-lg border border-slate-200 dark:border-slate-700 font-mono space-y-1">
                        <div><strong>Rumus Selisih Kuantitas:</strong></div>
                        <div class="text-sky-700 dark:text-sky-400">Selisih (Difference) = Kuantitas Fisik - Kuantitas Sistem</div>
                        <div class="pt-1.5"><strong>Rumus Nilai Penyesuaian Finansial:</strong></div>
                        <div class="text-emerald-700 dark:text-emerald-400">Nilai Jurnal = Selisih &times; Average Cost (HPP Berjalan)</div>
                    </div>
                    <p class="text-[10px] text-slate-500 dark:text-slate-400 italic">
                        * Lihat tab <strong>Alur SOP Dokumen</strong> dan <strong>Jurnal Akuntansi</strong> di atas untuk melihat bagan visual tahapan dan jurnal debit/kredit selengkapnya.
                    </p>
                </div>
            </div>

        </div>

        <!-- ========================================================================= -->
        <!-- TAB 2: ALUR SOP DOKUMEN                                                   -->
        <!-- ========================================================================= -->
        <div v-show="activeTab === 'sop'" class="space-y-3">
            <div class="bg-slate-50 dark:bg-slate-900/60 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                <h5 class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5 text-xs uppercase tracking-wider">
                    <Clock :size="14" class="text-sky-500" /> 6 Tahap Prosedural Stock Opname Resmi
                </h5>

                <div class="space-y-3 text-[11px]">
                    <!-- Step 1 -->
                    <div class="flex gap-3 items-start">
                        <div class="w-6 h-6 rounded-full bg-sky-100 dark:bg-sky-900/60 text-sky-700 dark:text-sky-300 font-bold flex items-center justify-center shrink-0 text-xs">
                            1
                        </div>
                        <div>
                            <strong class="text-slate-900 dark:text-slate-100">Cetak Lembar Kerja Fisik (Worksheet):</strong>
                            <p class="text-slate-500 dark:text-slate-400">Dari halaman indeks opname, buka modal <em>Cetak Lembar Kerja</em>. Tentukan Cabang, Kategori/Brand, partisi batch 500 item, dan cetak sebagai panduan papan jalan auditor.</p>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div class="flex gap-3 items-start">
                        <div class="w-6 h-6 rounded-full bg-sky-100 dark:bg-sky-900/60 text-sky-700 dark:text-sky-300 font-bold flex items-center justify-center shrink-0 text-xs">
                            2
                        </div>
                        <div>
                            <strong class="text-slate-900 dark:text-slate-100">Inisiasi Draf & Kunci Snapshot (Stock Freeze):</strong>
                            <p class="text-slate-500 dark:text-slate-400">Buka form <em>Mulai Stock Opname</em>, pilih Cabang dan cakupan filter barang. Sistem mengunci kuantitas sistem dan HPP pada detik tersebut.</p>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div class="flex gap-3 items-start">
                        <div class="w-6 h-6 rounded-full bg-sky-100 dark:bg-sky-900/60 text-sky-700 dark:text-sky-300 font-bold flex items-center justify-center shrink-0 text-xs">
                            3
                        </div>
                        <div>
                            <strong class="text-slate-900 dark:text-slate-100">Penghitungan Nyata & Opsi Blind Count:</strong>
                            <p class="text-slate-500 dark:text-slate-400">Auditor menghitung fisik di gudang. Di sistem, Anda dapat mengaktifkan mode <em>Blind Count</em> untuk menyembunyikan stok sistem agar input data bebas bias psikologis.</p>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div class="flex gap-3 items-start">
                        <div class="w-6 h-6 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 font-bold flex items-center justify-center shrink-0 text-xs">
                            4
                        </div>
                        <div>
                            <strong class="text-slate-900 dark:text-slate-100">Input Fisik & Pengajuan (Submit Approval):</strong>
                            <p class="text-slate-500 dark:text-slate-400">Input kuantitas fisik. Begitu tombol <em>Ajukan untuk Approval</em> diklik, nomor draf otomatis bermutasi menjadi nomor resmi dokumen opname.</p>
                        </div>
                    </div>

                    <!-- Step 5 -->
                    <div class="flex gap-3 items-start">
                        <div class="w-6 h-6 rounded-full bg-purple-100 dark:bg-purple-900/60 text-purple-700 dark:text-purple-300 font-bold flex items-center justify-center shrink-0 text-xs">
                            5
                        </div>
                        <div>
                            <strong class="text-slate-900 dark:text-slate-100">Verifikasi Manajer (Approval / Tolak / Revert):</strong>
                            <p class="text-slate-500 dark:text-slate-400">Manajer memeriksa rekap selisih di halaman detail. Jika ragu, manajer dapat <em>Tolak Dokumen</em> (dengan catatan alasan revisi) atau <em>Kembalikan ke Draf</em>.</p>
                        </div>
                    </div>

                    <!-- Step 6 -->
                    <div class="flex gap-3 items-start">
                        <div class="w-6 h-6 rounded-full bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 font-bold flex items-center justify-center shrink-0 text-xs">
                            6
                        </div>
                        <div>
                            <strong class="text-slate-900 dark:text-slate-100">Posting Selesai & Terbit Jurnal Otomatis:</strong>
                            <p class="text-slate-500 dark:text-slate-400">Ketika disetujui, stok buku master ter-update seketika, kartu mutasi mencatat riwayat opname, dan robot akuntansi memposting jurnal ke Buku Besar.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gap Filling Alert -->
            <div class="p-3.5 bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900/40 rounded-xl space-y-1">
                <span class="font-bold text-blue-900 dark:text-blue-300 flex items-center gap-1.5 text-xs">
                    <RotateCcw :size="13" /> Mekanisme Gap Filling & Reorganize Sequence
                </span>
                <p class="text-[11px] text-blue-800 dark:text-blue-200 leading-relaxed">
                    Jika sebuah dokumen resmi dibatalkan (Void), nomor urutnya tidak hilang sia-sia melainkan dicatat sebagai nomor celah (gap). Dokumen pengajuan baru selanjutnya otomatis mengisi celah tersebut. Jika diperlukan, tombol <strong>Reorganize Sequence</strong> di halaman indeks dapat digunakan untuk menata ulang urutan nomor dokumen draf yang melompati antrean.
                </p>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 3: JURNAL AKUNTANSI & HPP                                             -->
        <!-- ========================================================================= -->
        <div v-show="activeTab === 'accounting'" class="space-y-3">
            <div class="bg-emerald-50 dark:bg-emerald-950/30 p-4 rounded-xl border border-emerald-200 dark:border-emerald-900/50 space-y-2">
                <h5 class="font-bold text-emerald-900 dark:text-emerald-300 flex items-center gap-1.5 text-xs uppercase tracking-wider">
                    <SlidersHorizontal :size="14" /> Konstruksi Jurnal Otomatis (Saat Posting)
                </h5>
                <p class="text-emerald-800 dark:text-emerald-300 text-[11px] leading-relaxed">
                    Sistem mengalikan selisih unit dengan <strong>Average Cost (HPP)</strong> produk pada saat snapshot dibuat, lalu memposting jurnal penyesuaian seimbang (Balance):
                </p>
                <div class="bg-white/80 dark:bg-slate-900/80 p-3 rounded-lg border border-emerald-150 dark:border-emerald-900/50 font-mono space-y-2.5 text-[11px]">
                    <div>
                        <div class="font-bold text-red-600 dark:text-red-400 flex items-center gap-1 mb-1">
                            <span>Kasus A: Selisih Kurang (Stok Fisik &lt; Stok Sistem) &rarr; Loss/Defisit</span>
                        </div>
                        <div class="text-sky-700 dark:text-sky-400 pl-2">Debit  (+): Beban Penyesuaian Persediaan (Inventory Loss)</div>
                        <div class="text-emerald-700 dark:text-emerald-400 pl-6">Kredit (-): Persediaan Barang Dagang (Mengurangi Aset)</div>
                    </div>
                    <div class="border-t border-dashed border-emerald-200 dark:border-emerald-800 pt-2">
                        <div class="font-bold text-emerald-700 dark:text-emerald-400 flex items-center gap-1 mb-1">
                            <span>Kasus B: Selisih Lebih (Stok Fisik &gt; Stok Sistem) &rarr; Gain/Surplus</span>
                        </div>
                        <div class="text-sky-700 dark:text-sky-400 pl-2">Debit  (+): Persediaan Barang Dagang (Menambah Aset)</div>
                        <div class="text-emerald-700 dark:text-emerald-400 pl-6">Kredit (-): Pendapatan / Koreksi Penyesuaian Persediaan</div>
                    </div>
                </div>
            </div>

            <div class="p-3 bg-slate-50 dark:bg-slate-900/40 rounded-xl border border-slate-200 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400">
                <strong>Prasyarat Akun COA:</strong> Pastikan di menu <em>Pengaturan Akuntansi</em>, akun penampung persediaan barang dagang dan akun beban selisih stok telah dipilih agar sistem tidak gagal saat mengeksekusi jurnal otomatis.
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 4: KINERJA & CETAK 6.000+ SKU (SHARED HOSTING FRIENDLY)               -->
        <!-- ========================================================================= -->
        <div v-show="activeTab === 'faq'" class="space-y-3">
            <div class="bg-slate-50 dark:bg-slate-900/60 p-4 rounded-xl border border-slate-200 dark:border-slate-800 space-y-3">
                <h5 class="font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5 text-xs uppercase tracking-wider">
                    <DownloadCloud :size="14" class="text-sky-500" /> Optimasi Cetak Katalog Skala Besar (> 6.000 SKU)
                </h5>

                <div class="space-y-2 text-[11px]">
                    <div class="p-3 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-700/60 space-y-1">
                        <strong class="text-slate-900 dark:text-slate-100 flex items-center gap-1">
                            <span class="text-sky-600 font-bold">&bull;</span> Partisi Batch Cetak (500 / 1.000 Item):
                        </strong>
                        <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                            Mencetak 6.000+ produk sekaligus membutuhkan ratusan halaman PDF. Opsi <strong>Bagi per 500 Item</strong> menjamin batas memori PHP pada shared hosting (128MB RAM) tetap aman di bawah 110MB, dan memudahkan pembagian tugas fisik ke beberapa tim auditor.
                        </p>
                    </div>

                    <div class="p-3 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-700/60 space-y-1">
                        <strong class="text-slate-900 dark:text-slate-100 flex items-center gap-1">
                            <span class="text-sky-600 font-bold">&bull;</span> Opsi Download Langsung vs Preview di Tab:
                        </strong>
                        <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                            Mode <strong>Download Langsung (Attachment)</strong> mengunduh file secara instan tanpa merender kanvas grafis ratusan halaman di peramban (browser tab). Ini adalah solusi paling ampuh untuk mencegah laptop/komputer auditor mengalami error <em>Aw, Snap! (Browser Tab Out of Memory)</em>.
                        </p>
                    </div>

                    <div class="p-3 bg-white dark:bg-slate-900 rounded-lg border border-slate-200 dark:border-slate-700/60 space-y-1">
                        <strong class="text-slate-900 dark:text-slate-100 flex items-center gap-1">
                            <span class="text-sky-600 font-bold">&bull;</span> Isolasi Cabang Terintegrasi:
                        </strong>
                        <p class="text-slate-600 dark:text-slate-300 leading-relaxed">
                            Setiap lembar kerja dan dokumen opname mengikat parameter cabang secara ketat. Angka stok buku yang ditampilkan dijamin 100% spesifik untuk gudang cabang tersebut tanpa risiko data produk terduplikasi antar-cabang.
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</template>
