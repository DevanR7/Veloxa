<script setup>
import { 
    FileEdit, Info, CheckCircle2, XCircle, RotateCcw, 
    FileDown, AlertTriangle, Clock, HelpCircle, Check, Eye
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-violet-50 dark:bg-violet-900/20 border border-violet-200 dark:border-violet-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-violet-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FileEdit :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-violet-950 dark:text-violet-200">Penawaran Harga Resmi (Sales Quotations)</h4>
                <p class="text-xs text-violet-800 dark:text-violet-300 mt-1 leading-relaxed">
                    Dokumen estimasi harga dan ketersediaan barang resmi yang dikirimkan oleh Tim Sales untuk ditinjau oleh pihak perusahaan Anda sebelum diproses menjadi pesanan pasti.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analisis -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-violet-500" /> Analisis Konsep Modul (5W + 1H)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-violet-100 text-violet-800 dark:bg-violet-900/40 dark:text-violet-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Surat Penawaran Harga Formal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen penawaran harga terperinci berisi rincian item produk, spesifikasi, kuantitas yang disanggupi, harga per unit, diskon yang disepakati, serta syarat pembayaran dan estimasi pengiriman.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kepastian Harga & Spesifikasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memberikan jaminan harga mengikat dalam masa berlaku tertentu, menghindari perselisihan spesifikasi barang, serta menjadi landasan formal sebelum penerbitan Purchase Order (PO) atau Sales Order.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Purchasing & Penanggung Jawab</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pengguna dari perusahaan Anda yang memiliki wewenang pengadaan atau penanggung jawab akun berhak meninjau, menyetujui, meminta revisi, atau menolak penawaran yang diajukan.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum Transaksi Pesanan Dikonfirmasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan setiap kali terdapat permintaan pengadaan barang baru, negosiasi harga proyek, atau kebutuhan pembelian rutin dengan harga kontrak khusus sebelum barang diproduksi atau dikirim.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">WHERE (Di Mana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Penawaran Harga di Portal Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat diakses pada menu <strong>Penawaran Harga</strong> di sidebar portal. Setiap penawaran dilengkapi dengan detail kalkulasi, status approval, dan tombol unduh PDF resmi.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">HOW (Bagaimana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Verifikasi & Konfirmasi Digital</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Cukup buka detail dokumen, teliti rincian harga, lalu tekan tombol <strong>Setujui (Accept)</strong>. Dokumen yang disetujui akan langsung masuk ke sistem admin untuk dibuatkan Sales Order otomatis.
                    </p>
                </div>
            </div>
        </div>

        <!-- Alur Kerja Persetujuan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-violet-600" /> Alur Status Penawaran Harga
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                <div class="bg-blue-50/60 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800/40 rounded-xl p-3 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-blue-700 dark:text-blue-400">
                        <Clock :size="14" />
                        <span>SENT (Terkirim)</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-400">
                        Penawaran telah dikirim oleh admin dan sedang menunggu tanggapan atau evaluasi dari pihak Anda.
                    </p>
                </div>

                <div class="bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/40 rounded-xl p-3 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-emerald-700 dark:text-emerald-400">
                        <CheckCircle2 :size="14" />
                        <span>ACCEPTED (Disetujui)</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-400">
                        Anda telah menyetujui penawaran. Sistem siap memproses dokumen menjadi Sales Order resmi.
                    </p>
                </div>

                <div class="bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3 space-y-1">
                    <div class="flex items-center gap-1.5 font-bold text-amber-700 dark:text-amber-400">
                        <RotateCcw :size="14" />
                        <span>REVISION REQUESTED</span>
                    </div>
                    <p class="text-[11px] text-gray-600 dark:text-gray-400">
                        Anda mengajukan permintaan perubahan harga/kuantitas. Dokumen dikembalikan ke admin untuk dinegosiasikan.
                    </p>
                </div>
            </div>
        </div>

        <!-- Aksi yang Tersedia -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Eye :size="16" class="text-violet-600" /> Aksi yang Dapat Dilakukan
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <Check :size="14" class="text-emerald-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Setujui Penawaran</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Menyatakan kesepakatan harga dan memesan barang secara mengikat.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <RotateCcw :size="14" class="text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Minta Revisi</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Kirim catatan penyesuaian kuantitas atau negosiasi harga kepada admin.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <XCircle :size="14" class="text-red-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Tolak Penawaran</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Membatalkan penawaran jika spesifikasi tidak memenuhi kebutuhan Anda.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <FileDown :size="14" class="text-blue-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Unduh PDF</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Mendapatkan salinan dokumen penawaran ber-watermark resmi untuk arsip internal.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Masa Berlaku Penawaran & Alokasi Stok</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Setiap dokumen penawaran memiliki tanggal jatuh tempo masa berlaku (<em>Validity Date</em>). Apabila persetujuan diberikan melewati batas tanggal tersebut, harga satuan dan ketersediaan stok barang dapat disesuaikan kembali oleh pihak penjual.
            </p>
        </div>
    </div>
</template>
