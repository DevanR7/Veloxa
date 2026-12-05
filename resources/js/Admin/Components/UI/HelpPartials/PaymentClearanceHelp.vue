<script setup>
import { 
    CheckCircle, 
    AlertTriangle, 
    ShieldCheck, 
    Scale, 
    Layers, 
    DollarSign, 
    ArrowRightLeft, 
    FileCheck2, 
    Wallet,
    CheckCircle2, 
    XCircle, 
    Info, 
    RefreshCcw, 
    Landmark,
    HelpCircle
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <CheckCircle :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Pos Pemeriksaan Kliring (Payment Clearance & Bulk Payments)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Gerbang validasi sentral bagi Tim Finance untuk memverifikasi keabsahan dana masuk (Pelunasan Piutang Eceran maupun Pembayaran Massal Faktur Klien) dan dana keluar (Hutang Vendor) sebelum diakui secara resmi dalam buku besar akuntansi.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Kliring Pembayaran
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pintu Verifikasi Kas Masuk & Keluar</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pemeriksaan bukti transfer bank, bukti bayar gateway, dan mutasi kasir yang diunggah oleh klien di portal atau diinput staf penagihan sebelum status tagihan berubah lunas.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencegahan Bukti Palsu (Anti-Fraud)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memisahkan wewenang (Segregation of Duties) antara staf sales yang mengunggah bukti bayar dengan staf kasir keuangan yang memegang akses rekening koran bank riil.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Staf Kasir & Finance Clearance</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dijalankan oleh Bagian Keuangan / Kasir yang memiliki wewenang <code>view-payment-clearance</code> dan akses rekening koran internet banking.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Harian Sepanjang Jam Kerja</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Divalidasi berkala setiap kali ada bukti bayar baru yang masuk dari klien portal atau laporan pembayaran tagihan supplier sebelum cut-off operasional.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tiga Kanal Pembayaran Terpadu</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Menampung antrean pembayaran Eceran Faktur Klien, Pembayaran Massal (Bulk Invoice Payment), dan Pembayaran Tagihan Pemasok (PO Vendor).
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pencocokan Mutasi & Posting Jurnal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Petugas memvalidasi mutasi bank, menekan tombol Approve, sehingga status berubah Lunas, saldo piutang berkurang, dan jurnal buku besar otomatis terbit.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Fitur Cerdas: Penanganan Kelebihan Bayar (Overpayment Deposit) -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <Wallet :size="14" class="text-teal-500" /> Otomasi Penanganan Lebih Bayar (Overpayment Engine)
            </h5>

            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Jika nominal uang transfer yang disetujui <b>lebih besar dari sisa tagihan faktur</b>, sistem tidak akan menolak transaksi. Sistem secara cerdas akan:
                </p>
                <ol class="list-decimal list-inside space-y-1 text-gray-600 dark:text-gray-300 pl-1">
                    <li>Melunasi sisa tagihan faktur terkait hingga saldo sisa menjadi <b>Rp 0</b>.</li>
                    <li>Mengalokasikan sisa uang lebih bayar ke dalam <b>Buku Besar Deposit / Titipan Klien</b>.</li>
                    <li>Menerbitkan Jurnal Terpecah (Split Journal) otomatis: Kas bertambah, Piutang berkurang sebesar sisa faktur, dan Hutang Deposit Klien bertambah sebesar nilai kelebihan dana.</li>
                </ol>
            </div>
        </div>

        <!-- 4. Dua Tindakan Utama Petugas Kliring -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <FileCheck2 :size="14" class="text-teal-500" /> Dua Tindakan Utama Petugas Kliring
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-emerald-200 dark:border-emerald-800/60 shadow-sm space-y-1">
                    <div class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-bold text-xs">
                        <CheckCircle2 :size="15" /> Setujui Pembayaran (Approve)
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Dana telah diverifikasi masuk mutasi rekening koran bank riil. Faktur resmi berubah menjadi Lunas dan jurnal buku besar langsung terposting seketika.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-rose-200 dark:border-rose-800/60 shadow-sm space-y-1">
                    <div class="flex items-center gap-1.5 text-rose-600 dark:text-rose-400 font-bold text-xs">
                        <XCircle :size="15" /> Tolak Pembayaran (Reject)
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-[11px] leading-relaxed">
                        Dana belum masuk, bukti transfer buram/palsu, atau nominal tidak cocok. Wajib mencantumkan alasan penolakan agar staf penginput dapat memperbaikinya.
                    </p>
                </div>
            </div>
        </div>

        <!-- 5. Bottom Amber Alert -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Larangan Persetujuan Tanpa Verifikasi Mutasi Bank</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed pl-6">
                Petugas kliring dilarang keras menekan tombol <b>Approve</b> hanya dengan melihat struk bukti transfer tanpa mencocokkan mutasi kas riil di internet banking. Seluruh riwayat persetujuan dicatat permanen dalam Audit Log lengkap beserta User ID, IP Address, dan timestamp persetujuan.
            </p>
        </div>

    </div>
</template>
