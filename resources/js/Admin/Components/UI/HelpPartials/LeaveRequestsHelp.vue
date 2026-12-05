<script setup>
import {
    CalendarClock, ArrowRight, HelpCircle, Users, Clock,
    AlertTriangle, Info, CheckCircle2, FileText, XCircle, ShieldCheck, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <CalendarClock :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Pengajuan Cuti Karyawan (Leave Requests)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Sistem pengajuan izin tidak masuk kerja dan manajemen hak cuti karyawan secara digital. Terhubung langsung dengan pencatatan kehadiran absensi dan modul penggajian (payroll) untuk pemotongan cuti tidak berbayar secara presisi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Pengajuan Cuti
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Formulir Pengajuan Izin & Cuti Digital</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen digital yang memuat tipe cuti (Tahunan, Sakit, Melahirkan, Penting, Unpaid), rentang tanggal, kalkulasi jumlah hari kerja, alasan, dan lampiran surat dokter.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tertib Kuota Cuti & Akurasi Penggajian</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah pengambilan cuti melampaui hak tahunan, mendokumentasikan persetujuan atasan, dan mengintegrasikan absensi ke pemotongan gaji tanpa kalkulasi manual.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Karyawan Pemohon & Atasan Approver</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diajukan mandiri oleh karyawan bersangkutan, ditinjau dan disetujui oleh Supervisor/Manajer divisi, serta diawasi kepatuhannya oleh Departemen HRD.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">H-3 Sebelum Pelaksanaan Cuti</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib diajukan sekurang-kurangnya 3 hari kerja sebelum tanggal cuti terencana, atau pada hari pertama masuk kembali untuk kasus cuti sakit darurat.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu SDM > Pengajuan Cuti</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/leave-requests</code>. Terhubung ke sub-modul tipe cuti <code>/admin/leaves</code> dan modul Penggajian (Payroll).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Draft → Submit → Review → Potong Saldo</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pengajuan diisi oleh staf, diverifikasi kelayakan kuotanya oleh sistem, disetujui atasan, lalu kuota cuti tahunan terpotong secara otomatis.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Sub-Modul Master Tipe Cuti & Saldo Kuota -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <FileText :size="16" class="text-blue-600 dark:text-blue-400" />
                    <span>Sub-Modul: Master Tipe Cuti (Leave Types)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    HR mendefinisikan kuota hak tahunan per tipe cuti, penetapan apakah cuti berbayar (Paid) atau memotong gaji harian (Unpaid), serta kewajiban unggah dokumen bukti medis.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <ShieldCheck :size="16" class="text-emerald-600 dark:text-emerald-400" />
                    <span>Validasi Kuota Saldo Cuti Otomatis</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Sistem otomatis mengecek sisa saldo cuti pemohon. Jika kuota tahunan telah habis, sistem akan menolak submit atau mewajibkan pengalihan ke tipe cuti tanpa bayar.
                </p>
            </div>
        </div>

        <!-- 4. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Pembatalan Cuti Approved & Sinkronisasi Penggajian
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Pengajuan cuti yang telah berstatus <b>Approved</b> tidak dapat dibatalkan sepihak oleh karyawan jika periode penggajian (payroll period) bulan bersangkutan telah ditutup. Pembatalan cuti memerlukan koordinasi dengan bagian HRD untuk penyesuaian manual kartu absensi kerja.
            </p>
        </div>
    </div>
</template>
