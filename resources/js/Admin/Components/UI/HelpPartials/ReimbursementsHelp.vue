<script setup>
import {
    Banknote, ArrowRight, HelpCircle, Receipt, Clock, 
    AlertTriangle, Info, CheckCircle2, FileText, Scale, CreditCard
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-violet-50 dark:bg-violet-900/20 border border-violet-200 dark:border-violet-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-violet-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Banknote :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-violet-950 dark:text-violet-200">Modul Reimbursement (Klaim Biaya Karyawan)</h4>
                <p class="text-xs text-violet-800 dark:text-violet-300 mt-1 leading-relaxed">
                    Sistem pengajuan dan penggantian biaya operasional yang telah dikeluarkan secara pribadi oleh karyawan atas nama perusahaan. Memastikan klaim terdokumentasi, disetujui, dan dibayarkan melalui alur formal dengan jurnal akuntansi otomatis.
                </p>
            </div>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-violet-500" /> Analisis 5W + 1H — Reimbursement
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Klaim Penggantian Biaya Pribadi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Formulir klaim berisi: jenis biaya (bensin, parkir, makan klien, hotel dinas, dll.), nominal, tanggal pengeluaran, bukti kwitansi/foto struk, dan keterangan keperluan bisnis.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Transparansi & Kepatuhan Keuangan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Mencegah klaim tidak sah, memastikan setiap penggantian biaya memiliki bukti dan disetujui atasan, serta mencatat biaya ke akun yang tepat untuk pelaporan keuangan akurat.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Semua Karyawan & Atasan Approver</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Setiap karyawan dapat mengajukan reimbursement. Disetujui oleh Manajer langsung (Tingkat 2) dan dibayarkan oleh Finance (Tingkat 1) setelah verifikasi bukti.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Setelah Pengeluaran Terjadi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Diajukan sesegera mungkin setelah pengeluaran (idealnya dalam minggu yang sama). Klaim lama (> 30 hari) biasanya memerlukan persetujuan khusus dari Manajer.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Alur Approval</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Proses Pengajuan hingga Pembayaran</h6>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        <span class="px-2 py-1 bg-gray-100 dark:bg-gray-700 rounded text-[10px] font-semibold">Draft</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 rounded text-[10px] font-semibold">Submit</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 rounded text-[10px] font-semibold">Approve Manager</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-violet-100 dark:bg-violet-900/40 text-violet-700 dark:text-violet-300 rounded text-[10px] font-semibold">Verifikasi Finance</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300 rounded text-[10px] font-semibold">Paid + Jurnal</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Jurnal Otomatis -->
        <div class="bg-violet-50/60 dark:bg-violet-900/10 p-4 rounded-xl border border-violet-200/80 dark:border-violet-800/40 space-y-2">
            <h5 class="font-bold text-violet-900 dark:text-violet-300 flex items-center gap-1.5 text-xs">
                <Scale :size="16" class="text-violet-600" /> Jurnal Akuntansi Saat Status "Paid"
            </h5>
            <div class="bg-white/80 dark:bg-gray-900/60 p-3 rounded-lg border border-violet-100 dark:border-violet-800 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">Debit  (+): Biaya Operasional (sesuai jenis — transport/entertainment/dll.)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">Kredit (-): Kas / Bank Perusahaan (sumber dana penggantian)</div>
            </div>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> Bukti Pengeluaran Wajib Ada
            </h5>
            <p class="text-amber-700 dark:text-amber-300">Setiap item klaim <b>wajib disertai bukti pengeluaran</b> (foto struk, kwitansi, atau invoice) sebagai lampiran digital. Klaim tanpa bukti dapat <b>ditolak otomatis</b> oleh sistem atau oleh atasan pada tahap review.</p>
        </div>
    </div>
</template>
