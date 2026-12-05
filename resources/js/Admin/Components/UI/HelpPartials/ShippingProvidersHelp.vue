<script setup>
import {
    Truck, CheckCircle2, AlertTriangle, ShieldCheck, Cpu,
    ArrowRightLeft, Layers, MapPin, Zap, RefreshCcw, FileText,
    Boxes, Ban, Scale, DollarSign, Database, HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-purple-50 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-purple-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Truck :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-purple-950 dark:text-purple-200">
                    Modul Metode Pengiriman & Integrasi Gateway API (Shipping Providers)
                </h4>
                <p class="text-xs text-purple-800 dark:text-purple-300 mt-1 leading-relaxed">
                    Pusat kendali kanal logistik armada internal toko dan jembatan integrasi multi-ekspedisi 3PL nasional berbasis API otomatis (KiriminAja Gateway). Mengatur kalkulasi ongkir real-time, pencetakan thermal label barcode, request pick-up kurir, hingga pelacakan nomor resi otomatis dari browser.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-purple-500" /> Analisis Konseptual 5W + 1H — Metode Pengiriman
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Katalog Ekspedisi & Master Armada</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Entitas metode pengiriman terdaftar yang mendefinisikan kanal logistik barang, skema penetapan tarif (gratis, flat, hitung otomatis API), dan keterhubungannya dengan Surat Jalan (DO).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akurasi Tarif & Efisiensi Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah kerugian selisih ongkos kirim akibat estimasi manual yang keliru, mempercepat pemrosesan paket di gudang, serta meniadakan proses input resi manual satu per satu.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Otorisasi Administrator & Staf Gudang</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi oleh Administrator Logistik/IT (<code>manage-shipping-providers</code>), dan dieksekusi oleh Staf Gudang & Kasir saat memproses Surat Jalan dan Checkout Portal Klien.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kala Penerbitan Transaksi Logistik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dipilih saat pembuatan Pesanan Penjualan (SO) dan Faktur (Invoice), serta dieksekusi penjemputan paketnya pada modul Surat Jalan (DO) saat barang selesai dikemas (Packing Complete).
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Logistik > Metode Pengiriman</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/shipping-providers</code>. Menghubungkan titik asal gudang pengirim dengan alamat subdistrik (kelurahan/kecamatan) tujuan se-Indonesia via ID KiriminAja.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Dual-Engine: Manual & Gateway API</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Sistem mendukung mode <b>Manual/Internal</b> untuk kurir toko independen, serta mode <b>API Gateway (KiriminAja)</b> untuk multi-kurir ekspedisi otomatis via Bearer token REST API.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Anatomi & Komparasi Dua Moda Pengiriman -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ArrowRightLeft :size="14" class="text-purple-500" /> Komparasi Dua Moda Pengiriman Logistik
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <!-- Manual / Internal -->
                <div class="p-4 rounded-xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50/40 dark:bg-emerald-950/20 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300 flex items-center gap-1.5">
                            <Truck :size="16" /> Armada Internal / Manual
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-200 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200">Internal</span>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        Digunakan untuk kurir toko sendiri, armada mobil box cabang, pengiriman instan lokal, atau penyerahan barang langsung di loket gudang (Self Pick-up).
                    </p>
                    <ul class="text-xs space-y-1.5 text-gray-600 dark:text-gray-300 list-disc list-inside">
                        <li><b>Gratis (Free):</b> Bebas ongkos kirim untuk pesanan bernilai tinggi atau radius terdekat.</li>
                        <li><b>Flat Rate:</b> Tarif flat per kiriman (misal: Rp 25.000 se-kota) tanpa peduli berat barang.</li>
                        <li><b>Input Manual:</b> Ongkir dimasukkan bebas oleh admin saat pembuatan DO/Invoice.</li>
                        <li>Tidak memerlukan saldo token API pihak ketiga.</li>
                    </ul>
                </div>

                <!-- API Gateway (KiriminAja) -->
                <div class="p-4 rounded-xl border border-purple-200 dark:border-purple-800/60 bg-purple-50/40 dark:bg-purple-950/20 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-purple-800 dark:text-purple-300 flex items-center gap-1.5">
                            <Cpu :size="16" /> Digital Gateway (KiriminAja API)
                        </span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-purple-200 text-purple-800 dark:bg-purple-900 dark:text-purple-200">Multi-Kurir API</span>
                    </div>
                    <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menghubungkan ERP dengan belasan kurir nasional ternama (JNE, J&T, SiCepat, Anteraja, Ninja Xpress, IDexpress, SAP) secara otomatis.
                    </p>
                    <ul class="text-xs space-y-1.5 text-gray-600 dark:text-gray-300 list-disc list-inside">
                        <li><b>Kalkulasi Otomatis:</b> Hitung tarif berdasarkan gramatur aktual & dimensi kubikasi ($L \times W \times H / 6000$).</li>
                        <li><b>Auto AWB / Resi:</b> Nomor resi resmi langsung terbit saat admin menekan tombol "Request Pickup".</li>
                        <li><b>Thermal Label PDF:</b> Label barcode ukuran 100x150 mm siap cetak langsung dari browser.</li>
                        <li><b>Live Tracking:</b> Pelacakan status pergerakan paket real-time hingga diterima pelanggan.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Arsitektur Wilayah & Caching Berjenjang -->
        <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700 space-y-3">
            <h5 class="text-xs font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider flex items-center gap-1.5">
                <MapPin :size="14" class="text-indigo-500" /> Arsitektur Pemetaan Wilayah & Caching Berjenjang (TTL 30 Hari)
            </h5>
            <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                Untuk menjamin performa pencarian alamat secepat kilat dan hemat kuota request API, ERP Trois Dinamika Sentosa menerapkan hierarki 4 tingkat dengan sistem <b>Server-Side Caching</b>:
            </p>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs font-semibold">
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                    <span class="text-[10px] text-gray-400 block font-normal">Tingkat 1</span>
                    Provinsi (38)
                </div>
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                    <span class="text-[10px] text-gray-400 block font-normal">Tingkat 2</span>
                    Kota / Kabupaten
                </div>
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                    <span class="text-[10px] text-gray-400 block font-normal">Tingkat 3</span>
                    Kecamatan (District)
                </div>
                <div class="p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 border-indigo-400 dark:border-indigo-600">
                    <span class="text-[10px] text-indigo-500 block font-normal">Tingkat 4 (Kunci)</span>
                    Subdistrik / Kodepos
                </div>
            </div>

            <p class="text-[11px] text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-900/50 p-2.5 rounded-lg border border-gray-200 dark:border-gray-800">
                <Zap :size="13" class="inline text-amber-500 mr-1" /> <b>Tips Logistik:</b> Pastikan cabang asal dan alamat pengiriman klien memiliki data <code>subdistrict_id</code> yang valid. Tanpa ID subdistrik ini, tarif API KiriminAja tidak dapat dikalkulasi secara presisi.
            </p>
        </div>

        <!-- 5. Matriks Visibilitas Kanal -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                <ShieldCheck :size="15" class="text-purple-500" /> Matriks Visibilitas & Kanal Akses Ekspedisi
            </h5>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-1">
                    <div class="flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-emerald-500" />
                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200">is_active</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Master saklar global. Jika nonaktif, provider disembunyikan dari seluruh form sistem.</p>
                </div>
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-1">
                    <div class="flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-blue-500" />
                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200">is_available_for_admin</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Dapat dipilih oleh admin saat pembuatan Pesanan Penjualan (SO) dan Surat Jalan (DO).</p>
                </div>
                <div class="p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800 space-y-1">
                    <div class="flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="text-purple-500" />
                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200">is_available_for_client</span>
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Tampil sebagai opsi pengiriman pada keranjang belanja mandiri di Portal B2B Klien.</p>
                </div>
            </div>
        </div>

        <!-- 6. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Proteksi Integritas Audit Logistik & Soft Delete
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Metode pengiriman dilindungi mekanisme <b>Soft Delete</b>. Menonaktifkan provider memindahkannya ke tab Arsip tanpa menghapus riwayat fisik database. Dokumen Surat Jalan (DO), Sales Order, dan Faktur Penjualan terdahulu tetap mempertahankan data kurir, ongkos kirim, dan nomor resi historis demi integritas audit trail akuntansi dan perpajakan.
            </p>
        </div>
    </div>
</template>
