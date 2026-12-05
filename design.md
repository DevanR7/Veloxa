# Trois Dinamika Sentosa (TDS) - System Design & Architecture

## Overview
**Trois Dinamika Sentosa (TDS)** is a comprehensive Enterprise Resource Planning (ERP) and Management System built with a modern architecture. It is designed to handle multiple business domains including Accounting, Human Resources, CRM/Client Management, Sales, Purchasing, and Inventory. 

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

TDS follows an MVC (Model-View-Controller) pattern enhanced by the **Inertia.js** bridge, eliminating the need for a separate REST API routing layer for the frontend while maintaining a SPA (Single Page Application) performance and user experience.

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

Desain antarmuka TDS wajib mematuhi panduan baku dari `landasan-design.md`. Prinsip utama desain ini adalah **Fungsional, Jelas, Modern, Konsisten, dan Aksesibel**.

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
- **Customizable Components:** Memaksimalkan komponen bawaan dari folder `resources/js/Components`. Apabila komponen yang ada dirasa kurang fungsional, **diizinkan untuk memperbaiki, merombak, atau menambahkan komponen baru** agar sesuai dengan standar UI/UX TDS.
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
Arsitektur *backend* TDS menggunakan pola desain tingkat lanjut di atas standar MVC Laravel untuk mendukung skalabilitas ERP. Berikut adalah pemetaan lapisan arsitekturnya:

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
5. **Responsivitas TabSwitcher (Hybrid: Desktop Drag-Scroll & Mobile Select):**
   - **Mode Desktop (sm ke atas):** Komponen `TabSwitcher` mendukung navigasi horizontal mulus dengan fitur *drag-to-scroll* (menggunakan mouse) dan translasi roda *mousewheel* vertikal ke horizontal ketika jumlah opsi tab melebihi lebar kontainer (`overflow-x-auto no-scrollbar`), dilengkapi indikator kursor interaktif (`cursor-grab` / `cursor-grabbing`). Hal ini memastikan seluruh opsi tab dapat diakses tanpa merusak layout atau memaksa tab terpotong.
   - **Mode Mobile (di bawah sm):** Komponen otomatis bertransformasi menjadi *Hamburger Dropdown Select* yang ringkas dan ramah jempol (*Thumb Zone*), menampilkan label tab aktif, ikon, serta *badge counter* secara jelas dan mudah diketuk.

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

8. **Standar Indikator Jumlah Data (Folder Tab Counter Pattern):**
   Seluruh tabel indeks data dalam sistem wajib menggunakan komponen baku **`FolderTabCounter.vue`** (`@/Components/UI/FolderTabCounter.vue`) untuk menampilkan jumlah data yang sedang dimuat, dengan spesifikasi ergonomi dan geometri berikut:
   - **Geometri & Penempatan:**
     - Tab ditempatkan menempel langsung di sudut kanan atas wadah tabel wrapper: `<FolderTabCounter :current="..." :total="..." label="..." />` dengan pembungkus `flex justify-end -mb-px relative z-10`.
     - **Sisi Kiri (Melandai / S-Curve):** Menggunakan kurva S organik (*smooth organic fillet*) berbasis vektor SVG `viewBox="0 0 28 30"` (`d="M 0,30 C 14,30 14,0 28,0 L 29,0 L 29,30 Z"`). DILARANG menggunakan sudut siku kotak patah 90° atau tab terpisah tanpa transisi lengkungan yang mulus.
     - **Sisi Kanan (Sejajar Tegak Lurus / Collinear):** Garis tepi kanan tab wajib selaras tegak lurus (*flush and collinear*) dengan garis batas terluar card wrapper tabel di bawahnya (`border-t border-r border-gray-200/90 dark:border-gray-800 rounded-tr-md`).
     - **Penyelarasan Sudut Wrapper Tabel:** Card container tabel tepat di bawah tab wajib menggunakan kelas sudut `rounded-tr-none` (dan `rounded-b-md rounded-tl-md`) agar menyatu sempurna tanpa ada celah (*gap*) atau tumpang tindih sudut membulat ganda.
   - **Format Teks & Tipografi Baku:**
     - Format teks standar: `Menampilkan: <span class="font-bold text-gray-900 dark:text-white font-mono">X</span> dari <span class="font-bold text-gray-900 dark:text-white font-mono">Y</span> [Entitas]`
     - Angka kuantitas wajib menggunakan font monospace berbobot tebal (`font-mono font-bold text-gray-900 dark:text-white`) untuk keterbacaan angka yang konsisten.
     - Teks pendukung menggunakan ukuran kecil dan kontras sedang (`text-xs font-medium text-gray-500 dark:text-gray-400`).
     - **Bebas Ikon Dekoratif:** Tab counter tampil bersih dan fokus pada teks informasi kuantitas tanpa ikon folder dekoratif, menjaga antarmuka tetap minimalis, rapi, dan selaras dengan estetika Modern Classic ERP TDS.
   - **Alasan Pemisahan dari Toolbar:** Memisahkan indikator data dari baris toolbar mencegah antarmuka berdesakan, menjaga `TabSwitcher` tetap leluasa, dan memberikan penanda visual data yang elegan bergaya *modern classic card index*.

