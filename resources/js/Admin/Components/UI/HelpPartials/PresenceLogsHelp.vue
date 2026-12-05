<script setup>
import { 
    ClipboardCheck, 
    Clock, 
    MapPin, 
    Globe, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Building2, 
    FileSpreadsheet, 
    HelpCircle, 
    Layers, 
    Filter, 
    RotateCcw, 
    UserCheck,
    Edit3,
    Terminal,
    Lock
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ClipboardCheck :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                    Modul Log & Audit Trail Presensi Karyawan (Presence Logs)
                </h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Buku besar rekaman transaksional kehadiran seluruh personel perusahaan di ERP Trois Dinamika Sentosa. Mengontrol validasi integritas anti-duplikasi kehadiran, audit forensik stempel waktu detik, koordinat geolokasi satelit GPS dan alamat IP jaringan, serta tata kelola koreksi manual HR terotorisasi untuk integrasi penggajian (Payroll).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis Konseptual 5W + 1H — Audit Presensi di ERP
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Buku Rekam Transaksional Kehadiran Personel</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Catatan forensik bukti fisik kehadiran setiap pegawai mencakup stempel waktu detik (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">attended_at</code>), status kepatuhan (Tepat Waktu, Terlambat, Dibatalkan), titik koordinat peta (Latitude & Longitude), alamat IP jaringan, dan catatan riwayat intervensi HR.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Basis Penggajian & Pencegah Dispute Kehadiran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah perselisihan (<em>dispute</em>) kehadiran antar pegawai dan atasan, menyediakan data mentah untuk tunjangan kehadiran, uang makan, lembur, dan potongan denda keterlambatan pada modul Payroll, serta menjamin kedisiplinan kerja antar-cabang.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Audit Trail Tim HRD & Supervisor Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diawasi oleh Personalia/HRD dan Kepala Cabang berizin wewenang Spatie (<code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">view-presence-logs</code>, <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">create-presence-logs</code>, <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">edit-presence-logs</code>, <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">delete-presence-logs</code>).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otomatis Saat Check-in & Koreksi Insidental</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Terbentuk seketika saat pegawai menekan tombol check-in di modul presensi mandiri, atau dibuat secara manual oleh HR Administrator apabila karyawan mengalami kendala perangkat fisik (baterai habis, smartphone rusak, atau mati listrik kantor).
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu SDM & Presensi > Log Presensi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code class="text-[11px] bg-gray-100 dark:bg-gray-900 px-1 py-0.5 rounded">/admin/presence-logs</code>. Rekaman terisolasi otomatis berdasarkan relasi cabang kantor masing-masing karyawan untuk menjaga privasi antar-unit.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Verifikasi Ganda IP & Satelit Geolocation</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Peramban klien menangkap koordinat satelit GPS lalu mengirim payload terenkripsi ke server. Backend mencocokkan IP Address pengirim dengan subnet router kantor, memeriksa status sesi, lalu mengunci status kehadiran.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Fitur Forensik Keamanan & Validasi Sistem -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-emerald-500" /> Fitur Forensik Keamanan & Validasi Sistem Presensi
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- Anti Double Check-in Protection -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <Lock class="text-emerald-500" :size="14" /> Proteksi Anti-Duplikasi (Anti-Double Check-in)
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mengunci integritas tabel kehadiran dengan aturan unik terprogram di level database:
                    </p>
                    <div class="p-2.5 bg-gray-100 dark:bg-gray-900 rounded font-mono text-[11px] text-gray-700 dark:text-gray-300 space-y-0.5 border border-gray-200 dark:border-gray-800">
                        <div>WHERE presence_session_id = :session_id</div>
                        <div>  AND employee_id = :employee_id</div>
                        <div>  AND status != 'cancelled'</div>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        Seorang staf <strong>dilarang keras</strong> memiliki 2 record aktif pada sesi yang sama. Upaya duplikasi akan langsung ditolak sistem dengan pesan error integritas.
                    </p>
                </div>

                <!-- Geolocation & IP Network Trace -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <MapPin class="text-rose-500" :size="14" /> Verifikasi Koordinat GPS & Pelacakan IP
                    </h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap log presensi mencatat dua bukti forensik digital otentik:
                    </p>
                    <ul class="space-y-1.5 text-xs text-gray-600 dark:text-gray-300">
                        <li class="flex items-start gap-1.5">
                            <CheckCircle2 :size="13" class="text-emerald-500 mt-0.5 shrink-0" />
                            <span><strong>Latitude & Longitude:</strong> Titik koordinat satelit geolokasi akurat saat karyawan menekan tombol check-in di browser.</span>
                        </li>
                        <li class="flex items-start gap-1.5">
                            <CheckCircle2 :size="13" class="text-emerald-500 mt-0.5 shrink-0" />
                            <span><strong>IP Address Jaringan:</strong> Mendeteksi apakah presensi dikirim dari jaringan WiFi router kantor cabang atau kuota seluler dari luar kantor.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Matriks Status Kehadiran & Dampak Operasional -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileSpreadsheet :size="14" class="text-emerald-500" /> Matriks Status Kehadiran & Dampak Operasional Payroll
            </h5>
            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl shadow-sm">
                <table class="w-full text-left text-xs text-gray-600 dark:text-gray-300">
                    <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-800 dark:text-gray-200 uppercase font-semibold text-[10px] border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="p-2.5">Status Log</th>
                            <th class="p-2.5">Badge Visual</th>
                            <th class="p-2.5">Kondisi Pemicu</th>
                            <th class="p-2.5">Efek Terhadap Payroll & Evaluasi Disiplin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/40">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Tepat Waktu (on_time)</td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                    Tepat Waktu
                                </span>
                            </td>
                            <td class="p-2.5">Presensi masuk dicatat pada waktu &le; jam batas tutup sesi (<code>end_time</code>).</td>
                            <td class="p-2.5">Menerima tunjangan kehadiran penuh tanpa potongan penalti disiplin kerja.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/40">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Terlambat (late)</td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                    Terlambat
                                </span>
                            </td>
                            <td class="p-2.5">Presensi masuk dicatat setelah <code>end_time</code> pada sesi dengan <code>is_auto_close = false</code>.</td>
                            <td class="p-2.5">Dapat dikenakan potongan denda keterlambatan sesuai kebijakan HRD cabang terkait.</td>
                        </tr>
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/40">
                            <td class="p-2.5 font-bold text-gray-900 dark:text-white">Dibatalkan (cancelled)</td>
                            <td class="p-2.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300">
                                    Dibatalkan
                                </span>
                            </td>
                            <td class="p-2.5">HR melakukan anulir record via tombol <strong>Batalkan</strong> atau aksi Edit manual.</td>
                            <td class="p-2.5">Log diabaikan dari kalkulasi payroll, dan membuka kunci bagi staf untuk presensi ulang jika diperlukan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 5. SOP Prosedur Koreksi Manual HR -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Edit3 :size="14" class="text-emerald-500" /> Standard Operating Procedure (SOP) Koreksi Manual HR
            </h5>
            <div class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2.5">
                <ol class="list-decimal list-inside space-y-2 text-xs text-gray-600 dark:text-gray-300">
                    <li>
                        <strong>Verifikasi Bukti Riil:</strong> Sebelum menambahkan atau mengubah log presensi staf, minta bukti kehadiran fisik (surat tugas luar kota, rekaman CCTV lobi kantor, atau instruksi resmi dari pimpinan departemen).
                    </li>
                    <li>
                        <strong>Navigasi Modul Log Presensi:</strong> Buka menu <code>SDM &gt; Log Presensi</code>, manfaatkan filter sesi atau masukkan nama pegawai yang bersangkutan pada kotak pencarian cepat.
                    </li>
                    <li>
                        <strong>Koreksi Data (Edit):</strong> Jika jam absen atau status keliru (misal staf ter-flag terlambat padahal sedang menangani server darurat), klik tombol <strong>Edit</strong>, ubah status menjadi <i>on_time</i>, dan wajib mengisi alasan lengkap pada kolom <strong>Catatan</strong> untuk audit forensik.
                    </li>
                    <li>
                        <strong>Penambahan Manual (Create):</strong> Jika staf sama sekali tidak bisa mengakses ponsel, klik <strong>Tambah Presensi</strong>, pilih Sesi yang aktif, pilih Karyawan, set waktu kehadiran sebenarnya, dan simpan. Cabang record akan otomatis terkunci ke cabang karyawan tersebut.
                    </li>
                    <li>
                        <strong>Pembatalan Cepat (Quick Cancel):</strong> Gunakan tombol aksi pembatalan untuk menganulir kesalahan input tanpa menghapus histori audit jejak forensik sistem.
                    </li>
                </ol>
            </div>
        </div>

        <!-- 6. Tanya Jawab & Troubleshooting Lapangan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Solusi Kendala Presensi & Tanya Jawab Teknis
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Mengapa koordinat Latitude & Longitude kosong (-) pada log tertentu?</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Koordinat kosong terjadi jika: (1) Karyawan menolak izin lokasi (GPS Permission) di browser mereka saat check-in, (2) Karyawan mengakses peramban melalui protokol non-HTTPS di luar jaringan lokal, atau (3) Log presensi tersebut diinput secara manual oleh HR melalui form dashboard admin.
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Apakah menghapus log presensi akan menghapus data karyawan?</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghapus log presensi hanya menghapus rekaman kehadiran pada sesi tersebut dan sama sekali <strong>tidak memengaruhi data profil master karyawan</strong>. Namun, tindakan penghapusan permanen tidak disarankan karena menghilangkan jejak audit (lebih baik ubah status menjadi <i>cancelled</i>).
                    </p>
                </div>
            </div>
        </div>

        <!-- 7. Alert / Peringatan Sistem Integritas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Keamanan & Integritas Penggajian:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Seluruh aksi modifikasi manual (Edit, Batal, Tambah) pada Log Presensi dicatat ke dalam audit trail database. Jangan melakukan pembatalan massal log presensi yang telah melewati periode tutup buku bulanan Payroll karena dapat memicu selisih perhitungan lembur dan tunjangan pajak PPh 21 karyawan.
            </p>
        </div>

    </div>
</template>
