<script setup>
import { 
    LineChart, 
    TrendingUp, 
    TrendingDown, 
    ShieldCheck, 
    Layers, 
    Scale, 
    AlertTriangle, 
    CheckCircle2, 
    Clock, 
    UserCheck, 
    Lock, 
    Sparkles, 
    FileText, 
    Coins, 
    RotateCcw,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Coins :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                    Modul Transaksi Ekuitas: Modal & Prive (Equity Transactions)
                </h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Zona eksklusif pencatatan arus modal pemilik usaha di ERP Trois Dinamika Sentosa. Mengontrol injeksi modal disetor pemegang saham, penarikan dividen dan prive pribadi pemilik, pemisahan entitas ekonomi bisnis vs privat, tata kelola wewenang segregasi tugas 3 lapis, serta gembok fiskal tutup buku tahunan.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis Konseptual 5W + 1H — Transaksi Ekuitas
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Hak Residual Pemilik Entitas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Transaksi yang memengaruhi langsung pos <b>Ekuitas (Net Worth)</b> di Neraca: setoran modal awal, penambahan modal investor, pembagian dividen saham, dan penarikan prive pribadi pemilik.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemisahan Dompet Bisnis & Pribadi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Uang kas korporasi bukan uang saku pemilik. Penarikan pribadi <strong>dilarang keras dicatat sebagai Beban Operasional</strong> karena bukan biaya usaha dan tidak boleh mendistorsi laba fiskal kena pajak.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otoritas Direksi & Pemilik Bisnis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Hanya dapat diinput atau disetujui oleh level eksekutif (Direktur Utama, CFO, Komisaris) berizin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:create-equity-transactions</code> dan <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">can:edit-equity-transactions</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Peristiwa Korporasi & Tanggal Transfer</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dicatat tepat pada hari mutasi kas/bank terjadi: saat setoran modal masuk ke rekening giro korporat atau saat uang ditarik ke rekening pribadi pemilik modal.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Multi-Cabang & Konsolidasi Pusat</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tercatat pada <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">branch_id</code> cabang masing-masing. Akun ekuitas cabang merefleksikan alokasi modal kerja lokal, sementara Kantor Pusat memantau modal bersih gabungan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Deteksi Saldo Normal Otomatis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mendeteksi tipe transaksi berdasarkan saldo normal akun ekuitas terpilih: saldo Kredit = <b>Setoran Modal</b>, saldo Debit = <b>Prive / Dividen Penarikan</b>.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Dua Cabang Transaksi: Modal vs Prive -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Scale :size="14" class="text-emerald-500" /> Dua Cabang Transaksi Ekuitas: Modal vs Prive
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- 1. SETORAN MODAL -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5">
                            <TrendingUp :size="14" /> 1. Setoran Modal (Capital Investment)
                        </h6>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 font-bold">KREDIT</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Terjadi saat pemilik atau investor menyuntikkan dana ke rekening kas/bank perusahaan untuk modal kerja atau ekspansi aset:
                    </p>
                    <div class="p-2.5 bg-gray-100 dark:bg-gray-900 rounded font-mono text-[11px] space-y-1 border border-gray-200 dark:border-gray-800">
                        <div class="text-blue-600 dark:text-blue-400 font-semibold flex justify-between">
                            <span>[D] Kas / Bank (Aset Bertambah)</span>
                            <span>+Kas</span>
                        </div>
                        <div class="text-emerald-600 dark:text-emerald-400 font-semibold pl-3 flex justify-between">
                            <span>[K] Modal Disetor (Ekuitas Bertambah)</span>
                            <span>+Modal</span>
                        </div>
                    </div>
                </div>

                <!-- 2. PRIVE / PENARIKAN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-rose-700 dark:text-rose-400 flex items-center gap-1.5">
                            <TrendingDown :size="14" /> 2. Prive Pemilik (Drawing / Dividen)
                        </h6>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-rose-100 dark:bg-rose-900/40 text-rose-700 dark:text-rose-300 font-bold">DEBIT</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Terjadi saat pemilik menarik sebagian laba kas bisnis untuk keperluan belanja privat di luar urusan korporasi:
                    </p>
                    <div class="p-2.5 bg-gray-100 dark:bg-gray-900 rounded font-mono text-[11px] space-y-1 border border-gray-200 dark:border-gray-800">
                        <div class="text-rose-600 dark:text-rose-400 font-semibold flex justify-between">
                            <span>[D] Prive Pemilik (Ekuitas Berkurang)</span>
                            <span>-Ekuitas</span>
                        </div>
                        <div class="text-blue-600 dark:text-blue-400 font-semibold pl-3 flex justify-between">
                            <span>[K] Kas / Bank (Aset Kas Keluar)</span>
                            <span>-Kas</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Siklus Hidup Dokumen & Segregasi Wewenang -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-emerald-500" /> Siklus Hidup Dokumen & Segregasi Wewenang (Approval Lifecycle)
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">Draft</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">1. Penyusunan Draf</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Staf finance menyusun dokumen transaksi. Belum ada jurnal yang terbentuk ke buku besar.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 dark:bg-amber-900 text-amber-700 dark:text-amber-300">Pending</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">2. Pengajuan Approval</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Dokumen diajukan. Menunggu evaluasi bukti mutasi bank oleh Manajer Keuangan atau Direksi.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 dark:bg-emerald-900 text-emerald-700 dark:text-emerald-300">Completed</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">3. Persetujuan & Posting</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Atasan menekan <b>Konfirmasi</b>. Sistem memposting jurnal sah ke General Ledger dan mengunci dokumen.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-rose-100 dark:bg-rose-900 text-rose-700 dark:text-rose-300">Void / Reversal</span>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">4. Pembatalan Berjejak</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Dokumen dibatalkan via tombol <b>Void</b>. Sistem menjurnal pembalik dan mencatat alasan pembatalan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Otoritas Bypass & Gembok Fiskal -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Lock :size="14" class="text-emerald-500" /> Otoritas Posting Langsung & Gembok Tutup Buku
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5">
                        <UserCheck :size="14" /> Otoritas Bypass Superadmin
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pengguna dengan hak akses Global Admin atau pemegang izin <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">edit-equity-transactions</code> dapat memilih opsi <b>Posting Langsung (Bypass)</b> saat membuat transaksi sehingga jurnal langsung terposting tanpa antrean approval.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-xs text-amber-700 dark:text-amber-400 flex items-center gap-1.5">
                        <Lock :size="14" /> Proteksi Periode Tutup Buku (Fiscal Lock)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem memblokir pembuatan, persetujuan, maupun pembatalan transaksi ekuitas jika tanggal transaksi jatuh pada periode buku akuntansi yang telah ditutup (Closed Book Period), menjamin neraca tahun lalu tidak berubah.
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Alert / Keseimbangan Modal Bersih -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Keseimbangan Neraca Modal Bersih (Net Equity Balance):</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Metrik <b>Modal Bersih</b> pada ringkasan atas modul dihitung otomatis menggunakan formula: <code>Total Setoran Modal (Completed) - Total Penarikan Prive (Completed)</code>. Pastikan seluruh penarikan dividen didukung dokumen risalah RUPS resmi perusahaan demi kepatuhan audit perpajakan.
            </p>
        </div>

    </div>
</template>
