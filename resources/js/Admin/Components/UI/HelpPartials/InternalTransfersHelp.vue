<script setup>
import { 
    RefreshCcw, 
    ArrowRightLeft, 
    CheckCircle2, 
    AlertTriangle, 
    Layers, 
    Landmark, 
    ShieldCheck, 
    DollarSign, 
    FileText,
    Wallet, 
    Scale, 
    Ban, 
    Info,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ArrowRightLeft :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Transfer Kas Internal (Internal Cash Transfers)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Perpindahan likuiditas dana fisik dan pencatatan akuntansi antar-rekening bank atau kas kecil (Petty Cash) milik perusahaan sendiri secara netral fiskal tanpa mempengaruhi laba rugi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Mutasi Likuiditas Kas
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mutasi Kas Antar-Rekening Perusahaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pencatatan pergeseran dana dari satu akun kas/bank asal (Source Account) ke akun kas/bank tujuan (Destination Account) dalam satu entitas bisnis.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Manajemen Likuiditas & Setoran Toko</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menyetorkan uang tunai harian kasir cabang ke rekening giro kantor pusat, pengisian kembali dana kas kecil cabang, serta pemerataan likuiditas operasional.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kasir Cabang & Staf Treasury</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dioperasikan oleh Kasir Cabang atau Staf Keuangan yang memegang hak akses operasional <code>create-internal-transfers</code>.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Closing Kasir & Dropping Dana</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dilakukan saat penutupan kasir sore hari untuk disetor ke bank, atau saat kantor pusat mentransfer dana operasional berkala ke rekening cabang.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Akuntansi > Transfer Kas Internal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tercatat pada modul Transfer Internal (<code>admin.internal-transfers.*</code>) dan mengalir otomatis ke Buku Besar kedua akun kas/bank yang bersangkutan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Jurnal Otomatis Aset ke Aset</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mendebit Rekening Tujuan dan mengkredit Rekening Asal, plus mendebit Akun Beban Admin Bank jika terdapat selisih biaya kliring/transfer antar-bank.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Fakta Akuntansi: Netral Fiskal Terhadap Laba Rugi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Info :size="14" class="text-blue-500" /> Prinsip Fundamental: Pergeseran Pos Harta (Aset ke Aset)
            </h5>

            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Transfer kas internal murni merupakan relokasi fisik uang antar-dompet perusahaan. Transaksi ini <b>100% netral secara fiskal dan TIDAK mempengaruhi Laporan Laba/Rugi</b> perusahaan (omzet tidak bertambah dan omset tidak berkurang), kecuali pada bagian Biaya Admin Bank (jika ada) yang didebit ke pos beban operasional.
                </p>
            </div>
        </div>

        <!-- 4. Alur Status Dokumen & Proteksi Pembatalan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileText :size="14" class="text-blue-500" /> Alur Status Dokumen & Proteksi Pembatalan
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold rounded bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                        Draft / Pending
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Konsep Mutasi</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Pengajuan mutasi sebelum uang fisik diserahkan atau sebelum konfirmasi internet banking terbit.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/60 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold rounded bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300">
                        Completed
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Selesai & Terposting</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Dana telah efektif masuk di rekening tujuan dan jurnal resmi telah terposting di buku besar.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-rose-200 dark:border-rose-800/60 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-bold rounded bg-rose-100 dark:bg-rose-900/40 text-rose-800 dark:text-rose-300">
                        Cancelled (Void)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Dibatalkan via Reversal</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Menerbitkan Jurnal Pembalik otomatis untuk membalikkan posisi mutasi buku besar secara akuntabel.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Validasi Rekening & Gembok Rekonsiliasi Bank</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Sistem memblokir transfer jika Rekening Asal dan Rekening Tujuan bernilai sama. Jika transfer kas internal telah masuk ke dalam rekonsiliasi bank bulanan yang berstatus <b>Reconciled</b>, dokumen transfer terkunci permanen dan tidak dapat dibatalkan (void).
            </p>
        </div>

    </div>
</template>
