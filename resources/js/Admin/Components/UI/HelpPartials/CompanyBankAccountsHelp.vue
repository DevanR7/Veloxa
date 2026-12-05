<script setup>
import { 
    Landmark, 
    HelpCircle, 
    Building2, 
    BookOpen, 
    CreditCard, 
    ShoppingCart, 
    FileText, 
    Eye, 
    Globe, 
    CheckCircle2, 
    ShieldCheck, 
    AlertTriangle, 
    Layers, 
    QrCode,
    SlidersHorizontal,
    History
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Landmark :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Rekening Bank Perusahaan (Company Bank Accounts)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Pusat administrasi nomor rekening perbankan resmi ERP Trois Dinamika Sentosa. Mengatur rekening penampung transfer kas masuk dari klien, pengeluaran kas keluar untuk supplier, penautan akun buku besar <strong>Chart of Accounts (COA)</strong>, gambar QRIS statis, hingga kontrol visibilitas multi-kanal pada lembar Invoice, PO, PDF, dan Portal Klien B2B.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Rekening Bank Perusahaan
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Master Rekening Penampung Kas & Bank</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Entitas finansial yang menyimpan nama bank (BCA, Mandiri, BNI, BRI, dll), nomor rekening resmi atas nama PT/CV, nama pemilik rekening, cabang penugasan, dan barcode QRIS.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Keamanan Transfer & Integrasi Buku Besar</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah penipuan nomor rekening palsu oleh oknum tidak bertanggung jawab, mempermudah rekonsiliasi mutasi rekening koran, serta mengikat langsung transaksi ke buku besar COA.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otoritas Finance & Manajer Akuntansi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh divisi Keuangan (Finance) dengan izin <code>view-bank-accounts</code> dan <code>manage-bank-accounts</code>. Data yang diaktifkan dapat dilihat oleh klien di invoice atau kasir saat penagihan.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Setup Rekening Baru & Pergantian Rekening</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Didaftarkan saat ada pembukaan giro baru di bank mitra, penambahan cabang baru dengan rekening kas daerah, atau pembaruan kode QRIS pembayaran instan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Konfigurasi > Rekening Bank</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/velx/company-bank-accounts</code> dan otomatis ditarik ke modul Invoice, Purchase Order, Kliring Pembayaran, serta Rekonsiliasi Bank.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Penautan COA & Konfigurasi Kanal Visibilitas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin mengisi informasi bank, menautkannya ke akun Chart of Accounts (misal: <code>1102 - Bank BCA</code>), mengunggah gambar QRIS, dan memilih di dokumen mana saja rekening tersebut boleh dicetak.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Integrasi COA & Matriks Visibilitas -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-teal-500" /> Fitur Finansial & Matriks Visibilitas Dokumen
            </h5>

            <!-- Integrasi COA -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2.5">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <BookOpen :size="16" class="text-teal-500" />
                    <span>Integrasi Akuntansi: Penautan Akun Buku Besar (COA Linkage)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Setiap rekening bank wajib ditautkan ke satu akun spesifik pada <strong>Chart of Accounts (COA)</strong> berkategori Aset Lancar / Kas & Bank (misal: <code>1102 - Bank BCA Giro</code> atau <code>1103 - Bank Mandiri Operasional</code>). Ketika ada pelunasan piutang klien atau pembayaran biaya yang melalui rekening ini, sistem otomatis membuat jurnal:
                </p>
                <div class="p-2.5 bg-gray-50 dark:bg-gray-900/60 rounded-lg border border-gray-200 dark:border-gray-700 font-mono text-[11px] space-y-1">
                    <div class="text-emerald-700 dark:text-emerald-400 font-bold">[DEBIT] &nbsp; 1102 - Bank BCA Giro (Rekening Tertaut)</div>
                    <div class="text-blue-700 dark:text-blue-400 font-bold ml-4">[KREDIT] 1104 - Piutang Usaha (AR)</div>
                </div>
            </div>

            <!-- Matriks Visibilitas 5 Kanal -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <SlidersHorizontal :size="16" class="text-indigo-500" />
                    <span>Matriks Visibilitas Multi-Kanal (Channel Visibility Flags)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Anda dapat mengatur fleksibilitas di mana saja nomor rekening ini ditampilkan kepada publik atau pihak ketiga:
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 flex items-start gap-2">
                        <CreditCard :size="16" class="text-blue-500 shrink-0 mt-0.5" />
                        <div>
                            <strong class="text-gray-900 dark:text-gray-100 block">Faktur Penjualan (Invoice):</strong>
                            <span class="text-gray-500 dark:text-gray-400">Dicantumkan pada instruksi pembayaran bagian bawah lembar tagihan ke klien.</span>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 flex items-start gap-2">
                        <ShoppingCart :size="16" class="text-purple-500 shrink-0 mt-0.5" />
                        <div>
                            <strong class="text-gray-900 dark:text-gray-100 block">Purchase Order (PO):</strong>
                            <span class="text-gray-500 dark:text-gray-400">Didaftarkan sebagai rekening pengirim resmi pada formulir pesanan pembelian ke supplier.</span>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 flex items-start gap-2">
                        <FileText :size="16" class="text-orange-500 shrink-0 mt-0.5" />
                        <div>
                            <strong class="text-gray-900 dark:text-gray-100 block">Dokumen PDF Ekspor:</strong>
                            <span class="text-gray-500 dark:text-gray-400">Ikut dicetak saat dokumen penawaran harga atau kwitansi diunduh menjadi berkas PDF.</span>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 flex items-start gap-2">
                        <Eye :size="16" class="text-emerald-500 shrink-0 mt-0.5" />
                        <div>
                            <strong class="text-gray-900 dark:text-gray-100 block">Portal Mandiri Klien (B2B):</strong>
                            <span class="text-gray-500 dark:text-gray-400">Muncul sebagai opsi tujuan transfer saat klien login mandiri untuk membayar tagihannya.</span>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-150 dark:border-gray-700/60 flex items-start gap-2 sm:col-span-2">
                        <Globe :size="16" class="text-sky-500 shrink-0 mt-0.5" />
                        <div>
                            <strong class="text-gray-900 dark:text-gray-100 block">Website Publik & E-Commerce:</strong>
                            <span class="text-gray-500 dark:text-gray-400">Tersedia pada halaman checkout katalog online untuk pemesanan umum.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Proteksi Audit & Integritas Rekening -->
        <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/80 rounded-xl p-4 space-y-2">
            <h5 class="font-bold text-amber-900 dark:text-amber-300 text-xs flex items-center gap-1.5">
                <ShieldCheck :size="16" class="text-amber-600 shrink-0" />
                Proteksi Penghapusan & Integritas Jejak Transaksi (Immunity Guard)
            </h5>
            <p class="text-amber-800 dark:text-amber-200 text-xs leading-relaxed">
                Untuk melindungi validitas pembukuan keuangan, <strong>rekening yang sudah pernah digunakan dalam transaksi kliring pembayaran atau penjurnalan akuntansi otomatis dikunci dari Hapus Permanen (Force Delete)</strong>. Jika rekening bank sudah tidak digunakan lagi (misal: rekening bank telah ditutup), Anda cukup mengubah statusnya menjadi <strong>Nonaktif</strong> atau memindahkannya ke <strong>Arsip (Trash)</strong> agar tidak muncul lagi pada pilihan transaksi baru tanpa merusak histori transaksi lampau.
            </p>
        </div>

    </div>
</template>
