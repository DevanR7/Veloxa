<script setup>
import { 
    LockKeyhole, 
    AlertTriangle, 
    ShieldCheck, 
    Scale, 
    Layers, 
    CheckCircle2, 
    Lock, 
    Ban, 
    RefreshCcw, 
    FileSpreadsheet,
    DollarSign, 
    BookOpen, 
    AlertCircle, 
    Zap,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-rose-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <LockKeyhole :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-rose-950 dark:text-rose-200">
                    Modul Gembok Tutup Buku (Closing Book Engine)
                </h4>
                <p class="text-xs text-rose-800 dark:text-rose-300 mt-1 leading-relaxed">
                    Mekanisme finalisasi pembukuan periodik yang mengenolkan seluruh akun nominal (Pendapatan & Beban), memindahkan laba bersih ke Laba Ditahan (Retained Earnings), serta membekukan transaksi masa lalu menjadi dokumen permanen anti-manipulasi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-rose-500" /> Analisis Konseptual 5W + 1H — Tutup Buku Periode
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Penguncian Periode Akuntansi & Zeroing Akun</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Proses sistemik yang menyedot saldo akun P&L (Pendapatan, HPP, Beban), menerbitkan Jurnal Penutup resmi, dan mengunci kalender akuntansi periode bersangkutan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Rollover Ekuitas & Pencegahan Edit Mundur</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mengisolasi laba rugi periode baru agar dimulai murni dari nol, mencegah pengeditan data mundur (backdating) pasca-lapor pajak, dan mengunci kepatuhan audit.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Prerogatif Pimpinan Finansial</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Hanya dapat dipicu oleh Direktur Keuangan atau Superadmin dengan hak akses <code>process-closing-book</code> setelah seluruh bagian menyelesaikan input transaksi.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pasca-Rekonsiliasi Bank Akhir Periode</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dijalankan pada setiap akhir bulan atau penutupan tahun fiskal buku, setelah rekonsiliasi kas bank tuntas dan seluruh faktur gantung selesai diproses.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Konsolidasi Menyeluruh Seluruh Cabang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencakup seluruh akun nominal dari semua cabang untuk dipusatkan ke akun ekuitas Laba Ditahan di kantor pusat entitas bisnis.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pre-Closing Audit & Jurnal Penutup</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem memeriksa prasyarat checklist otomatis. Jika lolos, backend menerbitkan jurnal pemindahbukuan ke akun Laba Ditahan dan mengaktifkan gembok.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Prasyarat Mutlak (Pre-Closing Audit Checklist) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-rose-500" /> Prasyarat Mutlak (Pre-Closing Audit Checklist)
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" /> Nol Faktur Tertunggak
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Tidak boleh ada Invoice dengan status <i>unpaid, overdue,</i> atau <i>partial</i> pada bulan bersangkutan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" /> Nol PO Menggantung
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Tidak boleh ada Purchase Order dengan status <i>draft</i> atau <i>pending</i> yang masih tertunda di meja persetujuan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" /> Pemetaan Laba Ditahan
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Akun penampung ekuitas wajib sudah dipetakan pada menu <i>Pengaturan > Pemetaan Akun Default</i>.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Dampak Permanen Tutup Buku -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Lock :size="14" class="text-rose-500" /> Konsekuensi Permanen Tutup Buku
            </h5>

            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                <ul class="list-disc list-inside text-gray-600 dark:text-gray-300 space-y-1.5 pl-1">
                    <li>Seluruh saldo akun Pendapatan dan Beban pada bulan tersebut di-<i>offset</i> menjadi <b>Rp 0</b>.</li>
                    <li>Akumulasi Laba Bersih dipindahkan permanen ke dalam brankas modal <b>Laba Ditahan (Retained Earnings)</b>.</li>
                    <li><b>Gembok Anti-Edit Aktif Permanen:</b> Seluruh pengguna tidak dapat menambah, mengedit, atau menghapus transaksi pada tanggal periode yang telah ditutup.</li>
                </ul>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Kehati-hatian Konfirmasi Tutup Buku</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Tindakan Tutup Buku bersifat final. Pastikan seluruh laporan penjualan, pembelian, biaya operasional, dan rekonsiliasi kas bank telah ditinjau tuntas oleh manajemen. Pembatalan periode tutup buku memerlukan otorisasi eksekutif tertinggi dan pencatatan audit forensik khusus.
            </p>
        </div>

    </div>
</template>
