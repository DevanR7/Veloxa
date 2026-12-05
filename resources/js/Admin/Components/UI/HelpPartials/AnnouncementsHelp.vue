<script setup>
import { 
    Megaphone, 
    HelpCircle, 
    Radio, 
    Target, 
    Bell, 
    UserCheck, 
    Users, 
    Clock, 
    AlertTriangle, 
    ShieldCheck, 
    Layers, 
    Archive, 
    CheckCircle2, 
    LayoutDashboard,
    MessageSquare,
    Eye
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Megaphone :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Pusat Pengumuman & Siaran Informasi (Announcements)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Saluran komunikasi resmi terpadu di sistem ERP Trois Dinamika Sentosa untuk menyebarkan maklumat operasional, kebijakan direksi, jadwal pemeliharaan sistem (<em>maintenance</em>), hingga peringatan penting. Mendukung mode siaran publik serentak (<em>Broadcast</em>) ke seluruh staf maupun maklumat privat terarah (<em>Targeted</em>) ke klien atau staf tertentu.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Sistem Pengumuman ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Toa Digital & Notifikasi Real-Time</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Papan buletin terpusat yang otomatis mendistribusikan pesan teks ke panel popover lonceng Topbar staf internal dan banner informasi pada portal login mandiri klien.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kepastian Informasi & Bukti Komunikasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghindari miskomunikasi penting yang kerap tenggelam di aplikasi perpesanan pribadi (WhatsApp), memastikan seluruh pegawai membaca instruksi kerja, dan menyediakan rekam jejak pengumuman resmi.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Diterbitkan Admin & Diterima Dua Target</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        <strong>Dibuat oleh:</strong> Administrator, HRD, atau Manajemen dengan izin <code class="text-[10px] font-mono">create-announcements</code>.<br>
                        <strong>Penerima:</strong> Staf Internal (<span class="font-semibold text-purple-600 dark:text-purple-400">Staff</span>) atau Pengguna Portal Klien (<span class="font-semibold text-sky-600 dark:text-sky-400">Client</span>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kapan Saja & Dapat Ditargetkan Sesuai Kebutuhan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan saat ada perubahan jam operasional, hari libur nasional, pengingat tutup buku akhir bulan, instruksi darurat IT, atau surat edaran penagihan ke akun klien tertentu.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Lonceng Topbar & Portal Klien B2B</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Muncul di popover lonceng Topbar seluruh staf admin (<code class="font-mono text-[10px]">/api/announcements</code>) dan tayang di beranda dasbor portal mandiri klien yang ditargetkan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otomasi Filter Audiens & Saklar Status</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pilih Target Audiens (Staff vs Client), pilih Jenis Distribusi (Broadcast vs Targeted), tulis isi pesan, dan aktifkan saklar <code class="font-mono text-[10px]">is_active</code>.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Dua Model Distribusi: Broadcast vs Targeted -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="15" class="text-blue-600 dark:text-blue-400" />
                Mekanisme Distribusi: Broadcast (Publik) vs Targeted (Terarah)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <!-- Broadcast -->
                <div class="p-4 bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60 rounded-xl space-y-2">
                    <div class="flex items-center gap-2 font-bold text-sky-900 dark:text-sky-300 text-xs">
                        <Radio :size="16" class="text-sky-600 dark:text-sky-400 shrink-0" />
                        <span>1. Mode Broadcast (Siaran Universal)</span>
                    </div>
                    <p class="text-[11.5px] text-gray-700 dark:text-gray-300 leading-relaxed">
                        Pengumuman disiarkan secara terbuka ke <strong>seluruh pengguna</strong> dalam kategori audiens yang dipilih tanpa kecuali.
                    </p>
                    <div class="bg-white/80 dark:bg-gray-900/70 p-2.5 rounded-lg border border-sky-150 dark:border-sky-900/40 space-y-1 text-[11px]">
                        <strong class="text-sky-800 dark:text-sky-300 block">Skenario Penggunaan:</strong>
                        <ul class="list-disc pl-4 space-y-0.5 text-gray-600 dark:text-gray-400">
                            <li>Pemberitahuan libur cuti bersama hari raya seluruh karyawan.</li>
                            <li>Informasi pemadaman server/maintenance berkala di akhir pekan.</li>
                            <li>Surat edaran perubahan nomor rekening pembayaran resmi perusahaan.</li>
                        </ul>
                    </div>
                </div>

                <!-- Targeted -->
                <div class="p-4 bg-indigo-50/70 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/60 rounded-xl space-y-2">
                    <div class="flex items-center gap-2 font-bold text-indigo-900 dark:text-indigo-300 text-xs">
                        <Target :size="16" class="text-indigo-600 dark:text-indigo-400 shrink-0" />
                        <span>2. Mode Targeted (Siaran Khusus / Terarah)</span>
                    </div>
                    <p class="text-[11.5px] text-gray-700 dark:text-gray-300 leading-relaxed">
                        Pesan hanya ditujukan kepada <strong>klien atau staf tertentu</strong> yang dicentang secara spesifik. Pengguna lain tidak akan melihat pesan ini.
                    </p>
                    <div class="bg-white/80 dark:bg-gray-900/70 p-2.5 rounded-lg border border-indigo-150 dark:border-indigo-900/40 space-y-1 text-[11px]">
                        <strong class="text-indigo-800 dark:text-indigo-300 block">Skenario Penggunaan:</strong>
                        <ul class="list-disc pl-4 space-y-0.5 text-gray-600 dark:text-gray-400">
                            <li>Pemberitahuan khusus perpanjangan kontrak untuk PT Mitra Abadi.</li>
                            <li>Instruksi audit mendadak yang hanya dikirimkan kepada tim kasir & gudang.</li>
                            <li>Peringatan batas limit kredit (overdue) untuk klien korporat tertentu.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Integrasi Notifikasi Lonceng Topbar -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/30 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-3">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Bell :size="16" class="text-amber-600 dark:text-amber-400" />
                Integrasi Popover Lonceng Notifikasi di Topbar Admin
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Pengumuman internal untuk staf (<code class="font-bold">target_audience = 'staff'</code>) yang berstatus aktif (<code class="font-bold">is_active = true</code>) akan otomatis dihubungkan ke lonceng Topbar:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5 text-[11px]">
                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                    <strong class="text-amber-600 dark:text-amber-400 block font-bold">1. Titik Merah Indikator</strong>
                    <p class="text-gray-500 dark:text-gray-400">Jika ada pengumuman aktif baru, badge bulat merah akan menyala di atas icon lonceng Topbar seluruh staf.</p>
                </div>
                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                    <strong class="text-indigo-600 dark:text-indigo-400 block font-bold">2. Quick Popover Preview</strong>
                    <p class="text-gray-500 dark:text-gray-400">Saat lonceng diklik, jendela popover menampilkan judul pengumuman, cuplikan pesan, dan tanggal terbit secara ringkas.</p>
                </div>
                <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                    <strong class="text-emerald-600 dark:text-emerald-400 block font-bold">3. Real-Time Auto Refresh</strong>
                    <p class="text-gray-500 dark:text-gray-400">Ketika admin mematikan saklar `is_active`, pengumuman seketika lenyap dari lonceng staf tanpa perlu refresh halaman.</p>
                </div>
            </div>
        </div>

        <!-- 5. Panduan Pengelolaan Arsip & Soft Delete -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Archive :size="15" class="text-blue-600 dark:text-blue-400" />
                Manajemen Status: Aktif, Arsip & Penghapusan Permanen
            </h5>

            <div class="space-y-2 text-[11px]">
                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-2.5">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/60 dark:text-emerald-300 font-bold shrink-0 text-[10px]">A</span>
                    <div>
                        <strong class="text-gray-900 dark:text-white block font-bold">Saklar Aktif (is_active):</strong>
                        <p class="text-gray-500 dark:text-gray-400">Gunakan untuk menonaktifkan sementara siaran tanpa menghapus teks pengumuman. Pengumuman nonaktif tidak akan muncul di lonceng atau portal klien.</p>
                    </div>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-2.5">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/60 dark:text-amber-300 font-bold shrink-0 text-[10px]">B</span>
                    <div>
                        <strong class="text-gray-900 dark:text-white block font-bold">Arsip / Sampah (Soft Delete):</strong>
                        <p class="text-gray-500 dark:text-gray-400">Menghapus pengumuman akan memindahkannya ke tab Sampah (<code class="font-mono">status=deleted</code>). Anda dapat memulihkannya kembali (Restore) kapan saja.</p>
                    </div>
                </div>

                <div class="p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl flex items-start gap-2.5">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-rose-100 text-rose-800 dark:bg-rose-900/60 dark:text-rose-300 font-bold shrink-0 text-[10px]">C</span>
                    <div>
                        <strong class="text-gray-900 dark:text-white block font-bold">Penghapusan Permanen (Force Delete):</strong>
                        <p class="text-gray-500 dark:text-gray-400">Tindakan ini menghapus pengumuman dari basis data secara permanen dan hanya dapat dilakukan dari tab Sampah oleh pengguna berizin <code class="font-mono">delete-announcements</code>.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6. Kepatuhan Audit & Keamanan Informasi -->
        <div class="p-3.5 bg-amber-50/80 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-xl flex items-start gap-3">
            <ShieldCheck :size="20" class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-amber-900 dark:text-amber-200">
                <span class="font-bold block">Kepatuhan Etika Komunikasi & Jejak Audit</span>
                <p class="text-[11px] leading-relaxed">
                    Pengumuman yang disiarkan bersifat mengikat sebagai instruksi perusahaan. Pastikan isi pengumuman telah divalidasi oleh pimpinan terkait. Seluruh pembuatan, pengeditan, dan penghapusan pengumuman dicatat secara permanen di <strong>Audit Logs</strong> beserta identitas staf pembuatnya.
                </p>
            </div>
        </div>

    </div>
</template>