9. **Standar Penanganan Props Icon Lucide pada Vue 3 (Runtime Safety Pattern):**
   Untuk mencegah terjadinya fatal runtime crash pada aplikasi Vue 3 saat menggunakan pustaka `lucide-vue-next`:
   - **Larangan Keras:** DILARANG menetapkan fungsi komponen ikon secara langsung sebagai nilai `default` pada deklarasi props (contoh salah: `icon: { type: [Object, Function], default: Folder }`).
   - **Penyebab Kerusakan:** Dalam runtime Vue 3, fungsi default pada props yang memiliki tipe `Object` dievaluasi sebagai *factory function* `default(props)`. Vue memanggilnya hanya dengan 1 argumen, sehingga parameter context kedua (`{ slots, attrs }`) bernilai `undefined`. Komponen functional Lucide yang mengekstrak `{ slots }` akan melempar error: `TypeError: Cannot destructure property 'slots' of 'undefined'`.
   - **Standar Solusi Baku:** Selalu tetapkan `default: null` pada definisi prop icon:
     ```javascript
     icon: {
         type: [Object, Function],
         default: null
     }
     ```
     Lalu gunakan kondisional fallback di template:
     ```html
     <component v-if="icon" :is="icon" :size="14" class="..." />
     <Folder v-else :size="14" class="..." />
     ```

10. **Standar Kartu Ringkasan Metrik / KPI (Metric KPI Summary Cards):**
    Di bagian atas halaman Index sebelum tabel data, kartu ringkasan metrik kuantitatif wajib mengikuti struktur baku berikut:
    - **Grid Layout:** Menggunakan grid responsif 4 kolom desktop (`grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4`).
    - **Wadah Kartu:** `bg-white dark:bg-gray-900 p-4 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between`.
    - **Label Metrik:** `text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider`.
    - **Nilai Angka:** `text-2xl font-bold font-mono text-gray-900 dark:text-white`.
    - **Wadah Ikon:** Kotak semi-rounded `w-10 h-10 rounded-md flex items-center justify-center shrink-0` dengan warna aksen semantik pastel/soft (`bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400`, `bg-emerald-50 text-emerald-600`, `bg-purple-50 text-purple-600`, dll).

