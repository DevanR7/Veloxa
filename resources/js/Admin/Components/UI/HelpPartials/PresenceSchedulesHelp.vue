<script setup>
import { 
    CalendarClock, 
    HelpCircle, 
    Calendar, 
    Clock, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Building2, 
    Layers, 
    FileSpreadsheet, 
    Sliders,
    Archive,
    RotateCcw
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <CalendarClock :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">
                    Modul Master Template Jadwal Presensi &amp; Shift (Presence Schedules)
                </h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Pusat konfigurasi cetak biru (<em>blueprint</em>) jam kerja berulang mingguan karyawan di ERP Trois Dinamika Sentosa. Mengatur hari operasional rutin (Senin s/d Minggu), toleransi jam buka dan jam tutup, status tutup otomatis, serta cabang penempatan yang menjadi acuan otomatisasi pembentukan sesi harian.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konseptual 5W + 1H — Jadwal Presensi di ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Cetak Biru Shift Kerja Berulang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Konfigurasi master jadwal mingguan yang menetapkan hari kerja (angka ISO 1–7), jam mulai buka, batas jam akhir tepat waktu, dan cabang sasaran.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otomasi HR &amp; Eliminasi Kerja Repetitif</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Meniadakan keharusan tim HR membuat sesi manual setiap hari sepanjang tahun, menstandarisasi jam kerja divisi, dan mengunci aturan kehadiran yang konsisten.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Manajer HRD &amp; Lead Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh pengelola HR dengan hak akses <code>view-presence-schedules</code> dan <code>create-presence-schedules</code> untuk menyusun ritme shift kerja staf.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Setup Awal, Cabang Baru, &amp; Shift Gilir</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi saat implementasi awal sistem, penambahan unit kantor baru, atau ketika ada penyesuaian rotasi shift operasional toko/gudang.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu SDM &gt; Jadwal Presensi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola di <code>/admin/presence-schedules</code>. Perubahan pada jadwal induk dibaca oleh cron midnight untuk melahirkan sesi hari terkait di masa depan.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemetaan Hari ISO &amp; Pewarisan Parameter</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mencocokkan field <code>day_of_week</code> (1–7) dengan hari kalender. Parameter jam dan auto-close langsung diwariskan ke sesi harian.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Relasi Blueprint Master vs Sesi Transaksional -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-blue-500" /> Relasi Arsitektur: Blueprint Master vs Sesi Transaksi
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="font-bold text-blue-700 dark:text-blue-400 flex items-center gap-1.5">
                        <Sliders :size="15" /> Master Jadwal (presence_schedules)
                    </div>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 text-[11px]">
                        <li>&bull; Tidak memiliki tanggal fisik kalender (hanya angka hari 1–7).</li>
                        <li>&bull; Berlaku selamanya hingga status diubah menjadi non-aktif / diarsipkan.</li>
                        <li>&bull; Tidak menyimpan log absensi karyawan secara langsung.</li>
                        <li>&bull; Mengedit jadwal tidak mengubah sesi hari ini yang sudah terbit di tengah malam.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="font-bold text-cyan-700 dark:text-cyan-400 flex items-center gap-1.5">
                        <Clock :size="15" /> Sesi Harian (presence_sessions)
                    </div>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 text-[11px]">
                        <li>&bull; Memiliki tanggal fisik kalender (misal: <code>2026-09-16</code>).</li>
                        <li>&bull; Merupakan record transaksi anak yang merujuk ke master jadwal.</li>
                        <li>&bull; Menjadi tempat menempelnya seluruh data log kehadiran pegawai.</li>
                        <li>&bull; Dapat ditutup atau dibuka darurat secara mandiri oleh HR.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Variasi Shift Kerja Mingguan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Calendar :size="14" class="text-blue-500" /> Tiga Pola Jam Operasional Standar
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                        Hari 1 s/d 5 (Senin - Jumat)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Shift Reguler Backoffice</h6>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px]">
                        Untuk divisi Administrasi, Finance, Akuntansi, dan HRD. Jam buka 08:00 WIB dan jam tutup presensi 17:00 WIB dengan auto-close aktif.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                        Hari 1 s/d 6 (Senin - Sabtu)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Shift Toko &amp; Logistik</h6>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px]">
                        Pola 6 hari kerja untuk staf gudang, driver ekspedisi, dan sales counter dengan jadwal kepulangan lebih awal pada hari Sabtu.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300">
                        Hari 6 atau 7 (Weekend)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Shift Lembur &amp; Proyek</h6>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px]">
                        Diaktifkan saat teknisi proyek lapangan atau staf instalasi memiliki penugasan khusus di akhir pekan.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Matriks Parameter Input Jadwal -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileSpreadsheet :size="14" class="text-blue-500" /> Matriks Field Template Jadwal
            </h5>
            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl shadow-sm">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200 uppercase font-semibold text-[10px]">
                        <tr>
                            <th class="p-2.5">Parameter Form</th>
                            <th class="p-2.5">Aturan Validasi</th>
                            <th class="p-2.5">Konsekuensi Sistemik</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Hari Kerja (day_of_week)</td>
                            <td class="p-2.5">Integer 1–7 (Senin=1 ... Minggu=7)</td>
                            <td class="p-2.5">Menentukan kecocokan dengan hari cron scheduler tengah malam.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Jam Buka (start_time)</td>
                            <td class="p-2.5">Format H:i (24 jam)</td>
                            <td class="p-2.5">Waktu paling awal tombol absen dapat diklik oleh karyawan di portal.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Jam Tutup (end_time)</td>
                            <td class="p-2.5">Format H:i (&gt; start_time)</td>
                            <td class="p-2.5">Batas waktu tepat waktu. Absen setelah jam ini berstatus <strong>Terlambat</strong>.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Tutup Otomatis (is_auto_close)</td>
                            <td class="p-2.5">Boolean Flag</td>
                            <td class="p-2.5">Diwariskan ke sesi harian. Mengunci gerbang absen jika jam tutup lewat.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Status Aktif (is_active)</td>
                            <td class="p-2.5">Boolean Flag</td>
                            <td class="p-2.5">Jika non-aktif, jadwal diarsipkan dan diabaikan oleh cron scheduler harian.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Target Cabang (branch_id)</td>
                            <td class="p-2.5">Nullable / Relasi Branch</td>
                            <td class="p-2.5">Jika kosong, berlaku sebagai jadwal global. Jika dipilih, sesi terisolasi ke cabang terkait.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 6. Alert Peringatan & Status Arsip -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" /> Tips Pengarsipan Jadwal
            </div>
            <p class="text-amber-700 dark:text-amber-400/90 leading-relaxed">
                Jika pola shift suatu cabang dihentikan sementara (misal saat renovasi gedung), ubah status jadwal menjadi non-aktif (<code>is_active = false</code>) daripada menghapusnya. Jadwal akan berpindah ke tab <strong>Diarsipkan</strong> dan riwayat sesi masa lalu tetap aman.
            </p>
        </div>

    </div>
</template>



