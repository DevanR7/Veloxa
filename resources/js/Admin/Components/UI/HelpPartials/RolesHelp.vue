<script setup>
import { 
    Shield, 
    HelpCircle, 
    KeyRound, 
    Lock, 
    Layers, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    SlidersHorizontal, 
    Ban, 
    ShieldAlert, 
    Fingerprint,
    CheckSquare,
    Sparkles
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-slate-50 dark:bg-slate-900/40 border border-slate-200 dark:border-slate-800 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-slate-800 dark:bg-slate-700 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Shield :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-slate-950 dark:text-slate-100">
                    Modul Peran & Matriks Hak Akses (Roles & Permissions)
                </h4>
                <p class="text-xs text-slate-700 dark:text-slate-300 mt-1 leading-relaxed">
                    Pondasi tata kelola keamanan dan otoritas operasional sistem ERP Trois Dinamika Sentosa yang ditenagai oleh <em>Spatie Laravel-Permission</em>. Mengelompokkan ratusan izin granular ke dalam jabatan fungsional (Direktur, Finance, Kasir, Admin Penjualan, Kepala Gudang, HRD) guna menegakkan prinsip pembatasan hak akses terendah (<em>Principle of Least Privilege</em>).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-slate-600 dark:text-slate-400" /> Analisis Konseptual 5W + 1H — Sistem Keamanan RBAC
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-200 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Koleksi Wewenang Jabatan (Role Paket)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Entitas pembungkus hak akses (Role) yang menaungi puluhan izin izin granular (Permissions) untuk menentukan menu apa yang boleh dilihat dan tombol apa yang boleh ditekan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencegahan Fraud & Perlindungan Kerahasiaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah staf operasional mengintip laporan laba rugi atau data gaji karyawan, menegakkan pemisahan tugas (<em>Segregation of Duties</em>), dan mencegah eskalasi wewenang ilegal.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Superadmin & Pembuat Kebijakan Direksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Hanya pengguna dengan izin <code class="text-[10px] font-mono">view-roles</code> dan <code class="text-[10px] font-mono">edit-roles</code> yang berwenang merumuskan paket peran baru atau mengubah hak akses yang ada.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Perancangan SOP Baru & Restrukturisasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi saat pembentukan divisi kerja baru di perusahaan, perubahan wewenang batas persetujuan (approval threshold), atau audit berkala sistem tata kelola TI.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Konfigurasi &gt; Sistem Admin &gt; Roles & Akses</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tersedia di rute <code class="font-mono text-[10px]">/admin/roles</code> dan tersimpan di tabel standar industri <code class="font-mono text-[10px]">roles</code>, <code class="font-mono text-[10px]">permissions</code>, dan pivot <code class="font-mono text-[10px]">role_has_permissions</code>.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Centang Domain di Permission Matrix Service</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Administrator menentukan nama role (otomatis dislug, misal: <code class="font-mono text-[10px]">kepala-gudang</code>), lalu mencentang hak akses terkelompok pada antarmuka matriks wewenang.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Anatomi Hirarki Hak Akses Granular -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <CheckSquare :size="15" class="text-slate-700 dark:text-slate-300" />
                Anatomi Hirarki Izin Granular (Action Matrix)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-2.5 text-[11px]">
                <div class="p-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 rounded-lg space-y-1">
                    <span class="font-bold text-blue-600 dark:text-blue-400 block font-mono">view-[module]</span>
                    <p class="text-gray-500 dark:text-gray-400">Hak dasar untuk melihat menu sidebar, membuka halaman indeks tabel, dan membaca detail data.</p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 rounded-lg space-y-1">
                    <span class="font-bold text-emerald-600 dark:text-emerald-400 block font-mono">create-[module]</span>
                    <p class="text-gray-500 dark:text-gray-400">Hak untuk membuka formulir input dan menerbitkan data baru (misal: buat Invoice baru).</p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 rounded-lg space-y-1">
                    <span class="font-bold text-amber-600 dark:text-amber-400 block font-mono">edit-[module]</span>
                    <p class="text-gray-500 dark:text-gray-400">Hak untuk merevisi data yang sudah ada, mengubah status approval, atau menyetujui nota.</p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 rounded-lg space-y-1">
                    <span class="font-bold text-rose-600 dark:text-rose-400 block font-mono">delete-[module]</span>
                    <p class="text-gray-500 dark:text-gray-400">Hak istimewa untuk mengarsipkan data ke tong sampah (Soft Delete) atau membatalkan dokumen.</p>
                </div>
            </div>
        </div>

        <!-- 4. Proteksi Role Inti (Immutable Core System Roles) -->
        <div class="p-4 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-xl space-y-2.5">
            <h5 class="text-xs font-bold text-amber-950 dark:text-amber-200 flex items-center gap-2">
                <Lock :size="16" class="text-amber-600 dark:text-amber-400" />
                Proteksi Dua Role Bawaan Inti Sistem (Immutable Roles)
            </h5>
            <p class="text-[11.5px] text-amber-900 dark:text-amber-300 leading-relaxed">
                Di dalam database, terdapat dua Role fundamental yang diproteksi secara absolut oleh controller sistem:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1 text-[11px]">
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-amber-200 dark:border-gray-700">
                    <strong class="text-xs text-amber-800 dark:text-amber-400 block mb-1 font-mono">1. administrator</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Memiliki wewenang operasional tertinggi di markas cabang. <strong>DILARANG DIHAPUS</strong> agar sistem tidak kehilangan kendali administrasi.
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-amber-200 dark:border-gray-700">
                    <strong class="text-xs text-purple-800 dark:text-purple-400 block mb-1 font-mono">2. executive_admin</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Memiliki akses penuh lintas cabang dan manajemen konfigurasi server. <strong>DILARANG DIHAPUS</strong> dan dilindungi dari pengubahan slug nama.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Dampak Keamanan pada Antarmuka (Dynamic UI Gate) -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/30 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-2.5">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Sparkles :size="16" class="text-indigo-600 dark:text-indigo-400" />
                Mekanisme Dynamic UI Gate & Perlindungan URL Langsung
            </h5>
            <ul class="list-disc pl-4 space-y-1.5 text-[11px] text-slate-700 dark:text-slate-300 leading-relaxed">
                <li><strong>Otomasi Bilah Samping (Sidebar Visibility):</strong> Jika sebuah role tidak memiliki izin <code class="font-mono">view-[module]</code>, tautan modul tersebut otomatis lenyap dari sidebar pengguna.</li>
                <li><strong>Penyembunyian Tombol Aksi:</strong> Tombol "Tambah", "Edit", atau "Hapus" tidak akan dirender di layar jika pengguna tidak memiliki izin yang dipersyaratkan (<code class="font-mono">v-if="hasPermission('...')"</code>).</li>
                <li><strong>Blokade Rute Backend (Middleware 403):</strong> Apabila seorang pengguna mencoba mengetikkan URL langsung di browser ke halaman yang tidak diizinkan, Middleware Spatie backend akan memutus akses dan menampilkan halaman peringatan <strong>403 Forbidden: Akses Ditolak</strong>.</li>
            </ul>
        </div>

        <!-- 6. Rekomendasi Audit & Segregasi Tugas (SoD) -->
        <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-xl flex items-start gap-3">
            <ShieldCheck :size="20" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-emerald-900 dark:text-emerald-200">
                <span class="font-bold block">Prinsip Segregasi Tugas (Segregation of Duties — SoD)</span>
                <p class="text-[11px] leading-relaxed">
                    Untuk mencegah kecurangan finansial: Staf yang bertugas menerbitkan Purchase Order (PO) <strong>sebaiknya tidak diberikan hak akses untuk melakukan Kliring Pembayaran Kasir</strong>. Setiap pembuatan dan penyesuaian izin pada Role akan dicatat secara mendalam di <strong>Audit Logs</strong>.
                </p>
            </div>
        </div>

    </div>
</template>
