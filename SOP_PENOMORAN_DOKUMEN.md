# Standar Operasional Prosedur (SOP) & Spesifikasi: Penomoran Dokumen Trois Dinamika Sentosa (TDS) ERP

Dokumen ini mengatur standar, logika, dan mekanisme penomoran seluruh dokumen transaksi di dalam Trois Dinamika Sentosa (TDS) ERP untuk memastikan tidak ada celah/gap pada nomor dokumen resmi (urutan tidak terputus) yang dapat menyalahi aturan audit dan akuntansi.

---

## 1. Latar Belakang Masalah
Pada sistem terdahulu, nomor dokumen resmi (contoh: `PO/HQ/2026/08/0001`) langsung diterbitkan dan diberikan ketika pengguna menekan tombol **"Create"** (saat dokumen masih berstatus **Draft**). 

**Dampak Negatif:** Jika pengguna memutuskan untuk menghapus (delete) dokumen Draft tersebut, nomor `0001` akan ikut terhapus dari sistem dan hangus. Ketika pengguna lain membuat dokumen baru, sistem akan memberikan nomor `0002`. Hal ini menyebabkan hilangnya nomor `0001` (Gap Numbering) yang sangat dihindari dalam audit keuangan.

---

## 2. Prinsip Utama: *Late Numbering*
Untuk mengatasi masalah di atas, TDS ERP menerapkan prinsip **Late Numbering**.
1. **Nomor Sementara (Placeholder):** Selama dokumen berstatus **Draft** (rancangan), sistem akan memberikan nomor sementara yang tidak memiliki kekuatan hukum/akuntansi.
2. **Penguncian Nomor Resmi:** Nomor urut resmi dari sistem baru akan diterbitkan (*di-generate*) secara otomatis tepat pada detik ketika pengguna menekan tombol **"Ajukan Persetujuan" (Submit for Approval)**, **"Konfirmasi"**, atau **"Posting"**. 
3. **Database Locking:** Saat men-generate nomor, sistem mengunci tabel penomoran di database selama beberapa milidetik untuk mencegah dua pengguna mendapatkan nomor urut yang sama di waktu yang bersamaan.

---

## 3. Standar Penomoran Sementara (Draft Prefix)
Berikut adalah format awalan (prefix) yang digunakan sistem untuk mengidentifikasi bahwa dokumen tersebut masih bersifat sementara/draft:

| Modul | Tipe Dokumen | Format Nomor Sementara | Pemicu Nomor Resmi Terbit |
| :--- | :--- | :--- | :--- |
| **Procurement** | Purchase Order (PO) | `DRAFT-PO-[timestamp]-[rand]` | Saat diajukan menjadi *Ordered* |
| **Inventory** | Goods Receipt Note (GRN) | `DRAFT-GRN-[timestamp]-[rand]`| Saat GRN di-*Approve* |
| **Inventory** | Stock Transfer (STF) | `DRAFT-STF-[timestamp]-[rand]`| Saat diajukan (*Pending Approval*) |
| **Inventory** | Stock Opname (SOP) | `DRAFT-SOP-[timestamp]-[rand]`| Saat diajukan (*Pending Approval*) / di-*Complete* |
| **Sales** | Sales Quotation (SQ) | `DRAFT-SQ-[timestamp]-[rand]` | Saat diajukan (*Pending Internal Approval*) |
| **Sales** | Delivery Order (DO) | `DRAFT-DO-[timestamp]-[rand]` | Saat diajukan (*Pending Approval* / *Shipped*) |
| **Sales** | Invoice (Faktur) | `PROFORMA-INV-[timestamp]-[rand]` | Saat disetujui menjadi *Unpaid* (Masuk Jurnal) |
| **Finance** | Expense (Pengeluaran)| `DRAFT-EXP-[timestamp]-[rand]` | Saat diajukan (*Pending Approval*) |
| **HR / Finance** | Reimbursement (Klaim)| `DRAFT-REIM-[timestamp]-[rand]` | Saat diajukan (*Pending Approval*) |
| **HR / Payroll** | Payroll (Slip Gaji) | `DRAFT-PAY-[timestamp]-[rand]`  | Saat disetujui (*Approved*) & Posting Akrual |

