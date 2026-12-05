<script setup>
import {
    Banknote, ArrowRight, HelpCircle, Users, Landmark,
    AlertTriangle, Info, CheckCircle2, Clock, FileText, Calculator, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Banknote :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                    Modul Penggajian & Remunerasi Karyawan (Payroll)
                </h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Sistem otomasi penghitungan dan pembayaran gaji karyawan secara periodik. Mengintegrasikan data absensi harian, tunjangan jabatan, lembur, potongan jaminan sosial BPJS, serta pemotongan PPh 21, sekaligus menerbitkan slip gaji digital dan jurnal pengeluaran akuntansi secara otomatis.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis Konseptual 5W + 1H — Penggajian (Payroll)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kalkulasi Upah & Slip Gaji Resmi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Perhitungan terpadu penghasilan kotor (gaji pokok, tunjangan, lembur) dikurangi potongan sah (BPJS, kasbon, pajak PPh 21) yang menghasilkan gaji bersih (Take-Home Pay).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kepatuhan Ketenagakerjaan & Transparansi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjamin hak karyawan dibayarkan tepat waktu sesuai regulasi ketenagakerjaan, meniadakan kesalahan hitung manual, serta menyediakan slip gaji transparan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">HR Officer, Finance Head & Karyawan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dihitung oleh tim HRD, diverifikasi oleh Manajer Keuangan, disetujui Direksi, dan diterima slip gajinya oleh seluruh tenaga kerja aktif perusahaan.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Siklus Cut-Off Bulanan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dijalankan setiap akhir bulan pasca data absensi dikunci (cut-off), sebelum tanggal pembayaran gaji (payday) yang ditetapkan regulasi internal perusahaan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu SDM > Penggajian</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/payroll</code>. Terhubung ke sub-modul komponen upah <code>/admin/payroll-components</code> dan Buku Besar Akuntansi Beban Gaji.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Generate → Approval → Bayar & Jurnal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mengalkulasi payroll batch secara otomatis, ditinjau oleh atasan, lalu saat ditandai Paid, sistem memposting ayat jurnal biaya gaji dan kas keluar.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Formula Kalkulasi Gaji Bersih -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Calculator :size="16" class="text-emerald-600 dark:text-emerald-400" />
                <span>Formula Standar Perhitungan Upah Bersih (Take-Home Pay)</span>
            </div>
            <div class="bg-gray-50 dark:bg-gray-900/60 p-3 rounded-lg border border-emerald-100 dark:border-emerald-900 font-mono text-[11px] space-y-1.5">
                <div class="text-emerald-700 dark:text-emerald-400 font-semibold">Gaji Pokok Karyawan</div>
                <div class="text-blue-700 dark:text-blue-400 font-semibold">+ Tunjangan Tetap & Variabel (Transport, Makan, Jabatan, Keahlian)</div>
                <div class="text-blue-700 dark:text-blue-400 font-semibold">+ Upah Lembur Disetujui (Overtime Pay)</div>
                <div class="text-rose-700 dark:text-rose-400 font-semibold">- Potongan Jaminan Sosial (BPJS Ketenagakerjaan & Kesehatan Karyawan)</div>
                <div class="text-rose-700 dark:text-rose-400 font-semibold">- Potongan Pajak Penghasilan (PPh Pasal 21 TER)</div>
                <div class="text-rose-700 dark:text-rose-400 font-semibold">- Potongan Ketidakhadiran / Unpaid Leave / Cicilan Kasbon</div>
                <div class="border-t border-gray-200 dark:border-gray-700 pt-1.5 text-gray-900 dark:text-white font-extrabold">= Gaji Bersih Siap Transfer (Take-Home Pay)</div>
            </div>
        </div>

        <!-- 4. Sub-Modul Komponen Gaji -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
            <h5 class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5 text-xs">
                <Info :size="15" class="text-blue-600 dark:text-blue-400" />
                Sub-Modul Komponen Gaji (Earnings vs Deductions)
            </h5>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Sebelum kalkulasi payroll dijalankan, HR mengonfigurasi komponen upah pada menu <b>Komponen Gaji</b>. Setiap komponen diklasifikasikan sebagai penambah upah (Earnings) atau pengurang upah (Deductions) dan ditautkan ke akun beban penggajian di buku besar.
            </p>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Penguncian Permanen Dokumen Payroll Berstatus Paid
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Setelah dokumen payroll berstatus <b>Paid</b> dan jurnal akuntansi pengeluaran kas/bank telah terposting, data penggajian terkunci permanen demi kepatuhan audit perpajakan dan keuangan. Koreksi atas selisih hitung hanya dapat diselesaikan melalui penyesuaian nominal pada slip gaji periode berikutnya.
            </p>
        </div>
    </div>
</template>
