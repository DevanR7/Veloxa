<script setup>
import { 
    UserCheck, ShieldCheck, KeyRound, Lock, 
    Building, HelpCircle, Info, Users, UserCog 
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-sky-50 dark:bg-sky-900/20 border border-sky-200 dark:border-sky-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-sky-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <UserCheck :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-sky-950 dark:text-sky-200">Modul Akun Portal Klien (Client Users)</h4>
                <p class="text-xs text-sky-800 dark:text-sky-300 mt-1 leading-relaxed">
                    Pengelola kredensial individu (User Login: Nama, Email, Password) untuk perwakilan klien yang mengakses <b>Veloxa Client Portal</b>. Mendukung pemetaan multi-perusahaan dan pengaturan wewenang akun.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analysis Section -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-sky-500" /> Analisis Konsep 5W + 1H Modul Client Users
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akun Login Individu Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Kredensial autentikasi pengguna (email & password) yang digunakan oleh staf atau direksi pelanggan untuk login ke Portal Klien.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Multi-Company & Granular Role</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memisahkan identitas orang dengan profil perusahaan, sehingga 1 user bisa mengelola banyak perusahaan dengan hak akses berbeda.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Admin Veloxa & Staf Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin Veloxa bertindak sebagai pengatur otorisasi akun, sedangkan Staf/PIC Klien bertindak sebagai pengguna akhir (end-user).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Manajemen Akses & Rotasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Saat ada pendaftaran pengurus baru, rotasi staf di sisi klien, lupa password, atau penguncian akun yang mencurigakan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Portal Klien & Keamanan Sesi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mengontrol halaman autentikasi Portal Klien, hak membuat pemesanan (Order), persetujuan belanja, serta histori pengajuan perubahan.
                    </p>
                </div>
            </div>
        </div>

        <!-- HOW / MEKANISME OPERASIONAL STEP BY STEP -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <Info :size="16" class="text-sky-600" /> HOW (Bagaimana Mekanisme & Alur Kerja)
            </h5>

            <!-- Step 1: Pembuatan User Portal -->
            <div class="bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-sky-600 text-white font-bold text-[10px]">1</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Pembuatan Akun User Portal</h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Admin membuat akun baru dengan menginput Nama Lengkap, Alamat Email Aktif, dan Password. Email ini akan digunakan oleh user untuk login ke Portal Klien.
                </p>
            </div>

            <!-- Step 2: Multi-Company Pivot Mapping -->
            <div class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-indigo-600 text-white font-bold text-[10px]">2</span>
                    <h6 class="font-bold text-indigo-900 dark:text-indigo-300 text-xs flex items-center gap-1.5">
                        <Building :size="14" /> Hubungkan Perusahaan Klien (Multi-Tenant Mapping)
                    </h6>
                </div>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 pl-7 leading-relaxed">
                    Satu user dapat dihubungkan ke satu atau lebih perusahaan (Client). Perusahaan pertama yang dipilih secara otomatis menjadi <b>Perusahaan Default</b> (Active Context saat login). User yang mengelola banyak cabang perusahaan dapat berpindah konteks perusahaan secara langsung di Portal Klien.
                </p>
            </div>

            <!-- Step 3: Penetapan Role -->
            <div class="bg-purple-50 dark:bg-purple-900/20 border border-purple-200 dark:border-purple-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-purple-600 text-white font-bold text-[10px]">3</span>
                    <h6 class="font-bold text-purple-900 dark:text-purple-300 text-xs flex items-center gap-1.5">
                        <UserCog :size="14" /> Pengaturan Peran (Role: Admin vs Staff)
                    </h6>
                </div>
                <div class="text-xs text-purple-800 dark:text-purple-300 pl-7 space-y-1 leading-relaxed">
                    <p>Setiap relasi perusahaan yang dihubungkan ke user memiliki wewenang spesifik:</p>
                    <ul class="list-disc pl-4 space-y-1 mb-2">
                        <li><b>Admin Klien:</b> Memiliki akses penuh di portal (melakukan pesanan, menyetujui draft order, melihat laporan transaksi perusahaan).</li>
                        <li><b>Staff Klien:</b> Memiliki wewenang terbatas (hanya membuat draft pengajuan order atau melihat katalog produk).</li>
                    </ul>
                    <div class="mt-3 p-2 bg-purple-100/50 dark:bg-purple-900/40 rounded border border-purple-200 dark:border-purple-800/50">
                        <b>Catatan Penting (Eksternal vs Internal):</b> Role ini dirancang praktis untuk kemudahan Pelanggan (Eksternal). Role Klien ini terpisah total dan tidak ada hubungannya dengan modul <b>Otoritas & Keamanan RBAC (Spatie)</b>, yang mana secara eksklusif dikhususkan untuk membatasi wewenang operasional karyawan internal (Internal Staff) Anda di sistem Admin.
                    </div>
                </div>
            </div>

            <!-- Step 4: Status Kunci Akun -->
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-amber-600 text-white font-bold text-[10px]">4</span>
                    <h6 class="font-bold text-amber-900 dark:text-amber-300 text-xs flex items-center gap-1.5">
                        <Lock :size="14" /> Penonaktifan / Pembekuan Akun (Lock / Unlock)
                    </h6>
                </div>
                <p class="text-xs text-amber-800 dark:text-amber-300 pl-7 leading-relaxed">
                    Admin dapat dengan cepat mengunci akun pengguna (`is_locked = true`) menggunakan tombol toggle di tabel index. Ketika dikunci, pengguna akan langsung ditolak saat mencoba login ke Portal Klien tanpa menghapus histori transaksi perusahaannya.
                </p>
            </div>

            <!-- Step 5: Reset Password -->
            <div class="bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-gray-700 text-white font-bold text-[10px]">5</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <KeyRound :size="14" /> Pembaruan Kredensial & Reset Password
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Jika pengguna lupa password, Admin dapat memperbarui password baru melalui form Edit User. Password lama dapat dikosongkan jika Admin hanya ingin mengedit data nama, email, atau daftar perusahaan terhubung.
                </p>
            </div>
        </div>

        <!-- SEPARATION OF CONCERNS NOTE -->
        <div class="bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/80 rounded-xl p-4 space-y-3">
            <div class="flex items-center gap-2 border-b border-sky-200 dark:border-sky-800/60 pb-2">
                <Info :size="16" class="text-sky-600 dark:text-sky-400 shrink-0" />
                <h5 class="text-xs font-black uppercase tracking-wider text-sky-950 dark:text-sky-200">
                    Pembagian Tugas: Modul Klien vs Akun Portal Klien
                </h5>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-sky-100 dark:border-gray-700 space-y-1">
                    <span class="font-bold text-sky-950 dark:text-sky-200 block text-[11px]">🏢 Modul Data Klien (Clients)</span>
                    <ul class="text-[11px] text-gray-600 dark:text-gray-300 space-y-1 list-disc pl-3.5">
                        <li>Mengelola <b>Entitas Bisnis / Perusahaan</b> (Limit Kredit, Deposit, Invoice).</li>
                        <li><b>Email Klien:</b> Opsional, untuk kontak/tagihan resmi (bukan login).</li>
                        <li><b>Approval (`is_approved`):</b> Menyetujui legalitas perusahaan baru bertransaksi.</li>
                        <li><b>Kunci Klien:</b> Mengunci <i>seluruh staf</i> PT sekaligus jika ada tunggakan.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-sky-100 dark:border-gray-700 space-y-1">
                    <span class="font-bold text-sky-950 dark:text-sky-200 block text-[11px]">👤 Modul Akun Portal (Client Users)</span>
                    <ul class="text-[11px] text-gray-600 dark:text-gray-300 space-y-1 list-disc pl-3.5">
                        <li>Mengelola <b>Orang / Pengguna Individu</b> (Login & Multi-Tenant).</li>
                        <li><b>Email Login:</b> Wajib & unik per pengguna.</li>
                        <li><b>Role Perusahaan:</b> Mendefinisikan akses Admin/Staff per PT.</li>
                        <li><b>Kunci Pengguna:</b> Mengunci <i>1 orang tertentu</i> tanpa mengganggu staf lain.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- DEMO WALKTHROUGH SECTION -->
        <div class="space-y-4 pt-2">
            <div class="bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/80 rounded-xl p-4 flex justify-between items-center">
                <div class="flex items-center gap-2.5">
                    <ShieldCheck :size="18" class="text-sky-600 dark:text-sky-400 shrink-0" />
                    <div>
                        <h5 class="text-xs font-black uppercase tracking-wider text-sky-950 dark:text-sky-200">
                            Skenario Panduan Demo Multi-Tenant
                        </h5>
                        <p class="text-[11px] text-sky-700 dark:text-sky-400 mt-0.5">
                            Ikuti 5 langkah di bawah untuk menguji alur 1 pengguna mengelola 2 perusahaan:
                        </p>
                    </div>
                </div>
                <span class="text-[10px] bg-sky-100 text-sky-800 dark:bg-sky-900/60 dark:text-sky-300 px-2.5 py-1 rounded-full font-bold uppercase shrink-0">
                    Uji Coba
                </span>
            </div>

            <div class="space-y-2.5">
                <!-- Step 1 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-sky-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <div class="space-y-1">
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Buka Form Tambah Akun (Admin)</h6>
                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                            Buka menu <b>Relasi > Akun Portal Klien</b> pada Admin Panel, lalu klik <b>+ Tambah Akun</b>.
                        </p>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-sky-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <div class="space-y-1">
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Isi Kredensial Pengguna</h6>
                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed flex flex-wrap items-center gap-1.5">
                            Input Nama: <span class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 font-mono text-[11px] font-bold text-gray-800 dark:text-gray-200">Budi Santoso</span>, 
                            Email: <span class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-900/40 font-mono text-[11px] font-bold text-blue-600 dark:text-blue-400">budi@gmail.com</span>, 
                            Password: <span class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 font-mono text-[11px] font-bold text-gray-800 dark:text-gray-200">password123</span>.
                        </p>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-sky-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <div class="space-y-1">
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Hubungkan 2 Perusahaan (Multi-Tenant)</h6>
                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                            Tambahkan <b>PT Pertama</b> dengan Role <span class="px-1.5 py-0.5 rounded bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300 font-bold text-[10px] uppercase">Admin Perusahaan</span>, lalu klik <b>+ Tambah Akses Perusahaan</b> untuk memilih <b>PT Kedua</b> dengan Role <span class="px-1.5 py-0.5 rounded bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 font-bold text-[10px] uppercase">Staff Biasa</span>. Kemudian simpan form.
                        </p>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-sky-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">4</span>
                    <div class="space-y-1">
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Login ke Portal Klien</h6>
                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed flex flex-wrap items-center gap-1.5">
                            Buka Portal Klien (<span class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 font-mono text-[11px] font-bold text-gray-800 dark:text-gray-200">/client/login</span>) lalu login dengan email <span class="px-1.5 py-0.5 rounded bg-blue-50 dark:bg-blue-900/40 font-mono text-[11px] font-bold text-blue-600 dark:text-blue-400">budi@gmail.com</span>.
                        </p>
                    </div>
                </div>

                <!-- Step 5 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs flex items-start gap-3">
                    <span class="w-6 h-6 rounded-full bg-sky-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">5</span>
                    <div class="space-y-1">
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Uji Switcher Perusahaan</h6>
                        <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                            Gunakan menu <b>Switcher Perusahaan</b> pada sidebar portal klien untuk berpindah secara instan antar PT. Seluruh data faktur dan transaksi akan otomatis menyesuaikan secara <i>real-time</i>.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
