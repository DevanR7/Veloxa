<script setup>
import { RefreshCw, Info, HelpCircle, AlertTriangle, XCircle, Edit3, Plus, Minus, CheckCircle2 } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-orange-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <RefreshCw :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-orange-950 dark:text-orange-200">Pengajuan Perubahan Pesanan (Change Request)</h4>
                <p class="text-xs text-orange-800 dark:text-orange-300 mt-1 leading-relaxed">
                    Fitur untuk mengajukan modifikasi atau pembatalan pesanan yang sudah disubmit. Permintaan ini akan ditinjau oleh Admin sebelum dieksekusi.
                </p>
            </div>
        </div>

        <!-- Tipe Perubahan -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-orange-600" /> Tipe Perubahan yang Dapat Diajukan
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <!-- Modifikasi -->
                <div class="bg-blue-50 dark:bg-blue-900/20 p-3.5 rounded-xl border border-blue-200 dark:border-blue-800/50 space-y-2">
                    <h6 class="font-bold text-blue-900 dark:text-blue-200 flex items-center gap-1.5">
                        <Edit3 :size="14" /> Modifikasi (Modify)
                    </h6>
                    <ul class="space-y-1 text-blue-800 dark:text-blue-300 list-disc pl-4">
                        <li class="flex items-center gap-1.5"><Plus :size="12" class="text-emerald-500 shrink-0" /> <span>Tambah item baru ke pesanan</span></li>
                        <li class="flex items-center gap-1.5"><Minus :size="12" class="text-red-500 shrink-0" /> <span>Hapus item dari pesanan</span></li>
                        <li class="flex items-center gap-1.5"><RefreshCw :size="12" class="text-blue-500 shrink-0" /> <span>Ubah kuantitas item yang sudah ada</span></li>
                    </ul>
                    <p class="text-[11px] text-blue-700 dark:text-blue-400 mt-1">
                        <strong>Catatan:</strong> Kuantitas baru harus lebih besar dari 0 untuk item yang di-update.
                    </p>
                </div>

                <!-- Pembatalan -->
                <div class="bg-red-50 dark:bg-red-900/20 p-3.5 rounded-xl border border-red-200 dark:border-red-800/50 space-y-2">
                    <h6 class="font-bold text-red-900 dark:text-red-200 flex items-center gap-1.5">
                        <XCircle :size="14" /> Pembatalan (Cancel)
                    </h6>
                    <p class="text-red-800 dark:text-red-300 leading-relaxed">
                        Mengajukan pembatalan seluruh pesanan. Seluruh item akan dianggap diminta untuk dihapus. Admin akan meninjau dan memutuskan apakah pembatalan disetujui.
                    </p>
                </div>
            </div>
        </div>

        <!-- Alur Kerja -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <HelpCircle :size="16" class="text-orange-600" /> Alur Proses Change Request
            </h5>

            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-orange-600 text-white font-bold text-[10px]">1</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Klien Mengajukan Perubahan</h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Buka halaman detail pesanan → klik <strong>Ajukan Perubahan</strong>. Pilih tipe perubahan (Modifikasi atau Pembatalan), ubah item sesuai kebutuhan, dan tambahkan catatan alasan perubahan. Tekan <strong>Kirim Pengajuan</strong>.
                </p>
            </div>

            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-orange-600 text-white font-bold text-[10px]">2</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Admin Meninjau Pengajuan</h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Pengajuan masuk ke antrian <strong>Pusat Persetujuan Portal Klien</strong> di sisi Admin. Admin dapat menyetujui (Apply) atau menolak (Reject) permintaan perubahan Anda.
                </p>
            </div>

            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-orange-600 text-white font-bold text-[10px]">3</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Hasil & Pembatalan</h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Anda dapat melihat status pengajuan di halaman detail pesanan. Selama statusnya masih <em>Pending</em>, Anda bisa menekan <strong>Tarik Pengajuan</strong> untuk membatalkannya sendiri.
                </p>
            </div>
        </div>

        <!-- Batasan -->
        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5 text-xs">
                <AlertTriangle :size="16" /> Batasan & Ketentuan Penting
            </h5>
            <ul class="text-amber-700 dark:text-amber-300 text-xs leading-relaxed space-y-1 list-disc pl-4">
                <li>Hanya berlaku untuk pesanan yang belum berstatus <em>Approved</em>, <em>Completed</em>, <em>Cancelled</em>, atau <em>Rejected</em>.</li>
                <li>Tidak dapat mengajukan perubahan baru jika masih ada pengajuan sebelumnya yang berstatus <em>Pending</em>.</li>
                <li>Pengajuan ini berlaku baik untuk Pesanan Online (Client Orders) maupun Pesanan dari Tim Sales (Sales Orders).</li>
            </ul>
        </div>
    </div>
</template>
