<script setup>
import { 
    ArrowRightLeft, 
    HelpCircle, 
    RefreshCcw, 
    AlertCircle, 
    ShieldCheck, 
    CheckCircle2,
    AlertTriangle,
    Package,
    Truck,
    Building2,
    Clock
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-indigo-50 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-indigo-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <ArrowRightLeft :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-indigo-950 dark:text-indigo-200">
                    Modul Mutasi Antar-Gudang (Stock Transfers)
                </h4>
                <p class="text-xs text-indigo-800 dark:text-indigo-300 mt-1 leading-relaxed">
                    Sistem pengendalian logistik pemindahan fisik barang dagangan antar-cabang/gudang, pelacakan status barang dalam perjalanan (In-Transit), penerimaan parsial, retur kendala fisik, dan penyesuaian HPP Moving Average di gudang penerima.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-indigo-500" /> Analisis Konseptual 5W + 1H — Mutasi Persediaan
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Surat Jalan Mutasi Stok Antar-Gudang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dokumen legal pemindahan fisik produk dari Gudang Pengirim ke Gudang Penerima dengan nomor seri otomatis berurutan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemerataan Stok & Kontrol HPP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjaga ketersediaan barang di cabang yang kekurangan stok dan memastikan nilai HPP berjalan dihitung ulang akurat di lokasi tujuan.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf Gudang Pengirim & Penerima</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan oleh Kepala Gudang Asal, dikirim via ekspedisi, dan diverifikasi serta diterima oleh Petugas Gudang Tujuan.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum Barang Berangkat & Saat Tiba</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Status In-Transit dipicu saat armada berangkat. Proses penerimaan wajib diselesaikan maksimal saat fisik tiba di pintu gudang tujuan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Antara Dua Gudang Berbeda</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Wajib melibatkan dua entitas lokasi fisik yang terpisah. Mutasi antar-lokasi yang menggunakan sumber stok bersama (HQ) dicegah oleh sistem.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Siklus 3 Fase & Penerimaan Parsial</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Draft dibuat -> Kirim (potong stok asal & freeze HPP) -> Terima (tambah stok tujuan & hitung HPP rata-rata baru atau retur kendala).
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Alur Mutasi Reguler vs Retur Kendala Lapangan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <RefreshCcw :size="14" class="text-indigo-500" /> Alur Mutasi Reguler & Retur Kendala Fisik
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" /> 1. Alur Pengiriman Utama (Direct Transfer)
                    </span>
                    <ul class="text-[11px] text-gray-500 dark:text-gray-400 space-y-1 list-disc pl-3.5">
                        <li><b>Draf:</b> Admin menyiapkan daftar barang, stok gudang asal belum berkurang.</li>
                        <li><b>In Transit:</b> Tekan <i>Kirim (Send)</i>. Stok asal terpotong dan HPP dibekukan.</li>
                        <li><b>Penerimaan:</b> Petugas tujuan memeriksa fisik, mengklik <i>Proses Penerimaan</i>. Stok tujuan bertambah dan HPP disesuaikan.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                    <span class="font-bold text-xs text-gray-900 dark:text-white flex items-center gap-1.5">
                        <AlertCircle :size="14" class="text-amber-500" /> 2. Barang Ditolak & Mutasi Balik
                    </span>
                    <ul class="text-[11px] text-gray-500 dark:text-gray-400 space-y-1 list-disc pl-3.5">
                        <li>Jika barang rusak saat perjalanan, input jumlah <b>Ditolak</b> pada modal penerimaan.</li>
                        <li>Gudang asal wajib menekan <b>Proses Retur</b> untuk memulihkan stok & HPP barang ditolak.</li>
                        <li>Gunakan menu <b>Buat Mutasi Balik</b> jika barang yang telah selesai diterima ingin dikembalikan ke gudang asal di kemudian hari.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Rincian Siklus Status Dokumen -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Clock :size="14" class="text-indigo-500" /> Rincian Status Siklus Dokumen
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300">
                        DRAFT
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Persiapan Barang</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Pemeriksaan fisik barang di gudang asal. Stok buku belum terpotong.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-blue-200 dark:border-blue-800 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 dark:bg-blue-900/40 text-blue-800 dark:text-blue-300">
                        IN TRANSIT
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Sedang Dikirim</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Barang berada dalam perjalanan armada. Stok pengirim resmi terpotong.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800 shadow-sm space-y-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300">
                        COMPLETED
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-0.5">Selesai Diterima</h6>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Fisik barang telah masuk ke gudang penerima secara penuh dan terverifikasi.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Aturan Sumber Stok Induk & Ketersediaan Fisik</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Gudang Asal dan Gudang Tujuan wajib berbeda. Cabang yang dikonfigurasi menggunakan <b>Sumber Stok Induk (HQ)</b> berbagi kumpulan stok terintegrasi langsung dengan kantor pusat, sehingga transfer stok antar lokasi dengan sumber stok yang sama akan dicegah oleh sistem. Pastikan stok fisik mencukupi sebelum menekan tombol Kirim.
            </p>
        </div>

    </div>
</template>
