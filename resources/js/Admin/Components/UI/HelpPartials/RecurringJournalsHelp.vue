<script setup>
import { 
    NotebookPen, 
    RefreshCcw, 
    Layers, 
    Calendar, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Scale, 
    Lock, 
    Clock, 
    HelpCircle, 
    FileText, 
    ToggleLeft,
    CheckCircle,
    XCircle,
    ArrowRight
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-purple-50 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-purple-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <NotebookPen :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-purple-950 dark:text-purple-200">
                    Modul Jurnal Berulang (Recurring Journals)
                </h4>
                <p class="text-xs text-purple-800 dark:text-purple-300 mt-1 leading-relaxed">
                    Mesin otomasi pencatatan jurnal umum berkala (Harian, Mingguan, Bulanan, Tahunan) untuk amortisasi sewa dibayar dimuka, premi asuransi, depresiasi non-aset, dan jurnal akrual periodik tanpa input manual berulang.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-purple-500" /> Analisis Konseptual 5W + 1H — Jurnal Berulang
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Cetak Biru Jurnal Memorial Berulang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Template entri debit dan kredit berpasangan yang telah didefinisikan sebelumnya dan diprogram untuk dieksekusi berulang kali pada tanggal jadwal tertentu secara otomatis.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mitigasi Kelalaian & Konsistensi Akrual</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghilangkan risiko akuntan lupa mencatat amortisasi sewa kantor, asuransi aset, biaya langganan sistem tahunan, atau akrual beban gaji yang wajib diakui setiap akhir bulan buku.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Accounting Supervisor & Financial Controller</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi oleh staf akuntansi senior dan ditinjau oleh Kepala Bagian Keuangan dengan hak akses <code>can:create-recurring-journals</code> dan <code>can:edit-recurring-journals</code>.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">4 Pilihan Interval Waktu Penjadwalan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mendukung interval <b>Harian (Daily)</b>, <b>Mingguan (Weekly)</b>, <b>Bulanan (Monthly)</b>, dan <b>Tahunan (Yearly)</b> dimulai dari <code>start_date</code> hingga batas kadaluarsa <code>end_date</code>.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Muara Jurnal Umum & Buku Besar</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setelah log di-posting, jurnal bertransformasi menjadi dokumen sah di <b>Ruang Jurnal Umum Manual</b> dan langsung mengalir ke Buku Besar (General Ledger) dengan kode ref <code>AUTO-JRNL</code>.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Alur Eksekusi 2-Tahap (Draft & Posting)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Scheduler otomatis men-generate antrean log berstatus <b>Draft</b> pada tanggal yang ditentukan. Akuntan memeriksa kebenaran nilai sebelum menekan tombol <b>Post Jurnal</b>.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Studi Kasus Nyata: Amortisasi Sewa Gedung Dibayar Dimuka -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileText :size="14" class="text-purple-500" /> Studi Kasus: Amortisasi Sewa Gedung Dibayar Dimuka
            </h5>

            <p class="text-gray-600 dark:text-gray-300">
                Perusahaan membayar sewa kantor sebesar <b>Rp 120.000.000</b> untuk durasi 12 bulan (Rp 10.000.000/bulan) tunai di muka. Tanpa jurnal amortisasi berulang, beban bulan pertama akan melonjak drastis dan mendistorsi laba:
            </p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <!-- Tahap 1 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                        <CheckCircle :size="15" class="text-blue-500" />
                        <span>1. Saat Pembayaran Awal (Hari ke-1)</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400">
                        Dicatat di Kas Keluar sebagai Aset Lancar (Sewa Dibayar Dimuka):
                    </p>
                    <div class="bg-gray-50 dark:bg-gray-900 p-2.5 rounded-lg font-mono text-[11px] space-y-1 border border-gray-200 dark:border-gray-800">
                        <div class="text-blue-600 dark:text-blue-400 font-semibold flex justify-between">
                            <span>[D] Sewa Dibayar Dimuka (Aset)</span>
                            <span>Rp 120.000.000</span>
                        </div>
                        <div class="text-red-600 dark:text-red-400 font-semibold pl-3 flex justify-between">
                            <span>[K] Kas / Bank</span>
                            <span>Rp 120.000.000</span>
                        </div>
                    </div>
                </div>

                <!-- Tahap 2 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2 text-xs font-bold text-gray-900 dark:text-white">
                        <RefreshCcw :size="15" class="text-purple-500" />
                        <span>2. Template Jurnal Berulang (Tiap Akhir Bulan)</span>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400">
                        Dikonfigurasi bulanan (Monthly) sebanyak 12 kali eksekusi:
                    </p>
                    <div class="bg-gray-50 dark:bg-gray-900 p-2.5 rounded-lg font-mono text-[11px] space-y-1 border border-gray-200 dark:border-gray-800">
                        <div class="text-blue-600 dark:text-blue-400 font-semibold flex justify-between">
                            <span>[D] Beban Sewa Kantor (Laba Rugi)</span>
                            <span>Rp 10.000.000</span>
                        </div>
                        <div class="text-purple-600 dark:text-purple-400 font-semibold pl-3 flex justify-between">
                            <span>[K] Sewa Dibayar Dimuka (Kredit)</span>
                            <span>Rp 10.000.000</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Ketentuan Mutlak Pembuatan Template Jurnal Berulang -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Scale :size="14" class="text-purple-500" /> Ketentuan Mutlak Pembuatan Template
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-indigo-600 dark:text-indigo-400 font-bold text-xs">
                        <Layers :size="14" /> Minimal 2 Baris Akun
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Setiap template wajib memiliki sekurang-kurangnya satu baris sisi Debit dan satu baris sisi Kredit. Template satu baris akan ditolak.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-bold text-xs">
                        <Scale :size="14" /> Keseimbangan Absolut
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Total nominal Debit wajib bernilai persis sama dengan Total Kredit dengan toleransi pembulatan 2 desimal (<code>Debit === Kredit</code>).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-1.5 text-rose-600 dark:text-rose-400 font-bold text-xs">
                        <ToggleLeft :size="14" /> Saklar Status (Is Active)
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Jika masa sewa dihentikan lebih awal atau kontrak dibatalkan, nonaktifkan template agar log draf berhenti di-generate ke depannya.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Integritas Periode Akuntansi Tutup Buku</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Saat Anda menekan tombol <b>Post Jurnal</b> pada antrean log draf jurnal berulang, sistem memverifikasi secara ketat apakah tanggal eksekusi (<code>run_date</code>) masuk ke dalam periode akuntansi yang telah dikunci/ditutup. Jika periode buku telah ditutup, aksi posting akan ditolak secara mutlak dengan pesan <i>"Tahun buku untuk tanggal tersebut sudah ditutup."</i>
            </p>
        </div>

    </div>
</template>
