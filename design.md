# Veloxa - System Design & Architecture

## Overview
**Veloxa** is a comprehensive Enterprise Resource Planning (ERP) and Management System built with a modern architecture. It is designed to handle multiple business domains including Accounting, Human Resources, CRM/Client Management, Sales, Purchasing, and Inventory. 

The system provides separate portals for **Admin** (internal staff/management) and **Clients** (external customers), facilitating streamlined operations and communications.

## Technology Stack
- **Backend Framework:** Laravel 12 (PHP 8.2+)
- **Frontend Framework:** Vue 3 (Composition API) with Inertia.js
- **UI Library & Styling:** Tailwind CSS, PrimeVue, Lucide Icons
- **State Management:** Pinia
- **Database:** Relational Database (MySQL/PostgreSQL) with Eloquent ORM
- **Authentication:** Laravel Sanctum & Laravel Socialite
- **Authorization:** Spatie Laravel Permission
- **Payment Gateway:** Midtrans Integration
- **Other Integrations:** ECharts (Analytics), TCPDF/Excel (Reporting)

## System Architecture

Veloxa follows an MVC (Model-View-Controller) pattern enhanced by the **Inertia.js** bridge, eliminating the need for a separate REST API routing layer for the frontend while maintaining a SPA (Single Page Application) performance and user experience.

### 1. Modules & Domains
The system is modularized into the following core business domains:

#### Accounting & Finance
- **Chart of Accounts & General Ledger:** Core double-entry accounting system.
- **Journaling:** Manual journal entries.
- **Banking:** Company Bank Accounts and Bank Reconciliations.
- **Assets:** Fixed Assets and Depreciation tracking.
- **Cost Centers & Budgets:** Departmental budget tracking.
- **Loans:** Employee or Company loan management and payments.
- **Equity:** Equity Transactions.

#### Sales & Invoicing
- **Invoicing:** Creation, adjustments, additional costs, and returns.
- **Payments:** Single and bulk invoice payments, integrated with Midtrans for online payments.
- **Orders:** Client Orders and Order Change Requests.

#### Human Resources (HR)
- **Employee Management:** Profiles, Departments, Job Titles.
- **Contracts:** Employee Contracts.
- **Attendance:** Presence Sessions, Schedules, and Presence Logs.

#### Client & CRM
- **Clients:** Management of client profiles.
- **Client Ledger:** Tracking of client balances and transactions.
- **Announcements:** Targeted announcements to clients.

#### Inventory & Product Management
- **Products:** Product catalog management.
- **Categorization:** Brands and Categories.

### 2. User Roles & Portals
- **Admin Portal (`/admin`):** Comprehensive dashboard and management interface for staff to manage all modules (HR, Finance, Inventory, etc.).
- **Client Portal (`/client`):** Self-service portal for clients to view their orders, invoices, make payments via Midtrans, and view announcements.

### 3. Key System Features
- **Multi-Tenancy / Scoping:** Uses a `Tenantable` trait to isolate records based on branches or company entities.
- **Document Numbering:** Automated sequential document numbering using `HasDocumentNumbering` trait for Invoices, Journals, etc.
- **Audit Trails:** Comprehensive `AuditLog` system tracking all modifications (User, Action, Subject, IP, Properties changes) through `LogsActivity` trait.
- **Soft Deletes:** Prevents accidental data loss by soft-deleting critical records.

## UI/UX Design & Layout (Modern Classic ERP)

Desain antarmuka Veloxa wajib mematuhi panduan baku dari `landasan-design.md`. Prinsip utama desain ini adalah **Fungsional, Jelas, Modern, Konsisten, dan Aksesibel**.

