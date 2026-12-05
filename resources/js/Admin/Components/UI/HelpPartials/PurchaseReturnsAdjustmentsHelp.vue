<script setup>
import { 
    PackageMinus, 
    RotateCcw, 
    SlidersHorizontal, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Layers, 
    Scale, 
    Clock, 
    Sparkles, 
    FileText, 
    Truck, 
    Receipt, 
    DollarSign,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-rose-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <PackageMinus :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-rose-950 dark:text-rose-200">
                    Modul Retur & Koreksi Pembelian Pemasok (Purchase Returns & Adjustments)
                </h4>
                <p class="text-xs text-rose-800 dark:text-rose-300 mt-1 leading-relaxed">
                    Pusat penerbitan Nota Debet pengembalian fisik barang cacat/rusak ke vendor (Purchase Returns) serta penyesuaian nilai sisa tagihan supplier pasca-terima barang di ERP Trois Dinamika Sentosa. Mengontrol otomatisasi pemotongan kuantitas stok gudang, pembalikan penjurnalan Hutang Usaha (AP), dan mitigasi selisih kas pengadaan.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-rose-500" /> Analisis Konseptual 5W + 1H — Retur & Koreksi Pembelian
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Nota Debet & Pengembalian Barang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Instrumen resmi pemotongan kewajiban hutang kepada pemasok atas barang yang dikembalikan karena cacat produksi, kedaluwarsa, atau ketidaksesuaian spesifikasi PO.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Proteksi Kas & Nilai HPP</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menjamin perusahaan tidak membayar barang rusak atau barang yang telah dikembalikan, serta memastikan kuantitas fisik di gudang mencerminkan stok layak jual yang riil.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim QC Gudang & Staf Hutang (AP)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diverifikasi oleh tim pemeriksa mutu barang (Quality Control) dan dieksekusi oleh staf hutang usaha (AP Officer) yang memiliki hak wewenang Spatie retur pembelian.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pasca Penerimaan Barang (GRN)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diterbitkan setelah barang berstatus diterima pada Purchase Order induk dan sebelum pelunasan pembayaran faktur supplier diselesaikan secara tunai/transfer.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Gudang Cabang Pengirim</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Stok fisik langsung terpotong dari gudang cabang tempat barang tersebut sebelumnya diterima dan disimpan, menjaga akurasi kartu persediaan lokal.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pembalikan Jurnal Otomatis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem secara otomatis mendebit akun Hutang Usaha (mengurangi saldo kewajiban) dan mengkredit akun Persediaan Barang di Buku Besar akuntansi.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Dua Fitur: Retur Pembelian Fisik vs Koreksi PO -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <RotateCcw :size="14" class="text-rose-500" /> Dua Fitur: Retur Pembelian Fisik vs Koreksi Nilai PO
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- 1. RETUR FISIK -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-rose-700 dark:text-rose-400 flex items-center gap-1.5">
                            <RotateCcw :size="14" /> 1. Retur Pembelian Fisik (Purchase Returns)
                        </h6>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-rose-100 dark:bg-rose-900/40 text-rose-700 dark:text-rose-300 font-bold">Stok & Hutang</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pengembalian fisik unit barang keluar dari gudang kembali ke pihak pemasok:
                    </p>
                    <div class="p-2.5 bg-gray-100 dark:bg-gray-900 rounded font-mono text-[11px] text-gray-700 dark:text-gray-300 space-y-1 border border-gray-200 dark:border-gray-800">
                        <div class="text-blue-600 dark:text-blue-400">[D] Hutang Usaha / AP (Kewajiban Berkurang)</div>
                        <div class="text-rose-600 dark:text-rose-400 pl-3">[K] Persediaan Barang (Fisik Berkurang)</div>
                    </div>
                </div>

                <!-- 2. KOREKSI NILAI PO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-indigo-700 dark:text-indigo-400 flex items-center gap-1.5">
                            <SlidersHorizontal :size="14" /> 2. Koreksi Nilai Tagihan (PO Adjustments)
                        </h6>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 font-bold">Finansial</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Penyesuaian nilai rupiah tanpa memotong kuantitas fisik (misal: potongan mutu, kompensasi keterlambatan vendor):
                    </p>
                    <p class="text-gray-500 dark:text-gray-400 leading-relaxed text-[11px]">
                        Nilai sisa tagihan pada Purchase Order berkurang secara otomatis. Jika PO sudah terlanjur dibayar, supplier dapat mentransfer pengembalian dana (Refund) yang dicatat di kas/bank.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Alert / Proteksi Stok Gudang -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Proteksi Pembekuan Stok Opname:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Pengembalian fisik barang pada modul Retur Pembelian tunduk pada aturan pembekuan stok (Stock Freeze). Jika gudang cabang yang bersangkutan sedang menjalani audit stok opname aktif, pembuatan dokumen retur barang fisik akan ditolak hingga audit selesai demi menjaga integritas perhitungan fisik.
            </p>
        </div>

    </div>
</template>
