<script setup>
import { Layers, Info, CreditCard, Upload, CheckSquare, List, AlertTriangle } from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-violet-50 dark:bg-violet-900/20 border border-violet-200 dark:border-violet-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-violet-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Layers :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-violet-950 dark:text-violet-200">Pembayaran Massal (Bulk Payment)</h4>
                <p class="text-xs text-violet-800 dark:text-violet-300 mt-1 leading-relaxed">
                    Fitur untuk melunasi beberapa invoice sekaligus dalam satu kali transaksi. Hemat waktu dan proses administrasi dengan membayar semua tagihan outstanding secara bersamaan.
                </p>
            </div>
        </div>

        <!-- Cara Kerja -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-violet-600" /> Alur Pembayaran Massal
            </h5>

            <!-- Step 1 -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-violet-600 text-white font-bold text-[10px]">1</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <CheckSquare :size="14" /> Pilih Invoice yang Akan Dibayar
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Buka menu <strong>Bayar Tagihan Sekaligus</strong>. Sistem menampilkan semua invoice berstatus <em>Unpaid</em> dan <em>Partially Paid</em>, diurutkan dari jatuh tempo terdekat. Centang invoice yang ingin dilunasi.
                </p>
            </div>

            <!-- Step 2 -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-violet-600 text-white font-bold text-[10px]">2</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <CreditCard :size="14" /> Pilih Metode Pembayaran
                    </h6>
                </div>
                <div class="text-xs text-gray-600 dark:text-gray-300 pl-7 space-y-1.5 leading-relaxed">
                    <p>Dua opsi pembayaran massal tersedia:</p>
                    <ul class="list-disc pl-4 space-y-1">
                        <li><strong>Midtrans (Online):</strong> Bayar semua invoice terpilih dalam satu transaksi gateway. Sistem membuat satu Snap Token yang mencakup total seluruh tagihan.</li>
                        <li><strong>Transfer Manual:</strong> Pilih metode pembayaran manual, upload bukti transfer, dan kirim konfirmasi. Status masuk sebagai <em>Pending Verification</em>.</li>
                    </ul>
                </div>
            </div>

            <!-- Step 3 -->
            <div class="bg-gray-50 dark:bg-zinc-800/60 border border-gray-200 dark:border-zinc-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-violet-600 text-white font-bold text-[10px]">3</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <List :size="14" /> Riwayat Bulk Payment
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Setiap pembayaran massal tersimpan di menu <strong>Riwayat Pembayaran Massal</strong>. Anda dapat melihat detail invoice yang termasuk dalam setiap bulk payment, beserta total nominal dan status verifikasinya.
                </p>
            </div>
        </div>

        <!-- Saldo Deposit -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-xl border border-emerald-200 dark:border-emerald-800/50">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5 mb-1.5 text-xs">
                <Info :size="16" /> Penggunaan Saldo Deposit
            </h5>
            <p class="text-emerald-700 dark:text-emerald-300 text-xs leading-relaxed">
                Jika tersedia, saldo deposit Anda akan ditampilkan di halaman bulk payment. Anda dapat memilih untuk menggunakan saldo deposit untuk membantu melunasi sebagian atau seluruh tagihan sebelum menambah pembayaran via transfer atau gateway.
            </p>
        </div>

        <!-- Catatan -->
        <div class="bg-amber-50 dark:bg-amber-900/20 p-4 rounded-xl border border-amber-200 dark:border-amber-800/50">
            <h5 class="font-bold text-amber-800 dark:text-amber-400 flex items-center gap-1.5 mb-1.5 text-xs">
                <AlertTriangle :size="16" /> Catatan Penting
            </h5>
            <ul class="text-amber-700 dark:text-amber-300 text-xs leading-relaxed space-y-1 list-disc pl-4">
                <li>Hanya invoice berstatus <em>Unpaid</em> dan <em>Partially Paid</em> yang muncul dalam daftar bulk payment.</li>
                <li>Pastikan total nominal transfer sesuai dengan jumlah yang tertera agar proses verifikasi berjalan lancar.</li>
                <li>Pembayaran via Midtrans akan otomatis terverifikasi — tidak perlu kirim bukti transfer terpisah.</li>
            </ul>
        </div>
    </div>
</template>
