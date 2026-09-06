<script setup>
import {
    Banknote, ArrowRight, HelpCircle, Users, Landmark,
    AlertTriangle, Info, CheckCircle2, Clock, FileText, Calculator
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Banknote :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">Modul Penggajian (Payroll)</h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Sistem penghitungan dan pembayaran gaji karyawan secara periodik. Mengintegrasikan data kehadiran, komponen gaji (tunjangan & potongan), dan menghasilkan slip gaji serta jurnal akuntansi penggajian otomatis.
                </p>
            </div>
        </div>

        <!-- Formula Gaji -->
        <div class="bg-emerald-50/60 dark:bg-emerald-900/10 p-4 rounded-xl border border-emerald-200/80 dark:border-emerald-800/40 space-y-2">
            <h5 class="font-bold text-emerald-900 dark:text-emerald-300 flex items-center gap-1.5 text-xs">
                <Calculator :size="16" class="text-emerald-600" /> Formula Kalkulasi Gaji Bersih
            </h5>
            <div class="bg-white/80 dark:bg-gray-900/60 p-3 rounded-lg border border-emerald-100 dark:border-emerald-800 font-mono text-[11px] space-y-1.5">
                <div class="text-emerald-700 dark:text-emerald-400 font-semibold">Gaji Pokok</div>
                <div class="text-blue-700 dark:text-blue-400 font-semibold">+ Tunjangan (Transport, Makan, Jabatan, dll.)</div>
                <div class="text-blue-700 dark:text-blue-400 font-semibold">+ Lembur (jika ada)</div>
                <div class="text-red-700 dark:text-red-400 font-semibold">- Potongan (BPJS TK, BPJS Kes, PPh 21, Cicilan Pinjaman, dll.)</div>
                <div class="text-red-700 dark:text-red-400 font-semibold">- Absensi / Ketidakhadiran Tanpa Izin</div>
                <div class="border-t border-gray-200 dark:border-gray-700 pt-1.5 text-gray-900 dark:text-white font-extrabold">= Gaji Bersih (Take-Home Pay)</div>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis 5W + 1H — Payroll
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sistem Penghitungan Gaji Periodik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Modul yang menghitung gaji bersih setiap karyawan per periode (bulanan/mingguan) berdasarkan komponen gaji yang terdaftar, kehadiran aktual, dan potongan wajib yang berlaku.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kepatuhan Hukum & Efisiensi HR</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Memastikan pembayaran gaji tepat waktu dan sesuai ketentuan (UMP, BPJS, PPh 21). Mengurangi risiko human error penghitungan manual dan menyediakan audit trail lengkap untuk pemeriksaan keuangan.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf HR & Manajer Keuangan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Staff HR mengelola komponen gaji dan generate payroll. Manajer HR/Finance memverifikasi dan menyetujui. Direktur/Owner melakukan final approval sebelum pembayaran dieksekusi.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akhir Periode Penggajian</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Umumnya dijalankan di akhir bulan setelah data kehadiran dikunci. Setelah payroll di-approve dan dibayar, jurnal akuntansi otomatis terbentuk di General Ledger.</p>
                </div>
            </div>
        </div>

        <!-- Alur Status Payroll -->
        <div class="space-y-2">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <ArrowRight :size="16" class="text-emerald-600" /> Alur Proses Payroll
            </h5>
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded text-[10px] font-semibold">Generate Payroll</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 rounded text-[10px] font-semibold">Review & Edit</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-300 rounded text-[10px] font-semibold">Approve Manager</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-300 rounded text-[10px] font-semibold">Mark as Paid</span>
                <ArrowRight :size="12" class="text-gray-400" />
                <span class="px-2 py-1 bg-indigo-100 dark:bg-indigo-900/40 text-indigo-800 dark:text-indigo-300 rounded text-[10px] font-semibold">Jurnal Otomatis</span>
            </div>
        </div>

        <!-- Komponen Gaji -->
        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-200 dark:border-blue-800/50 space-y-1.5">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5 text-xs">
                <Info :size="16" /> Sub-Modul: Komponen Gaji (Payroll Components)
            </h5>
            <p class="text-blue-700 dark:text-blue-300">Sebelum generate payroll, Anda harus mendefinisikan <b>Komponen Gaji</b> melalui menu <b>"Komponen Gaji"</b>. Komponen terbagi dua:</p>
            <ul class="list-disc pl-4 space-y-1 text-blue-900/90 dark:text-blue-300/90">
                <li><b>Tunjangan (Earnings):</b> Komponen yang menambah gaji — transport, makan, jabatan, tunjangan anak/keluarga, lembur, dll.</li>
                <li><b>Potongan (Deductions):</b> Komponen yang mengurangi gaji — BPJS Tenaga Kerja, BPJS Kesehatan, PPh 21, cicilan pinjaman karyawan, dll.</li>
            </ul>
        </div>

        <div class="bg-red-50 dark:bg-red-900/20 p-4 rounded-xl border border-red-200 dark:border-red-800/50">
            <h5 class="font-bold text-red-800 dark:text-red-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> Payroll yang Sudah Paid Tidak Dapat Diubah
            </h5>
            <p class="text-red-700 dark:text-red-300">Setelah status payroll berubah ke <b>"Paid"</b> dan jurnal akuntansi terbentuk, data payroll bersifat <b>final dan terkunci</b>. Koreksi hanya bisa dilakukan melalui penyesuaian di periode berikutnya atau via jurnal manual akuntansi.</p>
        </div>
    </div>
</template>
