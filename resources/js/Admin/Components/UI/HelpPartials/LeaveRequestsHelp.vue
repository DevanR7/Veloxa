<script setup>
import {
    CalendarClock, ArrowRight, HelpCircle, Users, Clock,
    AlertTriangle, Info, CheckCircle2, FileText, XCircle, ShieldCheck
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-900/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <CalendarClock :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">Modul Pengajuan Cuti (Leave Requests)</h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Sistem pengajuan, persetujuan, dan pelacakan cuti karyawan secara digital. Menghubungkan data cuti dengan kalkulasi gaji (potongan cuti tidak berbayar) dan laporan kehadiran secara otomatis.
                </p>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis 5W + 1H — Pengajuan Cuti
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Permohonan Izin Tidak Masuk Kerja</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Formulir digital berisi: jenis cuti (Tahunan, Sakit, Melahirkan, Alasan Penting, Tanpa Bayar), tanggal mulai-selesai, jumlah hari yang diambil, dan alasan/keterangan pengajuan.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pengelolaan Hak Cuti & Akurasi Absensi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Memastikan hak cuti karyawan terpantau (tidak melebihi jatah), absensi tercatat akurat untuk perhitungan gaji, dan ada jejak persetujuan (audit trail) dari atasan.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Karyawan & Manajer Approver</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Karyawan mengajukan secara mandiri. Manajer (atasan langsung) menyetujui atau menolak. HR memantau saldo cuti keseluruhan dan kepatuhan kebijakan perusahaan.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">H-3 Sebelum Tanggal Cuti</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Idealnya diajukan minimal 3 hari kerja sebelum tanggal cuti dimulai. Kecuali cuti mendadak (sakit) yang dapat diajukan pada hari itu juga dengan melampirkan surat keterangan dokter.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Alur Persetujuan</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Proses dari Draft hingga Approved</h6>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        <span class="px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded text-[10px] font-semibold">Draft</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 rounded text-[10px] font-semibold">Submit Permohonan</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 rounded text-[10px] font-semibold">Review Manajer</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300 rounded text-[10px] font-semibold">Approved → Saldo Cuti -</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Master Tipe Cuti -->
        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-200 dark:border-blue-800/50 space-y-1.5">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5 text-xs">
                <FileText :size="16" /> Sub-Modul: Master Tipe Cuti (Leave Types)
            </h5>
            <p class="text-blue-700 dark:text-blue-300">Sebelum karyawan bisa mengajukan cuti, HR harus mendefinisikan terlebih dahulu jenis-jenis cuti di menu <b>"Master Tipe Cuti"</b>. Setiap tipe cuti memiliki konfigurasi:</p>
            <ul class="list-disc pl-4 space-y-1 text-blue-900/90 dark:text-blue-300/90">
                <li><b>Nama tipe</b> (Cuti Tahunan, Sakit, Melahirkan, dll.)</li>
                <li><b>Jatah hari</b> yang diberikan per tahun</li>
                <li><b>Apakah berbayar</b> (paid leave) atau tidak (unpaid leave)</li>
                <li><b>Apakah perlu lampiran</b> dokumen (surat dokter, dll.)</li>
            </ul>
        </div>

        <!-- Saldo Cuti -->
        <div class="bg-teal-50 dark:bg-teal-900/20 p-4 rounded-xl border border-teal-200 dark:border-teal-800/50 space-y-1.5">
            <h5 class="font-bold text-teal-800 dark:text-teal-400 flex items-center gap-1.5 text-xs">
                <ShieldCheck :size="16" /> Validasi Saldo Cuti Otomatis
            </h5>
            <p class="text-teal-700 dark:text-teal-300">Sistem otomatis memvalidasi apakah karyawan masih memiliki saldo cuti yang cukup saat pengajuan disubmit. Jika saldo tidak mencukupi, pengajuan akan diblokir atau diarahkan ke jenis "Cuti Tanpa Bayar" (jika diizinkan kebijakan).</p>
        </div>
    </div>
</template>
