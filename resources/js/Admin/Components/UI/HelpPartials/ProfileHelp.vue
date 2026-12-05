<script setup>
import { 
    UserCog, 
    HelpCircle, 
    ShieldCheck, 
    CheckCircle2, 
    AlertTriangle, 
    User, 
    Lock, 
    Trash2, 
    KeyRound, 
    Camera, 
    Building2, 
    Shield, 
    RotateCcw,
    Smartphone,
    Mail
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <UserCog :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Pengaturan Akun & Keamanan Pribadi (Profile)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Pusat pengelolaan identitas personal staf/administrator, foto avatar resmi, keamanan kredensial login, dan otorisasi akses personal di Trois Dinamika Sentosa. Menyediakan transparansi penugasan cabang serta perlindungan sesi login secara mandiri.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analysis Section -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Manajemen Profil Pribadi
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Portal Layanan Mandiri Akun Staf (Self-Service)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Halaman pengaturan personal untuk memperbarui informasi kontak, foto avatar, kata sandi, dan memantau status cabang kerja serta peran otorisasi sistem.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Keamanan Akun & Validitas Kontak Koordinasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah pembajakan akun melalui pergantian password berkala, memastikan nomor WhatsApp aktif untuk notifikasi darurat, dan menjamin identitas staf di jejak audit selalu akurat.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Seluruh Pengguna Terautentikasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat diakses oleh seluruh tingkatan personil (Kasir, Sales, Purchasing, Akuntan, Manajer Gudang, hingga Superadmin) untuk mengelola akun pribadi masing-masing.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Onboarding Awal & Perawatan Sandi Berkala</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib saat pertama kali menerima akun untuk mengganti password default, saat pindah domisili/ganti nomor telepon, atau secara berkala setiap 90 hari demi standar keamanan IT.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Profil Topbar & Rute /velx/profile</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diakses melalui klik nama/foto profil di pojok kanan atas layar navigasi Topbar, atau langsung mengunjungi tautan <code class="font-bold">/velx/profile</code>.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Enkripsi Hash Bcrypt & Manajemen Media Storage</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Password dienkripsi satu arah dengan Hash Bcrypt. Foto avatar dipotong dan disimpan di storage publik dengan penghapusan otomatis file lama saat diganti.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3 Tab Utama Pengaturan Profil -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="15" class="text-blue-600 dark:text-blue-400" />
                3 Tab Utama Pengaturan Profil
            </h5>

            <div class="space-y-3">
                <!-- Tab 1: Informasi Personal -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                            <User :size="16" class="text-blue-600 dark:text-blue-400 shrink-0" />
                            <span>1. Tab Informasi Personal & Avatar</span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                            Biodata Staf
                        </span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Memuat data identitas diri staf: <strong>Nama Lengkap, Username unik, Alamat Email, NIK (Nomor KTP), Nomor WhatsApp, dan Alamat Domisili</strong>.
                    </p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 pt-1 text-[11px]">
                        <div class="p-2.5 bg-blue-50/50 dark:bg-blue-950/20 rounded-lg border border-blue-200/50 dark:border-blue-900/40 space-y-1">
                            <strong class="text-blue-900 dark:text-blue-200 flex items-center gap-1.5">
                                <Camera :size="13" /> Foto Avatar Resmi:
                            </strong>
                            <p class="text-gray-600 dark:text-gray-300">
                                Mendukung format JPG, PNG, dan WebP (maksimal 2MB). Foto avatar akan muncul di Topbar, chat internal, dan lembar riwayat persetujuan dokumen.
                            </p>
                        </div>
                        <div class="p-2.5 bg-amber-50/50 dark:bg-amber-950/20 rounded-lg border border-amber-200/50 dark:border-amber-900/40 space-y-1">
                            <strong class="text-amber-900 dark:text-amber-200 flex items-center gap-1.5">
                                <Mail :size="13" /> Perubahan Email (Dirty Reset):
                            </strong>
                            <p class="text-gray-600 dark:text-gray-300">
                                Jika Anda mengganti alamat email, sistem secara otomatis me-reset status verifikasi email (<code class="font-mono">email_verified_at = null</code>) untuk memicu tautan validasi ulang.
                            </p>
                        </div>
                        <div class="p-2.5 bg-slate-50 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-700/80 md:col-span-2 space-y-1">
                            <strong class="text-slate-900 dark:text-slate-100 flex items-center gap-1.5">
                                <Lock :size="13" class="text-amber-500" /> Proteksi Kunci Profil (Lock / Unlock Safeguard):
                            </strong>
                            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                                Demi mencegah data tertimpa atau terubah secara tidak sengaja (*accidental change* atau autofill peramban), formulir profil berada dalam mode terkunci (baca-saja) secara default. Klik tombol <strong>"Buka Kunci Profil"</strong> saat hendak memperbarui informasi diri atau foto avatar. Setelah perubahan berhasil disimpan, sistem akan secara otomatis mengunci kembali profil demi keamanan data. Anda juga dapat menekan <strong>"Batal & Kunci"</strong> untuk membatalkan pengeditan sewaktu-waktu.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Keamanan Sandi -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                            <Lock :size="16" class="text-emerald-600 dark:text-emerald-400 shrink-0" />
                            <span>2. Tab Keamanan Sandi (Password Update)</span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                            Enkripsi Hash
                        </span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Memperbarui kata sandi akun untuk mencegah akses tidak sah. Sistem memberlakukan verifikasi ketat demi keamanan kredensial:
                    </p>
                    <ul class="space-y-1.5 text-[11px] text-gray-600 dark:text-gray-300 pl-1">
                        <li class="flex items-start gap-2">
                            <KeyRound :size="14" class="text-emerald-500 shrink-0 mt-0.5" />
                            <span><strong>Password Saat Ini:</strong> Anda wajib memasukkan kata sandi lama secara benar sebagai bukti otorisasi kepemilikan sesi akun.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <KeyRound :size="14" class="text-emerald-500 shrink-0 mt-0.5" />
                            <span><strong>Standar Sandi Kuat:</strong> Minimal 8 karakter, dianjurkan kombinasi huruf kapital, huruf kecil, angka, dan simbol khusus.</span>
                        </li>
                        <li class="flex items-start gap-2">
                            <KeyRound :size="14" class="text-emerald-500 shrink-0 mt-0.5" />
                            <span><strong>Konfirmasi Sandi:</strong> Wajib memasukkan ulang sandi baru persis sama untuk mengeliminasi potensi kesalahan pengetikan (*typo*).</span>
                        </li>
                    </ul>
                </div>

                <!-- Tab 3: Zona Bahaya (Hapus Akun Mandiri) -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-red-200 dark:border-red-900/40 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2 font-bold text-red-600 dark:text-red-400 text-xs">
                            <Trash2 :size="16" class="shrink-0" />
                            <span>3. Tab Zona Bahaya (Hapus Akun Mandiri)</span>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300 uppercase">
                            Admin Privilege Only
                        </span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Opsi ini <strong>hanya muncul khusus untuk peran Administrator dan Executive Admin</strong> demi mencegah staf biasa menghapus akun tanpa koordinasi HR.
                    </p>
                    <div class="p-3 bg-red-50/70 dark:bg-red-950/20 border border-red-200 dark:border-red-800/60 rounded-lg text-[11px] text-red-900 dark:text-red-300 space-y-1">
                        <strong>Konsekuensi Penghapusan Akun:</strong>
                        <div>• Sesi login pada seluruh perangkat akan diputus dan token sesi dihancurkan seketika.</div>
                        <div>• Berkas foto avatar fisik di server akan dibersihkan dari media storage.</div>
                        <div>• Data pengguna dipindahkan ke status *Soft Delete*. Nama Anda pada jejak transaksi masa lalu (faktur, pesanan, jurnal, audit logs) <strong>tetap dipertahankan</strong> demi keutuhan laporan audit keuangan perusahaan.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Transparansi Penugasan Cabang & Peran -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-2.5">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Building2 :size="16" class="text-blue-600 dark:text-blue-400" />
                Transparansi Penugasan Cabang & Hak Akses
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Di halaman profil, Anda dapat melihat informasi kantor cabang penugasan (<code class="font-bold">branch.name</code>) dan peran hak akses (<code class="font-bold">roles</code>) yang melekat pada akun Anda. Kolom ini bersifat <em>read-only</em> dan hanya dapat diubah oleh Administrator melalui modul <strong>Users & Roles</strong>.
            </p>
        </div>

        <!-- Section: Tips Praktek Keamanan Akun -->
        <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-xl flex items-start gap-3">
            <CheckCircle2 :size="20" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-emerald-900 dark:text-emerald-200">
                <span class="font-bold block">Praktek Terbaik Keamanan Siber (Cybersecurity)</span>
                <p class="text-[11px] leading-relaxed">
                    Dilarang keras berbagi akun atau kata sandi dengan rekan kerja lain. Seluruh tindakan pembuatan faktur, pembatalan pesanan, dan persetujuan pengeluaran kas dicatat bersama ID pengguna di modul <strong>Audit Logs</strong>. Jika rekan kerja membutuhkan akses, mintalah Superadmin membuatkan akun baru dengan peran yang sesuai.
                </p>
            </div>
        </div>

    </div>
</template>