### 1. Aesthetic & Styling (Modern Classic & Ergonomic)
- **Lightweight & Simple:** Arsitektur frontend Vue/Inertia dioptimalkan untuk memuat *(render)* data dengan sangat cepat dan ringan. Bebas dari animasi dekoratif yang berat atau elemen visual yang membuat UI terasa "lemot". Kesederhanaan (*simplicity*) adalah kunci.
- **Flat Design & Semi-Rounded:** Desain modern yang bersih tanpa efek bayangan tebal. Sudut komponen tidak bersiku tajam tapi juga tidak terlalu bulat (**semi-rounded** seperti `rounded-md` atau 6px-8px) untuk memberikan kesan rapi, tegas, dan profesional.
- **Warna & Kontras (Tailwind Config):** 
  - *Primary/Brand Base:* Menggunakan rumpun warna Slate (`#0f172a` ke `#f8fafc`) yang telah diatur di `tailwind.config.js`.
  - *Accent/Interactive:* Menggunakan warna **Skybrand** (`#1591dc` ke `#2c5ead`) untuk aksi utama.
  - *Warna Semantik Aksi:* Hijau untuk *Save/Approve*, Kuning/Oranye untuk *Archive/Warning*, dan Merah untuk *Delete/Danger*.
- **Typography:** Menggunakan **Figtree** sebagai font utama (sesuai konfigurasi sistem) untuk keterbacaan tinggi dan kesan modern, dipadu dengan font monospace untuk tabel angka finansial.

### 2. Layout Structure & Patterns
- **Data-Dense & Optimal Space:** Layout diatur sangat padat dan ringkas, memastikan **tidak ada ruang kosong (whitespace) yang terbuang sia-sia** di layar, namun tetap *ergonomis* dan tidak membuat mata lelah.
- **Complex Form Layouts:** Untuk form panjang dengan banyak input (seperti *Employee* atau *Invoice*), wajib menggunakan pendekatan **Hybrid (Multiple Cards + Dense Grid)**. Kelompokkan input ke dalam beberapa *Card* terpisah berdasarkan konteks (misal: Identitas, Kontak, Gaji) untuk mengurangi beban kognitif. Di dalam setiap *Card*, gunakan layout *Grid 2 atau 3 kolom* agar padat dan ruang layar terpakai optimal.
- **Simple & Short Form Layouts:** Untuk form pendek dengan sedikit input (misalnya *Presence Schedule*, *Presence Session*, atau *Presence Log*), gunakan tata letak **Dua Kolom (2-Column Split)**. Di sebelah kiri (`lg:col-span-2`), tampilkan formulir utama dalam `CardWrapper`. Di sebelah kanan (`lg:col-span-1`), tampilkan kartu informasi/panduan khusus yang saling melengkapi dengan Help Centre. Tombol aksi melayang (`FloatingFormActions`) diletakkan di bawah membentang penuh (`lg:col-span-3 w-full`). Pendekatan ini efektif untuk memanfaatkan ruang layar lebar desktop secara seimbang, mengeliminasi ruang kosong (whitespace) yang mengganggu visual, serta memberikan edukasi langsung kepada admin.
- **Responsive & Mobile-Friendly:** Meskipun bergaya klasik ERP, antarmuka wajib responsif dan dapat digunakan dengan nyaman di perangkat *mobile/handphone* (contoh: *Grid 2 kolom* di desktop akan otomatis menumpuk menjadi *1 kolom* di layar HP).
- **Iconography & Semantics:** Wajib menggunakan ikon yang merepresentasikan fungsionalitas untuk mempercantik UI dan mempermudah *user*. Contoh:
  - Ikon **Person/User** untuk input nama.
  - Ikon **Floppy Disk** untuk tombol *Simpan/Save*.
  - Ikon **Plus** untuk penambahan data baru.
  - Ikon **Trash** untuk aksi *Delete*.

### 3. Component Strategy & Feedback
- **Customizable Components:** Memaksimalkan komponen bawaan dari folder `resources/js/Components`. Apabila komponen yang ada dirasa kurang fungsional, **diizinkan untuk memperbaiki, merombak, atau menambahkan komponen baru** agar sesuai dengan standar UI/UX Veloxa.
- **Status & States:** Setiap aksi wajib memiliki *Feedback* (Loading Skeleton/Spinner, Empty State, Error Message).
- **Aksesibilitas & Ergonomi:** Form harus didesain dengan mempertimbangkan kenyamanan (*ergonomis*), termasuk dukungan *tab navigation* menggunakan keyboard.

