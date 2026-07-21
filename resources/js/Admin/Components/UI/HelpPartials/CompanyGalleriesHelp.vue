<script setup>
import { Images, Info } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <p>Modul untuk mengunggah dan mengelola berkas media, foto kegiatan, banner pengumuman, atau aset visual resmi perusahaan yang digunakan untuk keperluan branding internal maupun eksternal.</p>
        
        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-3">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 border-b border-gray-100 dark:border-gray-700 pb-2">Fitur Utama Galeri</h5>
            <ul class="space-y-2 text-xs text-gray-650 dark:text-gray-300">
                <li class="flex items-start gap-2">
                    <Images class="text-teal-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Penyimpanan Terpusat:</b> Menyimpan seluruh aset visual penting perusahaan agar mudah diakses kembali oleh tim humas atau administrasi.</span>
                </li>
                <li class="flex items-start gap-2">
                    <Images class="text-teal-500 shrink-0 mt-0.5" :size="16" />
                    <span><b>Penggunaan Multi-Platform:</b> Gambar yang diunggah dapat dikaitkan dengan Pengumuman (Broadcast) atau didownload untuk keperluan presentasi dan pemasaran.</span>
                </li>
            </ul>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-lg border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5">
                <Info :size="16" /> Format & Batasan Berkas
            </h5>
            <p class="text-amber-700 dark:text-amber-300 text-xs">Demi menjaga performa server, sangat disarankan mengompres gambar sebelum diunggah. Gunakan format standar seperti <b>JPG, PNG, atau WebP</b> dengan ukuran maksimal berkas yang diizinkan sistem (misal: 2MB per gambar).</p>
        </div>
    </div>
</template>
