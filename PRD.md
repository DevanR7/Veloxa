# Product Requirements Document (PRD) - Trois Dinamika Sentosa (TDS) ERP

## SECTION 1: Problem Statement

**Masalah:**
Perusahaan seringkali menggunakan perangkat lunak yang terpisah-pisah untuk mengelola keuangan, sumber daya manusia (SDM), penjualan, dan hubungan pelanggan (CRM). Hal ini mengakibatkan:
- Silo data (data tidak saling terhubung, misal: data penjualan tidak otomatis masuk ke akuntansi).
- Duplikasi entri data yang rentan terhadap *human error*.
- Proses pelaporan (reporting) yang lambat dan tidak *real-time*.
- Klien kesulitan melacak riwayat transaksi dan faktur mereka secara mandiri.

**Solusi:**
Trois Dinamika Sentosa (TDS) hadir sebagai sistem ERP (Enterprise Resource Planning) berbasis web yang mensentralisasi seluruh proses bisnis utama (Finance, HR, Sales, Inventory, dan CRM) ke dalam satu platform yang saling terintegrasi dengan akses portal khusus untuk staf internal dan klien.

---

## SECTION 2: Goals

Produk dinyatakan sukses jika mencapai hasil berikut:

| ID | Tujuan | Metrik Kesuksesan |
|----|--------|------------------|
| G1 | Sentralisasi Operasional | Seluruh pencatatan HR, Sales, dan Finance menggunakan satu sistem terpadu (TDS). |
| G2 | Otomatisasi Akuntansi | 90% transaksi operasional (seperti pembayaran invoice) otomatis terjurnal ke *General Ledger* tanpa input manual. |
| G3 | Kemandirian Klien | Klien dapat melihat faktur, riwayat transaksi (*Client Ledger*), dan membayar langsung via portal tanpa bantuan staf. |
| G4 | Keterlacakan (Traceability)| 100% tindakan krusial (tambah, ubah, hapus) terekam di sistem *Audit Log*. |
| G5 | Kepatuhan Enterprise (Compliance) | Menerapkan standar tata kelola korporat seperti pemisahan tugas (*Segregation of Duties* / Maker-Checker) dan penutupan buku bulanan (*Period Locking*). |

### 2.1 Accounting & Finance Module (FICO - Financial Accounting & Controlling)
*The backbone of the ERP, handling all financial recording via a double-entry ledger system.*
- **Chart of Accounts (CoA):** Management of account codes, types, dan hierarki.
- **General Ledger (GL):** Automated tracking of all financial transactions across all modules.
- **Manual Journals:** Ability for accountants to post custom/adjusting journal entries (Accruals & Deferrals).
- **Bank Reconciliation:** Matching company bank account statements with system records.
- **Fixed Assets & Depreciation:** Tracking asset lifecycles and calculating automated depreciation.
- **Cost Centers & Budgets (Controlling):** Allocating and monitoring budgets per department.
- **Equity Management:** Tracking equity transactions and investments.
- **Period End Closing:** Mekanisme penutupan periode finansial secara *Hard Close* (terkunci total) atau *Soft Close* (hanya *role* tertentu yang bisa jurnal penyesuaian).

### 2.2 Sales & Invoicing Module (SD - Sales & Distribution / Order-to-Cash)
*Menangani siklus Order-to-Cash (O2C) secara terintegrasi.*
- **Invoicing:** Generate invoices, handle adjustments, biaya tambahan, dan retur (*Credit Memo*).
- **Payments:** Process individual or bulk payments dengan *clearing* ke piutang klien.
- **Payment Gateway:** Midtrans integration untuk pembayaran klien otomatis.
- **Client Orders (Sales Order):** Track pesanan klien. *Standar SAP:* Saat SO dibuat, sistem harus mengecek **Credit Limit** (batas kredit piutang) klien. Jika melebihi limit, SO harus di-blokir untuk *Approval* level atas.

---

## SECTION 3: Target Users / Personas

#### Persona 1: Admin / Staf Internal (Finance, HR, Sales)
- **Aktivitas:** Mencatat transaksi harian, membuat tagihan, mengelola data pegawai dan absensi, mencatat jurnal manual.
- **Kebutuhan:** Antarmuka yang efisien untuk entri data masif (*data-density* tinggi), navigasi antar modul yang cepat, dan *workflow* yang terotomatisasi.

#### Persona 2: Klien / Pelanggan
- **Aktivitas:** Menerima tagihan, melihat pesanan, dan melakukan pembayaran.
- **Kebutuhan:** Portal mandiri yang simpel, responsif, aman, dan menyediakan integrasi pembayaran online (Midtrans).

#### Persona 3: Manajemen / Eksekutif
- **Aktivitas:** Memantau kesehatan bisnis dan operasional.
- **Kebutuhan:** *Dashboard* analitik yang *real-time* dan laporan terstruktur (PDF/Excel) untuk pengambilan keputusan.

---

## SECTION 4: User Stories

| ID | Pri | User Story |
|----|-----|-----------|
| US-1 | P1 | Sebagai staf Finance, saya ingin setiap pembayaran faktur otomatis tercatat di Buku Besar (*General Ledger*) agar tidak perlu *double entry*. |
| US-2 | P1 | Sebagai klien, saya ingin bisa login ke portal dan membayar tagihan via Midtrans agar praktis. |
| US-3 | P1 | Sebagai staf HR, saya ingin bisa mengelola jadwal dan mencatat log presensi pegawai. |
| US-4 | P1 | Sebagai staf Sales, saya ingin bisa membuat faktur (Invoice), menambah biaya tambahan, atau melakukan retur dengan mudah. |
| US-5 | P2 | Sebagai manajer, saya ingin semua perubahan data penting terekam siapa pelakunya agar ada akuntabilitas (Audit Log). |
| US-6 | P2 | Sebagai manajer, saya ingin mereview dan menyetujui (approve/reject) transaksi yang diinput staf (Maker-Checker) sebelum data tersebut diposting secara permanen ke buku besar, sesuai birokrasi korporat. |
| US-7 | P2 | Sebagai admin, saya ingin mengirimkan pengumuman massal yang bisa dibaca klien di *dashboard* mereka. |
| US-8 | P3 | Sebagai staf Finance, saya ingin sistem menghitung penyusutan aset tetap (*Fixed Assets*) secara otomatis. |

