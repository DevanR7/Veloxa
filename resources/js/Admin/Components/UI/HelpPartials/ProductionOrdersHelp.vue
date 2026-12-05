<script setup>
import {
    ClipboardList, ArrowRight, Landmark, HelpCircle, Package,
    AlertTriangle, Info, CheckCircle2, Settings, Clock, XCircle, Layers
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-rose-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ClipboardList :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-rose-950 dark:text-rose-200">
                    Modul Perintah Produksi Pabrik (Production Orders / SPK)
                </h4>
                <p class="text-xs text-rose-800 dark:text-rose-300 mt-1 leading-relaxed">
                    Instruksi kerja resmi kepada operator lantai pabrik untuk memproduksi sejumlah komoditas jadi mengacu pada formula Bill of Materials (BOM). Menyediakan mekanisme pemotongan stok bahan baku (WIP), penambahan kuantitas barang jadi, serta pemindahbukuan nilai modal Harga Pokok Produksi (HPP).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-rose-500" /> Analisis Konseptual 5W + 1H — Perintah Produksi
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Surat Perintah Kerja (SPK) Manufaktur</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen mandat pengerjaan yang merinci target produk jadi, kuantitas batch, versi BOM yang digunakan, estimasi jadwal mulai/selesai, serta alokasi gudang bahan baku.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Disiplin Material & Akurasi Modal HPP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjamin penggunaan bahan mentah terkontrol sesuai takaran standar, mencegah kehilangan material di lini perakitan, dan mengalkulasi HPP produk jadi secara riil.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Manajer PPIC, Operator & Quality Control</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan oleh perencana produksi (PPIC), dijalankan oleh tim supervisor lantai pabrik, dan disetujui penyelesaiannya setelah lulus uji kendali mutu (QC Passed).
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Permintaan Pesanan atau Ambang Reorder</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dirilis saat ada pesanan penjualan khusus (Make-to-Order) atau ketika saldo fisik barang jadi di gudang menyentuh batas minimum stok aman (Make-to-Stock).
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Manufaktur > Perintah Produksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/production-orders</code>. Terhubung ke master BOM, kartu stok gudang bahan mentah & produk jadi, serta General Ledger.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Draft → In Progress → Done (Auto Jurnal)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Status berpindah dari alokasi bahan (Draft), pengerjaan mesin (In Progress), hingga diselesaikan (Done) yang seketika mendebit stok barang jadi dan memposting akuntansi.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Mesin Jurnal Akuntansi Otomatis -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                <Landmark :size="16" class="text-rose-600 dark:text-rose-400" />
                <span>Mesin Jurnal Akuntansi Manufaktur Otomatis (Saat Status Selesai / Done)</span>
            </div>
            <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                Saat Perintah Produksi dinyatakan rampung (Done), mesin akuntansi otomatis merekam mutasi persediaan:
            </p>
            <div class="bg-gray-50 dark:bg-gray-900/60 p-3 rounded-lg border border-rose-100 dark:border-rose-900 font-mono text-[11px] space-y-1.5">
                <div class="text-blue-700 dark:text-blue-400 font-semibold">DEBIT  (+): Akun Persediaan Barang Jadi (Kuantitas Output × HPP Kalkulasi BOM)</div>
                <div class="text-emerald-700 dark:text-emerald-400 ml-4 font-semibold">KREDIT (-): Akun Persediaan Bahan Baku / WIP (Total Biaya Komponen Terkonsumsi)</div>
            </div>
        </div>

        <!-- 4. Tiga Siklus Status Produksi -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Settings :size="14" class="text-rose-500" /> Tiga Status Siklus Produksi
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <div class="p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 space-y-1">
                    <span class="px-2 py-0.5 bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-200 rounded text-[10px] font-bold inline-block">1. DRAFT</span>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        SPK baru diterbitkan. Komponen diperiksa ketersediaannya namun belum dipotong dari gudang. Dokumen masih dapat diubah atau dibatalkan.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl border border-blue-200 dark:border-blue-800/60 bg-blue-50/40 dark:bg-blue-950/20 space-y-1">
                    <span class="px-2 py-0.5 bg-blue-600 text-white rounded text-[10px] font-bold inline-block">2. IN PROGRESS</span>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        Proses perakitan aktif. Komponen bahan baku dikunci (reservasi WIP). Target kuantitas output tidak dapat diubah lagi demi integritas batch.
                    </p>
                </div>

                <div class="p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/40 dark:bg-emerald-950/20 space-y-1">
                    <span class="px-2 py-0.5 bg-emerald-600 text-white rounded text-[10px] font-bold inline-block">3. DONE</span>
                    <p class="text-gray-600 dark:text-gray-300 text-[11px] leading-relaxed">
                        QC lulus. Stok barang jadi bertambah, bahan baku terpotong permanen, dan jurnal buku besar terbentuk. Status bersifat final.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Validasi Ketersediaan Stok Bahan Baku Sebelum Produksi Dimulai
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Sistem secara ketat memblokir transisi status ke <b>In Progress</b> jika kuantitas salah satu bahan baku pada formula BOM tidak mencukupi saldo fisik gudang. Selalu pastikan penerimaan barang dari supplier (GRN) telah diselesaikan sebelum memulai jadwal pengerjaan mesin.
            </p>
        </div>
    </div>
</template>
