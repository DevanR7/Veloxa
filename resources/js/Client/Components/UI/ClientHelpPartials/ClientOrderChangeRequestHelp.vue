<script setup>
import { RefreshCw, Info, HelpCircle, AlertTriangle, XCircle, Edit3, Plus, Minus, CheckCircle2 } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-orange-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <RefreshCw :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-orange-950 dark:text-orange-200">Pengajuan Perubahan Pesanan (Change Request)</h4>
                <p class="text-xs text-orange-800 dark:text-orange-300 mt-1 leading-relaxed">
                    Mekanisme resmi bagi klien untuk mengajukan modifikasi kuantitas, penambahan/penghapusan item, atau pembatalan transaksi pesanan yang telah diajukan kepada Tim Sales.
                </p>
            </div>
        </div>

        <!-- Tipe Perubahan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-orange-600" /> Tipe Perubahan yang Dapat Diajukan
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <!-- Modifikasi -->
                <div class="bg-blue-50/60 dark:bg-blue-950/20 p-3.5 rounded-xl border border-blue-200 dark:border-blue-800/40 space-y-2">
                    <h6 class="font-bold text-blue-900 dark:text-blue-200 flex items-center gap-1.5">
                        <Edit3 :size="14" /> Modifikasi Item (Modify)
                    </h6>
                    <ul class="space-y-1 text-blue-800 dark:text-blue-300 list-disc pl-4 leading-relaxed">
                        <li class="flex items-center gap-1.5"><Plus :size="12" class="text-emerald-500 shrink-0" /> <span>Tambah produk baru ke pesanan</span></li>
                        <li class="flex items-center gap-1.5"><Minus :size="12" class="text-red-500 shrink-0" /> <span>Hapus item yang tidak jadi dipesan</span></li>
                        <li class="flex items-center gap-1.5"><RefreshCw :size="12" class="text-blue-500 shrink-0" /> <span>Ubah kuantitas unit produk</span></li>
                    </ul>
                    <p class="text-[11px] text-blue-700 dark:text-blue-400 mt-1">
                        <strong>Catatan:</strong> Nilai kuantitas baru harus lebih besar dari 0 untuk item yang dipertahankan.
                    </p>
                </div>

                <!-- Pembatalan -->
                <div class="bg-red-50/60 dark:bg-red-950/20 p-3.5 rounded-xl border border-red-200 dark:border-red-800/40 space-y-2">
                    <h6 class="font-bold text-red-900 dark:text-red-200 flex items-center gap-1.5">
                        <XCircle :size="14" /> Pembatalan Total (Cancel)
                    </h6>
                    <p class="text-red-800 dark:text-red-300 leading-relaxed">
                        Mengajukan pembatalan menyeluruh atas pesanan. Seluruh item akan ditandai untuk dibatalkan alokasi stoknya. Tim Sales akan meninjau alasan pembatalan sebelum menyetujuinya.
                    </p>
                </div>
            </div>
        </div>

        <!-- Alur Kerja -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <HelpCircle :size="16" class="text-orange-600" /> Tahapan Siklus Pengajuan Perubahan
            </h5>

            <div class="space-y-2.5">
                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-orange-600 text-white font-bold text-[10px]">1</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Penyusunan Form Permintaan Perubahan</h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Buka detail pesanan terkait → klik <strong>Ajukan Perubahan</strong>. Tentukan tipe pengajuan (Modifikasi atau Batal), sesuaikan daftar item dan kuantitas, sertakan alasan pada kolom catatan, lalu kirim.
                    </p>
                </div>

                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-orange-600 text-white font-bold text-[10px]">2</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Tinjauan Internal Admin Sales</h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Permintaan masuk ke modul antrian persetujuan admin. Petugas memeriksa ketersediaan stok tambahan atau proses pengepakan gudang, lalu menyetujui (Apply) atau menolak permintaan.
                    </p>
                </div>

                <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <span class="w-5 h-5 flex items-center justify-center rounded-full bg-orange-600 text-white font-bold text-[10px]">3</span>
                        <h6 class="font-bold text-gray-900 dark:text-white text-xs">Penerapan Otomatis atau Penarikan</h6>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                        Jika disetujui, isi pesanan otomatis diperbarui ke versi baru. Selama status masih <em>Pending</em>, Anda dapat membatalkan pengajuan sendiri dengan menekan tombol <strong>Tarik Pengajuan</strong>.
                    </p>
                </div>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Ketentuan Batasan Pengajuan Perubahan</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Pengajuan perubahan hanya dapat dilakukan pada pesanan yang belum berstatus <em>Approved</em> atau <em>Completed</em>. Tidak dapat membuat pengajuan baru jika masih terdapat pengajuan sebelumnya yang masih menunggu keputusan (<em>Pending</em>).
            </p>
        </div>
    </div>
</template>
