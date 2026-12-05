<script setup>
import { 
    FileCheck2, 
    Users, 
    GitPullRequest, 
    ShieldCheck, 
    AlertTriangle, 
    CheckCircle2, 
    Clock, 
    Sparkles, 
    ArrowRight, 
    FileText, 
    UserCheck, 
    MessageSquare,
    HelpCircle,
    Building2
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- 1. Overview Header -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-amber-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <FileCheck2 :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-amber-950 dark:text-amber-200">
                    Modul Persetujuan & Peninjauan Portal Klien (Client Approval)
                </h4>
                <p class="text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                    Pusat kendali peninjauan mandiri pesanan klien B2B (Client Order Reviews) di ERP Trois Dinamika Sentosa. Mengakomodasi penanganan alur negosiasi permintaan perubahan pesanan (Order Change Requests) secara digital, komparasi visualisasi revisi (Diff Visualizer), serta kepastian hukum sebelum barang diberangkatkan dari gudang logistik.
                </p>
            </div>
        </div>

        <!-- 2. Analisis Konseptual 5W + 1H -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-amber-500" /> Analisis Konseptual 5W + 1H — Persetujuan Klien B2B
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Jembatan Verifikasi & Kesepakatan Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Fitur portal interaktif tempat pelanggan korporat (klien) meninjau draf Sales Order, memberikan tanda persetujuan digital, atau mengajukan usulan revisi item pesanan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Mitigasi Sengketa (Dispute Prevention)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Mencegah sengketa penolakan barang saat tiba di gudang pembeli ("kami tidak pesan barang ini" atau "harganya keliru") karena seluruh persetujuan terekam dengan timestamp audit digital.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Akun Klien B2B & Sales Administrator</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Digunakan oleh User Portal Klien yang ditunjuk perusahaan pembeli, serta dievaluasi oleh Sales Administrator atau Account Executive penjual.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Sebelum Pengiriman Barang (Pre-Delivery)</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Berlangsung tepat sebelum Surat Jalan (Delivery Order) diproses, sehingga tidak ada tenaga logistik dan armada yang terbuang jika ada revisi kuantitas item.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        WHERE (Di mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Antarmuka Mandiri Portal Khusus Klien</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Klien mengakses halaman portal aman khusus mereka, sementara admin internal memantau responnya di menu <code>Penjualan > Review Pesanan Klien</code>.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Setujui (Approve) atau Negosiasi Revisi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Klien dapat mengklik <b>Setujui</b> untuk mengunci pesanan, atau mengajukan <b>Permintaan Perubahan (Order Change Request)</b> yang merinci butir revisi.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Dua Cabang Respon Klien -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <GitPullRequest :size="14" class="text-amber-500" /> Dua Cabang Alur Respon Klien
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- JALUR 1 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5">
                            <CheckCircle2 :size="14" /> 1. Jalur Persetujuan (Client Approval)
                        </h6>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 font-bold">Auto-Confirmed</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Jika rincian produk, kuantitas, harga satuan, dan alamat kirim sudah sesuai dengan PO internal pembeli:
                    </p>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside text-[11px]">
                        <li>Klien menekan tombol <b>Setujui Pesanan</b> di portal mereka.</li>
                        <li>Sistem menandai dokumen SO sebagai <code>confirmed_by_client</code>.</li>
                        <li>Notifikasi otomatis terkirim ke staf gudang untuk segera memproses pemenuhan fisik.</li>
                    </ul>
                </div>

                <!-- JALUR 2 -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-2">
                    <div class="flex items-center justify-between">
                        <h6 class="font-bold text-xs text-amber-700 dark:text-amber-400 flex items-center gap-1.5">
                            <GitPullRequest :size="14" /> 2. Permintaan Perubahan (Order Change Request)
                        </h6>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded bg-amber-100 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300 font-bold">Negosiasi</span>
                    </div>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Jika klien membutuhkan koreksi spesifikasi sebelum pesanan dikirim:
                    </p>
                    <ul class="text-gray-600 dark:text-gray-300 space-y-1 list-disc list-inside text-[11px]">
                        <li>Klien mengajukan butir perubahan (tambah unit, ubah SKU, tunda tanggal kirim).</li>
                        <li>Sistem memunculkan draf revisi di tab <b>Order Change Requests</b> panel admin.</li>
                        <li>Sales admin meninjau perbedaan (Diff Visualizer) lalu mengklik <b>Terima</b> atau <b>Tolak</b>.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4. Dampak Penerimaan Perubahan -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <ShieldCheck :size="14" class="text-amber-500" /> Sinkronisasi Otomatis ke Dokumen Induk
            </h5>
            <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1.5">
                <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                    Saat admin internal menyetujui permintaan perubahan (<em>Approve Order Change Request</em>), sistem secara cerdas akan langsung memperbarui kuantitas dan total nilai pada dokumen Sales Order induk secara otomatis, tanpa perlu menghapus atau membuat SO baru dari awal.
                </p>
            </div>
        </div>

        <!-- 5. Alert / Tips Cerdas -->
        <div class="bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 rounded-xl p-3.5 space-y-1 text-xs">
            <div class="flex items-center gap-2 font-bold text-amber-900 dark:text-amber-200">
                <AlertTriangle :size="16" class="text-amber-600 dark:text-amber-400 shrink-0" />
                <span>Peringatan Keamanan & Batas Waktu Revisi:</span>
            </div>
            <p class="text-amber-800 dark:text-amber-300 leading-relaxed text-[11px]">
                Klien hanya dapat mengajukan permintaan perubahan pesanan selama Surat Jalan (Delivery Order) belum diterbitkan oleh bagian logistik gudang. Begitu armada pengiriman diberangkatkan, portal klien otomatis mengunci form revisi untuk mencegah kekacauan stok fisik di perjalanan.
            </p>
        </div>

    </div>
</template>
