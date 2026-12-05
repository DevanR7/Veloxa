<script setup>
import { 
    Clock, 
    HelpCircle, 
    CalendarClock, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Building2, 
    Terminal, 
    Sparkles, 
    Layers, 
    FileSpreadsheet,
    Lock,
    ArrowRightLeft
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-purple-50 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-purple-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Clock :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-purple-950 dark:text-purple-200">
                    Modul Sesi Presensi Harian (Presence Sessions)
                </h4>
                <p class="text-xs text-purple-800 dark:text-purple-300 mt-1 leading-relaxed">
                    Pusat manajemen jendela waktu (<em>time window</em>) kehadiran harian karyawan di ERP Trois Dinamika Sentosa. Mengontrol kapan gerbang presensi mandiri dibuka dan ditutup, menggerakkan sinkronisasi scheduler otomatis tengah malam (<em>midnight cron job</em>), serta mengisolasi visibilitas sesi kehadiran antar kantor cabang.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-purple-500" /> Analisis Konseptual 5W + 1H — Sesi Presensi di ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Instansiasi Fisik Kalender Jadwal Kerja</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pintu gerbang digital berwujud tanggal spesifik yang diturunkan dari template Jadwal Kerja berulang atau dibentuk secara manual untuk shift lembur insidental.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Disiplin Jam Kerja & Presisi Payroll</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah manipulasi absensi liar di luar jam operasional, mengisolasi jadwal cabang berbeda zona, serta menjadi dasar sah evaluasi status terlambat dan kalkulasi tunjangan kehadiran.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otoritas HRD & Administrator Cabang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh Personalia/HRD berizin <code>view-presence-sessions</code> dan <code>create-presence-sessions</code>. Karyawan umum hanya menjadi pihak pengisi kehadiran melalui portal Presensi Saya.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Generate Pukul 00:00 & Sesi Dadakan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem cron otomatis membangkitkan sesi pada pukul 00:00 tengah malam setiap hari. Jika ada jadwal baru yang dibuat siang hari, HR dapat langsung membuat sesi manual untuk hari H.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu SDM &gt; Sesi Presensi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola di <code>/admin/presence-sessions</code> dan tercermin seketika ke halaman swalayan karyawan di <code>/admin/my-presence</code> sesuai filter cabang masing-masing.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Validasi Anti-Overlap & Evaluasi Jam</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem memverifikasi ketiadaan tabrakan jam pada tanggal/cabang yang sama. Waktu check-in karyawan divalidasi: tepat waktu jika &le; <code>end_time</code>, dan terlambat jika melebihi batas.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Mekanisme Penjadwalan Otomatis (Midnight Cron Scheduler) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Sparkles :size="14" class="text-purple-500" /> 3 Alur Kerja Otomatisasi Midnight Cron Scheduler
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="font-bold text-purple-700 dark:text-purple-400 flex items-center gap-1.5">
                        <CalendarClock :size="15" /> 1. Evaluasi Hari (DayOfWeekIso)
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed text-[11px]">
                        Cron <code>presence:generate-sessions</code> mendeteksi hari berjalan (1=Senin s/d 7=Minggu) dan memfilter template jadwal berstatus <code>is_active = true</code>.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="font-bold text-purple-700 dark:text-purple-400 flex items-center gap-1.5">
                        <ShieldCheck :size="15" /> 2. Pemeriksaan Anti-Duplikasi
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed text-[11px]">
                        Sistem mengecek apakah sesi untuk jadwal tersebut pada hari ini sudah terbentuk. Jika sudah ada, sistem melewatinya agar tidak terjadi penggandaan sesi.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="font-bold text-purple-700 dark:text-purple-400 flex items-center gap-1.5">
                        <Terminal :size="15" /> 3. Pembentukan Record Sesi
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed text-[11px]">
                        Record sesi tercipta otomatis dengan format penamaan <code>[Nama Jadwal] - [Tanggal]</code>, status awal <code>open</code>, mewarisi jam dan flag <code>is_auto_close</code>.
                    </p>
                </div>
            </div>

            <div class="p-3 bg-purple-50 dark:bg-purple-950/20 rounded-xl border border-purple-200 dark:border-purple-800/40 text-[11px] text-purple-900 dark:text-purple-300 flex items-start gap-2">
                <Terminal :size="15" class="shrink-0 mt-0.5 text-purple-600 dark:text-purple-400" />
                <div>
                    <strong>Catatan Lingkungan Pengujian (Local Development):</strong> Di server produksi, scheduler dijalankan otomatis oleh crontab Linux. Pada komputer lokal/staging, jalankan perintah terminal <code>php artisan schedule:work</code> atau eksekusi langsung <code>php artisan presence:generate-sessions</code> untuk memicu pembuatan sesi seketika.
                </div>
            </div>
        </div>

        <!-- 4. Validasi Anti-Overlap & Isolasi Multi-Cabang -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-purple-500" /> Aturan Integritas Sistem & Isolasi Cabang
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                        <AlertTriangle :size="14" class="text-amber-500" />
                        Validasi Anti-Overlap (Tumpang Tindih Jam)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed text-[11px]">
                        Sistem database ERP menolak keras pembuatan sesi yang bertabrakan rentang jamnya pada tanggal dan cabang yang sama:
                    </p>
                    <div class="p-2 bg-gray-50 dark:bg-gray-900 rounded font-mono text-[10px] text-gray-700 dark:text-gray-300 space-y-0.5 border border-gray-200 dark:border-gray-800">
                        <div>&bull; start_time baru berada di antara rentang sesi lama</div>
                        <div>&bull; end_time baru berada di antara rentang sesi lama</div>
                        <div>&bull; rentang baru melingkupi seluruh durasi sesi lama</div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                        <Building2 :size="14" class="text-blue-500" />
                        Isolasi Multi-Cabang (Branch Isolation)
                    </h6>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 text-[11px]">
                        <li class="flex items-start gap-1.5">
                            <CheckCircle2 :size="12" class="text-emerald-500 mt-0.5 shrink-0" />
                            <span><strong>Sesi Cabang Tertentu:</strong> Hanya muncul di portal presensi karyawan cabang tersebut.</span>
                        </li>
                        <li class="flex items-start gap-1.5">
                            <CheckCircle2 :size="12" class="text-emerald-500 mt-0.5 shrink-0" />
                            <span><strong>Sesi Global (HQ):</strong> Dapat diakses staf kantor pusat tanpa cabang khusus.</span>
                        </li>
                        <li class="flex items-start gap-1.5">
                            <Lock :size="12" class="text-amber-500 mt-0.5 shrink-0" />
                            <span><strong>Admin Cabang Terkunci:</strong> Otomatis hanya bisa membuat sesi untuk cabangnya sendiri.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 5. Matriks Parameter Input Sesi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileSpreadsheet :size="14" class="text-purple-500" /> Matriks Field Konfigurasi Sesi
            </h5>
            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl shadow-sm">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200 uppercase font-semibold text-[10px]">
                        <tr>
                            <th class="p-2.5">Field Input</th>
                            <th class="p-2.5">Tipe & Aturan</th>
                            <th class="p-2.5">Dampak Sistemik & Perilaku Frontend</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Nama Sesi</td>
                            <td class="p-2.5">String (Max 255)</td>
                            <td class="p-2.5">Judul visual di kartu Presensi Saya (misal: "Shift Pagi - 16 Sep 2026").</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Tanggal Sesi (Date)</td>
                            <td class="p-2.5">Date (YYYY-MM-DD)</td>
                            <td class="p-2.5">Karyawan hanya bisa absen jika tanggal server hari ini cocok dengan field ini.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Jam Buka (Start Time)</td>
                            <td class="p-2.5">Format H:i (24 jam)</td>
                            <td class="p-2.5">Tombol absen belum bisa diklik sebelum jam ini ("Sesi belum dimulai").</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Jam Tutup (End Time)</td>
                            <td class="p-2.5">Format H:i (&gt; Start Time)</td>
                            <td class="p-2.5">Batas tepat waktu. Absen setelah waktu ini otomatis berstatus <strong>Terlambat (Late)</strong>.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Tutup Otomatis (is_auto_close)</td>
                            <td class="p-2.5">Boolean Flag</td>
                            <td class="p-2.5">Jika aktif, tombol absen dinonaktifkan permanen begitu <code>end_time</code> terlewati.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Status Sesi</td>
                            <td class="p-2.5">Enum ('open', 'closed')</td>
                            <td class="p-2.5">Sakelar darurat HRD untuk menutup sesi lebih cepat sebelum jam tutup berakhir.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 6. Alert Peringatan & Tips Cerdas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" /> Tips Pembuatan Sesi Dadakan di Hari H
            </div>
            <p class="text-amber-700 dark:text-amber-400/90 leading-relaxed">
                Jika Anda baru saja mendaftarkan jadwal presensi rutin baru di siang hari, otomatisasi cron tengah malam sudah terlewat untuk hari ini. Segera buat sesi manual hari ini dengan mengklik tombol <strong>Tambah Sesi</strong> agar karyawan dapat langsung melakukan presensi masuk di hari H.
            </p>
        </div>

    </div>
</template>



