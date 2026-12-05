<script setup>
import { 
    Network, 
    CheckCircle2, 
    AlertTriangle, 
    ShieldCheck, 
    Scale, 
    Layers, 
    Lock, 
    Database, 
    ArrowDownUp, 
    AlertCircle, 
    FileSpreadsheet,
    DollarSign, 
    BookOpen, 
    Ban, 
    Info, 
    RefreshCcw,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-amber-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Network :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-950 dark:text-amber-200">
                    Modul Bagan Akun (Chart of Accounts / COA)
                </h4>
                <p class="text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                    Pohon struktur rekening akuntansi standar perbankan yang menjadi urat nadi pencatatan seluruh perputaran uang, aset, kewajiban, modal, omzet, dan biaya operasional di ERP Trois Dinamika Sentosa.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-amber-500" /> Analisis Konseptual 5W + 1H — Struktur Bagan Akun
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Katalog Rekening Buku Besar Standar</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Daftar hierarkis akun finansial bertingkat (Akun Induk/Header dan Sub-Akun/Detail) dengan penomoran kode unik untuk mengklasifikasikan setiap sen transaksi ke pos keuangan yang tepat.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Standarisasi & Kepatuhan PSAK / SAK EMKM</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjamin laporan Neraca (Balance Sheet) dan Laba Rugi (P&L) disusun secara taat asas, mencegah kerancuan saldo debit/kredit, serta mematuhi audit perpajakan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Chief Accountant & Superadmin</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Hanya boleh dikonfigurasi oleh Kepala Bagian Akuntansi atau Superadmin yang memiliki izin wewenang <code>create-chart-of-accounts</code> dan <code>edit-chart-of-accounts</code>.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Inisialisasi Awal Sebelum Go-Live</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dirancang pada awal implementasi sistem sebelum transaksi riil dimulai, dan dipetakan ke Akun Default Pengaturan (Piutang Usaha, Hutang Dagang, Kas Utama, PPN, Laba Ditahan).
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Muara Buku Besar (General Ledger)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjadi target posting otomatis dari seluruh modul operasional: Kas Masuk, Kas Keluar, Faktur Pembelian (AP), Faktur Penjualan (AR), Rekonsiliasi Bank, dan Jurnal Manual.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Hierarki Pohon & Validasi Saldo Normal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibangun menggunakan struktur pohon (Tree/Depth) dengan relasi <code>parent_account_id</code> dan divalidasi hukum saldo normal otomatis oleh backend controller.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Klasifikasi 6 Tipe Akun & Matriks Saldo Normal -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Scale :size="14" class="text-amber-500" /> Klasifikasi 6 Tipe Akun & Hukum Saldo Normal
            </h5>

            <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm">
                <table class="w-full text-xs text-left">
                    <thead class="bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="p-2.5">Prefix Nomor</th>
                            <th class="p-2.5">Tipe Akun (Classification)</th>
                            <th class="p-2.5">Saldo Normal</th>
                            <th class="p-2.5">Laporan Keuangan Target</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="p-2.5 font-mono font-bold text-blue-600 dark:text-blue-400">1-XXXX</td>
                            <td class="p-2.5 font-semibold text-gray-900 dark:text-white">Aset (Assets / Harta)</td>
                            <td class="p-2.5"><span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 font-bold text-[10px]">DEBIT</span></td>
                            <td class="p-2.5 text-gray-500 dark:text-gray-400">Neraca (Posisi Keuangan)</td>
                        </tr>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="p-2.5 font-mono font-bold text-rose-600 dark:text-rose-400">2-XXXX</td>
                            <td class="p-2.5 font-semibold text-gray-900 dark:text-white">Liabilitas (Kewajiban / Hutang)</td>
                            <td class="p-2.5"><span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 font-bold text-[10px]">KREDIT</span></td>
                            <td class="p-2.5 text-gray-500 dark:text-gray-400">Neraca (Posisi Keuangan)</td>
                        </tr>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="p-2.5 font-mono font-bold text-purple-600 dark:text-purple-400">3-XXXX</td>
                            <td class="p-2.5 font-semibold text-gray-900 dark:text-white">Ekuitas (Equity / Modal)</td>
                            <td class="p-2.5"><span class="px-2 py-0.5 rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 font-bold text-[10px]">KREDIT</span></td>
                            <td class="p-2.5 text-gray-500 dark:text-gray-400">Neraca (Posisi Keuangan)</td>
                        </tr>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="p-2.5 font-mono font-bold text-emerald-600 dark:text-emerald-400">4-XXXX</td>
                            <td class="p-2.5 font-semibold text-gray-900 dark:text-white">Pendapatan (Revenue / Penjualan)</td>
                            <td class="p-2.5"><span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 font-bold text-[10px]">KREDIT</span></td>
                            <td class="p-2.5 text-gray-500 dark:text-gray-400">Laba Rugi (P&L)</td>
                        </tr>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="p-2.5 font-mono font-bold text-amber-600 dark:text-amber-400">5-XXXX</td>
                            <td class="p-2.5 font-semibold text-gray-900 dark:text-white">HPP (Harga Pokok Penjualan / COGS)</td>
                            <td class="p-2.5"><span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 font-bold text-[10px]">DEBIT</span></td>
                            <td class="p-2.5 text-gray-500 dark:text-gray-400">Laba Rugi (P&L)</td>
                        </tr>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                            <td class="p-2.5 font-mono font-bold text-red-600 dark:text-red-400">6-XXXX</td>
                            <td class="p-2.5 font-semibold text-gray-900 dark:text-white">Beban Operasional (Expenses / OPEX)</td>
                            <td class="p-2.5"><span class="px-2 py-0.5 rounded bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300 font-bold text-[10px]">DEBIT</span></td>
                            <td class="p-2.5 text-gray-500 dark:text-gray-400">Laba Rugi (P&L)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. Desain Hierarki Pohon Akun (Header vs Detail) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-amber-500" /> Aturan Desain Pohon Akun (Header vs Detail)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-blue-500" /> Akun Induk (Header Group)
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed text-[11px]">
                        Akun berkepala besar yang menampung sub-akun di bawahnya (misal: <code>1100 - Aset Lancar</code>). Berfungsi sebagai pengelompokan ringkasan di Laporan Keuangan dan <b>tidak dapat digunakan</b> untuk penjurnalan langsung.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" /> Sub-Akun (Detail Posting)
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed text-[11px]">
                        Akun ujung (daun) yang menerima mutasi jurnal riil (misal: <code>1101 - Kas Kasir Toko</code>, <code>1102 - Bank Mandiri Operasional</code>). Seluruh modul transaksi <b>wajib memilih akun detail</b>.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Tiga Lapis Gembok Proteksi Integritas Akun -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-amber-500" /> Tiga Lapis Gembok Proteksi Integritas Akun
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <div class="flex items-center gap-1.5 text-rose-600 dark:text-rose-400 font-bold text-xs">
                        <Ban :size="14" /> Lapis 1: Ada Sub-Akun
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Akun tidak dapat dihapus selama masih memiliki anak sub-akun di bawahnya. Hapus atau pindahkan sub-akunnya terlebih dahulu.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <div class="flex items-center gap-1.5 text-rose-600 dark:text-rose-400 font-bold text-xs">
                        <Ban :size="14" /> Lapis 2: Ada Mutasi GL
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Jika akun sudah pernah tersentuh transaksi jurnal, akun <b>DIKUNCI PERMANEN</b> dan hanya boleh dinonaktifkan (<code>is_active = false</code>).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <div class="flex items-center gap-1.5 text-rose-600 dark:text-rose-400 font-bold text-xs">
                        <Ban :size="14" /> Lapis 3: Akun Default
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Akun yang terikat pada Pemetaan Akun Default (Piutang, Hutang, Kas Utama, PPN) kebal dari penghapusan demi menjaga otomasi jurnal.
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Larangan Mengubah Kode Akun yang Telah Digunakan</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Mengubah nomor kode atau tipe klasifikasi akun yang telah memiliki saldo buku besar dapat menyebabkan laporan Neraca dan Laba Rugi menjadi tidak seimbang (*Unbalanced*). Jika suatu akun tidak lagi digunakan, nonaktifkan akun tersebut melalui tombol switch aktif/nonaktif tanpa mengubah struktur historisnya.
            </p>
        </div>

    </div>
</template>