> **Catatan Khusus Invoice:** Draft faktur ke klien sengaja dinamakan **PROFORMA-INV** alih-alih DRAFT. Proforma Invoice dapat dicetak dan diberikan ke klien untuk meminta pembayaran di muka, sebelum Faktur Resmi (yang memotong pajak dan masuk jurnal pendapatan) diterbitkan.

---

## 4. Siklus Hidup Penomoran Dokumen (Life Cycle)

### A. Skenario Normal
1. User membuat Invoice baru. Sistem menyimpan sebagai `PROFORMA-INV-171800291-123`.
2. User mengedit produk dan harga berkali-kali. Nomor tetap `PROFORMA-INV...`.
3. User menekan **"Konfirmasi"**. 
4. Sistem mengecek nomor terakhir bulan ini (misal `INV/2026/08/0025`).
5. Sistem mengunci nomor `INV/2026/08/0026` dan menimpakannya ke dokumen tersebut, lalu mengubah statusnya menjadi *Unpaid*. Dokumen ini resmi masuk ke Jurnal Umum Akuntansi.

### B. Mekanisme *Gap Filling* (Pengisian Celah Batal)
Bagaimana jika dokumen resmi (`INV/2026/08/0002`) dibatalkan (VOID/Cancelled) setelah diterbitkan?
1. Saat user menekan tombol **Batalkan Dokumen**, sistem akan merubah nomor dokumen tersebut di database menjadi `INV/2026/08/0002-CANC-[rand]` atau `INV/2026/08/0002-VOID-[timestamp]`.
2. Status dokumen berubah menjadi **Cancelled** dan jurnal akuntansinya di-Reversal. Jejak audit pembatalan tetap aman.
3. Karena nomor `INV/2026/08/0002` kini kembali "kosong" / tidak ada yang memakai di database, saat user lain membuat faktur baru, sistem (pencari gap) akan secara otomatis memberikan nomor `0002` ini kepada faktur yang baru tersebut.
4. **Hasil:** Urutan 0001, 0002, 0003 tetap rapat tanpa celah.

### C. Dokumen Tanpa Draft (Immediate Posting)
Beberapa dokumen bersifat *real-time* dan tidak memerlukan status Draft. Dokumen ini langsung memotong kas atau langsung masuk ke Buku Besar saat tombol Simpan ditekan. Sistem langsung men-generate nomor resmi pada saat itu juga.
- **Manual Journal (Jurnal Umum)**
- **Invoice Payment (Penerimaan Pembayaran)**
- **Purchase Payment (Pembayaran Hutang)**

---

## 5. Fitur Penyelamat Darurat: *Reorganize Sequence* (CLI Tool)

Sesuai kebijakan keamanan, fitur menggeser (*shifting*) nomor urut dokumen resmi yang sudah berantakan adalah **tindakan berbahaya** karena dapat mengubah dokumen yang mungkin sudah dicetak atau dikirim ke klien. 

Fitur ini **tidak tersedia di User Interface (UI)** dan hanya boleh diakses oleh Administrator Sistem (IT) melalui Command Line (Terminal) server.

**Fungsi:** Merapatkan urutan dokumen di suatu bulan jika ada nomor yang meloncat karena kesalahan *force delete* manual di database atau *error* tidak terduga.

**Cara Penggunaan:**
```bash
# Format: php artisan tds:reorganize-sequence [nama_modul] [YYYYMM]

# Contoh: Merapatkan nomor Purchase Order bulan Agustus 2026
php artisan tds:reorganize-sequence po 202608

# Modul yang didukung: 
# po (Purchase Order)
# stf (Stock Transfer)
# sop (Stock Opname)
# reim (Reimbursement)
# pay (Payroll)
# (Dapat ditambahkan/diperluas ke modul lain jika diperlukan)
```

**Aturan Kerja Reorganize Sequence:**
1. Mengumpulkan seluruh dokumen pada bulan yang dituju (contoh: Agustus 2026) dan mengurutkannya berdasarkan tanggal pembuatan (`created_at`).
2. Men-generate ulang nomor dari `0001` secara berurutan sesuai tanggal pembuatannya.
3. Update langsung ke database (melakukan bypass terhadap Eloquent Events agar tidak memicu perubahan *updated_at*).
4. Khusus untuk operasi perbaikan darurat tingkat akhir (Tier 3 Support).
