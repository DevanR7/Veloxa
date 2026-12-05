<script setup>
import { ClipboardList, Info, HelpCircle, Eye, Search, Filter, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ClipboardList :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">Pesanan dari Tim Sales (Sales Orders)</h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Daftar pesanan resmi yang diinput oleh Account Executive atau Tim Sales kami atas nama perusahaan Anda, bersumber dari negosiasi langsung dan ditandai sebagai <code class="px-1 py-0.5 bg-emerald-100 dark:bg-emerald-900/40 rounded text-[10px]">order_source: sales</code>.
                </p>
            </div>
        </div>

        <!-- Perbedaan dengan Client Orders -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Perbedaan Tipe Transaksi Pesanan
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">Pesanan Mandiri (Client Orders)</span>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1.5 list-disc pl-3.5 mt-1 leading-relaxed">
                        <li>Dibuat oleh <strong>tim Anda sendiri</strong> langsung dari portal.</li>
                        <li>Dimulai dari status <em>Draft</em> lalu diajukan ke admin.</li>
                        <li>Dapat disunting atau ditarik kembali sebelum disetujui.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">Pesanan Sales Internal (SO)</span>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1.5 list-disc pl-3.5 mt-1 leading-relaxed">
                        <li>Diterbitkan oleh <strong>Tim Sales/Admin</strong> dari sistem pusat.</li>
                        <li>Langsung tersinkronisasi ke portal setelah dikonfirmasi sales.</li>
                        <li>Bersifat <strong>arsip resmi (read-only)</strong> untuk pelacakan pengiriman.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Apa yang bisa dilakukan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-emerald-600" /> Fitur yang Tersedia untuk Pelacakan
            </h5>

            <div class="grid grid-cols-1 gap-2.5 text-xs">
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <Eye :size="16" class="text-blue-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Lihat Rincian Pesanan & Status Pengiriman</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Klik pada nomor pesanan untuk meninjau kuantitas barang, spesifikasi item, nilai harga yang disepakati, nama salesperson pengampu, serta riwayat logistik pengiriman.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <Search :size="16" class="text-purple-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Pencarian Cepat & Filter Periode</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Gunakan kotak pencarian untuk mencari berdasarkan <strong>nomor pesanan</strong>, saring berdasarkan <strong>bulan/tahun transaksi</strong>, atau filter berdasarkan status pengerjaan pesanan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1.5">
                    <div class="flex items-center gap-2">
                        <Filter :size="16" class="text-orange-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Pengajuan Revisi / Perubahan (Change Request)</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Meskipun dokumen diterbitkan oleh admin sales, Anda tetap dapat mengajukan permohonan modifikasi kuantitas atau pembatalan sebelum dokumen diproses lebih lanjut oleh bagian gudang.
                    </p>
                </div>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Visibilitas Dokumen Pesanan Internal</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Pesanan yang masih berstatus <em>Draft</em> internal di pihak Tim Sales tidak akan ditampilkan di portal Anda sampai dokumen tersebut resmi disahkan dan dikonfirmasi untuk perusahaan Anda.
            </p>
        </div>
    </div>
</template>
