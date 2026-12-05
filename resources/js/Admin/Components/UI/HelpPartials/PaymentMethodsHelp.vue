<script setup>
import { 
    CreditCard, 
    HelpCircle, 
    Wallet, 
    Zap, 
    Clock, 
    CheckCircle2, 
    UploadCloud, 
    FileText, 
    ShieldCheck, 
    AlertTriangle, 
    Layers, 
    Network, 
    SlidersHorizontal,
    Globe,
    Users
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-emerald-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <CreditCard :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-emerald-950 dark:text-emerald-200">
                    Modul Metode Pembayaran (Payment Methods)
                </h4>
                <p class="text-xs text-emerald-800 dark:text-emerald-300 mt-1 leading-relaxed">
                    Pusat konfigurasi instrumen dan kebijakan transaksi pembayaran ERP Trois Dinamika Sentosa. Mengatur alur verifikasi kas (<strong>Direct Kasir</strong> vs <strong>Pending Kliring</strong>), koneksi <strong>Payment Gateway Otomatis (Midtrans)</strong>, standardisasi kewajiban lampiran bukti transfer perbankan, hingga pemisahan kanal ketersediaan untuk Kasir Admin, Portal Klien B2B, dan Web Publik.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-emerald-500" /> Analisis Konseptual 5W + 1H — Metode Pembayaran
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Opsi & Kebijakan Verifikasi Pelunasan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Katalog opsi transaksi yang dapat dipilih saat membayar tagihan invoice (Tunai, Transfer Manual, Giro, Tempo, QRIS, Virtual Account, Credit Card).
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Integritas Bukti Kas & Efisiensi Verifikasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah pelunasan palsu tanpa uang masuk nyata, mewajibkan bukti transfer untuk audit, serta mempercepat perputaran piutang melalui otomasi Webhook gateway.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Dikelola Keuangan, Digunakan Kasir & Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikonfigurasi oleh staf Finance pemegang wewenang <code>view-payment-methods</code> dan <code>manage-payment-methods</code>, kemudian muncul di formulir bayar kasir dan portal klien.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Penambahan Skema Bayar & Integrasi API</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Saat ada pembukaan kerjasama merchant payment gateway baru, pengaktifan opsi cicilan tempo, atau pengetatan syarat unggah bukti pembayaran.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Konfigurasi > Metode Bayar</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola di <code>/velx/payment-methods</code> dan menjadi rujukan validasi di modul Pelunasan Invoice, POS Kasir, dan Kliring Pembayaran.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemetaan Tipe Alur & Aturan Lampiran</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin memilih tipe eksekusi (Direct, Pending, atau Gateway), menentukan kanal publikasi, dan memilih aturan kewajiban nomor referensi atau unggahan gambar struk.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Tiga Arsitektur Alur Transaksi -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="14" class="text-emerald-500" /> Tiga Arsitektur Alur Eksekusi Pembayaran
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <!-- Direct -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5 shadow-sm space-y-2">
                    <div class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-bold">
                        <Zap :size="16" /> Langsung (Direct / Kasir)
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Untuk pembayaran tunai kas di tempat atau gesek mesin EDC kasir internal. Begitu transaksi diinput, status pembayaran langsung <strong>Lunas (Completed)</strong> seketika dan jurnal kas terbit tanpa menunggu persetujuan lanjutan.
                    </p>
                    <span class="inline-block px-2 py-0.5 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                        Status Default: Completed
                    </span>
                </div>

                <!-- Pending -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5 shadow-sm space-y-2">
                    <div class="flex items-center gap-1.5 text-orange-600 dark:text-orange-400 font-bold">
                        <Clock :size="16" /> Menunggu (Pending / Manual)
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Untuk transfer antar bank manual, cek/giro, atau tempo. Status awal masuk sebagai <strong>Menunggu (Pending)</strong> dan otomatis masuk antrean modul <em>Payment Clearance</em> sampai staf kasir mencocokkan mutasi rekening.
                    </p>
                    <span class="inline-block px-2 py-0.5 rounded text-[9px] font-bold bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-300 border border-orange-200 dark:border-orange-800">
                        Status Default: Pending
                    </span>
                </div>

                <!-- Gateway -->
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3.5 shadow-sm space-y-2">
                    <div class="flex items-center gap-1.5 text-purple-600 dark:text-purple-400 font-bold">
                        <Network :size="16" /> Payment Gateway (Midtrans)
                    </div>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                        Terhubung ke API Midtrans. Saat klien menekan tombol bayar di portal, sistem membuat QRIS / Virtual Account otomatis. Sinyal Webhook terenkripsi otomatis melunaskan faktur secara instan 24/7 tanpa sentuhan admin.
                    </p>
                    <span class="inline-block px-2 py-0.5 rounded text-[9px] font-bold bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-300 border border-purple-200 dark:border-purple-800">
                        Otomasi Webhook Instan
                    </span>
                </div>
            </div>
        </div>

        <!-- 4. Konfigurasi Input Lampiran & Kanal Akses -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                <SlidersHorizontal :size="15" class="text-emerald-500" /> Aturan Lampiran & Hak Visibilitas Kanal
            </h5>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="space-y-1.5">
                    <strong class="text-gray-800 dark:text-gray-200 block">Kewajiban Bukti (Input Config):</strong>
                    <ul class="space-y-1 text-gray-500 dark:text-gray-400">
                        <li>• <strong>Tanpa Input:</strong> Langsung bayar tanpa meminta berkas apa pun (cocok untuk tunai).</li>
                        <li>• <strong>Upload Bukti:</strong> Wajib menyertakan foto struk/tangkapan layar transfer m-banking.</li>
                        <li>• <strong>Nomor Referensi:</strong> Wajib memasukkan kode unik referensi transaksi bank.</li>
                        <li>• <strong>Bukti & Referensi:</strong> Standar ketat wajib menyertakan foto dan nomor referensi sekaligus.</li>
                    </ul>
                </div>
                <div class="space-y-1.5">
                    <strong class="text-gray-800 dark:text-gray-200 block">Kanal Ketersediaan (Availability Channels):</strong>
                    <ul class="space-y-1 text-gray-500 dark:text-gray-400">
                        <li>• <strong>Admin Internal:</strong> Dapat dipilih oleh kasir dan staf penagihan ERP.</li>
                        <li>• <strong>Portal Klien B2B:</strong> Muncul sebagai pilihan saat klien login dan checkout invoice sendiri.</li>
                        <li>• <strong>Web Publik:</strong> Muncul pada form pembayaran website resmi atau katalog publik.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 5. Audit & Proteksi Keuangan -->
        <div class="bg-gray-50 dark:bg-gray-800/40 border border-gray-200 dark:border-gray-700 rounded-xl p-4 space-y-2">
            <h5 class="font-bold text-gray-900 dark:text-gray-100 text-xs flex items-center gap-1.5">
                <ShieldCheck :size="15" class="text-emerald-500" /> Keterkaitan dengan Modul Kliring Pembayaran
            </h5>
            <p class="text-gray-600 dark:text-gray-300 text-xs leading-relaxed">
                Metode bertipe <em>Pending</em> akan mengarahkan transaksi ke modul <strong>Kliring Pembayaran (Payment Clearance)</strong>. Dana belum diakui masuk ke rekening kas fisik sebelum staf akuntansi menekan tombol <strong>Approve Kliring</strong> setelah mencocokkan mutasi bank. Menonaktifkan metode pembayaran yang sedang berjalan tidak akan menghapus riwayat transaksi kliring lampau.
            </p>
        </div>

    </div>
</template>
