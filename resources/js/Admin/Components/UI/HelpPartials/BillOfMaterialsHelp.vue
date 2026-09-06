<script setup>
import {
    FileSpreadsheet, ArrowRight, Landmark, HelpCircle, Wrench,
    AlertTriangle, Info, CheckCircle2, Package, Network, Clock
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-cyan-50 dark:bg-cyan-900/20 border border-cyan-200 dark:border-cyan-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-cyan-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <FileSpreadsheet :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-cyan-950 dark:text-cyan-200">Modul Bill of Material (BOM)</h4>
                <p class="text-xs text-cyan-800 dark:text-cyan-300 mt-1 leading-relaxed">
                    Resep atau formula komponen bahan baku yang dibutuhkan untuk menghasilkan satu unit produk jadi. BOM adalah fondasi modul manufaktur dan menentukan kebutuhan material serta kalkulasi Harga Pokok Produksi (HPP) secara otomatis.
                </p>
            </div>
        </div>

        <!-- Analogi BOM -->
        <div class="bg-cyan-50/60 dark:bg-cyan-900/10 p-4 rounded-xl border border-cyan-200/80 dark:border-cyan-800/40 space-y-2">
            <h5 class="font-bold text-cyan-900 dark:text-cyan-300 flex items-center gap-1.5 text-xs">
                <Wrench :size="16" class="text-cyan-600" /> Analogi: BOM adalah "Resep Masakan"
            </h5>
            <p class="text-cyan-800 dark:text-cyan-300">Seperti resep masakan, BOM mendefinisikan <b>"bahan-bahan"</b> (raw materials/komponen) dan <b>"takarannya"</b> (kuantitas) yang dibutuhkan untuk memproduksi 1 unit produk jadi. Sistem akan menggunakan BOM ini saat Anda membuat Perintah Produksi untuk menghitung total kebutuhan material dan memvalidasi ketersediaan stok komponen.</p>
        </div>

        <!-- 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-cyan-500" /> Analisis 5W + 1H — Bill of Material
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-cyan-100 text-cyan-800 dark:bg-cyan-900/40 dark:text-cyan-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Daftar Komponen & Kuantitas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dokumen master yang mendefinisikan: Produk Jadi (finished goods), daftar material/komponen bahan baku yang dibutuhkan, kuantitas masing-masing komponen per 1 unit output, dan satuan ukur yang digunakan.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otomatisasi Produksi & Akurasi Biaya</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Mencegah salah hitung kebutuhan bahan baku, menghitung HPP produk jadi secara otomatis dari harga komponen, dan menjadi dasar validasi stok sebelum produksi dimulai.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Produksi & Engineer R&D</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">Dibuat oleh Manajer Produksi, Engineer Proses, atau Admin dengan izin <code>view-boms</code>. Digunakan sebagai acuan oleh Staff Produksi saat membuat Perintah Produksi.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum Produksi Berjalan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">BOM harus dibuat dan divalidasi sebelum Perintah Produksi pertama dibuat. Diperbarui setiap ada perubahan formula produk, pergantian supplier komponen, atau penyesuaian rasio bahan.</p>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">HOW (Bagaimana) — Relasi ke Produksi</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">BOM → Perintah Produksi → Konsumsi Stok</h6>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                        <span class="px-2 py-1 bg-cyan-100 dark:bg-cyan-900/40 text-cyan-800 dark:text-cyan-300 rounded text-[10px] font-bold border border-cyan-300 dark:border-cyan-700">Buat / Edit BOM</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-orange-100 dark:bg-orange-900/40 text-orange-800 dark:text-orange-300 rounded text-[10px] font-semibold">Perintah Produksi Referensi BOM</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-red-100 dark:bg-red-900/40 text-red-800 dark:text-red-300 rounded text-[10px] font-semibold">Stok Komponen -</span>
                        <ArrowRight :size="12" class="text-gray-400" />
                        <span class="px-2 py-1 bg-green-100 dark:bg-green-900/40 text-green-800 dark:text-green-300 rounded text-[10px] font-semibold">Stok Produk Jadi +</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kalkulasi HPP -->
        <div class="bg-indigo-50 dark:bg-indigo-900/20 p-4 rounded-xl border border-indigo-200 dark:border-indigo-800/50 space-y-1.5">
            <h5 class="font-bold text-indigo-800 dark:text-indigo-400 flex items-center gap-1.5 text-xs">
                <Landmark :size="16" /> Kalkulasi HPP Otomatis dari BOM
            </h5>
            <p class="text-indigo-700 dark:text-indigo-300">Sistem menghitung HPP (Harga Pokok Produksi) produk jadi secara otomatis berdasarkan: <b>Σ (Kuantitas Komponen × HPP Moving Average Komponen)</b>. Nilai ini digunakan sebagai nilai stok produk jadi yang akan tersimpan di General Ledger pada akun Persediaan Barang Jadi.</p>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 text-xs mb-1.5">
                <AlertTriangle :size="16" /> BOM Aktif vs. Tidak Aktif
            </h5>
            <p class="text-amber-700 dark:text-amber-300">Setiap produk jadi hanya boleh memiliki <b>satu BOM yang aktif</b> pada satu waktu. Jika Anda memperbarui formula, BOM lama akan dinonaktifkan secara otomatis dan versi baru menjadi acuan untuk Perintah Produksi berikutnya.</p>
        </div>
    </div>
</template>
