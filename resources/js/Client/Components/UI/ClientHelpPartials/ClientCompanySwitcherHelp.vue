<script setup>
import { Building, Info, HelpCircle, ArrowRightLeft, ShieldCheck, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-900/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Building :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">Multi-Tenant: Pindah Perusahaan Klien</h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Arsitektur multi-perusahaan yang memungkinkan satu akun email mengelola beberapa entitas bisnis (PT/CV anak perusahaan) secara terisolasi tanpa perlu registrasi ulang.
                </p>
            </div>
        </div>

        <!-- Konsep Multi-Tenant -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Konsep Multi-Tenant Terpadu
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">1 Kredensial Login = Multi-PT</span>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed pt-1">
                        Satu akun email dapat ditautkan ke banyak badan usaha mitra. Setiap entitas memiliki nomor invoice, riwayat pesanan, saldo deposit, dan limit kredit yang berdiri sendiri.
                    </p>
                </div>
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">Isolasi Konteks Data</span>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed pt-1">
                        Ketika Anda beralih perusahaan, seluruh tampilan portal (faktur tagihan, surat jalan, katalog harga, dan obrolan chat) otomatis berganti sesuai konteks perusahaan yang dipilih.
                    </p>
                </div>
            </div>
        </div>

        <!-- Alur Kerja -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-teal-600" /> Tahapan Berpindah Perusahaan Aktif
            </h5>

            <div class="space-y-2.5">
                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-teal-600 text-white font-bold text-[10px]">1</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Buka Menu Pemilih Perusahaan</h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Klik tombol <strong>Perusahaan / Switcher</strong> pada bagian atas Sidebar portal. Anda akan disajikan daftar seluruh entitas perusahaan yang terafiliasi dengan akun Anda.
                    </p>
                </div>

                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-teal-600 text-white font-bold text-[10px]">2</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                            <ArrowRightLeft :size="14" /> Pilih Badan Usaha Target
                        </h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Klik pada kartu perusahaan yang ingin Anda kelola. Sesi kerja akan segera beralih dan halaman diarahkan langsung ke dashboard ringkasan perusahaan tersebut.
                    </p>
                </div>

                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-teal-600 text-white font-bold text-[10px]">3</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                            <ShieldCheck :size="14" /> Sinkronisasi Otomatis Seluruh Fitur
                        </h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Data riwayat pemesanan, invoice belum dibayar, riwayat obrolan pesan, dan log aktivitas akan terfilter khusus pada badan usaha terpilih tanpa tercampur.
                    </p>
                </div>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Status Verifikasi Legalitas Badan Usaha</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Hanya perusahaan yang telah mendapatkan verifikasi dan persetujuan (<em>Approved</em>) dari pihak administrator pusat yang dapat dipilih. Perusahaan yang dinonaktifkan atau dalam masa peninjauan akan dikunci sampai verifikasi selesai.
            </p>
        </div>
    </div>
</template>
