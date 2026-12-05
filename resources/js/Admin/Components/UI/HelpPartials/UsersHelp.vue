<script setup>
import { 
    Users, 
    HelpCircle, 
    UserCheck, 
    ShieldCheck, 
    Store, 
    Lock, 
    KeyRound, 
    AlertTriangle, 
    Layers, 
    CheckCircle2, 
    XCircle, 
    Eye, 
    RefreshCw, 
    ShieldAlert, 
    Clock, 
    SlidersHorizontal,
    Building
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Users :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Manajemen Pengguna Sistem (Users Management)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Pusat administrasi identitas kredensial dan tata kelola akun staf internal ERP Trois Dinamika Sentosa. Mengatur alokasi markas penugasan (Cabang vs Kantor Pusat HQ), verifikasi persetujuan pendaftaran (<em>Approval</em>), pembekuan darurat akun (<em>Lockout</em>), penugasan jabatan (Role), hingga penyesuaian izin khusus perorangan (<em>Permission Override</em>).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Manajemen Pengguna ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Master Akun Kredensial Staf Internal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Entitas autentikasi digital yang mencakup nama pengguna (username), email kerja, password terenkripsi bcrypt, avatar foto, status aktif, dan profil penugasan pegawai.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akuntabilitas Hukum & Pembatasan Akses</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memastikan setiap klik persetujuan invoice, penerimaan kas, atau pengeluaran barang memiliki penanggung jawab jelas di Audit Logs serta mengisolasi visibilitas data cabang.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Superadmin & Kepala IT Administrator</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh Administrator berizin <code class="text-[10px] font-mono">view-users</code> dan <code class="text-[10px] font-mono">create-users</code>. Ditujukan untuk seluruh jajaran pegawai internal kantor.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Onboarding Pegawai, Rotasi & Resignasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diperbarui saat penerimaan pegawai baru, promosi kenaikan jabatan, rotasi mutasi antar-cabang, penguncian akun bermasalah, atau penonaktifan karyawan berhenti kerja.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Konfigurasi &gt; Sistem Admin &gt; Daftar Users</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Terpusat di rute <code class="font-mono text-[10px]">/admin/users</code> dan tersimpan di tabel database <code class="font-mono text-[10px]">users</code> yang terikat polimorfik ke tabel relasi peran dan cabang.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Alokasi Cabang, Role & Matriks Izin</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Administrator mendaftarkan profil, menautkan ke cabang atau menyetel Global HQ, memilih Role bawaan Spatie, serta menyetel izin khusus di tab matriks wewenang.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Arsitektur Lingkup Data: Cabang vs Global HQ -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Store :size="15" class="text-indigo-600 dark:text-indigo-400" />
                Arsitektur Lingkup Data: Akun Cabang vs Akun Kantor Pusat (Global HQ)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <!-- User Cabang -->
                <div class="p-4 bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60 rounded-xl space-y-2">
                    <div class="flex items-center gap-2 font-bold text-sky-900 dark:text-sky-300 text-xs">
                        <Store :size="16" class="text-sky-600 dark:text-sky-400 shrink-0" />
                        <span>1. Pengguna Khusus Cabang (`branch_id`)</span>
                    </div>
                    <p class="text-[11.5px] text-gray-700 dark:text-gray-300 leading-relaxed">
                        Pengguna diikat pada satu markas cabang spesifik (misal: Cabang Surabaya).
                    </p>
                    <div class="bg-white/80 dark:bg-gray-900/70 p-2.5 rounded-lg border border-sky-150 dark:border-sky-900/40 space-y-1 text-[11px]">
                        <strong class="text-sky-800 dark:text-sky-300 block">Batasan Sistem:</strong>
                        <ul class="list-disc pl-4 space-y-0.5 text-gray-600 dark:text-gray-400">
                            <li>Hanya dapat melihat stok fisik di gudang cabangnya sendiri.</li>
                            <li>Transaksi penjualan dan pengeluaran kas otomatis terisolasi untuk cabang terkait.</li>
                            <li>Tidak dapat mengintip laporan mutasi kas cabang lain.</li>
                        </ul>
                    </div>
                </div>

                <!-- User Global HQ -->
                <div class="p-4 bg-purple-50/70 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/60 rounded-xl space-y-2">
                    <div class="flex items-center gap-2 font-bold text-purple-900 dark:text-purple-300 text-xs">
                        <Building :size="16" class="text-purple-600 dark:text-purple-400 shrink-0" />
                        <span>2. Pengguna Global HQ (`is_global = true`)</span>
                    </div>
                    <p class="text-[11.5px] text-gray-700 dark:text-gray-300 leading-relaxed">
                        Pengguna memiliki hak pandang lintas markas (<em>Multi-Branch Omnipresence</em>).
                    </p>
                    <div class="bg-white/80 dark:bg-gray-900/70 p-2.5 rounded-lg border border-purple-150 dark:border-purple-900/40 space-y-1 text-[11px]">
                        <strong class="text-purple-800 dark:text-purple-300 block">Keleluasaan Sistem:</strong>
                        <ul class="list-disc pl-4 space-y-0.5 text-gray-600 dark:text-gray-400">
                            <li>Mampu memantau inventori seluruh cabang di seluruh Indonesia.</li>
                            <li>Berwenang menyetujui mutasi transfer stok antar-cabang.</li>
                            <li>Melihat laporan konsolidasi neraca laba rugi korporasi penuh.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Fitur Keamanan Kredensial: Approval & Lockout -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/30 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-3">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Lock :size="16" class="text-indigo-600 dark:text-indigo-400" />
                Fitur Keamanan Akun: Verifikasi Persetujuan & Kunci Darurat
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-[11px]">
                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <strong class="text-indigo-700 dark:text-indigo-400">A. Status Persetujuan (is_approved)</strong>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">Pending Gate</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Jika pendaftaran staf mandiri dibuka (<code class="font-mono text-[10px]">allow_admin_registration</code>), akun yang baru mendaftar tidak dapat langsung mengakses menu. Akun akan berstatus <strong>Pending</strong> hingga disetujui secara manual oleh Superadmin.
                    </p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1.5">
                    <div class="flex items-center justify-between">
                        <strong class="text-rose-700 dark:text-rose-400">B. Saklar Kunci Darurat (is_locked)</strong>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">Kill Switch</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Jika seorang pegawai dicurigai melakukan kecurangan atau perangkat kerjanya hilang, Administrator dapat menekan tombol <strong>Kunci Akun</strong>. Sesi pengguna akan langsung diputus seketika dan diblokir dari login berikutnya tanpa menghapus akunnya.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Penyesuaian Izin Khusus Perorangan (Permission Override) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <SlidersHorizontal :size="15" class="text-indigo-600 dark:text-indigo-400" />
                Kombinasi Role Standar & Penyesuaian Wewenang (Permission Override)
            </h5>

            <p class="text-[11.5px] text-gray-600 dark:text-gray-300">
                Sistem memberikan fleksibilitas tinggi: Seorang user mewarisi seluruh izin dari Role yang disandangnya, namun Administrator dapat memberikan wewenang khusus tanpa perlu membuat Role baru:
            </p>

            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-3.5 space-y-2 text-[11px]">
                <div class="flex items-start gap-2">
                    <CheckCircle2 :size="16" class="text-emerald-500 shrink-0 mt-0.5" />
                    <div>
                        <strong class="text-gray-900 dark:text-white block">Memberi Izin Tambahan (Direct Permission):</strong>
                        <span class="text-gray-500 dark:text-gray-400">Contoh: Staf Admin Penjualan yang berprestasi diberikan izin tambahan untuk melihat <code>view-reports</code> (Laporan Keuangan) secara individual.</span>
                    </div>
                </div>
                <div class="flex items-start gap-2 pt-1 border-t border-gray-100 dark:border-gray-700">
                    <XCircle :size="16" class="text-rose-500 shrink-0 mt-0.5" />
                    <div>
                        <strong class="text-gray-900 dark:text-white block">Mencabut Izin Tertentu (Permission Revocation):</strong>
                        <span class="text-gray-500 dark:text-gray-400">Contoh: Staf Kasir junior dicabut izin <code>delete-expenses</code>-nya agar tidak dapat menghapus catatan nota biaya operasional.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Kebijakan Proteksi Penghapusan Permanen (Audit Protection) -->
        <div class="p-3.5 bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/60 rounded-xl flex items-start gap-3">
            <ShieldAlert :size="20" class="text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-rose-900 dark:text-rose-200">
                <span class="font-bold block">Proteksi Integritas: Larangan Force Delete Akun Bertransaksi</span>
                <p class="text-[11px] leading-relaxed">
                    Demi menjaga keabsahan pembukuan akuntansi dan jejak audit, akun staf yang <strong>pernah menandatangani atau menerbitkan transaksi masa lalu (Invoice, PO, Jurnal, Stok Opname) DILINDUNGI DARI PENGHAPUSAN PERMANEN (canBeForceDeleted = false)</strong>. Akun tersebut hanya diperkenankan dipindahkan ke tab <strong>Arsip / Nonaktif (Soft Delete)</strong>.
                </p>
            </div>
        </div>

    </div>
</template>
