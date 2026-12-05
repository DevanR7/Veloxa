<script setup>
import { 
    Building2, 
    TrendingDown, 
    Calculator, 
    Layers, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Scale, 
    Lock, 
    ArrowRight, 
    FileText, 
    DollarSign, 
    RefreshCcw, 
    Sparkles, 
    Calendar,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Building2 :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Akuntansi Kapital & Aset Tetap (Fixed Assets)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Pusat pencatatan, kapitalisasi perolehan, amortisasi beban penyusutan otomatis di ERP Trois Dinamika Sentosa. Mengelola 2 metode depresiasi standar PSAK 16 (Garis Lurus dan Saldo Menurun Ganda), otomasi penjurnalan 3 fase siklus hidup aset, penanganan saldo awal aset migrasi, hingga kalkulasi pengakuan laba/rugi pelepasan aset operasional.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Akuntansi Aset Tetap
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Aktiva Berwujud Umur Panjang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Barang modal atau inventaris berwujud dengan masa manfaat lebih dari 12 bulan (bangunan, mesin produksi, armada logistik, laptop staf) yang digunakan untuk operasional, <strong>bukan untuk diperjualbelikan</strong> sebagai barang dagangan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Prinsip Penandingan Beban (Matching)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Belanja modal (CapEx) bernilai besar tidak boleh langsung dibebankan seluruhnya di bulan pembelian agar tidak merusak laporan Laba Rugi. Melalui penyusutan, beban dialokasikan proporsional sesuai masa manfaat ekonomisnya.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Asset Accountant & Financial Controller</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh staf akuntansi aset dan disetujui Manajer Keuangan dengan izin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:view-fixed-assets</code>, <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:create-fixed-assets</code>, <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:delete-fixed-assets</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">BAST Fisik & Tutup Buku Bulanan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dicatat seketika saat Berita Acara Serah Terima (BAST) fisik aset tiba. Eksekusi beban depresiasi di-posting otomatis pada akhir bulan kalender buku besar sebelum proses tutup buku periodik.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Isolasi Multi-Cabang & Neraca Terpadu</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap aset terikat ke entitas cabang penempatannya (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">branch_id</code>). Neraca cabang mencatat aset lokal masing-masing, sementara manajemen pusat mengawasi konsolidasi total.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otomasi Jurnal & Kalkulasi Nilai Buku</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mengalkulasi penyusutan secara otomatis, membentuk entri debit/kredit ke Buku Besar, dan mereduksi nilai buku aset hingga mencapai taksiran nilai sisa (salvage value).
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Dua Metode Depresiasi & Formula Matematis -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Calculator :size="14" class="text-indigo-500" /> Formula Dua Metode Penyusutan Standar PSAK 16
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- METODE GARIS LURUS -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                            <TrendingDown :size="14" /> 1. Garis Lurus (Straight Line)
                        </h6>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 font-bold">Populer</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Beban depresiasi bernilai konstan sama rata di setiap bulan sepanjang masa manfaat aset. Cocok untuk bangunan, inventaris kantor, dan instalasi gedung.
                    </p>
                    <div class="p-2.5 bg-indigo-50 dark:bg-indigo-950/30 rounded font-mono text-[11px] text-indigo-900 dark:text-indigo-200 border border-indigo-200/50 dark:border-indigo-900/50">
                        Beban Bulanan = (Harga Perolehan - Nilai Sisa) &divide; Masa Manfaat (Bulan)
                    </div>
                </div>

                <!-- METODE SALDO MENURUN GANDA -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5">
                            <TrendingDown :size="14" /> 2. Saldo Menurun Ganda (Double Declining)
                        </h6>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/50 text-emerald-700 dark:text-emerald-300 font-bold">Dipercepat</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Beban penyusutan sangat besar di tahun-tahun awal dan menurun di tahun berikutnya. Cocok untuk komputer, server, mesin teknologi, dan armada kendaraan.
                    </p>
                    <div class="p-2.5 bg-emerald-50 dark:bg-emerald-950/30 rounded font-mono text-[11px] text-emerald-900 dark:text-emerald-200 border border-emerald-200/50 dark:border-emerald-900/50">
                        Tarif Tahunan = (2 &divide; Masa Tahun) &times; 100%<br>
                        Beban Bulan = (Nilai Buku Awal Bulan &times; Tarif) &divide; 12
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Dekonstruksi Entri Jurnal Buku Besar (3 Siklus Hidup Aset) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-indigo-500" /> Matriks Penjurnalan Buku Besar (3 Siklus Hidup Aset)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <!-- 1. PEMBELIAN ASET -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-1.5 font-bold text-gray-900 dark:text-white text-xs">
                        <span class="w-5 h-5 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-600 dark:text-blue-300 font-bold text-[11px] flex items-center justify-center">1</span>
                        <span>Fase Pembelian (CapEx)</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px]">
                        Saat aset berstatus <code>active</code> (jika bukan aset migrasi saldo awal):
                    </p>
                    <div class="bg-gray-100 dark:bg-gray-900 p-2.5 rounded font-mono text-[11px] space-y-1 border border-gray-200 dark:border-gray-800">
                        <div class="text-blue-600 dark:text-blue-400 font-semibold flex justify-between">
                            <span>[D] Akun Aset Tetap</span>
                            <span>+Harga Beli</span>
                        </div>
                        <div class="text-rose-600 dark:text-rose-400 font-semibold pl-2 flex justify-between">
                            <span>[K] Kas / Bank</span>
                            <span>-Harga Beli</span>
                        </div>
                    </div>
                </div>

                <!-- 2. PENYUSUTAN BULANAN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-1.5 font-bold text-gray-900 dark:text-white text-xs">
                        <span class="w-5 h-5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-300 font-bold text-[11px] flex items-center justify-center">2</span>
                        <span>Fase Penyusutan Bulanan</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px]">
                        Dieksekusi setiap akhir bulan kalender akuntansi secara terjadwal:
                    </p>
                    <div class="bg-gray-100 dark:bg-gray-900 p-2.5 rounded font-mono text-[11px] space-y-1 border border-gray-200 dark:border-gray-800">
                        <div class="text-blue-600 dark:text-blue-400 font-semibold flex justify-between">
                            <span>[D] Beban Penyusutan</span>
                            <span>+Beban</span>
                        </div>
                        <div class="text-amber-600 dark:text-amber-400 font-semibold pl-2 flex justify-between">
                            <span>[K] Akum. Penyusutan</span>
                            <span>+Akumulasi</span>
                        </div>
                    </div>
                </div>

                <!-- 3. PELEPASAN / PENJUALAN ASET -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-1.5 font-bold text-gray-900 dark:text-white text-xs">
                        <span class="w-5 h-5 rounded-full bg-rose-100 dark:bg-rose-900/50 text-rose-600 dark:text-rose-300 font-bold text-[11px] flex items-center justify-center">3</span>
                        <span>Fase Pelepasan (Disposal)</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px]">
                        Saat aset dijual atau dihapusbukukan karena rusak total:
                    </p>
                    <div class="bg-gray-100 dark:bg-gray-900 p-2 rounded font-mono text-[10px] space-y-0.5 border border-gray-200 dark:border-gray-800">
                        <div class="text-blue-600 dark:text-blue-400 font-semibold flex justify-between">
                            <span>[D] Kas / Bank</span>
                            <span>+Harga Jual</span>
                        </div>
                        <div class="text-blue-600 dark:text-blue-400 font-semibold flex justify-between">
                            <span>[D] Akum. Penyusutan</span>
                            <span>(Eliminasi)</span>
                        </div>
                        <div class="text-rose-600 dark:text-rose-400 font-semibold pl-2 flex justify-between">
                            <span>[K] Akun Aset Tetap</span>
                            <span>(Eliminasi Pokok)</span>
                        </div>
                        <div class="text-purple-600 dark:text-purple-400 italic pt-1 border-t border-gray-200 dark:border-gray-700">
                            &bull; Selisih &gt; 0: [K] Laba Pelepasan<br>
                            &bull; Selisih &lt; 0: [D] Rugi Pelepasan
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Aset Migrasi & Proteksi Gapless Anti-Fraud -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-indigo-500" /> Aset Migrasi & Proteksi Penomoran Gapless
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                        <RefreshCcw :size="14" /> Penanganan Aset Migrasi (Saldo Awal Lampau)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Jika memasukkan aset yang dibeli sebelum menggunakan ERP ini, centang opsi <b>Aset Hasil Migrasi</b> (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">is_migrated = true</code>):
                    </p>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside text-[11px]">
                        <li><strong>Tidak membuat jurnal kas ganda</strong> karena saldo kas telah dicatat di neraca awal.</li>
                        <li>Menginput nilai akumulasi penyusutan yang telah berjalan di pembukuan lama.</li>
                        <li>Nilai Buku Awal = <code>Harga Beli - Akumulasi Penyusutan Terinput</code>.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5">
                        <Lock :size="14" /> Penomoran Gapless & Gembok Audit (Anti-Fraud)
                    </h6>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside text-[11px]">
                        <li><b>Format Gapless:</b> Menggunakan kode <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">FA-YYMM-0001</code> tanpa lompatan nomor. Pembatalan aset ditandai <code>cancelled</code> dengan audit log lengkap.</li>
                        <li><b>Proteksi Riwayat:</b> Aset yang sudah disusutkan dilarang diubah demi konsistensi neraca lampau.</li>
                        <li><b>Gembok Tutup Buku:</b> Transaksi pada periode buku tertutup terkunci otomatis.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 6. Alert / Tips Cerdas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Kepatuhan Pemetaan Akun:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Pastikan akun kontra aset akumulasi penyusutan memiliki saldo normal <b>Kredit</b> dan akun beban depresiasi memiliki saldo normal <b>Debit</b> pada Bagan Akun (Chart of Accounts). Kesalahan konfigurasi akun akan mengakibatkan ketidakseimbangan Laporan Neraca dan Laba Rugi.
            </p>
        </div>

    </div>
</template>