### 4. Dialog & Drawer Interaction (Modal vs Bottom Sheet)
Untuk menjaga konsistensi interaksi pengguna (*user interaction*) pada berbagai ukuran layar (*viewport*), sistem menggunakan pendekatan responsif untuk pop-up/dialog konfirmasi:
- **Tampilan Desktop & Tablet (Layar Sedang/Besar):**
  - Menggunakan **Popup Modal Klasik (`Modal.vue` / dialog PrimeVue)** yang mengambang di tengah layar dengan overlay gelap.
  - Cocok untuk semua jenis aksi (rutin, detail, maupun kritis) agar tidak menutupi seluruh ruang kerja desktop yang lebar.
- **Tampilan Smartphone / Handphone (Layar Kecil):**
  - **Wajib menggunakan Bottom Sheet (`BottomSheet.vue` / laci bawah)** untuk semua aksi yang membutuhkan konfirmasi (termasuk *batal*, *ACC/persetujuan*, *hapus*, dan *hapus permanen*).
  - Alasan: Layar perangkat genggam yang tinggi membutuhkan penempatan aksi di area jangkauan jempol (*Thumb Zone*) agar navigasi lebih cepat dan natural. Semua dialog konfirmasi secara otomatis beralih menjadi Bottom Sheet saat diakses melalui perangkat handphone.

## Directory Structure Highlights & Architecture Layers
Arsitektur *backend* Veloxa menggunakan pola desain tingkat lanjut di atas standar MVC Laravel untuk mendukung skalabilitas ERP. Berikut adalah pemetaan lapisan arsitekturnya:

### 1. Business Logic & Data Layers
- `app/Models/` - *Eloquent ORM*. Skema database dan relasi antar tabel (Data Layer).
- `app/Services/` - *Service Pattern*. Tempat beradanya logika bisnis yang kompleks agar *Controller* tetap "kurus" (*thin controller*). Contoh: `InvoiceCalculator.php` untuk menghitung pajak dan diskon.
- `app/Traits/` - *Reusable Logic*. Menyimpan *behavior* yang digunakan oleh banyak entitas sekaligus (misal: `HasDocumentNumbering`, `Tenantable`, `LogsActivity`).
- `app/Helpers/` - Fungsi-fungsi pembantu global (*global utilities*) yang sering dipanggil di berbagai tempat.

### 2. Request, Security & Authorization Layers
- `app/Http/Requests/` - *Form Requests*. Tempat validasi input yang ketat sebelum masuk ke *Controller*.
- `app/Policies/` - *Authorization*. Mengatur *gate* dan logika validasi akses spesifik ke sebuah *Model* (misal: "Apakah user X boleh menghapus Invoice Y?").
- `app/Providers/` - Konfigurasi dan inisiasi layanan saat *booting* aplikasi (termasuk pendaftaran *Policies*, *Events*, atau *Macro*).

### 3. Asynchronous & Integration Layers
- `app/Events/` & `app/Listeners/` - Sistem pemicu kejadian (*Event-Driven*). Digunakan untuk aksi yang terjadi secara beruntun (misal: Saat `InvoiceCreated` dipicu, kirim email secara *background*).
- `app/Mail/` & `app/Notifications/` - Menangani komunikasi keluar (*Email*, *Notifikasi Sistem*, *Broadcast*).
- `app/Console/` - *Artisan Commands*. Perintah CLI khusus dan *CRON Jobs/Scheduler* (misal: pengingat tagihan otomatis setiap malam).

### 4. Data Import/Export Layers
- `app/Exports/` & `app/Imports/` - Ekstensi menggunakan *Laravel Excel* untuk mengelola format file `.xlsx` atau `.csv` (Penting untuk pelaporan finansial dan migrasi data massal ERP).

### 5. Frontend & Presentation Layers
- `app/View/` - Komponen *View* backend (termasuk *Blade components*).
- `resources/js/` - *Frontend Monolith* (Vue 3 + Inertia + Pinia) untuk antarmuka pengguna SPA.
- `routes/` - Definisi Web (Inertia), API, Admin, dan Client Portal.

