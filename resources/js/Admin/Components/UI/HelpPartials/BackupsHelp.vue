<script setup>
import { 
    DatabaseBackup, 
    HelpCircle, 
    HardDrive, 
    FolderArchive, 
    AlertTriangle, 
    CheckCircle2, 
    Clock, 
    Terminal, 
    Lock, 
    Settings2, 
    FileCode, 
    RefreshCw, 
    FileArchive, 
    ShieldCheck, 
    Layers,
    Server,
    Download
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <DatabaseBackup :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Manajemen Cadangan Data Sistem (System Backups)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Benteng proteksi kelangsungan operasional sistem ERP Trois Dinamika Sentosa. Modul ini bertanggung jawab atas pencadangan berkala otomatis dan manual terhadap seluruh basis data relasional MySQL beserta berkas fisik unggahan pengguna (bukti transaksi, faktur digital, foto produk, kontrak kerja) dalam format arsip terkompresi <strong>.zip</strong> standar industri.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Pencadangan Data ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Snapshot Komprehensif Seluruh Database & Berkas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Kumpulan berkas cadangan terkompresi (.zip) yang membungkus salinan mentah basis data SQL (skema tabel, indeks, foreign keys, record data akuntansi/operasional) dan direktori penyimpanan berkas publik/privat (dokumen legal, nota, tanda tangan).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Disaster Recovery & Mitigasi Risiko Fatal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjamin ketersediaan data (High Availability) saat terjadi kegagalan hardware, disk corruption, bencana alam data center, serangan malware/ransomware, atau human error penghapusan massal yang tidak disengaja.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Superadmin, Lead DevOps & IT Infrastructure</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Hanya pengguna berwenang yang memiliki izin hak akses khusus <strong>manage-backups</strong> yang dapat mengakses, memicu backup manual, mengunduh file arsip, atau menghapus arsip lama.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Automasi Setiap Dini Hari & On-Demand Manual</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Otomatis berjalan melalui scheduler server setiap hari pada <strong>02:00 WIB</strong> (setelah proses pembersihan backup usang pada 01:30 WIB), serta dibuat manual sebelum melakukan migrasi versi atau perubahan skema besar.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Disk Penyimpanan Server & Cold Storage Eksternal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tersimpan di direktori privat server <code class="font-mono text-[11px] bg-gray-100 dark:bg-gray-700 px-1 py-0.5 rounded">storage/app/{{ 'APP_NAME' }}</code>, serta sangat direkomendasikan untuk diunduh secara berkala ke hard drive fisik offline atau cloud bucket S3 terisolasi.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Spatie Engine & mysqldump Biner</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mengorkestrasi utility <code>mysqldump</code> native untuk mengunci konsistensi data (InnoDB Single Transaction), mengumpulkan berkas media aktif, lalu mengompresinya menjadi satu berkas zip solid berkekuatan tinggi (Level 9).
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Anatomi & Komposisi File Backup (.ZIP) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <FolderArchive :size="15" class="text-indigo-600 dark:text-indigo-400" />
                Anatomi & Komposisi Isi Berkas Backup (.ZIP)
            </h5>
            
            <p class="text-[11.5px] text-gray-600 dark:text-gray-300">
                Setiap kali Anda mengunduh berkas backup, di dalamnya telah terstruktur rapi beberapa folder dan berkas utama:
            </p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- 1. Database Dump -->
                <div class="p-3.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1.5">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400">
                            <FileCode :size="16" />
                        </div>
                        <strong class="text-xs text-gray-900 dark:text-white">db-dumps/</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Memuat satu berkas <code class="font-mono text-gray-800 dark:text-gray-200 font-bold">mysql-[database].sql</code>. Berisi seluruh DDL (struktur tabel, trigger, event) dan DML (jutaan baris data transaksi, jurnal, user).
                    </p>
                </div>

                <!-- 2. Media Storage -->
                <div class="p-3.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1.5">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                            <Layers :size="16" />
                        </div>
                        <strong class="text-xs text-gray-900 dark:text-white">storage/app/</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Memuat berkas media riil: dokumen faktur invoice terunggah, surat jalan tanda terima, scan KTP karyawan, foto produk galeri, dan template cetak khusus.
                    </p>
                </div>

                <!-- 3. Filter Pengecualian -->
                <div class="p-3.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1.5">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-md bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400">
                            <ShieldCheck :size="16" />
                        </div>
                        <strong class="text-xs text-gray-900 dark:text-white">Direktori Dikecualikan</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Untuk efisiensi ukuran, folder <code class="font-mono text-[10px]">vendor/</code>, <code class="font-mono text-[10px]">node_modules/</code>, dan cache sementara <code class="font-mono text-[10px]">storage/framework/</code> sengaja diabaikan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Automasi Jadwal Scheduler & Kebijakan Retensi -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/30 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-3">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Clock :size="16" class="text-indigo-600 dark:text-indigo-400" />
                Jadwal Automasi Sistem & Kebijakan Retensi (Cleanup)
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Pencadangan tidak membebani server pada jam kerja sibuk berkat pengaturan jadwal otomatis (Cron Daemon):
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-indigo-700 dark:text-indigo-400">1. Pukul 01:30 WIB (Pembersihan / Clean)</span>
                        <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300">backup:clean</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Menghapus berkas backup usang secara otomatis berdasarkan aturan retensi Spatie, mencegah server mengalami <em>disk full outage</em>.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400">2. Pukul 02:00 WIB (Pencadangan / Run)</span>
                        <span class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300">backup:run</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Menjalankan dump database MySQL lengkap dan menyatukan seluruh berkas storage ke dalam file zip baru bertanggal hari itu.
                    </p>
                </div>
            </div>
            <div class="bg-indigo-50/80 dark:bg-indigo-950/30 p-2.5 rounded-lg border border-indigo-200 dark:border-indigo-800/60 text-[11px] text-indigo-900 dark:text-indigo-300">
                <strong>Strategi Retensi Bawaan:</strong> Sistem mempertahankan seluruh backup selama 7 hari terakhir, backup harian selama 16 hari, backup mingguan selama 8 minggu, dan backup bulanan selama 4 bulan.
            </div>
        </div>

        <!-- 5. PERINGATAN KERAS: Bahaya Restore Sembarangan -->
        <div class="bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/60 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-rose-500 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <AlertTriangle :size="20" />
            </div>
            <div class="space-y-1.5 text-xs text-rose-900 dark:text-rose-200">
                <h4 class="font-bold text-sm text-rose-950 dark:text-rose-100">
                    PERINGATAN KRUSIAL: Sifat Pemulihan Data (Restore)
                </h4>
                <p class="text-[11.5px] leading-relaxed text-rose-800 dark:text-rose-300">
                    Proses pemulihan data (Restore) akan <strong>MENIMPA DAN MENGHAPUS SELURUH BASIS DATA SAAT INI</strong> secara mutlak. Sistem akan mundur ke kondisi persis saat berkas backup tersebut dibuat.
                </p>
                <div class="bg-white/80 dark:bg-gray-900/60 p-2 rounded-lg border border-rose-200 dark:border-rose-800/40 text-[11px] font-semibold text-rose-900 dark:text-rose-300">
                    ⚠️ Seluruh transaksi, invoice baru, pembayaran kas, absensi, atau akun klien yang dibuat setelah waktu backup tersebut akan HILANG PERMANEN dan tidak dapat dibatalkan (Irreversible).
                </div>
            </div>
        </div>

        <!-- 6. Prosedur Standar Restore Data (Disaster Recovery Protocol) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Terminal :size="15" class="text-indigo-600 dark:text-indigo-400" />
                Prosedur Standar Pemulihan Data (Restore Protocol)
            </h5>
            <p class="text-[11.5px] text-gray-600 dark:text-gray-300">
                Demi keamanan integritas data tingkat tinggi, pemulihan data <strong>TIDAK DILAKUKAN MELALUI WEBSITE</strong>. Mengunggah file ratusan megabyte via web browser rentan putus koneksi di tengah jalan (partial write) yang dapat merusak struktur database Anda seketika. Ikuti prosedur DevOps berikut:
            </p>

            <div class="space-y-2.5">
                <!-- Step 1 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300 text-[11px] font-bold shrink-0">1</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Unduh & Ekstrak Berkas ZIP di Komputer Aman</h6>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Klik tombol <strong>Unduh</strong> pada baris backup yang dituju. Buka file <code>.zip</code> tersebut, Anda akan mendapati folder <code class="font-mono text-[10px] bg-gray-100 dark:bg-gray-700 px-1 py-0.5 rounded">db-dumps</code> dan folder <code class="font-mono text-[10px] bg-gray-100 dark:bg-gray-700 px-1 py-0.5 rounded">storage</code>.
                    </p>
                </div>

                <!-- Step 2 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300 text-[11px] font-bold shrink-0">2</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Restore Database MySQL (Pilih Opsi A atau B)</h6>
                    </div>
                    <div class="pl-7 space-y-2 text-[11px]">
                        <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 space-y-1">
                            <strong class="text-indigo-600 dark:text-indigo-400 block font-bold">Opsi A: Melalui Baris Perintah Terminal / SSH (Sangat Direkomendasikan)</strong>
                            <div class="font-mono text-[10.5px] bg-gray-900 text-gray-100 p-2 rounded overflow-x-auto select-all">
                                mysql -u [username_db] -p [nama_database] &lt; db-dumps/mysql-[database].sql
                            </div>
                        </div>
                        <div class="p-2.5 rounded-lg bg-gray-50 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 space-y-1">
                            <strong class="text-indigo-600 dark:text-indigo-400 block font-bold">Opsi B: Melalui GUI Database Manager (phpMyAdmin / TablePlus / DBeaver)</strong>
                            <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                                Buka database target, pilih menu <strong>Import</strong>, unggah file <code>.sql</code> dari dalam folder <code>db-dumps</code>, lalu jalankan eksekusi hingga status <em>Success</em>.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300 text-[11px] font-bold shrink-0">3</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Sinkronisasi Berkas Storage & Symlink</h6>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Salin isi folder <code>storage/app</code> hasil ekstraksi ke direktori <code>storage/app/</code> di server hosting/VPS Anda. Kemudian pastikan tautan publik telah terpasang dengan perintah:
                    </p>
                    <div class="pl-7">
                        <div class="font-mono text-[10.5px] bg-gray-900 text-gray-100 p-1.5 rounded inline-block select-all">
                            php artisan storage:link
                        </div>
                    </div>
                </div>

                <!-- Step 4 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-300 text-[11px] font-bold shrink-0">4</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Normalisasi Cache & Hak Akses Server</h6>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Bersihkan cache sistem agar seluruh data terbaru segera terbaca oleh aplikasi:
                    </p>
                    <div class="pl-7">
                        <div class="font-mono text-[10.5px] bg-gray-900 text-gray-100 p-1.5 rounded inline-block select-all">
                            php artisan optimize:clear
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. Troubleshooting Teknis & Konfigurasi .env -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Settings2 :size="15" class="text-indigo-600 dark:text-indigo-400" />
                Troubleshooting & Penyetelan File Konfigurasi (.env)
            </h5>

            <div class="space-y-2.5">
                <!-- Kendala 1: mysqldump not found -->
                <div class="p-3.5 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="font-bold text-gray-950 dark:text-gray-100 text-xs">
                            1. Error: "mysqldump tidak ditemukan" atau "Exit Code 1 / 2"
                        </span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                            Konfigurasi Path Biner
                        </span>
                    </div>
                    <p class="text-[11.5px] text-gray-600 dark:text-gray-300 leading-relaxed">
                        Jika server atau komputer pengembang (Laragon, XAMPP, Flyenv, atau VPS kustom) belum mendaftarkan biner MySQL ke System PATH, Spatie akan gagal mengeksekusi dump. Solusinya, tentukan lokasi binary path di file <code>.env</code> Anda:
                    </p>
                    <div class="bg-gray-900 text-gray-200 p-2.5 rounded-lg font-mono text-[10.5px] space-y-1">
                        <span class="text-gray-400 text-[10px] block"># Contoh untuk Laragon / Windows:</span>
                        <code>DB_DUMP_BINARY_PATH="C:/laragon/bin/mysql/mysql-8.0.30-winx64/bin"</code>
                        <span class="text-gray-400 text-[10px] block pt-1"># Contoh untuk Linux / VPS:</span>
                        <code>DB_DUMP_BINARY_PATH="/usr/bin"</code>
                    </div>
                </div>

                <!-- Kendala 2: Enkripsi Arsip ZIP -->
                <div class="p-3.5 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="font-bold text-gray-950 dark:text-gray-100 text-xs">
                            2. Proteksi Enkripsi Password Arsip ZIP (Opsional)
                        </span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                            Keamanan AES-256
                        </span>
                    </div>
                    <p class="text-[11.5px] text-gray-600 dark:text-gray-300 leading-relaxed">
                        Jika Anda ingin berkas ZIP yang diunduh diproteksi kata sandi rahasia dengan standar AES-256 agar tidak dapat dibuka orang asing, cukup tambahkan variabel ini di <code>.env</code>:
                    </p>
                    <div class="bg-gray-900 text-gray-200 p-2.5 rounded-lg font-mono text-[10.5px]">
                        <code>BACKUP_ARCHIVE_PASSWORD="PasswordSangatKuatDanRahasia#2026"</code>
                    </div>
                </div>
            </div>
        </div>

        <!-- 8. Proteksi Keamanan & Kepatuhan Audit Data Perusahaan -->
        <div class="p-3.5 bg-slate-100 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 rounded-xl flex items-start gap-3">
            <Lock :size="20" class="text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-slate-800 dark:text-slate-200">
                <span class="font-bold block">Kepatuhan Privasi & Perlindungan Berkas Arsip</span>
                <p class="text-[11px] leading-relaxed text-slate-600 dark:text-slate-400">
                    Berkas cadangan memuat seluruh rahasia dagang, data finansial buku besar, dan identitas privasi pelanggan. <strong>Dilarang keras menyebarkan atau menyimpan berkas backup pada komputer umum tanpa enkripsi</strong>. Setiap tindakan pengunduhan dan penghapusan backup terekam dalam Jejak Audit (Audit Logs) sistem.
                </p>
            </div>
        </div>

    </div>
</template>
