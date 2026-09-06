<script setup>
import { 
    FileSpreadsheet, 
    NotebookPen, 
    CheckCircle2, 
    HelpCircle, 
    Layers, 
    UserCheck, 
    MapPin, 
    Clock, 
    ShieldCheck, 
    Package, 
    Users, 
    AlertTriangle 
} from 'lucide-vue-next';
</script>

<template>
    <div class="space-y-6 text-sm text-gray-700 dark:text-gray-300">
        <p>Modul Migrasi Data memungkinkan impor massal data master Produk dan Klien menggunakan format Microsoft Excel (.xlsx / .xls) untuk mempercepat setup awal maupun pembaharuan data berkala.</p>

        <!-- 5W + 1H Migrasi Data -->
        <div class="bg-blue-50/70 dark:bg-blue-950/30 p-5 rounded-xl border border-blue-200 dark:border-blue-800/60 space-y-4">
            <h5 class="font-bold text-blue-900 dark:text-blue-300 flex items-center gap-2 text-base">
                <HelpCircle :size="18" class="text-blue-600 dark:text-blue-400" /> Panduan Komprehensif Migrasi Data (5W + 1H)
            </h5>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                <!-- WHAT -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-blue-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-blue-700 dark:text-blue-400 flex items-center gap-1.5">
                        <Layers :size="14" /> WHAT (Apa itu Migrasi Data?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Fasilitas massal untuk memasukkan atau memperbarui ribuan baris data master (Produk dan Klien) secara otomatis via file Excel tanpa harus menginput manual satu per satu dari UI.</p>
                </div>

                <!-- WHO -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-blue-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-blue-700 dark:text-blue-400 flex items-center gap-1.5">
                        <UserCheck :size="14" /> WHO (Siapa yang Berhak Memproses?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Diakses oleh Administrator atau Staff Sistem yang memiliki izin khusus `process-data-migration`. Penambahan stok hasil import akan dikaitkan ke cabang pengguna yang sedang melakukan import.</p>
                </div>

                <!-- WHERE -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-blue-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-blue-700 dark:text-blue-400 flex items-center gap-1.5">
                        <MapPin :size="14" /> WHERE (Ke Mana Data Disimpan?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Data produk masuk ke entitas `Product`, stok awal cabang ke `ProductStock`, serta relasi supplier utama ke `ProductSupplier`. Data klien masuk ke entitas `Client`.</p>
                </div>

                <!-- WHEN -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-blue-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-blue-700 dark:text-blue-400 flex items-center gap-1.5">
                        <Clock :size="14" /> WHEN (Kapan Harus Menggunakan Modul Ini?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Saat awal migrasi dari sistem lama ke Veloxa, atau saat penambahan katalog barang/pelanggan baru dalam jumlah besar secara masal.</p>
                </div>

                <!-- WHY -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-blue-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-blue-700 dark:text-blue-400 flex items-center gap-1.5">
                        <ShieldCheck :size="14" /> WHY (Mengapa Menggunakan Template?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">Menggunakan template resmi menjamin nama header kolom sesuai persis dengan pemroses sistem, mencegah kegagalan validasi, dan memastikan relasi otomatis terikat dengan benar.</p>
                </div>

                <!-- HOW -->
                <div class="bg-white dark:bg-gray-900 p-3.5 rounded-lg border border-blue-100 dark:border-gray-800 shadow-sm space-y-1.5">
                    <span class="font-bold text-blue-700 dark:text-blue-400 flex items-center gap-1.5">
                        <FileSpreadsheet :size="14" /> HOW (Bagaimana Alur Penggunaannya?)
                    </span>
                    <p class="text-gray-600 dark:text-gray-400">1. Unduh Template produk/klien -> 2. Isi data sesuai petunjuk format -> 3. Unggah file -> 4. Sistem memproses validasi, penambahan data baru, atau pembaruan data lama.</p>
                </div>
            </div>
        </div>

        <!-- Ketentuan Import Produk & Aturan is_active -->
        <div class="bg-emerald-50 dark:bg-emerald-900/20 p-4 rounded-xl border border-emerald-200 dark:border-emerald-800/50 space-y-2 text-xs">
            <h5 class="font-bold text-emerald-800 dark:text-emerald-400 flex items-center gap-1.5 text-sm">
                <Package :size="16" /> Ketentuan & Perilaku Import Produk (`ProductImport`)
            </h5>
            <p class="text-emerald-700 dark:text-emerald-300">Detail mekanisme cerdas sistem saat memproses baris data produk dari Excel:</p>
            <ul class="list-disc list-inside text-emerald-800 dark:text-emerald-300 space-y-1.5 pl-1">
                <li><b>Pencegahan Duplikasi & Update Otomatis:</b> Jika `product_code` atau `product_name` sudah ada di database, sistem melakukan <b>Update</b> data produk tersebut. Jika belum ada, sistem membuat <b>Produk Baru</b>.</li>
                <li><b>Perilaku `is_active` Jika Kosong:</b>
                    <ul class="list-circle list-inside pl-4 mt-1 space-y-0.5 text-emerald-900 dark:text-emerald-200">
                        <li><b>Produk Baru:</b> Otomatis diisi default <span class="font-semibold bg-emerald-100 dark:bg-emerald-800/60 px-1 rounded">true (Aktif)</span> jika dikosongkan.</li>
                        <li><b>Update Produk Lama:</b> Jika dikosongkan saat update, status `is_active` lama <b>TETAP DIPERTAHANKAN</b> (tidak di-overwrite).</li>
                        <li><b>Nilai yang Diterima:</b> `yes`/`1`/`true`/`aktif` (Aktif) atau `no`/`0`/`false`/`tidak`/`nonaktif` (Non-Aktif).</li>
                    </ul>
                </li>
                <li><b>Perilaku `reorder_point` Jika Kosong:</b> Otomatis diisi `0` untuk produk baru, atau mempertahankan nilai lama saat update.</li>
                <li><b>Auto-Create Kategori, Merek & Unit:</b> Jika Kategori, Merek, atau Unit yang diisi pada Excel belum ada di database, sistem akan membuatkannya secara otomatis.</li>
                <li><b>Pemasok Utama (Product Suppliers):</b> Supplier yang dimasukkan pada file import otomatis dikaitkan dan dijadikan <b>Supplier Utama (Primary Supplier)</b> pada tab Pemasok Terdaftar.</li>
            </ul>
        </div>

        <!-- Ketentuan Import Klien -->
        <div class="bg-purple-50 dark:bg-purple-900/20 p-4 rounded-xl border border-purple-200 dark:border-purple-800/50 space-y-2 text-xs">
            <h5 class="font-bold text-purple-800 dark:text-purple-400 flex items-center gap-1.5 text-sm">
                <Users :size="16" /> Ketentuan Import Klien (`ClientImport`)
            </h5>
            <ul class="list-disc list-inside text-purple-800 dark:text-purple-300 space-y-1 pl-1">
                <li><b>Pencegahan Duplikasi & Update Otomatis:</b> Penentuan insert atau update didasarkan pada kecocokan Nama Klien (`client_name`). Jika data sudah ada, sistem akan memperbarui field tanpa menghapus/menimpa (overwrite) data lama jika pada file Excel dikosongkan.</li>
                <li><b>Dukungan Multi Nomor Telepon:</b> Kolom `phone_numbers` / `phone_number` mendukung lebih dari 1 nomor telepon. Anda dapat memisahkannya dengan koma `,` atau garis miring `/` (contoh: `08123456789, 08987654321`).</li>
                <li><b>Penyimpanan Data Kosong Bersih:</b> Jika kolom opsional (seperti email, NIK, NPWP, telepon, PIC, atau alamat) dikosongkan pada Excel, sistem tidak akan membuat nilai dummy/palsu (`'-'`), melainkan menyimpannya secara bersih (`null`).</li>
                <li><b>Alokasi Cabang:</b> Anda dapat menentukan cabang spesifik dengan mengisi kolom `branch_id`. Jika dikosongkan, klien baru otomatis akan dialokasikan ke cabang pengimpor saat ini. (Daftar ID Cabang tersedia di sheet 'Referensi Cabang' pada template excel).</li>
            </ul>
        </div>

        <div class="bg-amber-50 dark:bg-amber-900/20 p-3.5 rounded-lg border border-amber-200 dark:border-amber-800/50 text-xs flex items-start gap-2">
            <AlertTriangle :size="16" class="text-amber-800 dark:text-amber-400 shrink-0 mt-0.5" />
            <span><b class="text-amber-800 dark:text-amber-400">Penting:</b> Pastikan ukuran file Excel tidak melebihi batas upload server (maksimal 10MB) dan pastikan tidak ada baris header yang diubah namanya dari template asli.</span>
        </div>
    </div>
</template>