## Aturan Final Desain (Refinement Rules)
1. **Grid-Based & Data-First:** Desain mengutamakan penempatan data dibandingkan elemen dekoratif. Spasi menggunakan kelipatan 8px.
2. **Minimal Visual Noise:** Hindari gradien berlebihan, sudut membulat secara ekstrem (*rounded everywhere*), atau font *playful*.
3. **Traceability:** Modifikasi data krusial secara fungsional selalu tercatat oleh *Audit Log*, sedangkan status modifikasinya selalu terlihat (*visible feedback*) secara visual di antarmuka.
4. **Hierarki Filter & TabSwitcher:** Posisikan `TabSwitcher` (filter cakupan global/kategori utama) di baris/section tersendiri di bagian atas toolbar. Letakkan filter kondisional dinamis (seperti `SelectInput` pencarian sesi dan `TextInput` kotak pencarian) di baris bawah secara terpisah. Pisahkan kedua baris tersebut dengan garis pembatas tipis (*divider border*) berwarna abu-abu halus (`border-t border-gray-150` atau `-mx-4` untuk rentang penuh) agar memberikan jarak bernafas visual yang ergonomis dan memperjelas hierarki filter bagi pengguna.
5. **Responsivitas TabSwitcher Tanpa Horizontal Scroll:** Komponen `TabSwitcher` wajib mendukung pembungkusan baris (*flex-wrap*) dan peregangan kolom otomatis (`flex-grow / flex-1`) di layar mobile. Hindari penggunaan geser (*sliding*) kiri-kanan manual agar semua opsi tab langsung terlihat dan mudah diakses/ditekan dengan jari di perangkat layar sentuh.
6. **Workflow Action Card vs ActionMenu (Pemisahan Tanggung Jawab Aksi Dokumen):**
   Untuk menjaga antarmuka tetap bersih, teratur, dan mencegah redundansi/kebingungan pengguna pada halaman detail dokumen transaksi (*Show.vue* seperti *Stock Transfers*, *Sales Orders*, *Purchase Orders*, *Invoices*, *Delivery Orders*, dll.), sistem menerapkan aturan baku pemisahan peran antara **Workflow Action Card** dan **ActionMenu (Dropdown Opsi di PageHeader)**:
   
   - **`WorkflowActionCard` (Alur Operasional Berurutan / Linear Progression):**
     - **Tujuan:** Memandu pengguna untuk mengambil langkah/tahap operasional berikutnya secara berurutan dan terarah (*happy path / sequential lifecycle progression*).
     - **Aksi yang Boleh Ada di WorkflowActionCard:**
       - *Ajukan Persetujuan / Submit for Approval* (tahap Draf)
       - *Setujui / ACC (Approve)* (tahap Menunggu Persetujuan)
       - *Tolak Pengajuan / Reject* (tahap Menunggu Persetujuan)
       - *Tarik Pengajuan / Revert to Draft* (tahap Menunggu Persetujuan)
       - *Posting & Kirim Barang / Send* (tahap Disetujui)
       - *Proses Penerimaan / Receive Goods* (tahap Dalam Perjalanan)
       - *Proses Retur / Return Processing* (tahap Retur / Penolakan)
       - *Buat Mutasi / Dokumen Pengganti / Mutasi Balik* (tahap Selesai / Retur Selesai)
     - **Larangan Keras:** DILARANG memasukkan tombol *Edit / Ubah Draf*, *Batalkan Dokumen / Void*, *Tarik Balik (Batal)*, *Cetak PDF*, atau *Hapus Permanen* ke dalam `WorkflowActionCard` agar kartu tidak sesak dan alur kerja utama tetap fokus serta bebas dari tombol destruktif/manajemen dokumen.

   - **`ActionMenu` (Dropdown "Opsi" di `PageHeader`):**
     - **Tujuan:** Wadah terpusat untuk seluruh aksi sekunder, utilitas manajemen dokumen, aksi percabangan (*branching / edge actions*), dan aksi destruktif.
     - **Aksi yang Wajib Ditempatkan di ActionMenu:**
       - **Edit Dokumen / Edit Draf:** Tombol untuk mengedit data dokumen (hanya tampil saat dokumen berstatus Draf / masih diizinkan diedit).
       - **Pembatalan Dokumen / Void / Cancel:** Tombol untuk membatalkan transaksi (seperti *Batalkan Dokumen*, *Batalkan Mutasi*, *Tarik Balik (Batal)*).
       - **Hapus Permanen / Force Delete:** Tombol destruktif untuk menghapus total dokumen yang sudah berstatus Batal.
       - **Ekspor & Cetak:** Tombol *Cetak PDF*, *Ekspor Excel*, atau *Download Surat Jalan*.
     
   - **Keuntungan Pola Ini:**
     - **Bebas Redundansi:** Tidak ada tombol dengan fungsi yang sama muncul dua kali di layar.
     - **Hierarki Jelas & Bersih:** Pengguna langsung tahu bahwa aksi alur kerja operasional utama berada di kartu visual berlatar warna semantik (`WorkflowActionCard`), sedangkan opsi manajemen dokumen dan pembatalan berada di tombol dropdown "Opsi" di sudut kanan atas (`ActionMenu`).
