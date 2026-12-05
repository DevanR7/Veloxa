<script setup>
import { 
    Images, 
    HelpCircle, 
    UploadCloud, 
    ShieldCheck, 
    CheckCircle2, 
    AlertTriangle, 
    Eye, 
    EyeOff, 
    Trash2, 
    Crop, 
    Layers, 
    Cpu, 
    Sparkles, 
    HardDrive,
    Globe
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        
        <!-- Overview Header -->
        <div class="bg-teal-50 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/50 rounded-xl p-4 flex gap-3.5 items-start">
            <div class="bg-teal-600 rounded-lg p-2.5 text-white shrink-0 mt-0.5 shadow-sm">
                <Images :size="22" />
            </div>
            <div>
                <h4 class="text-sm font-bold text-teal-950 dark:text-teal-200">
                    Modul Galeri Profil Perusahaan (Company Galleries)
                </h4>
                <p class="text-xs text-teal-800 dark:text-teal-300 mt-1 leading-relaxed">
                    Pusat penyimpanan, kurasi, dan publikasi aset visual resmi Trois Dinamika Sentosa (dokumentasi fasilitas kantor, gudang distribusi, armada logistik, kegiatan seremonial, dan sertifikasi mutu). Dilengkapi pemrosesan kompresi gambar otomatis dan kontrol visibilitas portal publik.
                </p>
            </div>
        </div>

        <!-- 5W + 1H Analysis Section -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider flex items-center gap-1.5">
                <HelpCircle :size="14" class="text-teal-500" /> Analisis Konseptual 5W + 1H — Galeri Aset Visual
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-teal-100 text-teal-800 dark:bg-teal-900/40 dark:text-teal-300 uppercase">
                        WHAT (Apa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Repositori Aset Visual & Branding Resmi</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Brankas media digital terpusat untuk menampung seluruh foto operasional, portofolio proyek, dan materi promosi visual yang merepresentasikan citra resmi perusahaan.
                    </p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300 uppercase">
                        WHY (Mengapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Kredibilitas Publik & Efisiensi Server</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Membangun kepercayaan klien B2B melalui transparansi fasilitas fisik, sekaligus mencegah pembengkakan kuota server lewat kompresi resolusi otomatis backend.
                    </p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 uppercase">
                        WHO (Siapa)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Tim Humas, Marketing & Media Admin</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola oleh Media Administrator yang memiliki hak akses <code class="font-bold">manage-company-gallery</code>. Dapat disaksikan oleh seluruh pengunjung landing page dan portal klien.
                    </p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 uppercase">
                        WHEN (Kapan)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Peresmian Kegiatan & Peremajaan Fasilitas</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Diperbarui setiap kali ada kunjungan kerja penting, serah terima armada baru, penghargaan industri, perayaan hari besar, atau proyek lapangan yang tuntas dikerjakan.
                    </p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 uppercase">
                        WHERE (Di Mana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Menu Konfigurasi & Beranda Publik</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Dikelola melalui menu <strong>Konfigurasi > Galeri Perusahaan</strong> (<code class="font-bold">/velx/company-gallery</code>), dan ditampilkan secara estetik di beranda website publik TDS.
                    </p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-800 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                    <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold rounded bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300 uppercase">
                        HOW (Bagaimana)
                    </span>
                    <h6 class="font-bold text-gray-900 dark:text-white text-xs pt-1">Image Cropper & Penskalaan Otomatis</h6>
                    <p class="text-gray-600 dark:text-gray-300 leading-relaxed">
                        Admin memilih dan memotong gambar di antarmuka browser, lalu server mengeksekusi kompresi dimensi maksimal 1200px sebelum disimpan di public storage.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4 Fitur Kunci Arsitektur Galeri -->
        <div class="space-y-3">
            <h5 class="text-xs font-bold text-gray-900 dark:text-white uppercase tracking-wider flex items-center gap-1.5">
                <Layers :size="15" class="text-teal-600 dark:text-teal-400" />
                4 Fitur Kunci & Arsitektur Teknis Galeri
            </h5>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                <!-- Fitur 1: Multi-Slot Image Cropper -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Crop :size="16" class="text-teal-600 dark:text-teal-400 shrink-0" />
                        <span>1. Multi-Slot Image Cropper</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Mendukung pemotongan rasio visual sebelum gambar dikirim ke server. Anda dapat menambahkan banyak slot sekaligus melalui tombol <strong>"+ Tambah Slot Gambar Lain"</strong> untuk mengunggah berkas secara batch.
                    </p>
                    <div class="bg-teal-50/60 dark:bg-teal-950/20 p-2.5 rounded-lg border border-teal-200/60 dark:border-teal-900/40 text-[11px] text-teal-900 dark:text-teal-300">
                        <strong>Spesifikasi Berkas:</strong> Format JPG, JPEG, PNG, dan WebP dengan batas maksimal <strong>5 MB (5120 KB)</strong> per gambar.
                    </div>
                </div>

                <!-- Fitur 2: Backend Auto-Scale Optimization -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Cpu :size="16" class="text-blue-600 dark:text-blue-400 shrink-0" />
                        <span>2. Optimasi Otomatis (Intervention Image v3)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Sistem backend dilengkapi mesin pengolah citra yang secara otomatis menjalankan metode <code class="font-bold">scaleDown(1200, 1200)</code> pada setiap foto yang diunggah.
                    </p>
                    <div class="bg-blue-50/60 dark:bg-blue-950/20 p-2.5 rounded-lg border border-blue-200/60 dark:border-blue-900/40 text-[11px] text-blue-900 dark:text-blue-300">
                        <strong>Manfaat:</strong> Menghasilkan bobot file yang sangat ringan tanpa menurunkan kualitas visual, mempercepat waktu buka website bagi klien pengguna ponsel.
                    </div>
                </div>

                <!-- Fitur 3: Kontrol Visibilitas -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <Globe :size="16" class="text-purple-600 dark:text-purple-400 shrink-0" />
                        <span>3. Saklar Visibilitas Publik (Toggle Status)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Setiap foto memiliki status tayang yang dapat diubah instan melalui tombol aksi:
                    </p>
                    <ul class="space-y-1 text-[11px] text-gray-600 dark:text-gray-300 pt-1">
                        <li class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400 font-medium">
                            <Eye :size="13" />
                            <span><strong>Aktif / Ditampilkan:</strong> Muncul di etalase galeri portal publik.</span>
                        </li>
                        <li class="flex items-center gap-1.5 text-gray-500 dark:text-gray-400 font-medium">
                            <EyeOff :size="13" />
                            <span><strong>Nonaktif / Disembunyikan:</strong> Disimpan di brankas tanpa ditampilkan ke luar.</span>
                        </li>
                    </ul>
                </div>

                <!-- Fitur 4: Pembersihan Storage Bersih -->
                <div class="p-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl space-y-2 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-gray-900 dark:text-white text-xs">
                        <HardDrive :size="16" class="text-rose-600 dark:text-rose-400 shrink-0" />
                        <span>4. Pembersihan Fisik Storage (Zero Orphan)</span>
                    </div>
                    <p class="text-[11.5px] leading-relaxed text-gray-600 dark:text-gray-300">
                        Saat tindakan <strong>Hapus Permanen</strong> dijalankan, sistem tidak hanya menghapus baris di database, tetapi juga memanggil <code class="font-bold">Storage::disk('public')->delete()</code> untuk menghapus file fisik gambar dari harddisk server.
                    </p>
                    <div class="bg-rose-50/60 dark:bg-rose-950/20 p-2.5 rounded-lg border border-rose-200/60 dark:border-rose-900/40 text-[11px] text-rose-900 dark:text-rose-300">
                        <strong>Storage Higienis:</strong> Mencegah penumpukan file sampah yang memakan ruang harddisk server jangka panjang.
                    </div>
                </div>
            </div>
        </div>

        <!-- Section: Standar Kualitas Foto Perusahaan -->
        <div class="p-4 bg-slate-50 dark:bg-slate-900/20 border border-slate-200 dark:border-slate-800/60 rounded-xl space-y-2.5">
            <h5 class="text-xs font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                <Sparkles :size="16" class="text-teal-600 dark:text-teal-400" />
                Standar Kurasi & Etika Pengunggahan Foto
            </h5>
            <p class="text-[11.5px] text-slate-700 dark:text-slate-300 leading-relaxed">
                Demi menjaga standar visual korporasi yang profesional, terapkan pedoman berikut saat mengunggah foto ke Galeri Perusahaan:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5 pt-1 text-[11px]">
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                    <strong class="text-teal-700 dark:text-teal-400 block">Dianjurkan (Recommended):</strong>
                    <ul class="space-y-1 text-gray-600 dark:text-gray-300">
                        <li>• Foto orientasi lanskap (16:9 atau 4:3) dengan pencahayaan terang.</li>
                        <li>• Foto staf yang mengenakan APD lengkap saat di area operasional/gudang.</li>
                        <li>• Sertifikasi resmi ISO, piagam penghargaan, atau momen CSR.</li>
                    </ul>
                </div>
                <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border border-slate-200 dark:border-slate-700 space-y-1">
                    <strong class="text-rose-700 dark:text-rose-400 block">Dilarang (Prohibited):</strong>
                    <ul class="space-y-1 text-gray-600 dark:text-gray-300">
                        <li>• Mengunggah dokumen finansial rahasia (faktur, slip gaji, kontrak).</li>
                        <li>• Foto dengan resolusi sangat buram (*blur*) atau terlalu gelap.</li>
                        <li>• Konten visual yang tidak berkaitan dengan kegiatan resmi perusahaan.</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Section: Tips Praktek Terbaik -->
        <div class="p-3.5 bg-teal-50/70 dark:bg-teal-950/20 border border-teal-200 dark:border-teal-800/60 rounded-xl flex items-start gap-3">
            <CheckCircle2 :size="20" class="text-teal-600 dark:text-teal-400 shrink-0 mt-0.5" />
            <div class="space-y-1 text-xs text-teal-900 dark:text-teal-200">
                <span class="font-bold block">Penyimpanan Terorganisir & Pemantauan Kuota</span>
                <p class="text-[11px] leading-relaxed">
                    Jumlah gambar yang diunggah dipantau pada badge total galeri di sudut kanan atas halaman. Untuk mempertahankan kesan eksklusif dan segar pada portal publik, lakukan rotasi berkala: sembunyikan foto kegiatan lama yang sudah lewat masanya menggunakan saklar status, dan tampilkan foto dokumentasi terbaru.
                </p>
            </div>
        </div>

    </div>
</template>
