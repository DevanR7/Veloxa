<script setup>
import { ArrowRightLeft, HelpCircle, RefreshCcw, AlertCircle, ShieldCheck, CheckCircle2 } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
        <!-- 1. PANDUAN DASAR & INTEGRASI STOK -->
        <div>
            <h4 class="font-bold text-indigo-600 dark:text-indigo-400 text-sm mb-2.5 flex items-center gap-2">
                <HelpCircle :size="16" /> Panduan Dasar & Sumber Stok
            </h4>
            <ul class="space-y-2 pl-4 list-disc list-outside">
                <li>Tentukan <strong>Tanggal Berangkat</strong> fisik barang.</li>
                <li><strong>Gudang Asal</strong> harus memiliki persediaan stok fisik yang mencukupi sebelum barang diberangkatkan.</li>
                <li><strong>Gudang Tujuan</strong> wajib berbeda dengan Gudang Asal.</li>
                <li><strong>Aturan Sumber Stok Induk:</strong> Cabang yang dikonfigurasi menggunakan <em>Sumber Stok Induk (HQ)</em> berbagi kumpulan stok terintegrasi dengan HQ. Mutasi antar lokasi yang menggunakan Sumber Stok Induk yang sama akan diblokir oleh sistem karena stoknya berada pada kumpulan yang sama.</li>
            </ul>
        </div>

        <hr class="border-gray-200 dark:border-gray-800">

        <!-- 2. ALUR LURUS (DIRECT TRANSFER FLOW) -->
        <div>
            <h4 class="font-bold text-emerald-600 dark:text-emerald-400 text-sm mb-3 flex items-center gap-2">
                <CheckCircle2 :size="16" /> Alur Lurus (Pengiriman Utama)
            </h4>
            <ol class="space-y-2.5 pl-4 list-decimal list-outside">
                <li><strong>Pembuatan Draf:</strong> Admin membuat nota mutasi. Stok fisik gudang asal belum berkurang.</li>
                <li><strong>Pemberangkatan (In Transit):</strong> Menekan tombol <em>Kirim (Send)</em>. Stok fisik di Gudang Asal langsung berkurang dan nilai HPP dibekukan.</li>
                <li><strong>Penerimaan (Completed / Partial):</strong> Gudang Tujuan memeriksa fisik barang. Jika sesuai, tekan <em>Proses Penerimaan</em>. Stok di Gudang Tujuan akan bertambah dan HPP rata-rata (Moving Average Cost) dihitung ulang secara otomatis.</li>
            </ol>
        </div>

        <hr class="border-gray-200 dark:border-gray-800">

        <!-- 3. ALUR KEBALIK & RETUR (REVERSE & RETURN FLOW) -->
        <div>
            <h4 class="font-bold text-amber-600 dark:text-amber-400 text-sm mb-3 flex items-center gap-2">
                <RefreshCcw :size="16" /> Alur Kebalik & Retur (Reverse / Return Flow)
            </h4>
            
            <div class="space-y-4">
                <div class="p-3 bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200/80 dark:border-amber-900/40 rounded-lg space-y-2">
                    <h5 class="font-bold text-amber-800 dark:text-amber-300 flex items-center gap-1.5 text-xs">
                        <AlertCircle :size="14"/> 1. Barang Ditolak / Ruang Kendala di Lapangan
                    </h5>
                    <p class="text-[11px] leading-relaxed">
                        Jika terdapat barang rusak/tidak sesuai saat penerimaan, Gudang Tujuan dapat menginput jumlah <strong>Diterima</strong> dan <strong>Ditolak</strong> pada modal penerimaan.
                    </p>
                    <ul class="text-[11px] list-disc list-inside space-y-1 text-amber-900/80 dark:text-amber-300/80 pl-1">
                        <li><strong>Proses Retur Kendala:</strong> Gudang Asal wajib menekan tombol <em>Proses Retur</em> pada detail dokumen untuk mengembalikan stok barang ditolak ke Gudang Asal dan memulihkan HPP.</li>
                        <li><strong>Mutasi Pengganti:</strong> Jika ingin mengirim ulang barang pengganti, gunakan tombol <em>Buat Mutasi Pengganti</em>.</li>
                    </ul>
                </div>

                <div class="p-3 bg-indigo-50/60 dark:bg-indigo-950/20 border border-indigo-200/80 dark:border-indigo-900/40 rounded-lg space-y-2">
                    <h5 class="font-bold text-indigo-800 dark:text-indigo-300 flex items-center gap-1.5 text-xs">
                        <RefreshCcw :size="14"/> 2. Surat Mutasi Balik (Return Transfer Nota Baru)
                    </h5>
                    <p class="text-[11px] leading-relaxed">
                        Jika dokumen mutasi sebelumnya sudah <strong>Completed</strong> (atau <em>Partially Received</em>) dan seluruh barang telah diterima, namun di kemudian hari barang perlu dikembalikan penuh/sebagian ke Gudang Asal:
                    </p>
                    <ul class="text-[11px] list-disc list-inside space-y-1 text-indigo-900/80 dark:text-indigo-300/80 pl-1">
                        <li>Gunakan menu Opsi $\rightarrow$ <strong>Buat Mutasi Balik</strong> di halaman detail nota.</li>
                        <li><strong>Mengapa Nota Baru?</strong> Dokumen lama yang sudah selesai bersifat <em>closed/locked</em> untuk menjaga keabsahan <em>Audit Trail (Jejak Rekam Akses)</em> dan histori pembukuan HPP.</li>
                        <li>Sistem akan membuat <strong>Dokumen Mutasi Draf Baru</strong> dengan posisi Gudang Asal & Tujuan yang ditukar secara otomatis, serta kuantitas terisi sesuai barang yang diterima sebelumnya (dapat disesuaikan kembali sebelum dikirim).</li>
                    </ul>
                </div>
            </div>
        </div>

        <hr class="border-gray-200 dark:border-gray-800">

        <!-- 4. ALUR EKSEKUSI STATUS -->
        <div>
            <h4 class="font-bold text-indigo-600 dark:text-indigo-400 text-sm mb-3 flex items-center gap-2">
                <ArrowRightLeft :size="16" /> Rincian Status Dokumen
            </h4>
            <ul class="space-y-3">
                <li class="flex items-start gap-3">
                    <span class="bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300 px-2 py-0.5 rounded font-bold w-32 text-center shrink-0 text-[10px] tracking-wide mt-0.5">DRAFT</span>
                    <span class="flex-1">Tahap persiapan barang. Stok fisik gudang asal belum dipotong.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400 px-2 py-0.5 rounded font-bold w-32 text-center shrink-0 text-[10px] tracking-wide mt-0.5">IN TRANSIT</span>
                    <span class="flex-1">Barang diberangkatkan. Stok pengirim terpotong dan HPP dibekukan di perjalanan.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-400 px-2 py-0.5 rounded font-bold w-32 text-center shrink-0 text-[10px] tracking-wide mt-0.5">COMPLETED</span>
                    <span class="flex-1">Barang diterima penuh. Stok penerima bertambah & HPP rata-rata disesuaikan.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-400 px-2 py-0.5 rounded font-bold w-32 text-center shrink-0 text-[10px] tracking-wide mt-0.5">PARTIAL RECEIVED</span>
                    <span class="flex-1">Barang diterima sebagian. Unit kendala ditolak dan diajukan proses retur balik.</span>
                </li>
                <li class="flex items-start gap-3">
                    <span class="bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400 px-2 py-0.5 rounded font-bold w-32 text-center shrink-0 text-[10px] tracking-wide mt-0.5">REJECTED</span>
                    <span class="flex-1">Seluruh barang ditolak di tujuan dan diajukan proses retur penuh.</span>
                </li>
            </ul>
        </div>
    </div>
</template>

