<script setup>
import { HardDriveDownload, AlertTriangle, ShieldCheck, DatabaseBackup } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        
        <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 flex gap-4 items-start">
            <div class="bg-blue-500 rounded-lg p-2 text-white shrink-0 mt-0.5">
                <DatabaseBackup :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-900">Manajemen Backup Data</h4>
                <p class="text-sm text-blue-800 mt-1 leading-relaxed">
                    Fitur ini memungkinkan Anda untuk mencadangkan (backup) seluruh data sistem Veloxa, termasuk database dan file unggahan pengguna (seperti foto profil, nota, dokumen pendukung). Backup dibuat dalam format <strong>.zip</strong> yang dapat Anda unduh dan simpan secara offline.
                </p>
            </div>
        </div>

        <div>
            <h4 class="text-sm font-bold text-gray-900 mb-2">Automasi & Manual Backup</h4>
            <ul class="list-disc pl-5 text-sm text-gray-600 space-y-1.5">
                <li><strong>Otomatis:</strong> Sistem secara otomatis melakukan proses pencadangan setiap hari pada pukul 02:00 dini hari, dan membersihkan backup lama pada pukul 01:30.</li>
                <li><strong>Manual:</strong> Anda dapat membuat file backup baru secara instan kapan saja dengan menekan tombol <em>Buat Backup Baru</em> di halaman manajemen.</li>
            </ul>
        </div>

        <div class="bg-rose-50 border border-rose-200 rounded-xl p-4 flex gap-4 items-start">
            <div class="bg-rose-500 rounded-lg p-2 text-white shrink-0 mt-0.5">
                <AlertTriangle :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-rose-900">PERINGATAN KERAS: Tentang Restore / Pemulihan Data</h4>
                <p class="text-sm text-rose-800 mt-1 leading-relaxed">
                    Mengembalikan (Restore) file backup akan menimpa <strong>SELURUH</strong> data Anda secara total. Sistem akan dikembalikan ke kondisi persis seperti pada jam & tanggal saat file backup tersebut dibuat.
                    <br><br>
                    <strong>Segala data, transaksi, user baru, atau file yang diunggah setelah waktu backup tersebut akan hilang selamanya.</strong>
                </p>
            </div>
        </div>

        <div>
            <h4 class="text-sm font-bold text-gray-900 mb-2">Cara Menggunakan File Backup (Restore)</h4>
            <p class="text-sm text-gray-600 leading-relaxed mb-3">
                Demi keamanan dan integritas data, proses pemulihan (restore) <strong>tidak dapat dilakukan melalui antarmuka (website)</strong>. Proses upload file ratusan megabyte melalui web rentan terhadap koneksi terputus dan timeout, yang berpotensi merusak (corrupt) seluruh website Anda di tengah proses.
            </p>
            <p class="text-sm text-gray-600 leading-relaxed font-semibold mb-2">Ikuti prosedur standar industri berikut untuk memulihkan data:</p>
            
            <div class="space-y-3 mt-3">
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                    <h5 class="text-[13px] font-bold text-gray-800 flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded bg-gray-200 text-gray-700 text-xs">1</span>
                        Ekstrak File ZIP
                    </h5>
                    <p class="text-xs text-gray-600 mt-1 pl-7">
                        Unduh file backup <code>.zip</code>, lalu ekstrak di komputer Anda. Anda akan menemukan folder <code>db-dumps</code> (berisi database <code>.sql</code>) dan folder <code>storage</code> (berisi file-file).
                    </p>
                </div>
                
                <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                    <h5 class="text-[13px] font-bold text-gray-800 flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded bg-gray-200 text-gray-700 text-xs">2</span>
                        Restore Database (SQL)
                    </h5>
                    <p class="text-xs text-gray-600 mt-1 pl-7">
                        Buka aplikasi manajemen database Anda (phpMyAdmin, TablePlus, atau DBeaver). Lakukan <strong>Import</strong> menggunakan file <code>.sql</code> dari folder <code>db-dumps</code> tersebut untuk menimpa struktur dan isi tabel saat ini.
                    </p>
                </div>

                <div class="bg-gray-50 border border-gray-200 rounded-lg p-3">
                    <h5 class="text-[13px] font-bold text-gray-800 flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded bg-gray-200 text-gray-700 text-xs">3</span>
                        Restore File (Opsional)
                    </h5>
                    <p class="text-xs text-gray-600 mt-1 pl-7">
                        Jika ada foto atau dokumen yang juga hilang, salin isi dari folder <code>storage</code> hasil ekstraksi ke folder <code>storage/app</code> di dalam server (VPS/Hosting) Anda.
                    </p>
                </div>
            </div>
        </div>

    </div>
</template>