11. **Standar Animasi Transisi Accordion & Collapsible Mulus (Smooth Grid-Row Expansion Pattern):**
    Seluruh antarmuka yang memiliki elemen lipat-buka (*accordion / collapsible content*, seperti riwayat pengajuan perubahan, pohon hierarki organisasi, rincian audit, atau form lanjutan) wajib menggunakan transisi berbasis **CSS Grid Rows**:
    - **Komponen Standar:**
      - Gunakan **`Collapsible.vue`** (`@/Components/UI/Collapsible.vue`) untuk membungkus konten dinamis yang dapat dilipat/dibuka:
        ```html
        <Collapsible :open="isExpanded">
            <div>Konten yang dapat dilipat...</div>
        </Collapsible>
        ```
      - Atau gunakan **`Accordion.vue`** (`@/Components/UI/Accordion.vue`) untuk kartu lipat lengkap dengan *header*, *title*, *badge*, dan *chevron icon* otomatis.
    - **Mekanisme Transisi Baku (CSS Grid Rows):**
      - Menggunakan teknik modern `grid-template-rows: 0fr` (tertutup) ke `1fr` (terbuka) dengan kelas `transition-all duration-300 ease-in-out` dan pembungkus dalam `overflow-hidden min-h-0`.
      - **Larangan Keras:** DILARANG menggunakan animasi `max-height: 1000px` (yang menimbulkan jeda lambat/lag saat menutup dan kecepatan tidak seimbang) atau membuka/menutup tanpa transisi sama sekali (`v-if` instan).
    - **Standar Rotasi Ikon Chevron:**
      - Ikon panah (seperti `ChevronDown` atau `ChevronRight`) wajib diberi animasi rotasi mulus:
        `class="transition-transform duration-300 :class="{ 'rotate-180': isExpanded }"` (atau `rotate-90` jika arah asal ke kanan).

12. **Standar Palet Warna Netral & Dark Mode (Gray/Slate Palette Consistency):**
    Seluruh komponen dan halaman sistem wajib konsisten menggunakan rumpun warna netral standar:
    - **Light Mode:** `bg-white`, `bg-gray-50`, `border-gray-200` atau `border-slate-200`.
    - **Dark Mode:** `dark:bg-gray-900`, `dark:bg-gray-800`, `dark:border-gray-800`, `dark:border-gray-700`, `dark:text-gray-100/400`.
    - **Larangan Keras:** DILARANG menggunakan varian warna `zinc` (seperti `dark:bg-zinc-900`, `dark:border-zinc-800`, `dark:text-zinc-400`) yang menyebabkan inkonsistensi saturasi warna gelap di antara modul.

---

## Roadmap Penyelarasan Antarmuka Seluruh Sistem (UI Harmonization Roadmap)

Agar seluruh antarmuka pada sistem ERP Trois Dinamika Sentosa (TDS) tampil **serasi, selaras, dan profesional**, berikut adalah daftar audit penyesuaian yang perlu diterapkan secara bertahap pada modul-modul yang belum terstandarisasi:

### 1. Status Modul Saat Ini

#### A. Modul yang Telah Mengadopsi Standar Baku Terbaru (Gold Standard):
- [x] **Dashboard Command Center** (`/velx/dashboard` - `Dashboard/Index.vue` & Partials: `ActionQueue.vue`, `StatCard.vue`, `ChartCard.vue`, `FinanceSection.vue`, `SalesSection.vue`, `InvoiceSection.vue`, `PurchasesSection.vue`, `InventorySection.vue`, `DrilldownModal.vue`)
- [x] **Katalog Produk** (`/velx/products` - `Products/Index.vue`, `Create.vue`, `Edit.vue`, `Show.vue`)
- [x] **Manajemen Departemen** (`/velx/departments` - `Departments/Index.vue`)
- [x] **Data Karyawan** (`/velx/employees` - `Employees/Index.vue`)
- [x] **Kontrak Kerja Karyawan** (`/velx/employee-contracts` - `EmployeeContracts/Index.vue`)
- [x] **Manajemen Jabatan** (`/velx/job-titles` - `JobTitles/Index.vue`)
- [x] **Unit Kerja** (`/velx/units` - `Units/Index.vue`)
- [x] **Log Presensi Kehadiran** (`/velx/presence-logs` - `PresenceLogs/Index.vue`)
- [x] **Sesi Presensi** (`/velx/presence-sessions` - `PresenceSessions/Index.vue`)
- [x] **Jadwal Presensi** (`/velx/presence-schedules` - `PresenceSchedules/Index.vue`)
- [x] **Manajemen Klien** (`/velx/clients` - `Clients/Index.vue`, `Create.vue`, `Edit.vue`, `Show.vue` & Partials: `ClientRefundModal.vue`, `TabInvoices.vue`, `TabLedger.vue`, `TabReturns.vue`, `TabAdjustments.vue`)
- [x] **Klaim Reimbursement Pegawai** (`/velx/reimbursements` - `HR/Reimbursements/Index.vue`, `Create.vue`, `Edit.vue`, `Show.vue` & Partials: `EmployeeReimbursementSidebar.vue`)

