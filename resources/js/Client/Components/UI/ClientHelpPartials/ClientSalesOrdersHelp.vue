<script setup>
import { ClipboardList, Info, HelpCircle, Eye, Search, Filter } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <ClipboardList :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">Pesanan dari Tim Sales (Sales Orders)</h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Daftar pesanan yang dibuat oleh Tim Sales atau Admin perusahaan atas nama perusahaan Anda. Pesanan ini bersumber dari sistem internal dan ditandai sebagai <code class="px-1 py-0.5 bg-emerald-100 dark:bg-emerald-900/40 rounded text-[10px]">order_source: sales</code>.
                </p>
            </div>
        </div>

        <!-- Perbedaan dengan Client Orders -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Perbedaan dengan Pesanan Online
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">Pesanan Online (Client)</span>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc pl-3.5 mt-1">
                        <li>Dibuat oleh <strong>Anda sendiri</strong> dari Portal Klien.</li>
                        <li>Dimulai sebagai <em>Draft</em> — perlu disubmit manual.</li>
                        <li>Bisa diedit, dihapus, dan dibatalkan sebelum disetujui.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">Pesanan Sales (Admin)</span>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc pl-3.5 mt-1">
                        <li>Dibuat oleh <strong>Tim Sales/Admin</strong> di sistem internal.</li>
                        <li>Langsung muncul di portal Anda tanpa proses draft.</li>
                        <li>Bersifat <strong>read-only</strong> — tidak bisa diedit dari portal.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Apa yang bisa dilakukan -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-emerald-600" /> Fitur yang Tersedia
            </h5>

            <div class="grid grid-cols-1 gap-3 text-xs">
                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <Eye :size="16" class="text-blue-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Lihat Detail Pesanan</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Klik pada pesanan untuk melihat rincian lengkap: item yang dipesan, kuantitas, harga, total, nama salesperson, dan log aktivitas.
                    </p>
                </div>

                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <Search :size="16" class="text-purple-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Pencarian & Filter</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Cari berdasarkan <strong>nomor pesanan</strong>, filter berdasarkan <strong>bulan/tahun</strong> dan <strong>status</strong>, serta urutkan berdasarkan tanggal terbaru atau terlama.
                    </p>
                </div>

                <div class="bg-white dark:bg-zinc-800 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-700 shadow-sm space-y-2">
                    <div class="flex items-center gap-2">
                        <Filter :size="16" class="text-orange-500" />
                        <h6 class="font-bold text-gray-900 dark:text-white">Ajukan Perubahan</h6>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 pl-6 leading-relaxed">
                        Meskipun bersifat read-only, Anda tetap dapat mengajukan <strong>Change Request</strong> (permintaan perubahan) untuk pesanan dari Tim Sales, selama statusnya belum <em>Approved</em> atau <em>Completed</em>.
                    </p>
                </div>
            </div>
        </div>

        <!-- Status Info -->
        <div class="bg-gray-50 dark:bg-zinc-800/50 p-4 rounded-xl border border-gray-200 dark:border-zinc-800">
            <h5 class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5 mb-2 text-xs">
                <Info :size="16" /> Catatan Penting
            </h5>
            <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                Pesanan dengan status <em>Draft</em> dari Tim Sales <strong>tidak akan muncul</strong> di portal Anda. Hanya pesanan yang sudah dikonfirmasi oleh Admin (status selain Draft) yang ditampilkan.
            </p>
        </div>
    </div>
</template>
