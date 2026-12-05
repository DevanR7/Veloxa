<script setup>
import { 
    CreditCard, 
    Receipt, 
    TrendingDown, 
    Calculator, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Layers, 
    Scale, 
    Lock, 
    Clock, 
    Sparkles, 
    FileText, 
    DollarSign, 
    Percent, 
    Ban,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <CreditCard :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Fasilitas Pinjaman & Kredit Modal Kerja (Loans)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Pusat pengelolaan liabilitas pembiayaan eksternal di ERP Trois Dinamika Sentosa. Mengontrol penerimaan dana fasilitas kredit perbankan/pihak ketiga, rekonsiliasi cicilan bulanan dengan pemecahan otomatis 3-arah antara pelunasan Pokok dan Beban Bunga, pengalihan status Lunas otomatis (Auto-Paid Off), serta proteksi pembatalan berjejak.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Fasilitas Pinjaman
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Liabilitas Pembiayaan Eksternal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Penerimaan suntikan likuiditas modal kerja dari lembaga keuangan yang wajib dikembalikan bersama kompensasi imbal jasa (bunga kredit) berdasarkan jadwal tempo cicilan yang telah disepakati.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemisahan Pokok Hutang vs Beban Bunga</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah tercampurnya pembayaran pokok hutang dengan bunga bank. Pokok hutang menurunkan liabilitas di Neraca, sedangkan bunga adalah beban pengurang laba di Laporan Laba Rugi.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Treasury, CFO & Lembaga Keuangan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh Manajer Keuangan / Treasury bersama lembaga perbankan mitra (BRI, Mandiri, BCA, dll.) dengan hak izin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">manage-loans</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencairan Akad & Jadwal Angsuran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dicatat saat kredit resmi cair ke rekening korporasi, lalu pembayaran diangsur secara periodik setiap tanggal jatuh tempo cicilan bulanan hingga sisa pokok menjadi nol rupiah.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Alokasi Entitas Cabang Pemanfaat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Fasilitas pinjaman dicatat spesifik per unit cabang atau kantor pusat guna memastikan beban bunga dialokasikan akurat ke unit pemanfaat dana pinjaman terkait.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mekanisme Splitting Jurnal 3-Arah</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem memecah entri jurnal secara otomatis: debit ke akun liabilitas (mengurangi pokok), debit ke akun beban bunga, dan kredit tunggal ke akun kas/bank pembayar.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Anatomi Pemecahan Jurnal Cicilan Bulanan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Calculator :size="14" class="text-blue-500" /> Anatomi Pemecahan Jurnal Cicilan Bulanan (3-Way Split Entry)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- FORMULA -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <Percent class="w-4 h-4 text-blue-500" /> Formula Total Pembayaran
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Total kas yang terpotong dari rekening perusahaan adalah penjumlahan mutlak antara pokok hutang dan bunga kredit:
                    </p>
                    <div class="p-2.5 bg-blue-50 dark:bg-blue-950/30 rounded font-mono text-[11px] text-blue-900 dark:text-blue-200 border border-blue-200 dark:border-blue-900/50">
                        Total Kas Terbayar = Pokok Dibayar + Bunga Dibayar
                    </div>
                </div>

                <!-- JURNAL KELUARAN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <Layers class="w-4 h-4 text-emerald-500" /> Entri Jurnal Hasil Eksekusi
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tercatat otomatis ke General Ledger dengan kode transaksi <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">LOANPAY-{id}</code>:
                    </p>
                    <div class="bg-gray-100 dark:bg-gray-900 p-2.5 rounded font-mono text-[11px] space-y-1 border border-gray-200 dark:border-gray-800">
                        <div class="text-blue-600 dark:text-blue-400 font-semibold flex justify-between">
                            <span>[D] Hutang Pinjaman (Liabilitas Berkurang)</span>
                            <span>-Pokok</span>
                        </div>
                        <div class="text-purple-600 dark:text-purple-400 font-semibold flex justify-between">
                            <span>[D] Beban Bunga Pinjaman (Beban Laba Rugi)</span>
                            <span>+Bunga</span>
                        </div>
                        <div class="text-rose-600 dark:text-rose-400 font-semibold pl-2 flex justify-between">
                            <span>[K] Kas / Bank (Uang Kas Keluar)</span>
                            <span>-(Pokok+Bunga)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Siklus Hidup Status Pinjaman -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Clock :size="14" class="text-blue-500" /> Siklus Hidup Status Pinjaman (Lifecycle & Auto-Paid Off)
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">Draft</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">1. Registrasi Usulan</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Proposal kredit dicatat staf. Belum ada jurnal buku besar yang terbentuk. Masih bebas diedit.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300">Pending</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">2. Menunggu Approval</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Dokumen diajukan ke Direksi untuk memvalidasi nomor kontrak akad pinjaman dan rekening pencairan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 dark:bg-blue-900 text-blue-700 dark:text-blue-300">Active</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">3. Cair & Berjalan</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Dana pinjaman diakui di rekening kas/bank korporasi. Jurnal pencairan diposting. Siap menerima input cicilan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-300">Paid Off</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">4. Lunas Otomatis</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Sistem mengalihkan status menjadi <b>Lunas (Paid Off)</b> otomatis saat Sisa Pokok menyentuh angka <code>Rp 0,00</code>.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Aturan Pembatalan & Validasi Fiskal -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-blue-500" /> Proteksi Pembatalan & Validasi Periode Fiskal
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-rose-700 dark:text-rose-400 flex items-center gap-1.5">
                        <Ban class="w-4 h-4 text-rose-500" /> Gembok Pembatalan (Void Safeguard)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pinjaman yang <strong>sudah memiliki riwayat pembayaran cicilan dilarang dibatalkan (void)</strong> secara langsung demi konsistensi kas. Anda wajib membatalkan seluruh cicilannya terlebih dahulu sebelum dokumen akad dapat di-void.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-blue-700 dark:text-blue-400 flex items-center gap-1.5">
                        <Lock class="w-4 h-4 text-blue-500" /> Validasi Batas Nilai & Tutup Buku
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Nominal pokok dibayar ditolak sistem jika melampaui sisa saldo hutang. Tanggal transaksi pencairan maupun cicilan ditolak otomatis jika masuk ke dalam periode akuntansi yang telah ditutup buku.
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Alert / Tips Cerdas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Tips Penanganan Biaya Provisi & Administrasi Bank:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Jika bank mengenakan biaya provisi kredit di awal pencairan atau denda penalti keterlambatan, catat pengeluaran tersebut melalui modul <b>Biaya Operasional (Expenses)</b> dengan menautkan ke pos Beban Administrasi Bank, agar nilai pokok hutang pinjaman di modul ini tetap akurat.
            </p>
        </div>

    </div>
</template>
