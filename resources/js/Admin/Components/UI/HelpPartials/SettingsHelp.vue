<script setup>
import { 
    Settings, 
    HelpCircle, 
    Building2, 
    FileText, 
    BookOpen, 
    AlertTriangle, 
    CheckCircle2, 
    ShieldAlert, 
    Hash, 
    Scale, 
    Layers, 
    Coins, 
    ArrowRightLeft, 
    FileSpreadsheet,
    ShieldCheck
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-red-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Settings :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-red-950 dark:text-red-200">
                    Modul Profil Perusahaan & Konfigurasi Sistem (Company Settings)
                </h4>
                <p class="text-xs text-red-800 dark:text-red-300 mt-1 leading-relaxed">
                    Pusat kendali parameter fundamental ERP Trois Dinamika Sentosa. Mengatur identitas legal perusahaan pada kop dokumen resmi cetak/PDF, standardisasi kode awalan (<em>prefix</em>) penomoran otomatis puluhan jenis dokumen transaksi, serta arsitektur sakral <strong>Pemetaan Akun Default (COA Mapping Engine)</strong> yang menjadi otak otomasi penjurnalan buku besar akuntansi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-red-500" /> Analisis Konseptual 5W + 1H — Konfigurasi Inti ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Bilik Konfigurasi Pusat & Otak Penjurnalan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Repositori terpusat penyimpan entitas profil legal entitas bisnis, konfigurasi urutan penomoran transaksi, dan matriks pemetaan akun akuntansi yang menggerakkan logika pembukuan otomatis sistem.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Standardisasi Identitas & Presisi Akuntansi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah perbedaan format cetak faktur antar divisi, menjamin dokumen transaksi tidak tertukar, dan memastikan seluruh mutasi logistik/kas otomatis tercatat ke pos debit/kredit yang presisi tanpa input manual.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akses Eksklusif Administrator & Chief Accountant</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Hanya level Direksi, <em>Executive Administrator</em>, atau <em>Chief Accountant</em> yang diizinkan mengubah pengaturan ini. Staf operasional biasa dilarang keras mengakses menu ini guna mencegah distorsi neraca keuangan.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Setup Awal & Pembaruan Legalitas Korporat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi wajib sebelum sistem go-live pertama kali, serta diperbarui saat ada pemindahan alamat kantor, pergantian pimpinan, pembaruan NPWP, atau reorganisasi bagan akun (COA) resmi.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Konfigurasi > Profil Perusahaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/velx/settings</code>. Parameter yang disimpan di tabel <code>settings</code> ini dibaca oleh lebih dari 50 modul transaksi di seluruh markas cabang dan kantor pusat.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sinkronisasi Dinamis & Validasi Database</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Data disimpan dalam pasangan <em>key-value</em> yang di-cache di memori aplikasi, sehingga setiap pembuatan faktur baru langsung menarik kode prefix terbaru dan akun COA penampung secara instan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Tiga Pilar Konfigurasi Inti -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-red-500" /> Tiga Pilar Utama Konfigurasi Sistem ERP
            </h5>

            <!-- Pilar 1: Profil Legalitas Perusahaan -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Building2 :size="16" class="text-blue-500" />
                    <span>Pilar 1: Profil Legalitas & Kop Surat Resmi (Company Identity)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Setiap transaksi cetak (Invoice, Surat Jalan, PO, Quotation) menyerap data legalitas dari kartu profil ini. Pastikan data berikut terisi dengan benar:
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1 text-xs">
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60">
                        <strong class="text-gray-900 dark:text-gray-100 block mb-0.5">Nama Resmi & Direktur:</strong>
                        <span class="text-gray-500 dark:text-gray-400">Dicantumkan sebagai pihak pertama penerbit dokumen dan penandatangan sah stempel korporat.</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60">
                        <strong class="text-gray-900 dark:text-gray-100 block mb-0.5">NPWP Perusahaan (16 Digit):</strong>
                        <span class="text-gray-500 dark:text-gray-400">Digunakan untuk validasi faktur pajak elektronik (e-Faktur DJP) dan pemotongan PPh/PPN transaksi.</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60">
                        <strong class="text-gray-900 dark:text-gray-100 block mb-0.5">Kontak & Email Korespondensi:</strong>
                        <span class="text-gray-500 dark:text-gray-400">Muncul pada header kop surat sebagai kontak resmi layanan purna jual atau penagihan keuangan.</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60">
                        <strong class="text-gray-900 dark:text-gray-100 block mb-0.5">Alamat Domisili Lengkap:</strong>
                        <span class="text-gray-500 dark:text-gray-400">Menentukan alamat pabrik / kantor pusat pada Surat Jalan dan alamat korespondensi penagihan.</span>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 sm:col-span-2">
                        <strong class="text-gray-900 dark:text-gray-100 block mb-0.5">Aset Visual Dual-Mode & Smart Fallback:</strong>
                        <span class="text-gray-500 dark:text-gray-400">Mendukung dua mode logo: <strong>Logo Icon (1:1)</strong> untuk favicon tab browser dan sidebar ringkas, serta <strong>Logo Utama (Horizontal)</strong> untuk banner login, kop faktur PDF, website publik, dan email notifikasi. Sistem otomatis beralih ke logo bawaan TDS jika logo kustom belum diunggah (Zero Broken Image).</span>
                    </div>
                </div>
            </div>

            <!-- Pilar 2: Standardisasi Prefix Penomoran Dokumen -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Hash :size="16" class="text-indigo-500" />
                    <span>Pilar 2: Standardisasi Prefix & Anatomi Penomoran Dokumen Otomatis</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Sistem mengimplementasikan generator penomoran dinamis anti-duplikasi dengan pola standar:
                </p>
                <div class="p-3 bg-indigo-50/60 dark:bg-indigo-950/30 rounded-lg border border-indigo-200 dark:border-indigo-800/60 font-mono text-center text-xs font-bold text-indigo-900 dark:text-indigo-300">
                    [PREFIX] / [KODE_CABANG] / [TAHUN_BULAN] / [NOMOR_URUT_5_DIGIT]
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-1">
                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 text-center">
                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">INV</span>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400">Faktur Penjualan</span>
                    </div>
                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 text-center">
                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">SO</span>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400">Order Penjualan</span>
                    </div>
                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 text-center">
                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">PO</span>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400">Pesanan Pembelian</span>
                    </div>
                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 text-center">
                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">SJ / DO</span>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400">Surat Jalan Kirim</span>
                    </div>
                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 text-center">
                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">GRN</span>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400">Penerimaan Barang</span>
                    </div>
                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 text-center">
                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">SQ</span>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400">Penawaran Harga</span>
                    </div>
                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 text-center">
                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">EXP</span>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400">Beban Operasional</span>
                    </div>
                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 text-center">
                        <span class="font-bold text-gray-800 dark:text-gray-200 block text-xs">BOM / MPO</span>
                        <span class="text-[10px] text-gray-500 dark:text-gray-400">Produksi Pabrik</span>
                    </div>
                </div>
            </div>

            <!-- Pilar 3: Arsitektur Sakral Pemetaan Akun Default (COA Mapping Engine) -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Scale :size="16" class="text-emerald-500" />
                    <span>Pilar 3: Arsitektur Sakral Pemetaan Akun Default (COA Mapping Engine)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Setiap kali transaksi operasional terjadi, mesin akuntansi ERP otomatis membuat jurnal debit/kredit berpatokan pada akun yang ditunjuk di sini:
                </p>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[11px] border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                        <thead class="bg-gray-100 dark:bg-gray-900/80 text-gray-700 dark:text-gray-300 font-bold border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="p-2.5">Parameter Akun ERP</th>
                                <th class="p-2.5">Posisi Default</th>
                                <th class="p-2.5">Peran Transaksi Otomatis</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-150 dark:divide-gray-700/60 font-mono">
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/40">
                                <td class="p-2.5 font-sans font-bold text-gray-900 dark:text-white">Piutang Usaha (AR)</td>
                                <td class="p-2.5 text-blue-600 dark:text-blue-400 font-bold">DEBIT</td>
                                <td class="p-2.5 font-sans text-gray-600 dark:text-gray-300">Dicatat saat Faktur Penjualan (Invoice) diterbitkan kepada klien secara tempo.</td>
                            </tr>
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/40">
                                <td class="p-2.5 font-sans font-bold text-gray-900 dark:text-white">Hutang Usaha (AP)</td>
                                <td class="p-2.5 text-rose-600 dark:text-rose-400 font-bold">KREDIT</td>
                                <td class="p-2.5 font-sans text-gray-600 dark:text-gray-300">Dicatat saat Purchase Order disetujui atau tagihan supplier diterima.</td>
                            </tr>
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/40">
                                <td class="p-2.5 font-sans font-bold text-gray-900 dark:text-white">Persediaan Barang (Inventory)</td>
                                <td class="p-2.5 text-emerald-600 dark:text-emerald-400 font-bold">DEBIT / KREDIT</td>
                                <td class="p-2.5 font-sans text-gray-600 dark:text-gray-300">Menampung saldo aset fisik barang (Debit saat GRN masuk, Kredit saat barang terkirim).</td>
                            </tr>
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/40">
                                <td class="p-2.5 font-sans font-bold text-gray-900 dark:text-white">Pendapatan Penjualan (Sales)</td>
                                <td class="p-2.5 text-rose-600 dark:text-rose-400 font-bold">KREDIT</td>
                                <td class="p-2.5 font-sans text-gray-600 dark:text-gray-300">Mencatat omzet kotor penjualan saat faktur diterbitkan.</td>
                            </tr>
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/40">
                                <td class="p-2.5 font-sans font-bold text-gray-900 dark:text-white">Harga Pokok Penjualan (COGS)</td>
                                <td class="p-2.5 text-blue-600 dark:text-blue-400 font-bold">DEBIT</td>
                                <td class="p-2.5 font-sans text-gray-600 dark:text-gray-300">Mengakui beban modal pokok barang yang berhasil dikirimkan ke pelanggan.</td>
                            </tr>
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/40">
                                <td class="p-2.5 font-sans font-bold text-gray-900 dark:text-white">Laba Ditahan (Retained Earnings)</td>
                                <td class="p-2.5 text-purple-600 dark:text-purple-400 font-bold">EKUITAS</td>
                                <td class="p-2.5 font-sans text-gray-600 dark:text-gray-300">Menyerap saldo laba/rugi bersih akumulatif saat ritual Tutup Buku Tahunan.</td>
                            </tr>
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/40">
                                <td class="p-2.5 font-sans font-bold text-gray-900 dark:text-white">Selisih Pembulatan (Rounding)</td>
                                <td class="p-2.5 text-amber-600 dark:text-amber-400 font-bold">BIAYA / PENDAPATAN</td>
                                <td class="p-2.5 font-sans text-gray-600 dark:text-gray-300">Menyeimbangkan selisih pecahan desimal minor pada kliring pembayaran kasir/bank.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- 4. High Risk Alert -->
        <div class="bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/80 rounded-xl p-4 space-y-2">
            <h5 class="font-bold text-red-900 dark:text-red-300 text-xs flex items-center gap-1.5">
                <AlertTriangle :size="16" class="text-red-600 shrink-0" />
                Peringatan Integritas Akuntansi & Proteksi Audit (Tingkat Tinggi)
            </h5>
            <p class="text-red-800 dark:text-red-200 text-xs leading-relaxed">
                <strong>Dilarang keras mengganti akun default COA di tengah tahun buku yang sedang aktif berjalan.</strong> Mengubah penunjukan akun (misal: mengganti akun Persediaan atau AR ke nomor akun baru) akan memecah alur pelaporan buku besar, merusak laporan perbandingan histori transaksi lampau, dan membuat Laporan Neraca & Laba Rugi menjadi tidak seimbang (<em>out of balance</em>).
            </p>
        </div>

    </div>
</template>

