<script setup>
import { 
    Users, 
    UserCheck, 
    Link2, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Briefcase, 
    CreditCard, 
    Sparkles, 
    FileText, 
    Lock, 
    Key, 
    BadgeCheck, 
    Building2,
    Calendar,
    HelpCircle,
    Layers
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
                    Modul Daftar Personalia Karyawan (Employees)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Pusat manajemen basis data profil kepegawaian internal di ERP Trois Dinamika Sentosa. Mengatur identitas hukum tenaga kerja (KTP/NIK, NPWP), nomor induk pegawai (Employee Code), penempatan departemen dan cabang, 3 skema penyediaan akun login (User Provisioning), rekening payroll perbankan, serta isolasi jejak audit mutasi kepegawaian.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Master Karyawan di ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Entitas Personalia Perusahaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Basis data identitas resmi tenaga kerja internal yang memuat data biologis, identitas hukum (KTP/NIK, NPWP), rekening bank gaji, penempatan cabang, dan riwayat posisi jabatan kepegawaian.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akar Operasional & Otoritas Multi-Modul</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjadi rujukan wajib seluruh modul operasional: presensi GPS harian, komisi penjualan sales, pengajuan kasbon/reimbursement, hingga slip transfer batch penggajian (Payroll).
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">HRD & Personalia Administrator</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh Manajer SDM / HR Generalist dengan izin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">view-employees</code>, <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">create-employees</code>, dan <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">edit-employees</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Hari Pertama Masuk Kerja (Onboarding)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Didaftarkan saat orientasi penerimaan staf baru sebelum karyawan melakukan presensi mandiri atau menerbitkan dokumen transaksi resmi di sistem ERP.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Multi-Branch Assignment & Penempatan Cabang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Terhubung ke entitas <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">branch_id</code> cabang tertentu. Karyawan hanya dapat presensi pada jadwal sesi cabang penempatannya.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">One-to-One User Mapping & Otomasi Akun</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Data fisik karyawan ditautkan secara langsung (1-to-1) dengan akun login pengguna sistem (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">User</code>), memberikan hak akses login portal mandiri.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Penyediaan Akun Login Otomatis (User Account Provisioning) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Key :size="14" class="text-indigo-500" /> Tiga Skema Penyediaan Akun Login (User Account Provisioning)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">Otomatis (Auto)</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Generate Akun Seketika</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem membuat akun User baru berdasarkan email karyawan, membuat username unik otomatis, dan menautkannya langsung ke profil karyawan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300">Manual</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Tautkan Akun Eksisting</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memilih akun login yang sudah terdaftar sebelumnya di sistem untuk dihubungkan dengan fisik karyawan ini.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">None (Tanpa Akun)</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Hanya Data Personalia</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Khusus staf operasional lapangan/pabrik yang tidak membutuhkan akses login ke dashboard ERP (misal: pekerja harian gudang).
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Integritas Audit & Dampak Penonaktifan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-indigo-500" /> Tata Kelola Keamanan, Penonaktifan, & Koneksi Payroll
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <Lock class="text-amber-500" :size="14" /> Dampak Penonaktifan Karyawan (Suspension)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Jika status karyawan diubah menjadi tidak aktif (<em>inactive</em>) atau diarsipkan (<em>soft delete</em>):
                    </p>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside">
                        <li>Hak akses login akun sistem yang terhubung akan ditangguhkan seketika.</li>
                        <li>Karyawan tidak dapat lagi melakukan presensi mandiri (Check-in ditolak).</li>
                        <li>Seluruh riwayat transaksi masa lalu (faktur, pesanan, absensi) tetap tersimpan utuh.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <CreditCard class="text-blue-500" :size="14" /> Konektivitas Payroll & Perbankan
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Data Nama Bank dan Nomor Rekening Karyawan dimuat otomatis saat HRD memproses penggajian pada modul <strong>Penggajian (Payroll)</strong>, memastikan transfer batch penggajian berjalan akurat tanpa kesalahan nomor rekening.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Alert / Tips Audit Kepegawaian -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Kepatuhan Data Personalia & Log Audit:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Perubahan data krusial karyawan (gaji pokok, rekening bank, mutasi cabang, penonaktifan) tercatat pada tab <b>Logs</b> di halaman index karyawan. Pastikan NIK dan NPWP terisi valid sesuai dokumen resmi Disdukcapil untuk mencegah kendala pelaporan SPT Masa PPh 21 tahunan.
            </p>
        </div>

    </div>
</template>
