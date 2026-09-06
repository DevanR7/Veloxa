<script setup>
import { 
    Building2, ShieldAlert, Landmark, CheckCircle2, 
    Lock, RefreshCw, FileText, HelpCircle, Info, CreditCard, Store, UserCheck 
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6">
        <!-- Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-900/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2 text-white shrink-0 mt-0.5 shadow-sm">
                <Building2 :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">Modul Master Perusahaan Klien (Clients)</h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Pusat pengelolaan entitas bisnis/perusahaan pelanggan. Memuat pengaturan limit kredit, alokasi cabang & sales PIC, saldo deposit kelebihan bayar, persetujuan pendaftaran (approval), serta audit trail mutasi piutang.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analysis Section -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konsep 5W + 1H Modul Klien
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Data Induk Perusahaan Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Entitas master yang merepresentasikan perusahaan atau instansi pelanggan yang bertransaksi dengan Veloxa.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kontrol Kredit & Akuntansi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah piutang membludak melebihi limit aman, mengelola deposit titipan uang, alokasi wilayah cabang & sales PIC, dan menjadi subjek hukum penerbitan Invoice.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Admin, Finance, Sales PIC & Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh Tim Admin/Keuangan Perusahaan, dipantau oleh Sales PIC bertugas, serta digunakan oleh Perusahaan Pelanggan sebagai pemesan barang.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Registrasi & Transaksi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Saat ada pendaftaran klien baru, penetapan cabang & sales PIC, pembuatan Invoice, penerimaan deposit, atau pembekuan akibat tunggakan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1 md:col-span-2">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Cakupan Dampak Sistem</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Berdampak langsung pada modul Sales Order, Invoice Penjualan, Retur Penjualan, Sales Target per Karyawan, Buku Besar (Client Ledger), Laporan Piutang Usaha per Cabang, serta hak akses login di Portal Klien.
                    </p>
                </div>
            </div>
        </div>

        <!-- HOW / MEKANISME OPERASIONAL STEP BY STEP -->
        <div class="space-y-4">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-800 pb-2">
                <Info :size="16" class="text-teal-600" /> HOW (Bagaimana Mekanisme & Alur Kerja)
            </h5>

            <!-- Step 1: Registrasi & Approval -->
            <div class="bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-teal-600 text-white font-bold text-[10px]">1</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs">Pendaftaran Klien & Persetujuan (Approval)</h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Klien dapat didaftarkan secara manual oleh Admin melalui <b>Tambah Klien Baru</b> atau mendaftar mandiri via Portal Klien publik. Pendaftaran publik masuk dengan status <i>Unapproved</i> dan memerlukan verifikasi Admin dengan menekan tombol <b>Setujui (Approve)</b> sebelum dapat melakukan transaksi.
                </p>
            </div>

            <!-- Step 2: Alokasi Cabang & Sales PIC -->
            <div class="bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-indigo-600 text-white font-bold text-[10px]">2</span>
                    <h6 class="font-bold text-indigo-900 dark:text-indigo-300 text-xs flex items-center gap-1.5">
                        <Store :size="14" /> Alokasi Cabang, Sales PIC & Aturan Lintas Cabang (Cross-Branch Rules)
                    </h6>
                </div>
                <div class="text-xs text-indigo-800 dark:text-indigo-300 pl-7 space-y-1.5 leading-relaxed">
                    <p>Setiap entitas Klien dialokasikan ke <b>Cabang Induk (Home Branch)</b> (<code>branch_id</code>) dan ditunjuk <b>Sales PIC Utama</b> (<code>employee_id_sales</code>):</p>
                    <ul class="list-disc pl-4 space-y-1">
                        <li><b>Alokasi Cabang Induk:</b> Menentukan lokasi pendaftaran awal & domisili Klien. Digunakan untuk konsolidasi piutang usaha & penyaringan laporan kinerja.</li>
                        <li><b>Sales PIC Utama (Account Sales):</b> Salesman yang bertanggung jawab membina hubungan, mengelola limit kredit, dan mengawal penagihan piutang (AR).</li>
                        <li><b>Kebijakan Lintas Cabang (Cross-Branch Allowed):</b> Master data Klien bersifat terbuka nasional (tidak diisolasi kaku). Jika Klien membutuhkan pengambilan barang di cabang lain (misal: kasus darurat/stok cabang induk kosong), cabang lain dapat menerbitkan Invoice langsung.</li>
                        <li><b>Pencegahan Kanibalisasi Klien:</b> Status kepemilikan Klien A tidak berpindah secara otomatis hanya karena 1 transaksi darurat di cabang lain. Budi (Sales Induk) tetap tercatat sebagai Primary Account Sales.</li>
                    </ul>
                </div>
            </div>

            <!-- Step 3: Plafon Piutang (Credit Limit) -->
            <div class="bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-rose-600 text-white font-bold text-[10px]">3</span>
                    <h6 class="font-bold text-rose-900 dark:text-rose-300 text-xs flex items-center gap-1.5">
                        <CreditCard :size="14" /> Kontrol Plafon Piutang (Credit Limit)
                    </h6>
                </div>
                <p class="text-xs text-rose-800 dark:text-rose-300 pl-7 leading-relaxed">
                    Admin dapat menetapkan nominal batas maksimal kredit. Apabila total piutang berjalan dikumpulkan dengan tagihan baru melampaui <i>Credit Limit</i>, sistem secara otomatis <b>Memblokir Pembuatan Invoice Baru</b> sampai klien menyelesaikan pembayaran tagihan lamanya.
                </p>
            </div>

            <!-- Step 4: Deposit & Kelebihan Bayar -->
            <div class="bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-emerald-600 text-white font-bold text-[10px]">4</span>
                    <h6 class="font-bold text-emerald-900 dark:text-emerald-300 text-xs flex items-center gap-1.5">
                        <Landmark :size="14" /> Saldo Deposit & Refund Tunai
                    </h6>
                </div>
                <div class="text-xs text-emerald-800 dark:text-emerald-300 pl-7 space-y-1.5 leading-relaxed">
                    <p>Saldo deposit klien bersumber dari dua hal utama:</p>
                    <ul class="list-disc pl-4 space-y-1">
                        <li><b>Overpayment:</b> Kelebihan nominal transfer pembayaran Invoice yang otomatis dipisahkan mesin akuntansi ke pos deposit.</li>
                        <li><b>Retur Tersimpan:</b> Pengembalian barang retur yang dananya disimpan sebagai kredit belanja (*Store as Credit*).</li>
                    </ul>
                    <p>
                        Admin dapat memproses pengembalian saldo deposit ke rekening bank klien menggunakan fitur <b>Refund Deposit</b>. Sistem akan otomatis menjurnal: <code>(D) Uang Muka Klien / Deposit - (K) Kas/Bank</code>.
                    </p>
                </div>
            </div>

            <!-- Step 5: Lock / Bekukan Klien -->
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-amber-600 text-white font-bold text-[10px]">5</span>
                    <h6 class="font-bold text-amber-900 dark:text-amber-300 text-xs flex items-center gap-1.5">
                        <Lock :size="14" /> Pembekuan Akses Perusahaan (Locking)
                    </h6>
                </div>
                <p class="text-xs text-amber-800 dark:text-amber-300 pl-7 leading-relaxed">
                    Menekan tombol <b>Bekukan Akses</b> pada detail klien akan mengunci seluruh akun pengguna (Client Users) yang terhubung ke perusahaan tersebut secara otomatis. Klien tidak dapat login atau membuat pesanan baru hingga akses dibebaskan kembali.
                </p>
            </div>

            <!-- Step 6: Ledger / Audit Trail -->
            <div class="bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80 rounded-xl p-3.5 space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-5 h-5 flex items-center justify-center rounded-full bg-gray-700 text-white font-bold text-[10px]">6</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1.5">
                        <FileText :size="14" /> Buku Kas Klien (Client Ledger Audit Trail)
                    </h6>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 pl-7 leading-relaxed">
                    Setiap transaksi invoice, pelunasan, nota penyesuaian, dan refund tercatat secara kronologis di tab <b>Ledger</b> pada halaman Detail Klien. Ini memastikan transparansi penuh untuk proses rekonsiliasi piutang.
                </p>
            </div>
        </div>

        <!-- SEPARATION OF CONCERNS NOTE -->
        <div class="bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/80 rounded-xl p-4 space-y-3">
            <div class="flex items-center gap-2 border-b border-sky-200 dark:border-sky-800/60 pb-2">
                <Info :size="16" class="text-sky-600 dark:text-sky-400 shrink-0" />
                <h5 class="text-xs font-black uppercase tracking-wider text-sky-950 dark:text-sky-200">
                    Hubungan Modul Klien vs Modul Akun Portal Klien
                </h5>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-sky-100 dark:border-gray-700 space-y-1">
                    <span class="font-bold text-sky-950 dark:text-sky-200 block text-[11px]">🏢 Modul Data Klien (Clients)</span>
                    <ul class="text-[11px] text-gray-600 dark:text-gray-300 space-y-1 list-disc pl-3.5">
                        <li>Mengelola <b>Entitas Bisnis / Perusahaan</b> (Limit Kredit, Deposit, Invoice).</li>
                        <li><b>Email Klien:</b> Opsional, untuk kontak/tagihan resmi (bukan login).</li>
                        <li><b>Approval (`is_approved`):</b> Menyetujui legalitas perusahaan baru bertransaksi.</li>
                        <li><b>Kunci Klien:</b> Mengunci <i>seluruh staf</i> PT sekaligus jika ada tunggakan.</li>
                    </ul>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-sky-100 dark:border-gray-700 space-y-1">
                    <span class="font-bold text-sky-950 dark:text-sky-200 block text-[11px]">👤 Modul Akun Portal (Client Users)</span>
                    <ul class="text-[11px] text-gray-600 dark:text-gray-300 space-y-1 list-disc pl-3.5">
                        <li>Mengelola <b>Orang / Pengguna Individu</b> (Login & Multi-Tenant).</li>
                        <li><b>Email Login:</b> Wajib & unik per pengguna.</li>
                        <li><b>Role Perusahaan:</b> Mendefinisikan akses Admin/Staff per PT.</li>
                        <li><b>Kunci Pengguna:</b> Mengunci <i>1 orang tertentu</i> tanpa mengganggu staf lain.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>
