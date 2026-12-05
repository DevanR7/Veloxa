<script setup>
import { 
    Receipt, 
    HelpCircle, 
    ArrowUpRight, 
    ArrowDownRight, 
    ShieldCheck, 
    CheckCircle2, 
    FileText, 
    AlertTriangle, 
    Calculator,
    Landmark,
    FileSpreadsheet,
    Scale
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Receipt :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                    Modul Tarif & Manajemen Pajak (Taxes)
                </h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Pusat konfigurasi regulasi perpajakan sistem ERP Trois Dinamika Sentosa. Mengatur tarif Pajak Pertambahan Nilai (PPN) dan Pajak Penghasilan potong pungut (Withholding Tax PPh 21, 23, 4 ayat 2) yang terhubung secara otomatis ke modul Faktur Penjualan (Invoice), Tagihan Pembelian (Purchase Order), dan integrasi e-Faktur DJP.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analysis Section -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis Konseptual 5W + 1H — Pajak di ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Konfigurasi Tarif Pajak & Karakteristiknya</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Entitas master penentu besaran persentase tarif pajak dan sifat perilakunya: apakah bersifat <strong>menambah beban tagihan</strong> (PPN) atau <strong>memotong uang kas yang ditransfer</strong> (Withholding Tax PPh).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kepatuhan UU Perpajakan & Presisi Kas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memastikan perhitungan DPP, PPN, dan PPh selalu akurat sesuai undang-undang (UU HPP), mencegah selisih mutasi rekening bank kasir, serta memvalidasi penerbitan Faktur Pajak & Bukti Potong.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staff Finance, Tax Officer & Auditor</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi oleh Administrator atau Tax Officer. Digunakan otomatis oleh Tim Sales saat menerbitkan Invoice dan Tim Purchasing saat membuat Purchase Order ke supplier/vendor.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Saat Transaksi Kena Pajak Terbit</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterapkan setiap kali membuat Quotation, Sales Order, Invoice, atau Purchase Order. Jika ada penyesuaian tarif nasional (misal tarif PPN berubah dari 11% ke 12%), cukup diperbarui di menu ini.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Alur Invoice, Purchase Order & e-Faktur</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Muncul di pilihan dropdown pajak dokumen penjualan dan pembelian, modul ekspor e-Faktur DJP, serta pembukuan jurnal otomatis di Bagan Akun (Chart of Accounts).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otomasi Perhitungan Delta Engine</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mengalikan tarif persentase dengan DPP. Nilai PPN langsung menambah total tagihan, sedangkan nilai Withholding Tax memotong kewajiban transfer kas dan mewajibkan Bukti Potong.
                    </p>
                </div>
            </div>
        </div>

        <!-- Section: Perbedaan Pungut vs Tidak Pungut (Withholding Tax) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Scale :size="15" class="text-skybrand-600 dark:text-skybrand-400" />
                Perbedaan Logika: Pajak Reguler vs Withholding Tax (Pajak Potong Pungut)
            </h5>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <!-- Pajak Reguler -->
                <div class="p-4 bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60 rounded-xl space-y-2">
                    <div class="flex items-center gap-2 font-bold text-sky-900 dark:text-sky-300 text-xs">
                        <ArrowUpRight :size="16" class="text-sky-600 dark:text-sky-400 shrink-0" />
                        <span>1. Pajak Reguler / Penambah Tagihan (PPN)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-700 dark:text-gray-300">
                        Checkbox <strong>"Withholding Tax" TIDAK Dicentang</strong>. Nilai pajak bersifat menaikkan tagihan yang harus dibayarkan pelanggan kepada perusahaan kita.
                    </p>
                    <div class="bg-white/80 dark:bg-gray-900/70 p-2.5 rounded-lg border border-sky-150 dark:border-sky-900/40 space-y-1">
                        <span class="text-[10px] font-bold text-sky-800 dark:text-sky-300 uppercase">Rumus Kalkulasi:</span>
                        <div class="font-mono text-xs text-sky-900 dark:text-sky-200 font-bold">
                            Total Tagihan = DPP (Subtotal) + PPN
                        </div>
                        <p class="text-[10.5px] text-gray-500 dark:text-gray-400 mt-1">
                            <em>Contoh:</em> Barang Rp 10.000.000 + PPN 12% (Rp 1.200.000) = Pembeli membayar penuh <strong>Rp 11.200.000</strong> ke rekening kita. Perusahaan yang menyetor Rp 1.200.000 ke kas negara via modul <strong>e-Faktur</strong>.
                        </p>
                    </div>
                </div>

                <!-- Withholding Tax -->
                <div class="p-4 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-xl space-y-2">
                    <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-300 text-xs">
                        <ArrowDownRight :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                        <span>2. Withholding Tax / Pajak Potong Pungut (PPh)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-700 dark:text-gray-300">
                        Checkbox <strong>"Withholding Tax" WAJIB Dicentang</strong>. Nilai pajak dipotong langsung dari kas pembayaran. Pihak pembayar tagihan berkewajiban menyetor potongan tersebut ke kas negara.
                    </p>
                    <div class="bg-white/80 dark:bg-gray-900/70 p-2.5 rounded-lg border border-amber-150 dark:border-amber-900/40 space-y-1">
                        <span class="text-[10px] font-bold text-amber-800 dark:text-amber-300 uppercase">Rumus Transfer Kas:</span>
                        <div class="font-mono text-xs text-amber-900 dark:text-amber-200 font-bold">
                            Kas Ditransfer = Total Tagihan - Potongan PPh
                        </div>
                        <p class="text-[10.5px] text-gray-500 dark:text-gray-400 mt-1">
                            <em>Contoh:</em> Jasa vendor Rp 10.000.000 dipotong PPh 23 (2% = Rp 200.000). Uang kas yang kita transfer hanya <strong>Rp 9.800.000</strong>. Selisih Rp 200.000 disetor ke kas negara disertai penerbitan <strong>Bukti Potong (Bupot)</strong> resmi.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Ensiklopedia 4 Jenis Pajak di Indonesia -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Landmark :size="15" class="text-indigo-600 dark:text-indigo-400" />
                Ensiklopedia 4 Jenis Pajak di Sistem ERP
            </h5>

            <div class="space-y-2.5">
                <!-- 1. PPN -->
                <div class="p-3.5 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            <h6 class="font-bold text-gray-950 dark:text-gray-100 text-xs">PPN (Pajak Pertambahan Nilai)</h6>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-300 uppercase">
                            Non-Withholding • Tarif Umum 11% / 12%
                        </span>
                    </div>
                    <p class="text-[11.5px] text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pajak tidak langsung atas konsumsi Barang Kena Pajak (BKP) atau Jasa Kena Pajak (JKP). Pada modul penjualan (Invoice), nilai PPN otomatis masuk ke perhitungan Faktur Pajak Keluaran di modul e-Faktur. Pada modul pembelian (PO), diakui sebagai PPN Masukan yang dapat dikreditkan.
                    </p>
                </div>

                <!-- 2. PPh 21 -->
                <div class="p-3.5 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <h6 class="font-bold text-gray-950 dark:text-gray-100 text-xs">PPh Pasal 21 (Tenaga Kerja / Perorangan)</h6>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                            Withholding Tax • Potong Upah / Jasa Orang Pribadi
                        </span>
                    </div>
                    <p class="text-[11.5px] text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pajak atas penghasilan berupa upah, honorarium, komisi sales eksternal, atau imbalan jasa tenaga ahli yang diterima oleh <strong>Wajib Pajak Orang Pribadi (WPOP)</strong>. Sistem akan memotong nilai kas yang dibayarkan ke orang pribadi dan mencatat kewajiban setor Bupot 21.
                    </p>
                </div>

                <!-- 3. PPh 23 -->
                <div class="p-3.5 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            <h6 class="font-bold text-gray-950 dark:text-gray-100 text-xs">PPh Pasal 23 (Jasa Badan, Sewa Alat, Royalti)</h6>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                            Withholding Tax • Tarif 2% (Jasa/Sewa) & 15% (Dividen/Bunga)
                        </span>
                    </div>
                    <p class="text-[11.5px] text-gray-600 dark:text-gray-300 leading-relaxed">
                        <strong>Di Invoice Penjualan:</strong> Jika klien adalah pemotong pajak (BUMN, Perusahaan B2B, Instansi), klien memotong 2% dari DPP tagihan kita. Kas yang kita terima berkurang 2%, dan sisa piutang diimbangi dengan Bukti Potong PPh 23 dari klien sebagai kredit pajak di SPT Badan.<br>
                        <strong>Di Purchase Order / Tagihan Vendor:</strong> Perusahaan memotong 2% dari tagihan vendor jasa sebelum mentransfer kas. Perusahaan menyetorkan 2% tersebut ke kas negara atas nama vendor.
                    </p>
                </div>

                <!-- 4. PPh 4 ayat 2 -->
                <div class="p-3.5 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            <h6 class="font-bold text-gray-950 dark:text-gray-100 text-xs">PPh Pasal 4 ayat 2 (PPh Final)</h6>
                        </div>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                            Withholding Tax Final • 10% Sewa Bangunan / Jasa Konstruksi
                        </span>
                    </div>
                    <p class="text-[11.5px] text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pajak yang pengenaannya bersifat <strong>final / rampung</strong> seketika (misal sewa tanah/bangunan kantor 10% atau jasa pelaksana konstruksi). Pajak yang telah dipotong tidak dapat dikreditkan kembali pada SPT Tahunan Badan di akhir tahun buku.
                    </p>
                </div>
            </div>
        </div>

        <!-- Section: Perilaku Otomatis di Dokumen Transaksi (Delta Engine) -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-2.5">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Calculator :size="16" class="text-emerald-600 dark:text-emerald-400" />
                Mekanisme 2 Kolom Pajak di Formulir Transaksi ERP
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Di sistem ERP ini, setiap formulir Invoice Penjualan dan Purchase Order menyediakan <strong>dua kolom pajak terpisah</strong> untuk mencegah kerancuan akuntansi:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-slate-200 dark:border-slate-700">
                    <strong class="text-xs text-skybrand-700 dark:text-skybrand-400 block mb-1">1. Kolom "Pajak Transaksi" (tax_id)</strong>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Memilih tarif PPN. Bertugas menghitung nilai PPN dan <strong>menambah</strong> nilai faktur komersial.
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-slate-200 dark:border-slate-700">
                    <strong class="text-xs text-amber-700 dark:text-amber-400 block mb-1">2. Kolom "Withholding Tax" (withholding_tax_id)</strong>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        Memilih tarif PPh (21/23/4(2)). Bertugas menghitung potongan pajak dan <strong>mengurangi kewajiban transfer kas</strong> riil.
                    </p>
                </div>
            </div>
            <div class="bg-emerald-50/80 dark:bg-emerald-950/30 p-2.5 rounded-lg border border-emerald-200 dark:border-emerald-800/60 text-[11px] text-emerald-900 dark:text-emerald-300">
                <strong>Prinsip Delta Engine:</strong> Saldo pelunasan kas bank dihitung dari <code class="font-bold">Net Obligation = Total Amount - Withholding Tax Amount</code>. Sehingga kasir tidak akan pernah mengalami selisih atau overpayment semu akibat pemotongan PPh.
            </div>
        </div>

        <!-- Section: Integrasi Bagan Akun (Chart of Accounts / COA Linkage) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Network :size="15" class="text-emerald-600 dark:text-emerald-400" />
                Pemetaan Akun Jurnal Otomatis (Chart of Accounts / COA)
            </h5>
            <p class="text-[11.5px] text-gray-600 dark:text-gray-300 leading-relaxed">
                Setiap tarif pajak di sistem ini dapat dihubungkan ke Bagan Akun (<code class="font-bold">chart_of_account_id</code>) agar saat faktur atau purchase order dikonfirmasi, sistem membuat ayat jurnal akuntansi secara otomatis:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-gray-200 dark:border-gray-700 space-y-1">
                    <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase">Pajak Penjualan (Keluaran)</span>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        <strong>PPN Keluaran:</strong> Dikaitkan ke akun Kewajiban Lancar <code class="font-bold">2101 - Hutang Pajak PPN</code>.<br>
                        <strong>PPh 23 Dipotong Klien:</strong> Dikaitkan ke akun Aset Lancar <code class="font-bold">1106 - Uang Muka PPh 23 (Kredit Pajak)</code>.
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-gray-200 dark:border-gray-700 space-y-1">
                    <span class="text-[10px] font-bold text-blue-700 dark:text-blue-400 uppercase">Pajak Pembelian (Masukan & Potongan)</span>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300">
                        <strong>PPN Masukan:</strong> Dikaitkan ke akun Aset Lancar <code class="font-bold">1105 - Pajak Dibayar Dimuka PPN</code>.<br>
                        <strong>PPh 23 Dipotong ke Vendor:</strong> Dikaitkan ke akun Kewajiban Lancar <code class="font-bold">2102 - Hutang PPh 23</code>.
                    </p>
                </div>
            </div>
        </div>

        <!-- Section: Proteksi Kepatuhan Audit & canBeForceDeleted -->
        <div class="p-4 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-xl space-y-2.5">
            <div class="flex items-center gap-2">
                <ShieldCheck :size="18" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <h5 class="font-bold text-amber-900 dark:text-amber-200 text-xs">
                    Kebijakan Proteksi Audit: Hapus Permanen vs Tab Arsip (canBeForceDeleted)
                </h5>
            </div>
            <p class="text-[11px] text-amber-900 dark:text-amber-300 leading-relaxed">
                Sebelum mengizinkan tindakan <strong>Hapus Permanen (Force Delete)</strong>, model sistem menjalankan audit mendalam pada fungsi <code class="font-bold">canBeForceDeleted()</code>:
            </p>
            <div class="bg-white/80 dark:bg-gray-900/70 p-2.5 rounded-lg border border-amber-200 dark:border-amber-900/40 text-[10.5px] text-gray-700 dark:text-gray-300 space-y-1">
                <div>• Memeriksa relasi pivot <code class="font-mono">invoice_tax</code>, direct invoices (<code class="font-mono">tax_id</code>), dan withholding invoices (<code class="font-mono">withholding_tax_id</code>).</div>
                <div>• Memeriksa relasi direct PO (<code class="font-mono">tax_id</code>) dan withholding PO (<code class="font-mono">withholding_tax_id</code>).</div>
                <div class="text-red-600 dark:text-red-400 font-bold pt-1">
                    Jika total riwayat transaksi > 0, tarif pajak DIKUNCI PERMANEN dan tidak dapat dimusnahkan. Pengguna hanya diperbolehkan memindahkannya ke tab "Arsip (Nonaktif)" demi menjaga keabsahan pelaporan SPT Masa/Tahunan dan e-Faktur DJP.
                </div>
            </div>
        </div>

    </div>
</template>
