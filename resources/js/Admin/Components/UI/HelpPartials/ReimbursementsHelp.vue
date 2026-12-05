<script setup>
import {
    Banknote, ArrowRight, HelpCircle, Receipt, Clock, 
    AlertTriangle, Info, CheckCircle2, FileText, Scale, CreditCard, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-violet-50 dark:bg-violet-950/20 border border-violet-200 dark:border-violet-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-violet-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Banknote :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-violet-950 dark:text-violet-200">
                    Modul Penggantian Biaya Operasional (Reimbursements)
                </h4>
                <p class="text-xs text-violet-800 dark:text-violet-300 mt-1 leading-relaxed">
                    Sistem pengajuan dan pencairan penggantian biaya operasional dinas yang telah ditalangi secara pribadi oleh karyawan atas nama perusahaan. Menjamin setiap klaim pengeluaran terverifikasi dengan bukti kuitansi sah, disetujui atasan berwenang, dan terhubung langsung ke pembukuan kas/bank akuntansi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-violet-500" /> Analisis Konseptual 5W + 1H — Klaim Biaya (Reimbursement)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Klaim Penggantian Talangan Dana Kerja</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Formulir pencatatan pengeluaran kerja mencakup kategori beban (transport, jamuan klien, akomodasi), tanggal riil, nominal biaya, dan foto struk/nota transaksi.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Transparansi Keuangan & Pencegahan Fraud</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah klaim fiktif atau ganda, memastikan beban operasional dialokasikan ke pos akun COA yang presisi, dan menjaga likuiditas operasional karyawan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf Pemohon, Manajer & Kasir Keuangan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diajukan oleh staf lapangan/sales, diverifikasi dan disetujui atasan langsung (Level 2), kemudian dicairkan oleh kasir finance (Level 1) setelah audit fisik bukti.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Maksimal 14 Hari Pasca Pengeluaran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib diajukan sesegera mungkin selagi struk transaksi masih jelas terbaca, dan tidak melewati batas toleransi 30 hari kalender demi keteraturan pembukuan bulanan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Keuangan > Reimbursement</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/reimbursements</code>. Terhubung ke akun pengeluaran kas kecil (Petty Cash) atau rekening bank operasional perusahaan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Draft → Submit → Approval → Bayar (Paid)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pemohon mengisi rincian & unggah struk nota, atasan melakukan approve, lalu kasir menandai Paid yang seketika membentuk jurnal pencairan kas di General Ledger.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Mesin Jurnal Akuntansi Otomatis -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Scale :size="16" class="text-violet-600 dark:text-violet-400" />
                <span>Mesin Jurnal Akuntansi Otomatis (Saat Status Paid)</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Saat kasir mencairkan dana reimbursement ke karyawan, sistem seketika memposting jurnal:
            </p>
            <div class="bg-gray-50 dark:bg-gray-900/60 p-3 rounded-lg border border-violet-100 dark:border-violet-900 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">DEBIT  (+): Akun Beban Operasional Terpilih (Sesuai Kategori Beban Klaim)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">KREDIT (-): Akun Kas / Bank Pembayar (Pengeluaran Saldo Nyata)</div>
            </div>
        </div>

        <!-- 4. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Kewajiban Melampirkan Bukti Fisik Transaksi yang Sah
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Setiap permohonan klaim <b>wajib melampirkan foto struk pembayaran, kuitansi, atau faktur resmi</b> yang memuat tanggal dan nilai transaksi secara jelas. Klaim tanpa lampiran dokumen pendukung atau yang diajukan melampaui 30 hari kalender berhak ditolak oleh tim pemeriksa keuangan (Finance Verifier).
            </p>
        </div>
    </div>
</template>