---

## SECTION 5: Functional Requirements

Prioritas: P1 (wajib rilis), P2 (penting), P3 (nice-to-have).

| ID | Kebutuhan | Pri |
|----|-----------|-----|
| FR-1 | **Accounting:** CRUD Chart of Accounts, Cost Centers, dan perhitungan otomatis General Ledger & Equity. | P1 |
| FR-2 | **Invoicing:** Penerbitan Invoice, adjustment, biaya tambahan, retur, dan dokumen penomoran otomatis. | P1 |
| FR-3 | **Payment:** Penerimaan pembayaran tagihan (tunggal/massal) dan integrasi *Payment Gateway* (Midtrans). | P1 |
| FR-4 | **HR:** CRUD data pegawai, departemen, jabatan, kontrak, jadwal, log presensi, dan pinjaman (*loans*). | P1 |
| FR-5 | **Client Portal:** Sistem login klien untuk melihat *Client Ledger*, riwayat order, dan notifikasi pengumuman. | P1 |
| FR-6 | **Inventory:** Manajemen katalog produk sederhana (Kategori, Brand, Produk). | P2 |
| FR-7 | **Asset Management:** Pencatatan *Fixed Assets* dan perhitungan depresiasi. | P2 |
| FR-8 | **Dynamic Approval Workflows (Maker-Checker):** Sistem persetujuan berlapis untuk dokumen finansial berdasarkan hierarki (Level 3 Sales -> Level 2 Manager -> Level 1 Admin/Owner). Terdapat fitur **Bypass / Direct Posting**: Pemilik sistem dapat memberikan *permission* khusus (`direct_posting`) kepada individu tertentu agar transaksinya langsung berstatus *Posted* tanpa perlu *Approval*, memberikan fleksibilitas tinggi. | P1 |
| FR-9 | **Accounting Period Locking:** Fitur penutupan buku (*Closing Period*) di mana data transaksi pada bulan yang sudah ditutup tidak boleh diubah/dihapus sama sekali demi kepatuhan audit (standar SAP). | P1 |
| FR-10 | **Bank Reconciliation:** Pencocokan mutasi bank perusahaan dengan catatan internal sistem. | P3 |

---

## SECTION 6: Non-Functional Requirements

| ID | Kebutuhan | Pri |
|----|-----------|-----|
| NFR-1 | **Performa UI:** Antarmuka harus berasa seperti *Single Page Application* (cepat, tanpa *full-page reload*) menggunakan Vue 3 + Inertia.js. | P1 |
| NFR-2 | **Keamanan Akses (RBAC & Fleksibilitas Hierarki):** Implementasi hierarki peran bertingkat (Tingkat 3, Tingkat 2, Tingkat 1). Mendukung delegasi dan modifikasi *permission* secara dinamis, sehingga *role* bawahan dapat diizinkan melakukan tugas atasan jika diberikan izin eksplisit dari penentu kebijakan. | P1 |
| NFR-3 | **Proteksi Anti-Hacking:** Sistem wajib kebal terhadap serangan umum (SQL Injection, CSRF, XSS) menggunakan *built-in protection* Laravel. Harus memiliki proteksi *Brute-Force* (Rate Limiting pada halaman login), manajemen sesi (Session Timeout jika tidak ada aktivitas), dan opsi *Two-Factor Authentication* (2FA) untuk *role* petinggi. | P1 |
| NFR-4 | **Integritas Data:** Penggunaan *Soft Deletes* di database agar data yang tidak sengaja terhapus dapat dipulihkan. Transaksi finansial yang sudah berstatus *Posted* dilarang dihapus, hanya bisa dibatalkan melalui jurnal pembalik (*Reversal Journal*). | P1 |
| NFR-5 | **Auditability:** Sistem *Audit Log* wajib melacak alamat IP, tipe user, aksi, serta payload data sebelum dan sesudah diubah secara mutlak (*immutable*). | P1 |
| NFR-6 | **Multi-Tenancy:** Sistem harus mendukung isolasi data per cabang (*Branch*) atau perusahaan menggunakan trait *Tenantable*. | P2 |

---

## SECTION 7: Scope (In/Out)

#### IN SCOPE v1.0
- Modul Inti Akuntansi (General Ledger, CoA, Jurnal Manual, Asset, Period Locking).
- Modul Penjualan & Tagihan (Invoice, Payment, integrasi Midtrans).
- Modul HR (Pegawai, Kehadiran/Presensi, Kontrak, Pinjaman).
- Portal Klien Terintegrasi (Client Ledger, Order, Pengumuman).
- Pengaturan Sistem Dasar & Enterprise Security (Audit Log, Approval Workflow / Maker-Checker, RBAC, Anti-Bruteforce, Document Numbering).

#### OUT OF SCOPE v1.0 (Rilis Selanjutnya)
- Modul Payroll/Penggajian Otomatis terintegrasi absensi.
- Siklus Pembelian Penuh (Purchase Orders, Bills/Hutang Usaha).
- Aplikasi Mobile Native untuk Android/iOS (saat ini klien & admin menggunakan Web Responsif).
- Analisis data prediktif (AI-based reporting).