7. **Semantic Confirmation Dialogs (Standar Dialog Konfirmasi Semantik):** Setiap pop-up modal atau `BottomSheet` konfirmasi aksi kritis (terutama aksi destruktif atau pengubahan status data) wajib mengikuti pola visual semantik 3 tingkat untuk mencegah kesalahan klik (*error prevention*) dan memberikan kejelasan konsekuensi:
   - **Destructive / Hapus Permanen / Tolak (🔴 Danger):** Menggunakan ikon `<Trash2 />`, `<AlertTriangle />`, atau `<XCircle />` di dalam wadah lingkaran berlatar `bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400`. Judul aksi tegas (contoh: *"Hapus Permanen?"*), subteks peringatan risiko (*"Tindakan ini permanen dan tidak dapat dibatalkan"*), serta tombol eksekusi berwarna merah (`severity="danger"`, contoh: *"Ya, Hapus Permanen"*).
   - **Warning / Arsipkan / Nonaktifkan (🟠 Warning):** Menggunakan ikon `<Archive />`, `<Ban />`, atau `<AlertCircle />` di dalam wadah lingkaran berlatar `bg-amber-100 dark:amber-900/30 text-amber-600 dark:text-amber-400`. Judul aksi jelas (contoh: *"Arsipkan Produk?"* atau *"Nonaktifkan Status?"*), subteks edukasi dampak (contoh: *"Data akan disembunyikan dari katalog aktif"*), serta tombol eksekusi bernada peringatan (`severity="warn"` atau `severity="danger"` sesuai bobot risiko).
   - **Confirmation / Aktifkan / Setujui (🟢 Success):** Menggunakan ikon `<CheckCircle2 />` atau `<ShieldCheck />` di dalam wadah lingkaran berlatar `bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400`. Judul aksi positif (contoh: *"Aktifkan Kembali Produk?"*), subteks edukasi (contoh: *"Produk akan kembali muncul di katalog dan transaksi POS"*), serta tombol eksekusi hijau (`severity="success"`).
   - **Struktur Micro-Layout Baku di dalam Dialog:**
     - Bagian Atas: Lingkaran Ikon Semantik (ukuran `w-10 h-10 rounded-full`) berjajar dengan Judul Aksi (`text-sm font-bold`) dan Subteks Risiko (`text-xs text-gray-500`).
     - Bagian Tengah: Deskripsi spesifik item yang terdampak (`text-xs text-gray-600 dark:text-gray-300 leading-relaxed`) dengan cetak tebal pada nama entitas.
     - Bagian Bawah (Footer): Tombol `SecondaryButton (Batal)` di kiri dan `PrimaryButton` eksekusi dengan label aksi tegas di kanan.
