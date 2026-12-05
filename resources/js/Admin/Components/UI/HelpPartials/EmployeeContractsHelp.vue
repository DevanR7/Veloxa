<script setup>
import { 
    FileSignature, 
    AlertTriangle, 
    Bell, 
    Calendar, 
    ShieldCheck, 
    CheckCircle2, 
    Clock, 
    Sparkles, 
    FileText, 
    Lock, 
    Layers, 
    Paperclip, 
    AlertCircle, 
    UserX,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-amber-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FileSignature :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-950 dark:text-amber-200">
                    Modul Perjanjian Kerja & Kontrak Karyawan (Employee Contracts)
                </h4>
                <p class="text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                    Pusat legalitas ketenagakerjaan internal di ERP Trois Dinamika Sentosa. Mengelola 5 tipe perjanjian kerja (PKWT, PKWTT, Magang, Freelance, Harian), adendum kompensasi gaji pokok, radar deteksi kedaluwarsa H-30 otomatis, proteksi pemblokiran presensi mandiri saat masa kontrak habis, serta repositori digital berkas kontrak resmi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-amber-500" /> Analisis Konseptual 5W + 1H — Tata Kelola Kontrak Kerja
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Ikatan Hukum Hubungan Ketenagakerjaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Perjanjian kerja tertulis antara manajemen perusahaan dan tenaga kerja yang menetapkan jenis hubungan kerja, gaji pokok, masa percobaan (probation), masa berlaku, serta hak dan kewajiban kedua belah pihak.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kepatuhan Regulasi & Mitigasi Risiko Legal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah perselisihan industrial akibat kelalaian perpanjangan PKWT, memastikan hak kompensasi tepat waktu, serta mencegah karyawan bekerja tanpa status hukum dan perlindungan kerja yang sah.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otoritas HR Legal & Personalia</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh tim HR Legal dan disetujui Direktur Operasional berizin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:create-employee-contracts</code> dan <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:edit-employee-contracts</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Awal Kerja & Alarm Radar H-30</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib dicatat sebelum masa kerja efektif dimulai. Sistem secara otomatis menyalakan alarm radar peringatan 30 hari sebelum masa kontrak PKWT berakhir untuk persiapan evaluasi.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu SDM > Kontrak Karyawan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">/admin/employee-contracts</code>. Seluruh berkas pindaian digital PDF tersimpan aman pada storage terenkripsi sistem.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Silsilah Relasi Kontrak (Parent-Child)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mendukung silsilah riwayat kontrak (Kontrak Awal &rarr; Perpanjangan &rarr; Adendum) sehingga jejak perubahan gaji dan durasi masa kerja terdokumentasi historis tanpa saling menimpa.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Lima Klasifikasi Tipe Kontrak & Validasi Tanggal -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-amber-500" /> Lima Klasifikasi Tipe Kontrak Kerja & Validasi Tanggal
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300">PKWT (Kontrak)</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Perjanjian Waktu Tertentu</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        <strong>Wajib memiliki Tanggal Selesai (End Date)</strong>. Tunduk pada radar pengawasan kedaluwarsa H-30 sistem ERP.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300">PKWTT (Tetap)</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Karyawan Tetap</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Tidak memiliki tanggal selesai, namun <strong>wajib mencantumkan batas masa percobaan (Probation End Date)</strong> maksimal 3 bulan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">Magang / Internship</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Program Pemagangan</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Wajib memiliki tanggal akhir magang. Digunakan untuk pencatatan uang saku dan absensi siswa/mahasiswa magang.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-purple-100 dark:bg-purple-900/40 text-purple-700 dark:text-purple-300">Freelance</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Tenaga Lepas Proyek</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Terikat pada durasi milestone proyek tertentu dengan tenggat waktu selesai yang tegas dan terukur.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-cyan-100 dark:bg-cyan-900/40 text-cyan-700 dark:text-cyan-300">Daily / Harian</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Pekerja Harian Lepas</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Masa kerja periodik harian/mingguan dengan upah berbasis pencatatan kehadiran harian di lapangan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Radar Pengawasan H-30 & Pemblokiran Absensi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Bell :size="14" class="text-amber-500" /> Radar Pengawasan Kedaluwarsa H-30 & Konsekuensi Sistemik
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <Bell class="text-amber-500" :size="14" /> Radar Pengawasan Kontrak Mendekati Habis (H-30)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Scheduler otomatis memeriksa database setiap hari. Saat kontrak tersisa <strong>30 hari atau kurang</strong>:
                    </p>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside">
                        <li>Daftar nama karyawan muncul pada panel kuning peringatan <i>"Kontrak Mendekati Masa Habis"</i>.</li>
                        <li>Sistem mengirimkan email alert resmi ke divisi HRD untuk segera memproses evaluasi perpanjangan.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <UserX class="text-rose-500" :size="14" /> Konsekuensi Fatal Kontrak Habis (Expired)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Jika tanggal akhir kontrak terlewati dan HRD belum menginput kontrak perpanjangan baru di sistem:
                    </p>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside">
                        <li>Karyawan yang bersangkutan <strong>otomatis diblokir dari melakukan presensi mandiri</strong> pada aplikasi.</li>
                        <li>Status kontrak otomatis berubah menjadi <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">expired</code>.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 5. Lampiran Berkas Digital -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Paperclip :size="14" class="text-amber-500" /> Unggah Dokumen Multi-Berkas Digital
            </h5>
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Anda dapat melampirkan berkas fisik surat perjanjian kontrak (format PDF, JPG, PNG hingga ukuran 5MB per berkas). Dokumen tersimpan permanen di cloud storage sistem dan menjadi bukti sah legalitas audit ketenagakerjaan perusahaan saat terjadi pemeriksaan dinas tenaga kerja.
                </p>
            </div>
        </div>

        <!-- 6. Alert / Peringatan Hukum Ketenagakerjaan -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Kepatuhan Regulasi Ketenagakerjaan:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Pastikan perpanjangan PKWT selalu didaftarkan sebelum kontrak lama kedaluwarsa. Keterlambatan registrasi adendum kontrak berpotensi menimbulkan klaim hukum perubahan status karyawan PKWT menjadi PKWTT secara otomatis menurut ketentuan perundang-undangan ketenagakerjaan yang berlaku.
            </p>
        </div>

    </div>
</template>
