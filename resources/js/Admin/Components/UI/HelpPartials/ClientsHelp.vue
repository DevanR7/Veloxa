<script setup>
import { 
    Building2, ShieldAlert, Landmark, CheckCircle2, 
    Lock, RefreshCw, FileText, HelpCircle, Info, CreditCard, Store, UserCheck, AlertTriangle, Layers 
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- 1. Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Building2 :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Master Perusahaan Klien (Clients)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Pusat pengelolaan entitas legal bisnis dan profil perusahaan pelanggan. Mengatur kontrol batas plafon piutang (<em>credit limit</em>), penetapan cabang domisili & Sales PIC pembina, pengelolaan saldo deposit kelebihan bayar, persetujuan pendaftaran (<em>approval</em>), serta buku besar mutasi piutang (<em>Client Ledger</em>).
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Master Perusahaan Klien
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Data Induk Badan Usaha Pelanggan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Entitas organisasi pelanggan (PT, CV, Toko, Lembaga) yang memuat Nomor Pokok Wajib Pajak (NPWP), alamat penagihan resmi, kontak finance, dan saldo piutang berjalan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mitigasi Risiko Piutang & Ketertiban Pajak</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah piutang tak tertagih melebihi batas toleransi perusahaan, mengelola saldo titipan uang deposit, dan memenuhi syarat hukum penerbitan Faktur Pajak PPN resmi.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Admin Keuangan, Sales PIC & Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diverifikasi oleh Tim Keuangan, dibina oleh Sales PIC akun bersangkutan, dan digunakan oleh pimpinan perusahaan pelanggan saat bertransaksi b-to-b.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Registrasi & Pemantauan Kredit Berjalan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Didaftarkan sebelum transaksi pertama berjalan, serta dimutakhirkan berkala saat ada perubahan plafon kredit, pembayaran deposit, atau evaluasi tunggakan tempo.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Relasi > Data Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui rute <code>/admin/clients</code>. Menjadi poros acuan seluruh transaksi modul Sales Order, Invoices, Delivery Orders, dan Portal Klien.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Approval → Plafon Kredit → Transaksi Terpantau</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Klien disetujui (Approved), plafon limit kredit ditetapkan, dan sistem secara otomatis memvalidasi sisa limit setiap kali faktur penjualan baru dibuat.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Alur Manajemen Klien & Pemisahan Tugas -->
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                <Info :size="15" class="text-teal-600 dark:text-teal-400" />
                Hubungan Modul Master Klien vs Modul Akun Portal Klien
            </h5>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-gray-50 dark:bg-gray-900 p-3 rounded-lg border border-gray-200 dark:border-gray-800 space-y-1">
                    <span class="font-bold text-teal-800 dark:text-teal-300 block text-[11px]">🏢 Modul Data Klien (Clients)</span>
                    <ul class="text-[11px] text-gray-600 dark:text-gray-400 space-y-1 list-disc pl-3.5">
                        <li>Mengelola <b>Badan Usaha / Perusahaan</b> (Limit Kredit, Saldo Deposit, Faktur).</li>
                        <li><b>Approval Legalitas:</b> Menyetujui pendaftaran perusahaan baru sebelum transaksi.</li>
                        <li><b>Kunci Entitas:</b> Membekukan hak transaksi seluruh entitas perusahaan jika ada sengketa.</li>
                    </ul>
                </div>

                <div class="bg-gray-50 dark:bg-gray-900 p-3 rounded-lg border border-gray-200 dark:border-gray-800 space-y-1">
                    <span class="font-bold text-blue-800 dark:text-blue-300 block text-[11px]">👤 Modul Akun Portal (Client Users)</span>
                    <ul class="text-[11px] text-gray-600 dark:text-gray-400 space-y-1 list-disc pl-3.5">
                        <li>Mengelola <b>Orang Pribadi / Akun Login</b> (Email, Kata Sandi, Multi-Tenant).</li>
                        <li><b>Peran Pengguna:</b> Menetapkan wewenang internal klien (Admin Klien vs Staf Belanja).</li>
                        <li><b>Kunci Pengguna:</b> Membekukan 1 akun staf tertentu tanpa mengganggu operasional perusahaan.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Kontrol Limit Kredit & Saldo Deposit -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <CreditCard :size="16" class="text-rose-600 dark:text-rose-400" />
                    <span>Kontrol Otomatis Plafon Piutang (Credit Limit)</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Bila total piutang belum lunas ditambah nilai tagihan baru melampaui <em>Credit Limit</em>, sistem secara otomatis mengunci penerbitan faktur baru hingga pembayaran diterima.
                </p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 shadow-sm space-y-2">
                <div class="flex items-center gap-2 text-gray-900 dark:text-white font-bold text-xs">
                    <Landmark :size="16" class="text-emerald-600 dark:text-emerald-400" />
                    <span>Manajemen Deposit & Buku Kas Ledger</span>
                </div>
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Kelebihan pembayaran (overpayment) atau retur belanja disimpan aman di pos saldo deposit klien dan dapat ditarik kembali via refund kas/bank dengan pencatatan jurnal otomatis.
                </p>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                Penting: Kebijakan Pembekuan Akun (Locking) Entitas Klien
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed">
                Menekan tombol <b>Bekukan Akses (Lock)</b> pada profil klien akan secara instan memblokir seluruh akun pengguna portal yang terhubung ke perusahaan tersebut dan menahan penerbitan faktur baru. Gunakan fitur ini saat terjadi wanprestasi pembayaran atau audit sengketa legalitas.
            </p>
        </div>
    </div>
</template>
