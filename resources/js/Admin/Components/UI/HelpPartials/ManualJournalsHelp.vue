<script setup>
import { 
    NotebookPen, 
    Scale, 
    AlertTriangle, 
    ShieldCheck, 
    Lock, 
    Layers, 
    CheckCircle2, 
    SlidersHorizontal, 
    RefreshCcw, 
    FileText,
    FileSpreadsheet, 
    Ban, 
    ArrowRightLeft, 
    DollarSign, 
    Calendar,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <NotebookPen :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Jurnal Umum Manual (Manual Journals)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Pintu masuk entri akuntansi tingkat lanjut untuk membukukan transaksi non-standar: saldo awal buku besar, beban akrual, amortisasi dibayar dimuka, koreksi audit, dan jurnal penyesuaian akhir periode.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Jurnal Memorial Manual
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Entri Jurnal Ganda Bebas (Double-Entry)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Formulir pencatatan jurnal compound multi-baris debit dan kredit yang menghubungkan sembarang akun COA aktif tanpa terikat formulir transaksi operasional spesifik.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Fleksibilitas Penyesuaian Akuntansi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memfasilitasi penyesuaian saldo awal, amortisasi asuransi/sewa dibayar dimuka, pengakuan bunga bank, dan koreksi reklasifikasi saldo antar-akun.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akses Khusus Akuntan Berwenang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dibatasi sangat ketat untuk pengguna dengan hak akses <code>create-manual-journals</code> guna mencegah manipulasi saldo buku besar secara ilegal.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tanggal Efektif dalam Buku Terbuka</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat dibukukan pada tanggal efektif kapan pun asalkan periode buku pada tanggal tersebut belum ditutup melalui modul Gembok Tutup Buku.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Buku Besar & Jejak Audit Finansial</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap posting jurnal manual langsung mengalir ke Buku Besar (General Ledger) lengkap dengan nomor referensi unik berformat <code>JM/YYYYMM/XXXX</code>.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Keseimbangan Fisika Debit == Kredit</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Total nominal Debit wajib tepat sama dengan total Kredit. Jika terdeteksi selisih angka sekecil apapun, tombol simpan akan ditolak oleh sistem.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Aturan Ketat Jurnal Manual (Double-Entry Engine) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Scale :size="14" class="text-teal-500" /> Aturan Ketat Jurnal Manual (Double-Entry Engine)
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" /> Minimal 2 Baris Entri
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Setiap dokumen jurnal harus melibatkan sekurang-kurangnya 1 baris sisi Debit dan 1 baris sisi Kredit.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" /> Eksklusivitas Sisi Kolom
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Satu baris akun hanya boleh diisi nominal Debit <i>atau</i> Kredit. Baris yang memiliki kedua nilai sekaligus akan ditolak.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" /> Keseimbangan Absolut
                    </span>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Total nominal Debit wajib tepat sama dengan Kredit dengan toleransi 2 desimal (<code>Debit === Kredit</code>).
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Kondisi Gembok Dokumen Jurnal (Locked Status) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Lock :size="14" class="text-teal-500" /> Kondisi Gembok Dokumen Jurnal (Locked Status)
            </h5>

            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                <div class="space-y-2 text-xs">
                    <div class="flex items-start gap-2">
                        <Lock :size="14" class="text-rose-500 shrink-0 mt-0.5" />
                        <div>
                            <b class="text-gray-900 dark:text-white">1. Periode Buku Telah Ditutup:</b>
                            <p class="text-gray-500 dark:text-gray-400 text-[11px]">Tanggal jurnal berada pada periode akuntansi yang telah dikunci melalui Tutup Buku.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <Lock :size="14" class="text-blue-500 shrink-0 mt-0.5" />
                        <div>
                            <b class="text-gray-900 dark:text-white">2. Terkunci Rekonsiliasi Bank:</b>
                            <p class="text-gray-500 dark:text-gray-400 text-[11px]">Baris transaksi kas/bank pada jurnal ini telah diverifikasi dalam rekonsiliasi koran bank.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2">
                        <Lock :size="14" class="text-purple-500 shrink-0 mt-0.5" />
                        <div>
                            <b class="text-gray-900 dark:text-white">3. Jurnal Otomatis Sistem:</b>
                            <p class="text-gray-500 dark:text-gray-400 text-[11px]">Jurnal hasil generate otomatis modul transaksi operasional tidak dapat diedit via jurnal manual.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Larangan Menggunakan Jurnal Manual untuk Pembelian/Penjualan Stok</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Dilarang membukukan pembelian barang dagangan atau penjualan barang jadi menggunakan Jurnal Manual, karena modul ini <b>tidak memotong kartu stok gudang dan tidak menghitung HPP otomatis</b>. Gunakan modul Purchase Order (PO) atau Sales Order (SO)/Invoice agar kartu persediaan dan harga pokok penjualan tetap sinkron.
            </p>
        </div>

    </div>
</template>
