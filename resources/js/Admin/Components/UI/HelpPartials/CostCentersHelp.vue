<script setup>
import { 
    Network, 
    HelpCircle, 
    Building2, 
    WalletCards, 
    LineChart, 
    Layers, 
    CheckCircle2, 
    ShieldCheck, 
    AlertTriangle, 
    SlidersHorizontal, 
    PieChart, 
    History,
    Archive,
    FolderKanban
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Network :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Pusat Biaya (Cost Centers)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Strukturisasi unit kerja dan departemen operasional ERP Trois Dinamika Sentosa yang berfungsi sebagai wadah penyerapan anggaran pengeluaran kas (<em>Expense Allocation</em>). Memungkinkan manajemen menganalisis efisiensi biaya, mendeteksi pemborosan belanja divisi, hingga menyusun laporan Laba Rugi per departemen secara mandiri.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Tata Kelola Pusat Biaya
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Unit Alokasi Beban Operasional Korporat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Segmen organisasi (seperti Divisi Marketing, Pabrik Produksi, Logistik, IT, HRD, General Affairs) yang ditunjuk sebagai penanggung jawab atas timbulnya suatu beban pengeluaran kas.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Transparansi Anggaran & Mencegah Pemborosan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah biaya operasional tercampur gelondongan, memudahkan evaluasi kinerja manajer divisi, serta memastikan realisasi belanja tidak melampaui pagu anggaran plafon.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Dikelola Keuangan, Digunakan Seluruh Divisi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Master diatur oleh Finance Controller / Manajer Akuntansi (`view-cost-centers`). Setiap staf yang menginput bukti kas keluar (Expense) wajib menautkan transaksi ke Cost Center terkait.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Restrukturisasi Divisi & Input Transaksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Didaftarkan saat pembentukan tim baru atau proyek strategis, serta dipilih aktif setiap kali pengajuan biaya operasional (klaim BBM, iklan, konsumsi rapat, servis armada) dicairkan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Konfigurasi > Pusat Biaya</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola di rute <code>/velx/cost-centers</code> dan terintegrasi otomatis dengan modul Biaya Operasional (<code>/velx/expenses</code>) serta modul Anggaran (<code>/velx/budgets</code>).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Penetapan Kode Unik & Penyerapan Beban</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin menetapkan kode unik ringkas (misal: <code>MKT</code>, <code>LOG</code>, <code>GA</code>), memberikan deskripsi tanggung jawab, lalu sistem menghitung akumulasi saldo belanja secara otomatis.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Integrasi & Alur Penyerapan Biaya -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-indigo-500" /> Ekosistem Penyerapan Biaya & Pengendalian Anggaran
            </h5>

            <!-- Alur Penyerapan -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <WalletCards :size="16" class="text-indigo-500" />
                    <span>1. Alur Pembebanan Biaya Operasional (Expense Tagging)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Saat staf membuat voucher pengeluaran kas di modul <strong>Biaya (Expenses)</strong>, sistem menyediakan pilihan Pusat Biaya penanggung jawab. Dengan begitu, laporan keuangan dapat difilter berdasarkan divisi penyerap dana:
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1 text-xs">
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60">
                        <strong class="text-indigo-600 dark:text-indigo-400 block font-mono text-[11px] mb-0.5">MKT - Marketing:</strong>
                        <span class="text-gray-500 dark:text-gray-400">Menyerap biaya promosi, iklan digital, pembuatan brosur, dan sponsor event.</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60">
                        <strong class="text-emerald-600 dark:text-emerald-400 block font-mono text-[11px] mb-0.5">LOG - Logistik:</strong>
                        <span class="text-gray-500 dark:text-gray-400">Menyerap bahan bakar armada ekspedisi, tol, servis truk, dan biaya retribusi jalan.</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60">
                        <strong class="text-amber-600 dark:text-amber-400 block font-mono text-[11px] mb-0.5">GA - General Affairs:</strong>
                        <span class="text-gray-500 dark:text-gray-400">Menyerap tagihan listrik kantor, air PDAM, internet fiber, dan kebutuhan ATK harian.</span>
                    </div>
                </div>
            </div>

            <!-- Pengendalian Anggaran (Budgets) -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <LineChart :size="16" class="text-blue-500" />
                    <span>2. Pengendalian Plafon Anggaran Divisi (Budgetary Control)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Pusat Biaya menjadi rujukan batas plafon pada modul <strong>Anggaran (Budgets)</strong>. Setiap divisi dapat diberikan batas alokasi belanja per kuartal/tahun. Indikator persentase realisasi anggaran akan menyala merah jika pengeluaran suatu departemen mendekati atau melampaui 100% dari batas pagu yang disetujui direksi.
                </p>
            </div>
        </div>

        <!-- 4. Proteksi Audit & Aturan Penghapusan Permanen -->
        <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/80 rounded-xl p-4 space-y-2">
            <h5 class="font-bold text-amber-900 dark:text-amber-300 text-xs flex items-center gap-1.5">
                <ShieldCheck :size="16" class="text-amber-600 shrink-0" />
                Proteksi Audit Keuangan & Penghapusan Permanen (Immunity Guard)
            </h5>
            <p class="text-amber-800 dark:text-amber-200 text-xs leading-relaxed">
                Sistem menerapkan proteksi ketat melalui metode <code>canBeForceDeleted()</code> pada model database:
            </p>
            <ul class="space-y-1 text-amber-800 dark:text-amber-200 text-xs list-disc list-inside">
                <li><strong>Jika Pusat Biaya memiliki riwayat transaksi:</strong> Tombol Hapus Permanen (Force Delete) akan diblokir dengan peringatan bahwa departemen ini mengikat riwayat pengeluaran kas atau anggaran operasional.</li>
                <li><strong>Cara Aman Penonaktifan:</strong> Jika suatu divisi dibubarkan atau direorganisasi, cukup ubah statusnya menjadi <strong>Arsip / Nonaktif</strong>. Data historis pada laporan Laba Rugi periode lampau tetap utuh dan valid.</li>
            </ul>
        </div>

    </div>
</template>
