# Security Hardening & Upgrade Progress Tracker

Dokumen ini mencatat daftar pekerjaan keamanan, konfigurasi, dan pemeliharaan yang **belum selesai**.
Aturan pemeliharaan: **setiap item yang sudah selesai diperbaiki wajib dihapus dari daftar ini** agar dokumen selalu mencerminkan pekerjaan tersisa secara akurat.

---

## P0 — Prioritas Kritis & Tinggi (Keamanan & Kebocoran Data)

- [ ] **Pindahkan dokumen sensitif keluar dari disk `public` (`public/storage/`)**: Migrasikan file privat (`contracts`, `payment_proofs`, `reimbursements`, `expenses`, `chat_attachments`, `employees/photos`) ke disk `local` (`storage/app/private`) dan sajikan lewat route controller terotorisasi; ubah default `config/filesystems.php` dari `'public'` ke `'local'`. _(Membutuhkan migrasi terencana karena terdapat ~69 referensi tampilan di `resources/js` serta file fisik eksisting di `storage/app/public/`.)_

---

## P1 — Prioritas Menengah (Hardening & Kebocoran Info)

- [ ] **Verifikasi `.env` & migrasi file privat di Server Production saat deploy**:
  - Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`, `FILESYSTEM_DISK=local`, `BACKUP_ARCHIVE_PASSWORD`, `KIRIMINAJA_WEBHOOK_SECRET`, dan `TRUSTED_PROXIES` (IP proxy/Cloudflare, bukan `*`).
  - Jalankan `php artisan storage:migrate-private` sekali di server production.
  - Jalankan `php artisan security:check-production` dan pastikan seluruh 11 pengecekan berstatus **PASS**.

---

## P2 — Future-Proof & Pemeliharaan Dependencies

- [ ] **Konversi Closure routes menjadi Controller** (`routes/web.php`, `routes/admin.php`) agar `php artisan route:cache` dan `php artisan optimize` dapat berjalan di production.
- [ ] **Evaluasi migrasi library legacy jangka panjang**:
    - Evaluasi migrasi `tecnickcom/tcpdf` v6 -> TCPDF v7 / `tecnickcom/tc-lib-pdf`.
    - Evaluasi pengganti `html5-qrcode` (unmaintained) ke library aktif (`vue-qrcode-reader` / `zxing`).
- [ ] **Integrasikan `composer audit` & `npm audit` di CI/CD**.
- [ ] **Perapihan Test Suite (Pre-existing)**:
    - Hindari `TRUNCATE TABLE` di `DatabaseSeeder::truncateTables()` saat `app()->runningUnitTests()` agar transaksi `RefreshDatabase` tidak rusak (`SAVEPOINT trans2 does not exist` di `ExpenseIntegrationTest`) dan kecepatan test turun dari ~44s menjadi ~2s per test.
    - Lengkapi fixture `Product::factory()` di `InvoiceIntegrationTest` & `PurchaseOrderIntegrationTest`, hapus `dd()` di test lama (`ExpenseIntegrationTest`, `InternalTransferIntegrationTest`, `ManualJournalIntegrationTest`), serta sesuaikan atau hapus test boilerplate Breeze `tests/Feature/Auth/*`.
