<script setup>
import { 
    HardDriveDownload, 
    HelpCircle, 
    FileSpreadsheet, 
    Layers, 
    UserCheck, 
    MapPin, 
    Clock, 
    ShieldCheck, 
    Package, 
    Users, 
    AlertTriangle, 
    CheckCircle2, 
    Cpu, 
    ArrowRightLeft, 
    FileCheck, 
    Database, 
    Copy,
    Store,
    DollarSign,
    RefreshCw
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <HardDriveDownload :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Terowongan Migrasi Data (Bulk Data Migration)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Fasilitas impor massal berbasis lembar kerja Microsoft Excel (<code>.xlsx</code> / <code>.xls</code>) untuk menyuntikkan ribuan data master Produk dan Direktori Klien ke dalam sistem ERP Trois Dinamika Sentosa. Didukung oleh mesin pemrosesan bertahap cerdas (<em>Chunk Processing Engine</em>) 50 baris per batch, validasi skema otomatis, pencegahan duplikasi data (<em>Smart Upsert</em>), serta auto-create entitas relasi tanpa kegagalan timeout.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Migrasi Data ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mesin Injeksi Massal Produk & Klien via Excel</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Fitur otomatisasi pemuatan data berkecepatan tinggi yang membaca file Excel template resmi, mengonversi setiap baris menjadi entitas relasional terverifikasi, dan menyimpannya secara atomik ke database.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Efisiensi Ratusan Jam & Nol Human Error</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menggantikan proses input manual ribuan produk dan pelanggan yang memakan waktu berminggu-minggu, menstandardisasi format data, serta menjamin kebersihan data tanpa kolom palsu atau spasi ganda.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Administrator & Staf Khusus Terotorisasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Hanya pengguna yang memegang izin hak akses <code class="text-[10px] font-mono">process-data-migration</code>. Setiap penambahan stok awal produk otomatis dicatatkan ke cabang tempat staf pengimpor bertugas.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Saat Onboarding ERP & Pembaruan Katalog</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Digunakan saat cut-over migrasi sistem legacy ke ERP Trois Dinamika Sentosa, penambahan katalog masal dari supplier/prinsipal baru, atau sinkronisasi data limit kredit klien secara periodik.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Terowongan Utilities & 7 Entitas Database</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dijalankan di menu <strong>Utilities &gt; Migrasi Data</strong> (<code class="font-mono text-[10px]">/admin/migration</code>). Menyebar otomatis ke tabel <code class="font-mono text-[10px]">products</code>, <code class="font-mono text-[10px]">product_stocks</code>, <code class="font-mono text-[10px]">product_suppliers</code>, <code class="font-mono text-[10px]">categories</code>, <code class="font-mono text-[10px]">brands</code>, <code class="font-mono text-[10px]">units</code>, dan <code class="font-mono text-[10px]">clients</code>.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Arsitektur Chunking 50 Baris per Request</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Berkas Excel diuraikan ke memori Cache, lalu dieksekusi secara serial per 50 baris di latar belakang. Dilengkapi progress bar visual, penanganan isolasi error baris, dan rekapitulasi real-time.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Arsitektur Mesin Pemrosesan Bertahap (Chunk Engine) -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/30 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-3">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Cpu :size="16" class="text-blue-600 dark:text-blue-400" />
                Mekanisme Ketahanan Chunking: Bebas Timeout & Hemat Memori
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Berbeda dengan sistem impor konvensional yang kerap membeku (<em>crash / 504 Gateway Timeout</em>) saat mengunggah ribuan baris, sistem ERP Trois Dinamika Sentosa menerapkan mesin pemrosesan 4 lapis:
            </p>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-2.5 text-[11px]">
                <div class="p-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 rounded-lg space-y-1">
                    <span class="font-bold text-blue-600 dark:text-blue-400 block">1. Upload & Parsing</span>
                    <p class="text-gray-500 dark:text-gray-400">Memvalidasi ekstensi (xlsx/xls), memfilter baris kosong (mencegah data hantu), dan menghitung total baris valid.</p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 rounded-lg space-y-1">
                    <span class="font-bold text-indigo-600 dark:text-indigo-400 block">2. Cache Buffering</span>
                    <p class="text-gray-500 dark:text-gray-400">Seluruh baris disimpan sementara di cache server dengan ID unik (TTL 1 jam), menjaga performa database tetap ringan.</p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 rounded-lg space-y-1">
                    <span class="font-bold text-emerald-600 dark:text-emerald-400 block">3. Serial 50 Rows</span>
                    <p class="text-gray-500 dark:text-gray-400">Setiap batch 50 baris diproses dalam transaksi database independen. Progres bar bergerak mulus dari 0% ke 100%.</p>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 rounded-lg space-y-1">
                    <span class="font-bold text-amber-600 dark:text-amber-400 block">4. Isolasi Error</span>
                    <p class="text-gray-500 dark:text-gray-400">Jika baris ke-45 salah format, baris 1-44 dan 46-50 tetap tersimpan! Kesalahan dicatat rinci pada Log Error.</p>
                </div>
            </div>
        </div>

        <!-- 4. Ketentuan & Logika Pintar Import Produk (ProductImport) -->
        <div class="p-4 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-xl space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <h5 class="text-xs font-bold text-emerald-950 dark:text-emerald-200 flex items-center gap-1.5">
                    <Package :size="16" class="text-emerald-600 dark:text-emerald-400" />
                    Ketentuan & Perilaku Pintar: Impor Master Produk (`ProductImport`)
                </h5>
                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                    Smart Upsert Engine
                </span>
            </div>

            <div class="space-y-2 text-[11px] text-emerald-900 dark:text-emerald-300">
                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-emerald-150 dark:border-emerald-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">A. Deteksi Duplikasi & Pembaruan Otomatis (Upsert):</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Sistem mencocokkan <code class="font-bold">product_code</code> atau <code class="font-bold">product_name</code>. Jika ditemukan di database, sistem melakukan <strong>UPDATE</strong> atribut harga, satuan, dan merek. Jika belum ada, sistem membuat <strong>PRODUK BARU</strong>.
                    </p>
                </div>

                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-emerald-150 dark:border-emerald-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">B. Status Aktif (`is_active`) Tanpa Overwrite Sembarangan:</strong>
                    <ul class="list-disc pl-4 space-y-0.5 text-gray-600 dark:text-gray-400">
                        <li><strong>Produk Baru:</strong> Jika kolom dikosongkan, otomatis diset <span class="text-emerald-600 font-bold">true (Aktif)</span>.</li>
                        <li><strong>Update Produk Lama:</strong> Jika dikosongkan saat update, status lama <strong>TETAP DIPERTAHANKAN</strong> (tidak dipaksa nonaktif).</li>
                        <li><strong>Format Diterima:</strong> Nilai aktif: <code class="font-mono">yes, 1, true, aktif, y</code>. Nilai non-aktif: <code class="font-mono">no, 0, false, tidak, nonaktif, n</code>.</li>
                    </ul>
                </div>

                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-emerald-150 dark:border-emerald-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">C. Auto-Create Kategori, Merek & Unit Ukur:</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Anda dapat menuliskan nama teks langsung (misal: Unit <code class="font-mono">PCS / DUS</code>, Kategori <code class="font-mono">SPAREPART</code>, Merek <code class="font-mono">KOMATSU</code>). Jika entitas tersebut belum ada di sistem, sistem otomatis mendaftarkannya ke database lengkap dengan slug unik tanpa perlu Anda buat manual terlebih dahulu.
                    </p>
                </div>

                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-emerald-150 dark:border-emerald-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">D. Pengikatan Pemasok Utama (Primary Supplier):</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Supplier yang dimasukkan pada file impor otomatis dikaitkan ke produk dan dijadikan <strong>Supplier Utama (Primary Supplier)</strong> pada tab Pemasok Terdaftar produk terkait.
                    </p>
                </div>

                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-emerald-150 dark:border-emerald-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">E. Injeksi Saldo Stok Awal Cabang:</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Kolom <code class="font-bold">stock</code> pada Excel akan menginisiasi atau menambahkan kuantitas fisik pada tabel <code class="font-mono">product_stocks</code> di cabang staf yang sedang memproses impor.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Ketentuan & Logika Pintar Import Klien (ClientImport) -->
        <div class="p-4 bg-purple-50/70 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/60 rounded-xl space-y-3">
            <div class="flex items-center justify-between flex-wrap gap-2">
                <h5 class="text-xs font-bold text-purple-950 dark:text-purple-200 flex items-center gap-1.5">
                    <Users :size="16" class="text-purple-600 dark:text-purple-400" />
                    Ketentuan & Perilaku Pintar: Impor Direktori Klien (`ClientImport`)
                </h5>
                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                    Non-Destructive Upsert
                </span>
            </div>

            <div class="space-y-2 text-[11px] text-purple-900 dark:text-purple-300">
                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-purple-150 dark:border-purple-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">A. Pengenalan Entitas Klien & Proteksi Timpa Data Kosong:</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Sistem mencocokkan Nama Klien (<code class="font-bold">client_name</code>, case-insensitive). Jika sudah ada, sistem hanya memperbarui kolom yang terisi pada Excel. <strong>Kolom yang dikosongkan pada Excel TIDAK AKAN menghapus data lama yang sudah ada di database</strong>.
                    </p>
                </div>

                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-purple-150 dark:border-purple-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">B. Dukungan Multi Nomor Telepon:</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Mendukung pengisian lebih dari satu nomor kontak dalam satu sel. Anda dapat memisahkannya dengan tanda koma <code class="font-mono">,</code> atau garis miring <code class="font-mono">/</code> (contoh: <code class="font-mono">021-5551234, 081234567890 / 081987654321</code>).
                    </p>
                </div>

                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-purple-150 dark:border-purple-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">C. Pembersihan Otomatis Tanpa String Dummy:</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Jika field opsional seperti email, NIK, NPWP, atau PIC kosong di Excel, sistem menyimpannya sebagai nilai <code class="font-mono">NULL</code> murni, bukan karakter strip palsu (<code class="font-mono">'-'</code>).
                    </p>
                </div>

                <div class="p-3 bg-white/80 dark:bg-gray-900/60 rounded-lg border border-purple-150 dark:border-purple-900/40 space-y-1">
                    <strong class="text-gray-950 dark:text-gray-100 block">D. Alokasi Cabang & Multi-Branch:</strong>
                    <p class="text-gray-600 dark:text-gray-400">
                        Anda dapat menentukan ID cabang spesifik melalui kolom <code class="font-bold">branch_id</code> (daftar ID tersedia di sheet kedua template Excel). Jika dikosongkan, klien otomatis dialokasikan ke cabang tempat akun staf Anda terdaftar.
                    </p>
                </div>
            </div>
        </div>

        <!-- 6. Panduan Alur Operasional 4 Langkah -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <FileCheck :size="15" class="text-blue-600 dark:text-blue-400" />
                Alur Operasional Impor Data (Standar 4 Langkah)
            </h5>

            <div class="space-y-2 text-[11px]">
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-2.5">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-300 font-bold shrink-0 text-[10px]">1</span>
                    <div>
                        <strong class="text-gray-900 dark:text-white block font-bold">Unduh Template Excel Resmi:</strong>
                        <p class="text-gray-500 dark:text-gray-400">Gunakan tombol "Unduh Template Excel" pada tab yang sesuai (Produk atau Klien). Jangan pernah mengubah susunan baris header di baris pertama.</p>
                    </div>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-2.5">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-300 font-bold shrink-0 text-[10px]">2</span>
                    <div>
                        <strong class="text-gray-900 dark:text-white block font-bold">Isi Data dengan Format Angka Murni:</strong>
                        <p class="text-gray-500 dark:text-gray-400">Isi data transaksi. Pada kolom harga dan stok, masukkan angka bulat murni tanpa imbuhan huruf mata uang (<code class="font-mono">150000</code>, BUKAN <code class="font-mono">Rp 150.000,-</code>).</p>
                    </div>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-2.5">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-300 font-bold shrink-0 text-[10px]">3</span>
                    <div>
                        <strong class="text-gray-900 dark:text-white block font-bold">Unggah & Eksekusi Impor Bertahap:</strong>
                        <p class="text-gray-500 dark:text-gray-400">Pilih berkas Excel Anda lalu klik "Mulai Proses Impor". Jangan menutup peramban hingga indikator progres mencapai 100%.</p>
                    </div>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-2.5">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/60 dark:text-blue-300 font-bold shrink-0 text-[10px]">4</span>
                    <div>
                        <strong class="text-gray-900 dark:text-white block font-bold">Tinjau Ringkasan & Salin Log Error:</strong>
                        <p class="text-gray-500 dark:text-gray-400">Setelah selesai, sistem menampilkan rekapitulasi data: Jumlah Ditambahkan, Diperbarui, dan Gagal. Jika ada baris gagal, gunakan tombol "Salin Log Error" untuk memeriksa nomor baris yang ditolak.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 7. Peringatan Keamanan & Kepatuhan Audit -->
        <div class="p-3.5 bg-amber-50/80 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-xl flex items-start gap-3">
            <AlertTriangle :size="20" class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-amber-900 dark:text-amber-200">
                <span class="font-bold block">Peringatan Integritas Stok & Batas Berkas 10MB</span>
                <p class="text-[11px] leading-relaxed">
                    Batas ukuran file Excel maksimal adalah <strong>10MB</strong>. Harap berhati-hati saat mengisi kolom stok awal produk, karena penambahan kuantitas stok akan langsung memengaruhi saldo fisik inventori dan valuasi aset perusahaan. Seluruh aktivitas migrasi data terekam abadi di modul <strong>Jejak Rekam Aktivitas (Audit Logs)</strong>.
                </p>
            </div>
        </div>

    </div>
</template>
