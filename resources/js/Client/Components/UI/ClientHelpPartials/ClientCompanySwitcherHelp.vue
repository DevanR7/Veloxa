<script setup>
import { Building, Info, HelpCircle, ArrowRightLeft, ShieldCheck, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-900/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Building :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">Multi-Tenant: Perpindahan Perusahaan</h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Jika akun email Anda terdaftar untuk mengelola lebih dari satu entitas perusahaan (PT/CV), Anda tidak perlu membuat akun terpisah. Cukup berpindah konteks perusahaan dari portal ini.
                </p>
            </div>
        </div>

        <!-- Konsep Multi-Tenant -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Konsep Multi-Tenant
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">1 Email = Banyak PT</span>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed pt-1">
                        Satu akun login (email) dapat terhubung ke banyak perusahaan klien. Setiap perusahaan memiliki data pesanan, invoice, saldo, dan limit kredit yang sepenuhnya terpisah.
                    </p>
                </div>
                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">Isolasi Data</span>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed pt-1">
                        Saat berpindah perusahaan, <strong>seluruh data di portal berubah</strong>: dashboard, invoice, pesanan, saldo deposit — semuanya sesuai perusahaan yang dipilih.
                    </p>
                </div>
            </div>
        </div>

        <!-- Alur Kerja -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-teal-600" /> Cara Berpindah Perusahaan
            </h5>

            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-teal-600 text-white font-bold text-[10px]">1</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Buka Company Switcher</h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Klik menu <strong>Perusahaan / Switcher</strong> yang terletak di bagian atas Sidebar Portal Klien. Atau setelah login, jika Anda memiliki lebih dari 1 perusahaan aktif, halaman pemilihan perusahaan akan otomatis muncul.
                </p>
            </div>

            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-teal-600 text-white font-bold text-[10px]">2</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <ArrowRightLeft :size="14" /> Pilih Perusahaan Target
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Pilih perusahaan yang ingin Anda kelola dari daftar yang tersedia. Klik pada kartu perusahaan untuk langsung beralih konteks.
                </p>
            </div>

            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-teal-600 text-white font-bold text-[10px]">3</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <ShieldCheck :size="14" /> Data Otomatis Terisolasi
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Halaman akan otomatis memperbarui seluruh data faktur, saldo deposit, limit kredit, pesanan, dan statistik sesuai perusahaan yang dipilih secara <em>real-time</em>.
                </p>
            </div>
        </div>

        <!-- Auto-Select -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-xl border border-emerald-200 dark:border-emerald-800/50">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5 mb-1.5 text-xs">
                <Info :size="16" /> Auto-Select Perusahaan
            </h5>
            <p class="text-emerald-700 dark:text-emerald-300 text-xs leading-relaxed">
                Jika akun Anda hanya terhubung ke <strong>1 perusahaan yang aktif dan approved</strong>, sistem akan otomatis memilihkan perusahaan tersebut tanpa perlu melalui halaman pemilihan. Anda langsung diarahkan ke Dashboard.
            </p>
        </div>

        <!-- Syarat -->
        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5 text-xs">
                <AlertTriangle :size="16" /> Syarat & Ketentuan
            </h5>
            <ul class="text-amber-700 dark:text-amber-300 text-xs leading-relaxed space-y-1 list-disc pl-4">
                <li>Hanya perusahaan yang sudah <strong>di-approve oleh Admin</strong> yang dapat dipilih dan dikelola.</li>
                <li>Perusahaan yang sudah <strong>dihapus atau dinonaktifkan</strong> akan tetap muncul di daftar tetapi tidak bisa dipilih.</li>
                <li>Jika perusahaan Anda menunggu persetujuan, hubungi Tim Sales untuk proses verifikasi.</li>
            </ul>
        </div>
    </div>
</template>
