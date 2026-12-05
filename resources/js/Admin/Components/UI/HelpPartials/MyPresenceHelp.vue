<script setup>
import { 
    UserCheck, 
    Clock, 
    MapPin, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Building2, 
    HelpCircle, 
    Layers, 
    Sparkles, 
    Smartphone, 
    KeyRound, 
    History,
    FileText,
    Wifi
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <UserCheck :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Presensi Mandiri Karyawan (My Presence)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Portal layanan mandiri (<em>self-service</em>) pencatatan kehadiran harian seluruh staf di ERP Trois Dinamika Sentosa. Dilengkapi verifikasi geolokasi satelit GPS otomatis, mekanisme toleransi kegagalan sinyal (<em>3-second GPS fallback</em>), evaluasi status ketepatan jam kerja real-time, serta akses histori absensi transparan.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Portal Presensi Mandiri
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Portal Swadaya Kehadiran Pegawai</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Antarmuka digital bagi pegawai untuk melakukan check-in harian secara mandiri melalui web browser di PC kantor maupun smartphone tanpa ketergantungan pada mesin fingerprint fisik yang rawan rusak.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Transparansi Status & Bebas Antrean Fisik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghilangkan antrean presensi di pintu masuk, mencegah titip absen berkat validasi koordinat GPS & IP jaringan kantor, serta memberi kepastian langsung status hadir (Tepat Waktu vs Terlambat).
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Seluruh Staf Terdaftar yang Memiliki Profil Karyawan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat diakses oleh seluruh pegawai aktif. Akun user wajib sudah ditautkan oleh HRD ke entitas tabel master <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">employees</code> agar sesi presensi terbuka.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Di Jam Operasional Buka Sesi Hari Berjalan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dilakukan setiap hari kerja begitu staf tiba di area kantor atau memulai shift kerja, tepat di antara waktu jam buka (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">start_time</code>) dan jam tutup (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">end_time</code>).
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu SDM & Presensi > Presensi Saya</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diakses melalui rute <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">/admin/my-presence</code>. Karyawan hanya dapat melihat sesi yang dialokasikan untuk cabang kantor tempat mereka bertugas.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">One-Click Check-in & Autentikasi Lokasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Karyawan membuka tab sesi aktif, menekan tombol Catat Kehadiran, browser meminta izin GPS, memasukkan catatan kerja opsional, lalu server memvalidasi integritas dan mencatat stempel waktu kehadiran.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Dua Pilar Keamanan Portal Presensi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <KeyRound :size="14" class="text-teal-500" /> Dua Pilar Keamanan & Prasyarat Portal Presensi
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <CheckCircle2 class="text-teal-500" :size="14" /> 1. Penautan Wajib Profil Karyawan
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem menolak akun user umum (<em>generic user</em>) yang belum ditautkan dengan tabel master <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">employees</code>. Jika muncul peringatan <i>"Akun login Anda belum terhubung dengan data Karyawan"</i>, hubungi admin HRD untuk melakukan sinkronisasi profil user.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <Building2 class="text-emerald-500" :size="14" /> 2. Isolasi Lokasi & Hak Cabang
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pegawai yang bertugas di Cabang A hanya dapat melihat kartu sesi yang diperuntukkan bagi Cabang A atau sesi bertarget Global. Karyawan dicegah dari sistemik untuk melakukan presensi pada sesi cabang lain.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Panduan Operasional: Alur Langkah Presensi Masuk -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Sparkles :size="14" class="text-teal-500" /> Panduan Operasional: Tiga Langkah Presensi Masuk
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="w-6 h-6 rounded-full bg-teal-100 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300 font-bold text-xs flex items-center justify-center">1</div>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Buka Tab Sesi Aktif</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Masuk ke menu <strong>Presensi Saya</strong>. Pada tab <i>Sesi Aktif Hari Ini</i>, periksa shift kerja yang dibuka. Pastikan badge sesi berwarna hijau (<strong>Buka</strong>).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="w-6 h-6 rounded-full bg-teal-100 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300 font-bold text-xs flex items-center justify-center">2</div>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Klik & Izinkan Lokasi</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Klik tombol <strong>Catat Kehadiran</strong>. Jika muncul dialog izin <i>"Ingin mengetahui lokasi Anda"</i>, pilih <strong>Allow / Izinkan</strong> agar koordinat satelit GPS tercatat.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <div class="w-6 h-6 rounded-full bg-teal-100 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300 font-bold text-xs flex items-center justify-center">3</div>
                    <h6 class="font-bold text-xs text-gray-900 dark:text-white">Konfirmasi & Catatan</h6>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed">
                        Periksa indikator (Tepat Waktu vs Terlambat). Isi kolom <i>Catatan</i> jika memiliki informasi dinas khusus, lalu klik <strong>Konfirmasi Hadir</strong>.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Kondisi Waktu & Penentuan Status Kehadiran -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Clock :size="14" class="text-teal-500" /> Kondisi Waktu & Penentuan Status Kehadiran
            </h5>
            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl shadow-sm">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-800 dark:text-gray-200 uppercase font-semibold text-[10px] border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="p-2.5">Kondisi Jam Absen vs Sesi</th>
                            <th class="p-2.5">Pengaturan Sesi</th>
                            <th class="p-2.5">Respon Sistem ERP</th>
                            <th class="p-2.5">Status Record Log</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/40">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Sebelum Jam Mulai (&lt; start_time)</td>
                            <td class="p-2.5">Semua tipe sesi</td>
                            <td class="p-2.5 text-amber-600 dark:text-amber-400 font-medium">Ditolak: "Sesi presensi belum dibuka"</td>
                            <td class="p-2.5">- (Tidak tersimpan)</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/40">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Di antara start_time s/d end_time</td>
                            <td class="p-2.5">Semua tipe sesi</td>
                            <td class="p-2.5 text-emerald-600 dark:text-emerald-400 font-medium">Diterima Sukses</td>
                            <td class="p-2.5 font-bold text-emerald-600">Tepat Waktu (on_time)</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/40">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Setelah Jam Tutup (&gt; end_time)</td>
                            <td class="p-2.5">is_auto_close = false</td>
                            <td class="p-2.5 text-amber-600 dark:text-amber-400 font-medium">Diterima dengan Flag Peringatan</td>
                            <td class="p-2.5 font-bold text-amber-600">Terlambat (late)</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/40">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Setelah Jam Tutup (&gt; end_time)</td>
                            <td class="p-2.5">is_auto_close = true</td>
                            <td class="p-2.5 text-red-600 dark:text-red-400 font-medium">Ditolak: "Waktu sesi presensi sudah habis"</td>
                            <td class="p-2.5">- (Sesi Terkunci)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 6. Tab Riwayat Kehadiran Pribadi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <History :size="14" class="text-teal-500" /> Tab Riwayat Kehadiran Saya: Monitoring Mandiri & Transparansi
            </h5>
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Pilih tab <strong>Riwayat Kehadiran Saya</strong> untuk meninjau rekaman kehadiran Anda dari waktu ke waktu. Anda dapat menyaring riwayat berdasarkan rentang <i>Tanggal Mulai</i> dan <i>Tanggal Akhir</i>, serta mengklik tombol <strong>Detail</strong> untuk memeriksa stempel waktu detik dan bukti titik koordinat geolokasi satelit yang tersimpan aman di server database.
                </p>
            </div>
        </div>

        <!-- 7. Solusi Kendala & Tanya Jawab Teknis -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Solusi Kendala Presensi & Pertanyaan Sering Diajukan
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Mengapa muncul pesan "Anda sudah melakukan presensi di sesi ini"?</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap pegawai hanya diperbolehkan melakukan 1 kali presensi aktif per sesi. Kartu sesi akan berubah warna menjadi hijau dengan status <i>Sudah Absen</i>. Jika ada kesalahan data yang perlu diulang, hubungi tim HRD untuk menganulir status presensi awal Anda terlebih dahulu.
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Bagaimana jika GPS lemah di dalam gedung kantor?</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem memiliki <strong>toleransi fallback 3 detik</strong>. Jika koordinat satelit GPS tidak kunjung merespons dalam 3 detik, sistem tetap mengirimkan presensi Anda dan memverifikasi keabsahan kehadiran melalui deteksi alamat IP jaringan WiFi kantor yang tercatat di server.
                    </p>
                </div>
            </div>
        </div>

        <!-- 8. Alert / Peringatan Disiplin Kerja -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Kejujuran & Disiplin Kerja:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                ERP Trois Dinamika Sentosa mencatat stempel waktu presensi langsung dari jam atom server (bukan waktu lokal di smartphone/laptop pengguna). Upaya memanipulasi jam lokal atau memalsukan lokasi (mock GPS) akan terdeteksi pada audit trail log dan dapat dikenakan sanksi disiplin sesuai peraturan ketenagakerjaan perusahaan.
            </p>
        </div>

    </div>
</template>