#### B. Modul yang Masih Menggunakan Format Lama (Perlu Disesuaikan):
1. **Modul Gudang, Inventori & Manufaktur:**
   - [ ] `StockTransfers/Index.vue`: Indikator data saat ini masih berada di baris 2 filter toolbar. Perlu dipindahkan ke `FolderTabCounter` di atas tabel wrapper dan sudut card tabel diubah menjadi `rounded-tr-none`.
   - [ ] `StockOpnames/Index.vue`: Sama seperti mutasi stok, counter masih di dalam baris 2 toolbar.
   - [ ] `GoodsReceiptNotes/Index.vue`: Masih menggunakan format teks lama `Menampilkan X - Y dari Z` tanpa styling font-mono dan tab folder.
   - [ ] `ProductionOrders/Index.vue` & `BillOfMaterials/Index.vue`: Counter masih berada di baris filter bawah.
2. **Modul Penjualan, CRM & Katalog:**
   - [ ] `SalesQuotations/Index.vue`: Indikator masih berada di dalam toolbar filter.
   - [ ] `Categories/Index.vue` & `Brands/Index.vue`: Counter berada di baris kedua filter.
3. **Modul Keuangan, Payroll & HR Tambahan:**
   - [ ] `Payroll/Index.vue`: Format teks masih `Menampilkan X dari Y slip gaji` biasa tanpa komponen tab folder.
   - [ ] `HR/Leaves/Requests/Index.vue`.
   - [ ] `Invoices/Index.vue`, `Journals/Index.vue`, `CompanyBankAccounts/Index.vue`.
4. **Modul Pengaturan & Media:**
   - [ ] `CompanyGalleries/Index.vue`: Masih menggunakan tag `<strong>` manual.

### 2. Panduan Langkah Penyesuaian (Step-by-Step Implementation Guide)

Untuk menyelaraskan halaman `Index.vue` mana pun yang masih menggunakan gaya lama, terapkan 3 langkah cepat berikut:

1. **Import Komponen FolderTabCounter:**
   ```vue
   <script setup>
   import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
   // ...
   </script>
   ```

2. **Pasang di Atas Card Container Tabel:**
   ```vue
   <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
   <FolderTabCounter 
       :current="items.data?.length || 0" 
       :total="items.total || 0" 
       label="Dokumen" 
   />
   ```

3. **Sesuaikan Sudut Card Container Tabel:**
   Ubah kelas container utama tepat di bawahnya dari:
   ```vue
   <!-- SEBELUM (Salah / Bertabrakan): -->
   <div class="bg-white dark:bg-gray-900 rounded-md border ...">
   
   <!-- SESUDAH (Benar / Selaras): -->
   <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border ...">
   ```

4. **Bersihkan Toolbar Baris 2:**
   Hapus elemen teks indikator `Menampilkan X dari Y` yang sebelumnya berada di dalam baris 2 filter toolbar agar ruang pencarian dan filter menjadi bersih, simetris, dan lapang.

