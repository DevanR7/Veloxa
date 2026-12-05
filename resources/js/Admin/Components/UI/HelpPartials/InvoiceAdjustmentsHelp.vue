<script setup>
import { 
    SlidersHorizontal, 
    Receipt, 
    Calculator, 
    FileText, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Scale, 
    Clock, 
    Sparkles, 
    ArrowRight, 
    DollarSign, 
    RefreshCcw, 
    Layers, 
    Coins,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <SlidersHorizontal :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Nota Penyesuaian Faktur (Invoice Adjustments / Credit Note)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Mekanisme resmi koreksi nilai tagihan faktur penjualan pasca-terbit di ERP Trois Dinamika Sentosa. Mengakomodasi pemberian diskon susulan, revisi tarif PPN dan ongkos kirim tanpa merusak nomor seri faktur awal, serta mengalihkan kelebihan pembayaran ke Saldo Deposit Klien (Client Ledger) secara otomatis.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Nota Penyesuaian
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Dokumen Koreksi Tagihan Sah (Credit Note)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Nota kredit resmi yang mengubah nominal kewajiban pembayaran suatu faktur tanpa menghapus nomor seri faktur awal demi menjaga kepatuhan perpajakan dan audit fiskal.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Integritas Audit Trail & Anti-Hapus Faktur</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Faktur yang sudah dicetak atau dikirim ke klien dilarang keras dihapus diam-diam. Jika ada salah hitung atau diskon susulan, penyesuaian wajib terdokumentasi formal dengan alasan tertulis.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Finance AR & Billing Controller</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh staf akuntansi piutang atau penagihan berizin Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:create-invoice-adjustments</code>) dan disetujui Finance Manager.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pasca Faktur Terbit & Pra Tutup Buku</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan kapan pun setelah faktur berstatus aktif dan sebelum periode akuntansi bulan berjalan ditutup (Closing Book) agar saldo buku besar tetap presisi.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Buku Pembantu Piutang (Client Ledger)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mengurangi sisa tagihan pada faktur terkait dan secara otomatis mencatatkan mutasi kredit ke <b>Client Ledger</b> (Buku Pembantu Piutang Pelanggan).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Metode Manual vs Terhitung (Auto)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mendukung pemotongan nominal langsung (Manual) untuk kompensasi cepat, atau rekalkulasi ulang seluruh item kuantitas, diskon, dan PPN (Auto).
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Perbandingan Dua Metode Penyesuaian -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Calculator :size="14" class="text-indigo-500" /> Dua Metode Penyesuaian Faktur: Kapan Menggunakan yang Mana?
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                            <SlidersHorizontal :size="14" /> 1. Penyesuaian Manual (Nominal Langsung)
                        </h6>
                        <span class="text-[10px] uppercase font-bold bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 px-2 py-0.5 rounded">Cepat</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Digunakan saat Anda hanya ingin mengurangi total nilai tagihan secara langsung dengan nominal tertentu tanpa mengubah komposisi fisik produk:
                    </p>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside text-[11px]">
                        <li>Kompensasi klaim keterlambatan armada kirim.</li>
                        <li>Diskon promosi susulan yang disepakati belakangan.</li>
                        <li>Pembulatan nominal receh / selisih biaya transfer bank.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-purple-600 dark:text-purple-400 flex items-center gap-1.5">
                            <Calculator :size="14" /> 2. Penyesuaian Terhitung (Auto-Calculation)
                        </h6>
                        <span class="text-[10px] uppercase font-bold bg-purple-100 dark:bg-purple-900/50 text-purple-700 dark:text-purple-300 px-2 py-0.5 rounded">Rekalkulasi</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Digunakan jika terjadi revisi fisik pada isi faktur. Sistem membuka form lengkap dan menghitung ulang seluruh elemen tagihan:
                    </p>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside text-[11px]">
                        <li>Perubahan jumlah unit produk yang terkirim.</li>
                        <li>Penambahan atau pembatalan SKU barang pesanan.</li>
                        <li>Perubahan tarif PPN, PPh, atau biaya ongkos kirim.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Mekanisme Kelebihan Bayar & Deposit Klien -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Coins :size="14" class="text-indigo-500" /> Otomasi Kelebihan Bayar: Alokasi ke Saldo Deposit Klien
            </h5>

            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                    <CheckCircle2 class="text-emerald-500" :size="14" /> Pengalihan Otomatis ke Client Ledger
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Jika faktur yang disesuaikan <strong>sudah terlanjur dibayar lunas atau dibayar sebagian</strong> oleh pembeli, nominal penyesuaian yang melampaui sisa tagihan secara otomatis dikonversi menjadi <b>Saldo Deposit Pelanggan</b> pada tabel <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">client_ledgers</code>. Klien dapat memanfaatkan saldo titipan ini untuk memotong tagihan belanja berikutnya (<em>Credit Balance Offset</em>).
                </p>
            </div>
        </div>

        <!-- 5. Alert / Tips Cerdas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Keamanan Pembatalan (Soft Delete & Rollback):</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Jika sebuah nota penyesuaian dibatalkan oleh supervisor, sistem melakukan <i>Soft Delete</i> berjejak audit dan secara otomatis memulihkan kembali sisa piutang invoice ke nilai semula serta membatalkan saldo deposit pelanggan yang telah terbentuk.
            </p>
        </div>

    </div>
</template>
