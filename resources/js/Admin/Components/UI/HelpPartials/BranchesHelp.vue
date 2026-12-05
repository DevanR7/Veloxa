<script setup>
import { 
    Store, 
    HelpCircle, 
    Building2, 
    Network, 
    MapPin, 
    Users, 
    FileText, 
    ShieldAlert, 
    CheckCircle2, 
    ArrowRightLeft, 
    ShieldCheck,
    AlertTriangle,
    RotateCcw,
    Trash2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Store :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Manajemen Markas & Multi-Cabang (Branches)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Pusat konfigurasi struktur geografis dan hierarki operasional Trois Dinamika Sentosa (Kantor Pusat / HQ, Kantor Cabang Regional, Gudang Distribusi, hingga Outlet Satelit / Kiosk). Mengatur perutean sumber stok otomatis (Inventory Source Engine), kodifikasi dokumen cabang, dan pemetaan penempatan karyawan.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analysis Section -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Multi-Cabang di ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Entitas Fisik & Virtual Lokasi Bisnis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Data master titik lokasi operasional perusahaan tempat transaksi berlangsung, barang disimpan, atau karyawan bertugas (Kantor Pusat, Cabang Kota, Gudang Utama, Kiosk Mall).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otonomi Cabang & Sentralisasi Kontrol</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memfasilitasi ekspansi bisnis ke berbagai wilayah, pemisahan nomor dokumen per cabang, perutean mutasi stok fisik, serta pengendalian stok terpusat untuk outlet satelit tanpa gudang.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Manajemen Eksekutif & Seluruh Personil</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi oleh Direksi / Super Administrator. Seluruh staf kasir, sales, purchasing, operator gudang, dan manajer operasional terasosiasi ke cabang tempat mereka bertugas.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Setup Awal & Pembukaan Titik Usaha Baru</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Ditetapkan saat pertama kali sistem ERP diinstal (menentukan markas HQ), dan ditambahkan kapan pun perusahaan meresmikan kantor cabang baru atau membuka outlet kiosk.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Penomoran Dokumen & Kartu Stok Terdistribusi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjadi segmen wajib kode cabang di nomor faktur/PO (<code class="font-bold">[PREFIX]/[CABANG]/...</code>), modul Stock Transfers (Mutasi Stok), Stock Opnames, dan filter laporan performa cabang.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Perutean Virtual & Proteksi Relasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem memverifikasi status HQ eksklusif, memotong stok dari <code class="font-bold">inventory_source_branch_id</code> bila berupa outlet kiosk, dan memblokir penghapusan jika masih ada user aktif.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4 Pilar Arsitektur Multi-Cabang di ERP -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Network :size="15" class="text-indigo-600 dark:text-indigo-400" />
                4 Pilar Arsitektur Multi-Cabang di Sistem ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <!-- Pilar 1: Single HQ Principle -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Building2 :size="16" class="text-indigo-600 dark:text-indigo-400 shrink-0" />
                        <span>1. Prinsip Tunggal Kantor Pusat (Single HQ)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Di dalam sistem hanya diperbolehkan ada <strong>SATU Kantor Pusat (is_hq = true)</strong> yang aktif. Jika cabang lain diset sebagai HQ, sistem otomatis membatalkan status HQ cabang lama dalam transaksi database atomik.
                    </p>
                    <div class="bg-indigo-50/60 dark:bg-indigo-950/20 p-2.5 rounded-lg border border-indigo-200/60 dark:border-indigo-900/40 text-[11px] text-indigo-900 dark:text-indigo-300">
                        <strong>HQ Immunity:</strong> Cabang Pusat tidak dapat dihapus dari sistem. Jika ingin menghapus cabang tersebut, Anda wajib menetapkan cabang lain sebagai HQ terlebih dahulu.
                    </div>
                </div>

                <!-- Pilar 2: Inventory Source Routing -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <ArrowRightLeft :size="16" class="text-blue-600 dark:text-blue-400 shrink-0" />
                        <span>2. Skenario Kiosk & "Inventory Source"</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Dirancang bagi bisnis yang memiliki Kiosk/Outlet etalase kecil di Mall atau stan pameran yang <strong>tidak memiliki gudang penyimpanan mandiri</strong>.
                    </p>
                    <div class="bg-blue-50/60 dark:bg-blue-950/20 p-2.5 rounded-lg border border-blue-200/60 dark:border-blue-900/40 text-[11px] text-blue-900 dark:text-blue-300">
                        <strong>Mekanisme Kerja:</strong> Atur "Inventory Source" (Sumber Stok) Kiosk menunjuk ke Gudang Pusat. Saat kasir Kiosk mencetak Invoice Penjualan, stok yang terpotong adalah <strong>stok di Gudang Pusat</strong>, bukan di Kiosk tersebut.
                    </div>
                </div>

                <!-- Pilar 3: Kodifikasi Dokumen SOP Penomoran -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <FileText :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                        <span>3. Kodifikasi Penomoran Dokumen Cabang</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Kode cabang (<code class="font-bold">code</code>, maksimal 10 karakter uppercase, misal: <code class="font-bold">HQ</code>, <code class="font-bold">SBY</code>, <code class="font-bold">BDG</code>, <code class="font-bold">JKT</code>) menjadi segmen kedua wajib pada seluruh dokumen operasional perusahaan.
                    </p>
                    <div class="bg-amber-50/60 dark:bg-amber-950/20 p-2.5 rounded-lg border border-amber-200/60 dark:border-amber-900/40 text-[11px] text-amber-900 dark:text-amber-300">
                        <strong>SOP Format:</strong> <code class="font-bold">[PREFIX]/[CABANG]/[PERIODE]/[NOMOR_URUT]</code><br>
                        <em>Contoh:</em> <code class="font-bold">INV/HQ/202609/0001</code> vs <code class="font-bold">INV/SBY/202609/0001</code> (bebas bentrok).
                    </div>
                </div>

                <!-- Pilar 4: Penugasan Karyawan & User Scoping -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Users :size="16" class="text-emerald-600 dark:text-emerald-400 shrink-0" />
                        <span>4. Pemetaan Personil & Otoritas Lokasi</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Setiap akun pengguna sistem (Users) dan karyawan terikat pada satu cabang tertentu. Hal ini memastikan staf kasir atau admin operasional hanya memproses transaksi dalam lingkup cabangnya masing-masing.
                    </p>
                    <div class="bg-emerald-50/60 dark:bg-emerald-950/20 p-2.5 rounded-lg border border-emerald-200/60 dark:border-emerald-900/40 text-[11px] text-emerald-900 dark:text-emerald-300">
                        <strong>User Guard:</strong> Cabang dilarang dihapus jika masih ada user terdaftar di dalamnya. Pindahkan user ke cabang lain terlebih dahulu.
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Aturan Ketat Penghapusan & Integritas Audit -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-3">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <ShieldCheck :size="16" class="text-indigo-600 dark:text-indigo-400" />
                Matriks Validasi Penghapusan Cabang (Safety Check)
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Sebelum cabang dapat dipindahkan ke arsip (soft delete) atau dihapus permanen, sistem akan melakukan 3 lapis pemeriksaan keamanan beruntun:
            </p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-1">
                <!-- Check 1: Status HQ -->
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-red-200 dark:border-red-900/40 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-red-600 dark:text-red-400 text-xs">
                        <AlertTriangle :size="14" />
                        <span>1. Pemeriksaan HQ</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Jika <code class="font-bold">is_hq == true</code>, penghapusan langsung digugurkan oleh sistem demi menjaga markas utama perusahaan tetap eksis.
                    </p>
                </div>

                <!-- Check 2: Sumber Stok Cabang Lain -->
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-amber-200 dark:border-amber-900/40 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-amber-600 dark:text-amber-400 text-xs">
                        <Network :size="14" />
                        <span>2. Pemeriksaan Gudang Sumber</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Jika cabang ini sedang menjadi rujukan <code class="font-bold">inventory_source</code> oleh cabang/kiosk lain, penghapusan ditolak untuk mencegah putusnya rantai pemotongan stok.
                    </p>
                </div>

                <!-- Check 3: Akun Pengguna Aktif -->
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-purple-200 dark:border-purple-900/40 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-purple-600 dark:text-purple-400 text-xs">
                        <Users :size="14" />
                        <span>3. Pemeriksaan User Terdaftar</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Jika masih ada akun staf yang bernaung di cabang ini (<code class="font-bold">users()->exists()</code>), admin wajib merelokasi staf tersebut sebelum menghapus cabang.
                    </p>
                </div>
            </div>
        </div>

        <!-- Section: Tips Siklus Arsip & Pemulihan Cabang -->
        <div class="p-3.5 bg-indigo-50/70 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/60 rounded-xl flex items-start gap-3">
            <CheckCircle2 :size="20" class="text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-indigo-900 dark:text-indigo-200">
                <span class="font-bold block">Siklus Arsip & Pemulihan (Tab Arsip Nonaktif)</span>
                <p class="text-[11px] leading-relaxed">
                    Cabang yang dinonaktifkan (misal karena outlet mall selesai masa sewanya) dapat dipindahkan ke <strong>Arsip</strong>. Seluruh riwayat transaksi historis yang pernah terbit menggunakan kode cabang tersebut tetap abadi. Bila di kemudian hari outlet beroperasi kembali, cabang dapat dihidupkan seketika via tombol <strong>Pulihkan (Restore)</strong>.
                </p>
            </div>
        </div>

    </div>
</template>
