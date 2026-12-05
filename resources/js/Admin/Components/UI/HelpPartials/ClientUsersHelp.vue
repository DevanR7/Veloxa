<script setup>
import { 
    UserCheck, ShieldCheck, KeyRound, Lock, 
    Building, HelpCircle, Info, Users, UserCog, AlertTriangle, Layers 
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-sky-50 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-sky-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <UserCheck :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-sky-950 dark:text-sky-200">
                    Modul Akun Portal Klien (Client Users & Multi-Tenant)
                </h4>
                <p class="text-xs text-sky-800 dark:text-sky-300 mt-1 leading-relaxed">
                    Pengelola data kredensial autentikasi individu (User Login: Nama, Email, Password) untuk staf dan perwakilan pelanggan yang mengakses <b>TDS Client Portal</b>. Mendukung arsitektur multi-perusahaan (1 pengguna dapat mengelola banyak PT/CV dengan konteks switcher mandiri) dan wewenang belanja granular.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-sky-500" /> Analisis Konseptual 5W + 1H — Akun Pengguna Portal
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Identitas Kredensial Login Individu</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Akun pengguna berbasis email unik dan kata sandi terenkripsi yang digunakan staf perwakilan pelanggan untuk mengakses katalog, menerbitkan pesanan, dan memantau invoice.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Multi-Company & Pemisahan Wewenang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memisahkan identitas orang fisik dari badan usaha, sehingga satu individu dapat menjadi PIC di berbagai anak perusahaan pelanggan dengan hak akses berbeda-beda.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Admin TDS & Staf Purchasing Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Didaftarkan dan dikonfigurasi oleh Administrator TDS, lalu dioperasikan langsung oleh tim pengadaan, kasir, atau direksi pelanggan sebagai pengguna akhir portal.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Onboarding Klien & Rotasi Staf</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibuat saat pelanggan membutuhkan akses portal mandiri, serta diperbarui saat ada pergantian personel staf pembeli, reset password, atau penonaktifan akun.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Relasi > Akun Portal Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/client-users</code>. Mengontrol gerbang autentikasi portal publik klien pada rute <code>/client/login</code>.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Multi-Tenant Pivot & Peran Granular</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin menautkan daftar perusahaan terpilih ke akun user bersangkutan dan menentukan status perannya (Admin Perusahaan penuh vs Staf Pembuat Draft Pesanan).
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Arsitektur Multi-Tenant & Peran Pengguna -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-sky-500" /> Arsitektur Multi-Tenant & Pembagian Peran Portal
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-300 font-bold">
                        <Building :size="16" /> Multi-Company Pivot Mapping
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        Satu akun email dapat ditautkan ke puluhan badan usaha klien sekaligus. Pada portal klien, pengguna cukup menggunakan menu dropdown <em>Company Switcher</em> di navbar untuk berganti konteks perusahaan secara instan tanpa perlu logout.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-purple-800 dark:text-purple-300 font-bold">
                        <UserCog :size="16" /> Role: Admin Klien vs Staff Klien
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        <b>Admin Klien:</b> Memiliki kewenangan penuh menyetujui pesanan, mengunggah bukti bayar, dan melihat seluruh riwayat faktur. <br>
                        <b>Staff Klien:</b> Hanya dapat menyusun draft belanjaan untuk ditinjau oleh Admin Klien.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Kontrol Keamanan Akun & Reset Kredensial -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Lock :size="16" class="text-amber-600 dark:text-amber-400" />
                    <span>Pembekuan Akun Instan (Lock Account)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Admin TDS dapat membekukan akses login individu tertentu melalui toggle saklar <code>is_locked</code> tanpa mengganggu staf lain di perusahaan yang sama.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <KeyRound :size="16" class="text-blue-600 dark:text-blue-400" />
                    <span>Pembaruan Kata Sandi Mandiri & Admin</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Bila pelanggan lupa kata sandi, Admin dapat mengisikan kata sandi baru pada form edit pengguna tanpa mempengaruhi data relasi perusahaan yang telah terhubung.
                </p>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Isolasi Total Antara Portal Eksternal dan Admin ERP
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Role pengguna portal klien (Admin/Staff Klien) dirancang khusus untuk ekosistem portal mandiri pelanggan. Role ini <b>terpisah mutlak</b> dan tidak memberikan hak akses apapun ke dashboard Admin ERP internal Trois Dinamika Sentosa yang dipagari oleh hak akses Spatie RBAC.
            </p>
        </div>
    </div>
</template>
