<script setup>
import { 
    Users, 
    Building2, 
    CreditCard, 
    Phone, 
    FileText, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Sparkles, 
    ArrowRight, 
    RotateCcw, 
    Truck, 
    Receipt, 
    Wallet,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Building2 :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Direktori Rekanan & Pemasok (Suppliers / Vendors)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Direktori terpusat pangkalan data mitra pemasok barang dagangan dan bahan baku di ERP Trois Dinamika Sentosa. Mengatur identitas hukum legalitas vendor (NPWP), nomor rekening perbankan pencairan hutang (AP Disbursement), pemantauan riwayat harga beli produk, serta arsip data aman lintas cabang.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Manajemen Pemasok
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Profil Rekanan Pengadaan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pangkalan data profil vendor yang menyuplai produk barang dagang, bahan produksi, suku cadang, atau jasa ke perusahaan, mencakup identitas legal, PIC, dan rekening bank.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akurasi Pembayaran & Pajak Masukan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah kesalahan transfer rekening saat pelunasan hutang (AP), memastikan keabsahan faktur pajak masukan via NPWP vendor, dan mengevaluasi keandalan waktu kirim.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Procurement & Staf Keuangan Hutang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh tim purchasing dan staf kasir hutang usaha yang memiliki izin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:view-suppliers</code> dan <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:create-suppliers</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum PO Diterbitkan Pertama Kali</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib didaftarkan sebelum Purchase Order pertama kali dibuat, karena setiap dokumen pengadaan mewajibkan penunjukan mitra relasi pemasok yang valid di sistem.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Lingkup Global Terpusat (Enterprise Wide)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Master data pemasok bersifat lintas cabang sehingga seluruh unit cabang perusahaan dapat melakukan pengadaan dari vendor yang sama dengan perjanjian harga terpadu.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kode Unik & Pemetaan Rekening Bank</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pemasok diberikan kode unik (misal: <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">SUP-001</code>), ditautkan dengan rekening bank tujuan, dan memiliki histori transaksi lengkap.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Fitur Utama Master Pemasok -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <CreditCard :size="14" class="text-teal-500" /> Fitur Utama Pengelolaan Master Pemasok
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CreditCard class="text-teal-500" :size="14" /> Manajemen Rekening Bank Vendor (AP Disbursement)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem menyimpan nama bank, nomor rekening, dan nama pemilik rekening supplier. Data ini otomatis dimuat saat bagian finance memproses pembayaran tagihan PO atau pembayaran massal (Bulk Purchase Payments), mencegah terjadinya salah transfer dana perusahaan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <RotateCcw class="text-emerald-500" :size="14" /> Proteksi Soft-Delete & Riwayat Transaksi
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pemasok yang sudah pernah bertransaksi <strong>tidak akan pernah dihapus permanen</strong> dari database jika diarsipkan (Soft Delete). Seluruh histori faktur pembelian lama, retur, dan kartu hutang masa lampau tetap tersimpan aman dan dapat dipulihkan kapan pun.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Integrasi Produk Terikat -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileText :size="14" class="text-teal-500" /> Katalog Produk & Pemantauan Riwayat Harga
            </h5>
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Pada halaman Detail Pemasok (Show), Anda dapat membuka tab <strong>Daftar Produk</strong> yang disuplai oleh vendor bersangkutan beserta riwayat harga beli terakhir. Hal ini memudahkan divisi pembelian saat melakukan penawaran ulang atau negosiasi kontrak berkala.
                </p>
            </div>
        </div>

        <!-- 5. Alert / Tips Cerdas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Validasi Rekening Bank:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Pastikan nomor rekening bank dan nama penerima terisi valid dan sesuai dengan surat konfirmasi rekening resmi dari pihak rekanan. Ketidaksesuaian nama pemilik rekening dapat menyebabkan penolakan kliring pada sistem transfer antarbank atau risiko transfer salah sasaran.
            </p>
        </div>

    </div>
</template>
