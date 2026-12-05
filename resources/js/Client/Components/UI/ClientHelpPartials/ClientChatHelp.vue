<script setup>
import { 
    MessageSquare, Info, HelpCircle, Send, Paperclip, 
    ShieldCheck, Clock, AlertTriangle, Users, FileText
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-blue-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <MessageSquare :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-blue-950 dark:text-blue-200">Pusat Pesan & Bantuan Langsung (Live Chat B2B)</h4>
                <p class="text-xs text-blue-800 dark:text-blue-300 mt-1 leading-relaxed">
                    Saluran komunikasi langsung antara perwakilan perusahaan Anda dengan Tim Customer Support dan Sales Admin kami untuk konsultasi produk, kendala pengiriman, atau konfirmasi pembayaran.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analisis -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-blue-500" /> Analisis Konsep Modul (5W + 1H)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Obrolan Terintegrasi Sistem</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Fitur percakapan dua arah yang terintegrasi langsung di dalam portal. Mendukung pesan teks, pengiriman lampiran berkas/foto (PDF, JPG, PNG), serta riwayat percakapan permanen.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Komunikasi Efektif & Terdokumentasi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Memastikan setiap pertanyaan, konfirmasi dokumen, atau keluhan transaksi tercatat resmi dalam sistem tanpa risiko tercecer di aplikasi pesan pihak ketiga.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pengguna Klien & Petugas Bantuan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Seluruh staf perusahaan Anda yang memiliki akses portal dapat berinteraksi langsung dengan administrator dan staf penjualan yang ditugaskan khusus untuk entitas Anda.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kapan Saja Selama Jam Operasional</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pesan dapat dikirimkan 24/7. Petugas kami akan merespons secepatnya pada jam operasional kerja (Senin - Sabtu). Pesan di luar jam kerja akan dijawab pada awal hari kerja berikutnya.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHERE (Di Mana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Pusat Pesan (Chat)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat dibuka melalui menu <strong>Pusat Pesan</strong> di navigasi portal klien. Dilengkapi dengan status penanda pesan baru (badge angka belum dibaca).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">HOW (Bagaimana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Ketik & Lampirkan Bukti Pendukung</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Ketik pesan pada kotak input teks di bagian bawah, klik ikon klip kertas untuk melampirkan berkas foto atau dokumen (maksimal 5MB), lalu tekan tombol kirim atau Enter.
                    </p>
                </div>
            </div>
        </div>

        <!-- Panduan Penggunaan Efektif -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Info :size="16" class="text-blue-600" /> Fitur & Panduan Komunikasi
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <Paperclip :size="14" class="text-blue-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Lampiran Dokumen</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Sertakan foto bukti fisik barang, resi kirim, atau bukti setor bank agar penanganan masalah lebih cepat.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <FileText :size="14" class="text-emerald-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Sebutkan Nomor Transaksi</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Selalu sertakan nomor SO (Sales Order), Invoice, atau Surat Jalan saat menanyakan status pesanan.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <Clock :size="14" class="text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Indikator Terbaca</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Tanda centang ganda menandakan pesan Anda telah dibuka dan dibaca oleh staf penanggung jawab.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <ShieldCheck :size="14" class="text-purple-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Isolasi Privasi Perusahaan</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Percakapan tersimpan khusus per perusahaan aktif dan tidak dapat dilihat oleh pihak luar.</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Keamanan Informasi Finansial</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Hindari membagikan kata sandi akun, token perbankan, atau kode OTP pada ruang obrolan. Pembayaran resmi hanya dilakukan ke rekening perusahaan resmi kami atau melalui sistem pembayaran terintegrasi Midtrans di portal ini.
            </p>
        </div>
    </div>
</template>
