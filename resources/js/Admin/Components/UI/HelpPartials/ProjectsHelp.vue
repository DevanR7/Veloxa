<script setup>
import {
    FolderKanban, ArrowRight, HelpCircle, Users, Landmark,
    AlertTriangle, Info, CheckCircle2, Clock, Banknote, FileText, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FolderKanban :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Manajemen Proyek & Biaya Pekerjaan (Projects & Job Costing)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Sistem kendali terpadu untuk merencanakan, memantau kemajuan, dan mengontrol alokasi anggaran proyek berbasis pesanan (<em>job-order contracts</em>). Mengintegrasikan pemakaian material gudang secara real-time, pencatatan beban operasional lapangan, serta komparasi laba rugi aktual terhadap nilai kontrak penjualan.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Manajemen Proyek
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Entitas Kontrak & Rekam Jejak Lapangan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen kerja yang merekam nama proyek, klien pemilik kontrak, nomor Sales Order referensi, estimasi anggaran biaya, jadwal pelaksanaan, dan log material fisik yang terpakai.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Job Costing Presisi & Kontrol Anggaran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah pembengkakan biaya (<em>cost overrun</em>), memastikan material gudang keluar untuk akun proyek yang tepat, dan menghitung profitabilitas bersih setiap proyek secara akurat.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Project Manager, Engineer & Finance</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Direncanakan oleh Project Manager, dilaporkan progresnya oleh teknisi lapangan, dan dipantau realisasi pengeluaran biayanya oleh bagian Finance Controller.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sepanjang Siklus Pekerjaan Proyek</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diinisiasi saat penandatanganan SPK/Kontrak, diperbarui secara harian selama masa konstruksi/instalasi, dan ditutup saat berita acara serah terima (BAST) disetujui klien.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Operasional > Proyek & Pemakaian Material</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/projects</code> dan sub-modul alokasi bahan <code>/admin/project-material-usages</code>. Terhubung ke gudang persediaan cabang.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Rencana Kerja → Log Material → Tutup Buku</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tim membuat profil proyek, menarik material dari stok gudang dengan referensi kode proyek, dan sistem mengakumulasi total biaya aktual secara otomatis.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Empat Status Kemajuan Proyek -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Clock :size="16" class="text-indigo-600 dark:text-indigo-400" />
                <span>Empat Tahap Status Kemajuan Pekerjaan (Project Lifecycle)</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
                <div class="bg-gray-50 dark:bg-gray-900 p-2.5 rounded-lg border border-gray-200 dark:border-gray-800">
                    <span class="text-[10px] font-bold text-gray-500 uppercase block">1. PLANNING</span>
                    <p class="text-[11px] text-gray-700 dark:text-gray-300 mt-0.5 font-medium">Perencanaan RAB & Jadwal</p>
                </div>
                <div class="bg-blue-50/60 dark:bg-blue-950/30 p-2.5 rounded-lg border border-blue-200 dark:border-blue-900">
                    <span class="text-[10px] font-bold text-blue-600 uppercase block">2. IN PROGRESS</span>
                    <p class="text-[11px] text-blue-800 dark:text-blue-300 mt-0.5 font-medium">Eksekusi Lapangan & Material</p>
                </div>
                <div class="bg-amber-50/60 dark:bg-amber-950/30 p-2.5 rounded-lg border border-amber-200 dark:border-amber-900">
                    <span class="text-[10px] font-bold text-amber-600 uppercase block">3. ON HOLD</span>
                    <p class="text-[11px] text-amber-800 dark:text-amber-300 mt-0.5 font-medium">Ditunda / Menunggu Persetujuan</p>
                </div>
                <div class="bg-emerald-50/60 dark:bg-emerald-950/30 p-2.5 rounded-lg border border-emerald-200 dark:border-emerald-900">
                    <span class="text-[10px] font-bold text-emerald-600 uppercase block">4. COMPLETED</span>
                    <p class="text-[11px] text-emerald-800 dark:text-emerald-300 mt-0.5 font-medium">Selesai & Tutup Anggaran</p>
                </div>
            </div>
        </div>

        <!-- 4. Sub-Modul Pemakaian Material Proyek -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Banknote :size="16" class="text-blue-600 dark:text-blue-400" />
                <span>Sub-Modul: Pemakaian Material Proyek (Real Cost Tracking)</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Setiap barang, komponen elektrikal, atau pipa yang dibawa ke lokasi proyek dicatat melalui menu <b>Pemakaian Material Proyek</b>. Sistem seketika memotong saldo fisik gudang asal dan membukukan nilai HPP moving average barang tersebut ke dalam kartu beban proyek, memberikan kalkulasi biaya riil per milidetik.
            </p>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Penguncian Dokumen Proyek Berstatus Selesai (Completed)
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Proyek yang telah ditandai sebagai <b>Completed</b> akan terkunci permanen untuk mencegah penambahan pemakaian material baru atau pembebanan biaya susulan. Pastikan seluruh pengeluaran material fisik dan tagihan subkontraktor telah dibukukan lengkap sebelum menutup status proyek.
            </p>
        </div>
    </div>
</template>
