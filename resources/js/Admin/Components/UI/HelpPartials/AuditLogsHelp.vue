<script setup>
import { 
    History, 
    HelpCircle, 
    ShieldCheck, 
    Search, 
    Eye, 
    Fingerprint, 
    Layers, 
    Lock, 
    AlertTriangle, 
    Terminal, 
    FileText, 
    UserCheck, 
    Filter, 
    CheckCircle2, 
    Database, 
    Clock
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-amber-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <History :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-950 dark:text-amber-200">
                    Modul Jejak Rekam Aktivitas Sistem (Audit Logs)
                </h4>
                <p class="text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                    Pusat pemantauan forensik, akuntabilitas, dan transparansi seluruh ekosistem ERP Trois Dinamika Sentosa. Merekam setiap perubahan data (Create, Update, Delete, Login, Logout) secara real-time dengan melacak aktor pelaku (Admin vs Klien Portal), alamat IP asal, stempel waktu presisi, serta komparasi perubahan nilai lama vs nilai baru (<em>Before & After state</em>).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-amber-500" /> Analisis Konseptual 5W + 1H — Forensik Audit ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Perekam Jejak Mutasi Data Abadi (Immutable)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Log forensik otomatis yang mendokumentasikan setiap aksi penambahan, pengeditan, atau penghapusan pada entitas transaksi (Invoice, PO, Kasir, Pengeluaran, Stok Opname, Master Data) tanpa celah manipulasi.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Integritas Kontrol Internal & Anti-Fraud</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah penipuan (fraud), menghilangkan penyangkalan tanggung jawab (<em>non-repudiation</em>), memudahkan penelusuran saat timbul selisih pembukuan akuntansi, dan mematuhi standar audit keuangan korporasi.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Aktor Pengguna & Auditor Pengawas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        <strong>Dicatat dari:</strong> Seluruh staf internal (Admin) dan pengguna portal klien (Client).<br>
                        <strong>Diakses oleh:</strong> Direksi, Auditor Internal, dan Superadmin pemegang izin <code class="text-[10px] font-mono">view-audit-logs</code>.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Real-Time Seketika (Zero Delay)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Tertrigger secara otomatis detik itu juga saat aksi terjadi: ketika pengguna menekan tombol Simpan, Ubah, Hapus, Setujui, Tolak, atau saat autentikasi Login/Logout berhasil diproses.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tabel Khusus `audit_logs` & Menu Utilities</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Disimpan pada tabel terisolasi <code class="font-mono text-[10.5px]">audit_logs</code> di database, dan dapat ditelaah secara visual melalui menu <strong>Utilities &gt; Audit Logs</strong> (<code class="font-mono text-[10px]">/admin/system/audit-logs</code>).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Delta Engine Helper: `AuditLog::log()`</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Merekam state sebelum dan sesudah perubahan secara polimorfik, mengisolasi perbedaan field yang berubah ke format JSON, serta menangkap identitas jaringan (IP Address).
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Anatomi Atribut Data Audit Log -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Fingerprint :size="15" class="text-amber-600 dark:text-amber-400" />
                Anatomi Atribut Rekaman Forensik (6 Titik Pengawasan)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <!-- 1. Aktor -->
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                        <strong class="text-xs text-gray-900 dark:text-white">1. Identitas Aktor (User)</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Membedakan apakah aksi dilakukan oleh staf internal (<span class="font-semibold text-purple-600 dark:text-purple-400">User Admin</span>) atau oleh mitra eksternal (<span class="font-semibold text-sky-600 dark:text-sky-400">User Klien</span>).
                    </p>
                </div>

                <!-- 2. Action Badge -->
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                        <strong class="text-xs text-gray-900 dark:text-white">2. Klasifikasi Aksi</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Kategori tindakan: <code class="text-green-600 dark:text-green-400 font-bold">CREATE</code>, <code class="text-blue-600 dark:text-blue-400 font-bold">UPDATE</code>, <code class="text-rose-600 dark:text-rose-400 font-bold">DELETE</code>, serta event sesi <code class="text-amber-600 dark:text-amber-400 font-bold">LOGIN</code> / <code class="text-gray-600 dark:text-gray-400 font-bold">LOGOUT</code>.
                    </p>
                </div>

                <!-- 3. Subject Target -->
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <strong class="text-xs text-gray-900 dark:text-white">3. Modul Target (Subject)</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Entitas model yang disentuh: Sales Invoice, Purchase Order, Stok Opname, Rekening Bank, Karyawan, Aset Tetap, atau Pengumuman.
                    </p>
                </div>

                <!-- 4. Properties Diff -->
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <strong class="text-xs text-gray-900 dark:text-white">4. Delta Perubahan (Diff)</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Struktur JSON berisi nilai lama (<code class="text-rose-600 font-mono">old</code>) dan nilai baru (<code class="text-emerald-600 font-mono">new</code>) untuk melacak kolom spesifik yang diubah.
                    </p>
                </div>

                <!-- 5. IP Address -->
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                        <strong class="text-xs text-gray-900 dark:text-white">5. Alamat IP Asal</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Alamat IP jaringan pengguna saat melancarkan aksi. Membantu identifikasi lokasi fisik kantor cabang atau deteksi akses tak dikenal.
                    </p>
                </div>

                <!-- 6. Stempel Waktu -->
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                        <strong class="text-xs text-gray-900 dark:text-white">6. Waktu Detik (Timestamp)</strong>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Format tanggal dan waktu presisi hingga detik (<code class="font-mono text-[10px]">DD/MM/YYYY HH:mm:ss</code>) berdasarkan zona waktu server resmi.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Panduan Fitur Filter Forensik Multidimensi -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/30 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-3">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Filter :size="16" class="text-amber-600 dark:text-amber-400" />
                Cara Menggunakan 5 Filter Forensik Pencarian Cepat
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Di atas tabel utama, terdapat toolbar filter reaktif yang dapat dikombinasikan secara simultan untuk mempersempit investigasi insiden:
            </p>
            <div class="space-y-2 text-[11px]">
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 flex items-start gap-2.5">
                    <span class="font-bold text-indigo-600 dark:text-indigo-400 shrink-0 w-28">1. Tipe User:</span>
                    <span class="text-gray-600 dark:text-gray-300">Memfilter apakah aktivitas berasal dari staf internal kantor (Admin) atau dari portal klien mandiri (Client).</span>
                </div>
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 flex items-start gap-2.5">
                    <span class="font-bold text-indigo-600 dark:text-indigo-400 shrink-0 w-28">2. Filter User:</span>
                    <span class="text-gray-600 dark:text-gray-300">Mencari rekam jejak nama spesifik pegawai (misal: "Budi Santoso") untuk audit performa atau pengecekan kepatuhan individu.</span>
                </div>
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 flex items-start gap-2.5">
                    <span class="font-bold text-indigo-600 dark:text-indigo-400 shrink-0 w-28">3. Filter Modul:</span>
                    <span class="text-gray-600 dark:text-gray-300">Menyortir aktivitas khusus pada modul tertentu, misalnya hanya ingin melihat perubahan pada <em>Sales Invoice</em> atau <em>Stock Opname</em>.</span>
                </div>
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 flex items-start gap-2.5">
                    <span class="font-bold text-indigo-600 dark:text-indigo-400 shrink-0 w-28">4. Tipe Aksi:</span>
                    <span class="text-gray-600 dark:text-gray-300">Menyaring hanya aksi <code class="text-rose-600 font-bold">Delete</code> untuk mengecek seluruh data yang pernah dihapus staf di seluruh sistem.</span>
                </div>
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-800 border border-slate-200 dark:border-slate-700 flex items-start gap-2.5">
                    <span class="font-bold text-indigo-600 dark:text-indigo-400 shrink-0 w-28">5. Rentang Waktu:</span>
                    <span class="text-gray-600 dark:text-gray-300">Memilih interval tanggal awal dan akhir (misal: 1 s.d. 31 Agustus 2026) untuk audit penutupan buku bulanan.</span>
                </div>
            </div>
        </div>

        <!-- 5. Modal Inspeksi Detail: Membaca Perubahan Data (Diff Inspector) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Eye :size="15" class="text-amber-600 dark:text-amber-400" />
                Membaca Komparasi Data (Diff Inspector Modal)
            </h5>
            <p class="text-[11.5px] text-gray-600 dark:text-gray-300">
                Pada setiap baris tabel, klik icon <strong>Mata (Detail)</strong> untuk membuka lembar inspeksi komparatif. Sistem menyajikan perbandingan jelas:
            </p>

            <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl p-3.5 space-y-2.5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 font-mono text-[11px]">
                    <!-- Old Value Box -->
                    <div class="p-2.5 rounded-lg bg-rose-50/60 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 space-y-1">
                        <span class="text-[10px] font-bold text-rose-700 dark:text-rose-400 uppercase tracking-wider block">
                            🔴 Nilai Sebelum Diubah (Old Value):
                        </span>
                        <div class="text-rose-900 dark:text-rose-200 bg-white/70 dark:bg-gray-900/60 p-2 rounded border border-rose-150 dark:border-rose-900/40">
                            "status": "draft"<br>
                            "total_amount": 10000000<br>
                            "discount_percent": 0
                        </div>
                    </div>

                    <!-- New Value Box -->
                    <div class="p-2.5 rounded-lg bg-emerald-50/60 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/40 space-y-1">
                        <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-wider block">
                            🟢 Nilai Setelah Disimpan (New Value):
                        </span>
                        <div class="text-emerald-900 dark:text-emerald-200 bg-white/70 dark:bg-gray-900/60 p-2 rounded border border-emerald-150 dark:border-emerald-900/40">
                            "status": "approved"<br>
                            "total_amount": 9500000<br>
                            "discount_percent": 5
                        </div>
                    </div>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    <em>Analisis Auditor:</em> Dengan visualisasi di atas, auditor dapat langsung membuktikan bahwa pengguna memberikan diskon 5% dan menyetujui transaksi tersebut pada waktu rekaman.
                </p>
            </div>
        </div>

        <!-- 6. Prinsip Immutability (Anti-Tampering Protection) -->
        <div class="p-3.5 bg-rose-50/70 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/60 rounded-xl flex items-start gap-3">
            <Lock :size="20" class="text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-rose-900 dark:text-rose-200">
                <span class="font-bold block">Prinsip Immutability: Tidak Ada Tombol Edit & Hapus (WORM Policy)</span>
                <p class="text-[11px] leading-relaxed">
                    Sistem menerapkan kebijakan <strong>Write-Once, Read-Many (WORM)</strong>. Seluruh entri pada Audit Logs diproteksi secara absolut di tingkat controller dan database. <strong>Tidak ada antarmuka atau tombol untuk mengedit atau menghapus rekaman log audit</strong>, memastikan integritas barang bukti di hadapan hukum dan auditor eksternal.
                </p>
            </div>
        </div>

        <!-- 7. Rekomendasi Audit Internal Bulanan -->
        <div class="p-3.5 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-xl flex items-start gap-3">
            <ShieldCheck :size="20" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-emerald-900 dark:text-emerald-200">
                <span class="font-bold block">Tips Praktis Prosedur Audit Internal Bulanan</span>
                <ul class="list-disc pl-4 space-y-1 text-[11px] leading-relaxed">
                    <li><strong>Audit Penghapusan:</strong> Pasang filter aksi <code>Delete</code> setiap akhir bulan untuk meninjau seluruh dokumen yang dibatalkan/dihapus staf.</li>
                    <li><strong>Audit Anomali Akses:</strong> Periksa log aksi <code>Login</code> yang terjadi di luar jam operasional kantor atau dari IP Address asing yang mencurigakan.</li>
                    <li><strong>Audit Modifikasi Sensitif:</strong> Pantau perubahan pada master <code>Bagan Akun (Chart of Accounts)</code>, <code>Pusat Biaya (Cost Centers)</code>, dan mutasi saldo <code>Rekening Bank</code>.</li>
                </ul>
            </div>
        </div>

    </div>
</template>
