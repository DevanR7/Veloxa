<script setup>
import { FileText, Info, Send, RotateCcw, Edit3, Trash2, XCircle, CheckCircle2, Clock, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FileText :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">Halaman Detail Pesanan Klien</h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Halaman komprehensif yang menampilkan rincian item barang, harga kalkulasi, status tahapan pesanan, riwayat pengajuan perubahan, serta aksi operasional sesuai kondisi dokumen.
                </p>
            </div>
        </div>

        <!-- Informasi yang Ditampilkan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-indigo-600" /> Informasi yang Ditampilkan pada Dokumen
            </h5>

            <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-2 text-xs">
                <ul class="space-y-1.5 text-gray-600 dark:text-gray-300 list-disc pl-4">
                    <li><strong>Header Pesanan:</strong> Nomor pesanan resmi, tanggal transaksi dibuat, status badge berwarna, dan nama salesperson penanggung jawab.</li>
                    <li><strong>Tabel Rincian Item:</strong> Daftar produk yang dipesan beserta kuantitas, harga satuan, diskon, dan subtotal per baris item.</li>
                    <li><strong>Total Keseluruhan:</strong> Akumulasi nilai belanja, pajak pertambahan nilai (jika berlaku), dan biaya pengiriman.</li>
                    <li><strong>Catatan Pengiriman:</strong> Instruksi khusus atau catatan alamat penyerahan barang yang Anda cantumkan.</li>
                    <li><strong>Riwayat Perubahan (Change Requests):</strong> Daftar pengajuan perubahan item atau kuantitas beserta status dan tanggapan admin.</li>
                    <li><strong>Log Aktivitas Dokumen:</strong> Catatan kronologis peristiwa penting (waktu submit, revisi, persetujuan, dan pengiriman).</li>
                </ul>
            </div>
        </div>

        <!-- Aksi Berdasarkan Status -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <AlertTriangle :size="16" class="text-amber-500" /> Aksi yang Tersedia Berdasarkan Status Pesanan
            </h5>

            <!-- Draft -->
            <div class="bg-gray-50/80 dark:bg-zinc-800/60 border border-gray-200/80 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-gray-200 text-gray-700 dark:bg-zinc-700 dark:text-gray-300">DRAFT</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Masih dalam penyusunan</h6>
                </div>
                <div class="flex flex-wrap gap-2 pl-2 text-[11px]">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800 font-medium">
                        <Send :size="12" /> Ajukan Pemesanan
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300 border border-amber-200 dark:border-amber-800 font-medium">
                        <Edit3 :size="12" /> Edit Draft
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300 border border-red-200 dark:border-red-800 font-medium">
                        <Trash2 :size="12" /> Hapus Draft
                    </span>
                </div>
            </div>

            <!-- Pending Review -->
            <div class="bg-amber-50/50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-200 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300">PENDING REVIEW</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Menunggu tinjauan Admin Sales</h6>
                </div>
                <div class="flex flex-wrap gap-2 pl-2 text-[11px]">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-gray-50 text-gray-700 dark:bg-zinc-700 dark:text-gray-300 border border-gray-200 dark:border-zinc-600 font-medium">
                        <RotateCcw :size="12" /> Batalkan Pengajuan (Undo Submit)
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-orange-50 text-orange-700 dark:bg-orange-900/30 dark:text-orange-300 border border-orange-200 dark:border-orange-800 font-medium">
                        <FileText :size="12" /> Ajukan Perubahan
                    </span>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 pl-2">
                    <strong>Undo Submit</strong> mengembalikan dokumen ke status Draft sehingga Anda dapat menyunting kuantitas item kembali sebelum dikunci oleh admin.
                </p>
            </div>

            <!-- Revision Requested -->
            <div class="bg-purple-50/50 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-purple-200 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300">REVISION REQUESTED</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Admin meminta revisi kesepakatan</h6>
                </div>
                <div class="flex flex-wrap gap-2 pl-2 text-[11px]">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 border border-blue-200 dark:border-blue-800 font-medium">
                        <Edit3 :size="12" /> Edit & Kirim Ulang
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-red-50 text-red-700 dark:bg-red-900/30 dark:text-red-300 border border-red-200 dark:border-red-800 font-medium">
                        <XCircle :size="12" /> Tolak Revisi
                    </span>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 pl-2">
                    Jika Anda menolak perubahan usulan admin, rincian pesanan akan dipulihkan ke versi pengajuan semula untuk dinegosiasikan ulang.
                </p>
            </div>

            <!-- Approved / Completed -->
            <div class="bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-3.5 space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-200 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">APPROVED / COMPLETED</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Pesanan telah disetujui & diproses</h6>
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 pl-2">
                    Dokumen bersifat <strong>arsip permanen (read-only)</strong>. Pelacakan proses fisik barang selanjutnya dapat dipantau melalui status Surat Jalan dan Invoice tagihan.
                </p>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Penguncian Modifikasi Saat Sedang Ditinjau</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Saat pesanan berada dalam status <em>Pending Review</em>, formulir dikunci sementara untuk mencegah ketidaksinkronan data ketika staf penjualan sedang melakukan reservasi alokasi stok fisik di gudang.
            </p>
        </div>
    </div>
</template>
