<script setup>
import { 
    Network, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Layers, 
    Sparkles, 
    FileText, 
    Lock, 
    FolderTree, 
    Users, 
    Briefcase,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Network :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Departemen & Struktur Organisasi (Departments)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Pusat perancangan hierarki struktur organisasi korporat di ERP Trois Dinamika Sentosa. Mengatur pembagian unit kerja (Direktorat, Divisi, Seksi Teknis), pemetaan pusat pertanggungjawaban anggaran biaya operasional (Cost Center), penugasan hierarkis staf, serta pengamanan algoritma anti-circular reference pada pohon bagan organisasi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Struktur Departemen
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Blok Struktur Unit Organisasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wadah pengelompokan fungsional operasional bisnis (Keuangan & Akuntansi, Penjualan & Pemasaran, Gudang & Produksi, HRD, IT) yang memiliki wewenang dan tanggung jawab spesifik.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Alokasi Biaya & Rentang Kendali (Span of Control)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mendasari pembagian pagu anggaran biaya (Cost Center), mempermudah supervisi kehadiran staf, dan memperjelas jalur komando wewenang persetujuan (approval hierarchy).
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Direksi & Organization Development (OD)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh tim OD / HR General Manager bersama Direksi yang memiliki hak izin akses Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:create-departments</code> dan <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:edit-departments</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Setup Awal & Restrukturisasi Korporat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dirumuskan saat implementasi perdana ERP dan diperbarui sewaktu-waktu saat ada pemekaran divisi bisnis baru, restrukturisasi manajerial, atau merger unit kerja.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Hierarki Bertingkat (Tree & Flat Table View)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola pada menu <code>SDM > Departemen</code>. Ditampilkan dalam dua sudut pandang: daftar tabel datar (Flat Table) dan bagan visual silsilah pohon organisasi (Hierarchy Tree).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Relasi Rekursif Induk-Anak (Parent-Child)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Departemen anak menginduk ke <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">parent_department_id</code>. Sistem secara otomatis menghitung kedalaman level hierarki (Level 0 s/d Level 2).
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Mekanisme Pohon Hierarki & Proteksi Anti-Circular Reference -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FolderTree :size="14" class="text-indigo-500" /> Mekanisme Pohon Hierarki & Proteksi Anti-Circular Reference
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">Level 0 (Root)</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Direktorat Utama</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Departemen puncak tanpa induk (misal: Board of Directors, Kantor Manajemen Eksekutif).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300">Level 1 (Divisi)</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Divisi Operasional</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Unit kerja besar di bawah direktorat (misal: Divisi Finansial, Divisi Operasional & Penjualan).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300">Level 2 (Seksi)</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Seksi Pelaksana</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Sub-unit teknis spesifik di bawah divisi (misal: Seksi Kasir, Seksi Piutang AR, Seksi Pajak).
                    </p>
                </div>
            </div>

            <!-- Anti-Circular Info Box -->
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-indigo-100 dark:border-indigo-800/40 shadow-sm space-y-1 text-xs">
                <div class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <ShieldCheck class="w-4 h-4 text-emerald-500" /> Proteksi Anti-Circular Reference (Mencegah Pohon Buntu)
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Sistem memiliki algoritma validasi cerdas yang melarang suatu departemen memilih dirinya sendiri sebagai parent, serta melarang memilih sub-departemen turunannya sendiri sebagai parent. Percobaan ini ditolak dengan peringatan: <i>"Tidak bisa memilih sub-departemen sebagai parent (circular reference)."</i>
                </p>
            </div>
        </div>

        <!-- 4. Gembok Integritas Penghapusan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Lock :size="14" class="text-indigo-500" /> Syarat Mutlak Integritas Penghapusan Departemen
            </h5>
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Departemen yang masih menaungi <strong>Karyawan Aktif</strong> atau masih memiliki <strong>Sub-Departemen Anak</strong> tidak dapat dihapus dari sistem demi menjaga keutuhan struktur. Anda wajib memindahkan karyawan bersangkutan dan menata ulang unit anak ke departemen lain terlebih dahulu sebelum aksi hapus diizinkan.
                </p>
            </div>
        </div>

        <!-- 5. Alert / Tips Cerdas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Struktur Organisasi & Penyerapan Biaya:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Hindari merombak struktur induk departemen saat periode pembukuan berjalan jika departemen telah terhubung dengan Cost Center aktif. Perubahan hierarki dapat memengaruhi konsolidasi laporan varians anggaran biaya operasional (Budget vs Actual) bulanan.
            </p>
        </div>

    </div>
</template>
