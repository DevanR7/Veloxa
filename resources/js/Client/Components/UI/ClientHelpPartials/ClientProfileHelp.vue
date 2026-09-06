<script setup>
import { UserCog, Info, Camera, Lock, Building2, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-sky-50 dark:bg-sky-900/20 border border-sky-200 dark:border-sky-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-sky-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <UserCog :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-sky-950 dark:text-sky-200">Pengaturan Profil & Keamanan Akun</h4>
                <p class="text-xs text-sky-800 dark:text-sky-300 mt-1 leading-relaxed">
                    Kelola informasi akun login Anda serta data perusahaan yang terhubung. Pastikan data selalu akurat untuk kelancaran proses pesanan dan pengiriman.
                </p>
            </div>
        </div>

        <!-- Data yang bisa diubah -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-sky-600" /> Informasi yang Dapat Diubah
            </h5>

            <!-- Data Akun Login -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                    <UserCog :size="14" class="text-sky-500" /> Data Akun Login (Client User)
                </h6>
                <ul class="text-xs text-gray-600 dark:text-gray-300 pl-5 list-disc space-y-1.5 leading-relaxed">
                    <li><strong>Nama:</strong> Nama tampilan Anda yang muncul di header portal dan digunakan sebagai identitas login.</li>
                    <li class="flex items-start gap-1">
                        <span><strong>Foto Profil (Avatar):</strong> Upload foto profil baru. Format: JPEG, PNG, JPG, GIF, SVG, atau WebP. Ukuran maksimal 2MB. Foto lama akan otomatis dihapus saat mengganti yang baru.</span>
                    </li>
                    <li><strong>Email:</strong> Ditampilkan sebagai informasi saja — <em>tidak dapat diubah</em> dari halaman ini karena merupakan identitas login utama.</li>
                </ul>
            </div>

            <!-- Keamanan Password -->
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-3.5 space-y-2">
                <h6 class="font-bold text-amber-900 dark:text-amber-200 text-xs flex items-center gap-1.5">
                    <Lock :size="14" /> Keamanan Kata Sandi
                </h6>
                <ul class="text-xs text-amber-800 dark:text-amber-300 pl-5 list-disc space-y-1.5 leading-relaxed">
                    <li>Untuk mengganti kata sandi, Anda <strong>wajib memasukkan kata sandi lama</strong> terlebih dahulu sebagai verifikasi.</li>
                    <li>Kata sandi baru harus <strong>minimal 8 karakter</strong> dan diisi dua kali (konfirmasi) untuk memastikan tidak ada kesalahan ketik.</li>
                    <li>Jika tidak ingin mengganti kata sandi, cukup biarkan kolom password kosong.</li>
                </ul>
            </div>

            <!-- Data Perusahaan -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                    <Building2 :size="14" class="text-emerald-500" /> Data Perusahaan (Client)
                </h6>
                <ul class="text-xs text-gray-600 dark:text-gray-300 pl-5 list-disc space-y-1.5 leading-relaxed">
                    <li><strong>Nama Perusahaan:</strong> Nama entitas bisnis yang muncul pada kop invoice dan dokumen surat jalan.</li>
                    <li><strong>PIC (Person in Charge):</strong> Nama penanggung jawab perusahaan untuk koordinasi pesanan dan pengiriman.</li>
                    <li><strong>Alamat:</strong> Alamat pengiriman utama yang digunakan untuk proses distribusi barang.</li>
                    <li><strong>Nomor HP / WhatsApp:</strong> Digunakan untuk pemberitahuan status invoice, koordinasi sopir pengiriman, dan komunikasi darurat.</li>
                </ul>
            </div>
        </div>

        <!-- Tips -->
        <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-xl border border-blue-200 dark:border-blue-800/50">
            <h5 class="font-bold text-blue-800 dark:text-blue-400 flex items-center gap-1.5 mb-1.5 text-xs">
                <AlertTriangle :size="16" /> Tips Penting
            </h5>
            <ul class="text-blue-700 dark:text-blue-300 text-xs leading-relaxed space-y-1 list-disc pl-4">
                <li>Perubahan data perusahaan hanya berlaku untuk perusahaan yang sedang aktif saat ini.</li>
                <li>Jika Anda mengelola banyak perusahaan (Multi-Tenant), pastikan sudah beralih ke perusahaan yang benar sebelum mengubah data.</li>
                <li>Nomor WhatsApp sangat penting untuk proses pengiriman — pastikan selalu terupdate.</li>
            </ul>
        </div>
    </div>
</template>
