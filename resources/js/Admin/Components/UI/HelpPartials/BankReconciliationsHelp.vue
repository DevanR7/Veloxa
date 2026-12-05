<script setup>
import { 
    ShieldCheck, 
    CheckCircle2, 
    AlertTriangle, 
    Scale, 
    Layers, 
    Landmark, 
    FileSpreadsheet, 
    Lock, 
    RefreshCcw, 
    DollarSign, 
    ArrowRightLeft, 
    Calendar, 
    FileCheck2,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ShieldCheck :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                    Modul Rekonsiliasi Bank & Kertas Kerja Audit
                </h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Mekanisme verifikasi matematis antara uang riil pada Rekening Koran Bank fisik dengan catatan mutasi buku besar di ERP untuk mendeteksi transaksi tertunda, biaya admin, selisih kurs, serta mencegah manipulasi kas.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis Konseptual 5W + 1H — Rekonsiliasi Kas & Bank
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kertas Kerja Pencocokan Saldo</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen verifikasi berkala yang membandingkan saldo akhir rekening koran cetak dengan saldo buku besar bank hingga tanggal cut-off tertentu.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mitigasi Fraud & Transaksi Gantung</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mengidentifikasi setoran dalam perjalanan (Deposit in Transit), cek belum dicairkan (Outstanding Checks), bunga bank, dan biaya administrasi bulanan yang belum tercatat.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf Treasury & Finance Manager</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Disusun oleh Staf Keuangan/Kasir, divalidasi dan disetujui (Reconcile) oleh Finance Manager dengan wewenang <code>process-bank-reconciliations</code>.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Rutin Mingguan atau Akhir Periode</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dijalankan secara berkala segera setelah rekening koran bank diunduh via internet banking atau pada akhir bulan sebagai prasyarat wajib Tutup Buku.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Per Rekening Bank Resmi Perusahaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibuat independen untuk masing-masing rekening bank aktif perusahaan (BCA, Mandiri, BRI, BNI) sesuai cabang kepemilikan rekening bersangkutan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencocokan Baris & Selisih Tepat Rp 0</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin mencentang mutasi yang cocok pada layar. Sistem menghitung selisih real-time dan hanya mengizinkan tombol Reconcile jika selisih tepat Rp 0.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Formula Matematis Engine Rekonsiliasi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Scale :size="14" class="text-emerald-500" /> Formula Matematis Engine Rekonsiliasi
            </h5>

            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2.5">
                <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900 font-mono text-[11px] space-y-1.5 border border-gray-200 dark:border-gray-800">
                    <div>
                        <span class="font-bold text-gray-700 dark:text-gray-300">1. Saldo Buku Besar (Closing Balance):</span>
                        <div class="text-emerald-600 dark:text-emerald-400 pl-3">Closing Balance = &Sigma;(Debit) - &Sigma;(Kredit) sampai tanggal statement</div>
                    </div>
                    <div>
                        <span class="font-bold text-gray-700 dark:text-gray-300">2. Saldo Bersih Tervalidasi (Current Cleared Balance):</span>
                        <div class="text-emerald-600 dark:text-emerald-400 pl-3">Current Cleared Balance = Closing Balance - Total Unreconciled Net</div>
                    </div>
                    <div>
                        <span class="font-bold text-gray-700 dark:text-gray-300">3. Nilai Selisih (Difference):</span>
                        <div class="text-emerald-600 dark:text-emerald-400 pl-3 font-bold">Difference = Statement Balance (Koran) - Current Cleared Balance</div>
                    </div>
                </div>
                <p class="text-gray-500 dark:text-gray-400 leading-relaxed text-[11px]">
                    Sistem menolak penyelesaian rekonsiliasi jika nilai <b>Difference &ne; Rp 0</b>. Jika terdapat selisih, input biaya admin atau bunga bank via modul Jurnal Manual terlebih dahulu sebelum memproses rekonsiliasi.
                </p>
            </div>
        </div>

        <!-- 4. Gembok Mutasi Pasca-Rekonsiliasi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Lock :size="14" class="text-emerald-500" /> Efek Gembok Terhadap Jurnal Transaksi
            </h5>

            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Setiap baris transaksi buku besar yang telah disetujui dalam rekonsiliasi akan disematkan stempel tanda <code>bank_reconciliation_id</code>. Seluruh dokumen sumber (seperti Jurnal Manual, Pembayaran Tagihan, atau Pengeluaran Biaya) yang terikat pada baris tersebut <b>otomatis terkunci secara permanen</b> dan tidak dapat diedit atau dibatalkan untuk mencegah timbulnya selisih kas liar di kemudian hari.
                </p>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Pembukaan Rekonsiliasi & Kepatuhan Tutup Buku</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Rekonsiliasi bank yang telah berstatus <b>Reconciled</b> menjadi syarat mutlak sebelum melakukan Tutup Buku Periode. Jika di kemudian hari ditemukan kesalahan fatal pada mutasi yang telah terekonsiliasi, pembatalan rekonsiliasi hanya dapat dilakukan oleh peran Super Admin dan akan membatalkan seluruh status kliring yang terkait.
            </p>
        </div>

    </div>
</template>
