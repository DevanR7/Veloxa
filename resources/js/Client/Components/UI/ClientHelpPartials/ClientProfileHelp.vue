<script setup>
import { UserCog, Info, Camera, Lock, Building2, AlertTriangle, ShieldCheck } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-sky-50 dark:bg-sky-900/20 border border-sky-200 dark:border-sky-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-sky-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <UserCog :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-sky-950 dark:text-sky-200">Pengaturan Profil & Keamanan Akun</h4>
                <p class="text-xs text-sky-800 dark:text-sky-300 mt-1 leading-relaxed">
                    Pengelolaan identitas login pengguna, kredensial keamanan kata sandi, serta pembaruan data legalitas dan alamat penyerahan logistik perusahaan Anda.
                </p>
            </div>
        </div>

        <!-- Data yang bisa diubah -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-sky-600" /> Informasi Akun & Entitas Perusahaan
            </h5>

            <!-- Data Akun Login -->
            <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-2">
                <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                    <UserCog :size="14" class="text-sky-500" /> Data Kredensial Pengguna (Client User)
                </h6>
                <ul class="text-xs text-gray-600 dark:text-gray-300 pl-5 list-disc space-y-1.5 leading-relaxed">
                    <li><strong>Nama Lengkap:</strong> Nama resmi Anda yang muncul pada header portal dan riwayat log transaksi.</li>
                    <li><strong>Foto Avatar Profil:</strong> Foto personal format JPG/PNG/WebP (maks 2MB) untuk mempermudah identifikasi tim sales.</li>
                    <li><strong>Alamat Email:</strong> Bersifat permanen sebagai identitas login utama yang terlindungi verifikasi OTP.</li>
                </ul>
            </div>

            <!-- Keamanan Password -->
            <div class="bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-2">
                <h6 class="font-bold text-amber-900 dark:text-amber-200 text-xs flex items-center gap-1.5">
                    <Lock :size="14" class="text-amber-600 dark:text-amber-400" /> Keamanan Sandi & Otentikasi
                </h6>
                <ul class="text-xs text-amber-800 dark:text-amber-300 pl-5 list-disc space-y-1.5 leading-relaxed">
                    <li>Penggantian password mewajibkan input kata sandi lama sebagai bentuk verifikasi keamanan otentikasi.</li>
                    <li>Kata sandi baru minimal 8 karakter dengan kombinasi huruf, angka, dan karakter khusus.</li>
                    <li>Biarkan kolom kata sandi kosong jika Anda hanya ingin memperbarui profil atau foto avatar.</li>
                </ul>
            </div>

            <!-- Data Perusahaan -->
            <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-2">
                <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                    <Building2 :size="14" class="text-emerald-500" /> Data Entitas Perusahaan (Client)
                </h6>
                <ul class="text-xs text-gray-600 dark:text-gray-300 pl-5 list-disc space-y-1.5 leading-relaxed">
                    <li><strong>Nama Perusahaan:</strong> Identitas badan usaha (PT/CV) yang dicetak pada dokumen faktur dan surat jalan.</li>
                    <li><strong>Person in Charge (PIC):</strong> Kontak person operasional untuk koordinasi pengadaan barang harian.</li>
                    <li><strong>Alamat Pengiriman:</strong> Titik koordinat dan alamat lengkap tujuan pengiriman armada logistik.</li>
                    <li><strong>Nomor WhatsApp Aktif:</strong> Nomor penerima notifikasi otomatis status faktur dan resi kirim barang.</li>
                </ul>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Pengaruh Perubahan pada Dokumen Berjalan</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Perubahan nama perusahaan atau alamat pengiriman hanya akan berlaku untuk pesanan baru yang dibuat setelah tanggal pembaruan. Faktur invoice dan surat jalan yang sudah terbit sebelumnya tidak akan berubah secara retroaktif.
            </p>
        </div>
    </div>
</template>
