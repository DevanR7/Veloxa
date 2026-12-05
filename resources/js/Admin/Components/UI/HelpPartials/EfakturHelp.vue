<script setup>
import {
    FileOutput, ArrowRight, HelpCircle, Receipt, Landmark,
    AlertTriangle, Info, CheckCircle2, FileText, ShieldCheck, Hash, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-slate-50 dark:bg-slate-950/20 border border-slate-200 dark:border-slate-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-slate-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FileOutput :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-slate-950 dark:text-slate-200">
                    Modul e-Faktur Pajak (NSFP Range & DJP Export)
                </h4>
                <p class="text-xs text-slate-800 dark:text-slate-300 mt-1 leading-relaxed">
                    Sistem otomasi alokasi Nomor Seri Faktur Pajak (NSFP) resmi dari Direktorat Jenderal Pajak (DJP) serta generator ekspor data transaksi PPN ke format skema CSV/TXT resmi DJP. Memastikan seluruh faktur penjualan ber-PPN patuh terhadap regulasi perpajakan nasional tanpa input manual ganda.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-slate-500" /> Analisis Konseptual 5W + 1H — e-Faktur Pajak PPN
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-slate-100 text-slate-800 dark:bg-slate-900/40 dark:text-slate-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pool Nomor Seri & Generator Ekspor DJP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Repositori rentang NSFP yang mengalokasikan nomor seri secara sekuensial ke setiap faktur komersial ber-PPN dan mengonversinya ke file CSV impor aplikasi e-Faktur DJP.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kepatuhan Hukum PKP & Mitigasi Denda</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah penerbitan faktur pajak cacat, menghindari sanksi denda administrasi perpajakan 1% dari DPP, serta mengeliminasi kesalahan ketik manual ribuan baris faktur.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tax Accountant & Finance Supervisor</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola secara khusus oleh Tim Perpajakan / Accounting berizin <code>view-taxes</code> yang memahami mekanisme pelaporan SPT Masa PPN 1111 ke kantor pajak.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Siklus Penjualan & Tutup Masa Pajak</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        NSFP tersemat otomatis seketika invoice dikonfirmasi, dan file ekspor ditarik pada akhir bulan sebelum batas akhir pelaporan SPT Masa (akhir bulan berikutnya).
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Pajak > e-Faktur NSFP & Export</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/efaktur-ranges</code> (rentang nomor) dan <code>/admin/efaktur-export</code> (generator CSV). Terkoneksi ke modul Faktur Penjualan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Daftar Range → Auto Assign → Export CSV</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Petugas mendaftarkan kuota nomor dari DJP ke sistem, ERP menyematkannya ke invoice terbit, lalu mengekspor baris faktur keluaran siap unggah ke desktop e-Faktur.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Alur 4 Langkah Pengelolaan e-Faktur -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-slate-500" /> Empat Langkah Siklus Pelaporan e-Faktur
            </h5>

            <div class="space-y-2.5">
                <div class="flex items-start gap-3 p-3 rounded-xl bg-white dark:bg-gray-850 border border-gray-200 dark:border-gray-700">
                    <span class="w-6 h-6 rounded-full bg-slate-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">1</span>
                    <div class="text-xs">
                        <b class="text-gray-900 dark:text-white">Permohonan NSFP ke Portal DJP:</b>
                        <p class="text-gray-600 dark:text-gray-300 mt-0.5">Perusahaan mengajukan permohonan jatah nomor seri faktur pajak online via laman e-Nofa DJP hingga mendapatkan surat ketetapan alokasi.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3 p-3 rounded-xl bg-white dark:bg-gray-850 border border-gray-200 dark:border-gray-700">
                    <span class="w-6 h-6 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">2</span>
                    <div class="text-xs">
                        <b class="text-gray-900 dark:text-white">Daftarkan Rentang Nomor di Sistem:</b>
                        <p class="text-gray-600 dark:text-gray-300 mt-0.5">Buka menu <b>e-Faktur NSFP</b>, input nomor awal, nomor akhir, dan tahun pajak agar ERP memiliki stok kuota nomor yang sah.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3 p-3 rounded-xl bg-white dark:bg-gray-850 border border-gray-200 dark:border-gray-700">
                    <span class="w-6 h-6 rounded-full bg-emerald-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">3</span>
                    <div class="text-xs">
                        <b class="text-gray-900 dark:text-white">Penomoran Sekuensial Otomatis:</b>
                        <p class="text-gray-600 dark:text-gray-300 mt-0.5">Setiap Invoice Penjualan ber-PPN yang berstatus Confirmed langsung disematkan nomor seri berikutnya secara terurut tanpa celah nomor kosong.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3 p-3 rounded-xl bg-white dark:bg-gray-850 border border-gray-200 dark:border-gray-700">
                    <span class="w-6 h-6 rounded-full bg-purple-600 text-white font-bold text-xs flex items-center justify-center shrink-0 mt-0.5">4</span>
                    <div class="text-xs">
                        <b class="text-gray-900 dark:text-white">Ekspor CSV & Impor Aplikasi DJP:</b>
                        <p class="text-gray-600 dark:text-gray-300 mt-0.5">Di akhir bulan, unduh file ekspor di <b>Export e-Faktur</b> dan lakukan impor massal ke aplikasi e-Faktur Desktop DJP untuk persetujuan (approval DJP).</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Pemantauan Sisa Kuota NSFP & Validitas NPWP Klien
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Pastikan kuota NSFP selalu dipantau. Jika sisa kuota kurang dari 15 nomor, segera ajukan penambahan ke DJP agar proses konfirmasi invoice tidak tertahan. Pastikan pula NPWP 16 digit dan NIK pelanggan terisi lengkap dan valid agar file ekspor tidak ditolak (reject) saat diimpor ke aplikasi DJP.
            </p>
        </div>
    </div>
</template>
