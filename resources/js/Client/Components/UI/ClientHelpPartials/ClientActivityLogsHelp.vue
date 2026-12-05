<script setup>
import { 
    History, Info, HelpCircle, ShieldCheck, Filter, 
    Calendar, AlertTriangle, Eye, Activity
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        <!-- Overview Header -->
        <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-amber-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <History :size="20" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-950 dark:text-amber-200">Log Jejak Aktivitas Akun (Audit Logs)</h4>
                <p class="text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                    Catatan riwayat digital yang merekam seluruh tindakan penting yang dilakukan oleh akun Anda pada portal, memberikan transparansi penuh dan keamanan pelacakan transaksi.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analisis -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-amber-500" /> Analisis Konsep Modul (5W + 1H)
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">WHAT (Apa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Buku Catatan Digital Tak Terhapus</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Log sistem kronologis otomatis yang menyimpan data waktu (timestamp), tipe aksi (buat, ubah, hapus, bayar), entitas yang terpengaruh, serta rincian perubahan data.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">WHY (Mengapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akuntabilitas & Keamanan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah sengketa internal perusahaan, mendeteksi jika terjadi penyalahgunaan akses akun, serta menjadi bukti forensik digital saat dilakukan audit operasional pembelian.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">WHO (Siapa)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Pemegang Akun & Manajemen Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Setiap staf yang menggunakan akun portal Anda akan meninggalkan jejak otomatis. Log ini dapat dilihat oleh pengguna yang bersangkutan untuk memantau histori aktivitasnya.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">WHEN (Kapan)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Terekam Secara Real-Time</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Pencatatan dilakukan secara seketika pada detik yang sama saat tombol aksi ditekan (seperti submit pesanan, upload bukti bayar, atau perubahan kata sandi).
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">WHERE (Di Mana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Log Aktivitas di Pengaturan</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dapat diakses pada menu <strong>Log Aktivitas</strong> di portal klien. Menyediakan tabel log lengkap dengan fitur filter tanggal dan jenis modul transaksi.
                    </p>
                </div>

                <div class="bg-white dark:bg-gray-800/60 p-3.5 rounded-xl border border-gray-200/80 dark:border-gray-700/80 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-300 uppercase">HOW (Bagaimana)</span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Filter Berdasarkan Kategori & Tanggal</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Gunakan dropdown modul untuk menyaring aksi pada: Profil Akun, Pesanan Barang, Revisi Pesanan, Pembayaran Tagihan, Pembayaran Massal, atau Saldo Kredit.
                    </p>
                </div>
            </div>
        </div>

        <!-- Ruang Lingkup Log yang Terekam -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 border-b border-gray-200 dark:border-zinc-800 pb-2">
                <Activity :size="16" class="text-amber-600" /> Kategori Aktivitas yang Dipantau
            </h5>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <Activity :size="14" class="text-blue-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Pesanan & Revisi (Orders)</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Penciptaan draft, pengajuan pemesanan mandiri, dan pengajuan perubahan item.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <ShieldCheck :size="14" class="text-emerald-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Pembayaran & Mutasi Saldo</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Pembayaran via Midtrans, konfirmasi transfer manual, dan penggunaan saldo deposit.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <Filter :size="14" class="text-purple-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Keamanan Profil Akun</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Penggantian kata sandi, pembaruan data profil, dan pembaruan informasi kontak.</span>
                    </div>
                </div>

                <div class="p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/80 bg-white dark:bg-gray-800/60 flex items-start gap-2">
                    <Eye :size="14" class="text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <span class="font-bold text-gray-900 dark:text-white block">Perpindahan Konteks PT</span>
                        <span class="text-gray-500 dark:text-gray-400 text-[11px]">Perekaman riwayat pemilihan dan pergantian perusahaan aktif (Multi-Tenant Switch).</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Peringatan & Ketentuan Standar -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-semibold text-amber-800 dark:text-amber-300">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Integritas Log & Sifat Read-Only</span>
            </div>
            <p class="text-amber-700/90 dark:text-amber-400/90 leading-relaxed">
                Seluruh catatan log bersifat <em>read-only</em> dan dilindungi secara kriptografis oleh sistem pusat. Data tidak dapat disunting atau dihapus oleh pengguna portal mana pun guna menjamin kepastian audit transaksi.
            </p>
        </div>
    </div>
</template>
