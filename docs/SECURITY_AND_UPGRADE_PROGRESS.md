# Security Hardening & Upgrade Progress Tracker

Dokumen ini mencatat daftar pekerjaan keamanan, konfigurasi, dan pemeliharaan yang **belum selesai**.
Aturan pemeliharaan: **setiap item yang sudah selesai diperbaiki wajib dihapus dari daftar ini** agar dokumen selalu mencerminkan pekerjaan tersisa secara akurat.

---

## P0 — Prioritas Kritis & Tinggi (Keamanan & Kebocoran Data)

- [ ] **Pindahkan dokumen sensitif keluar dari disk `public` (`public/storage/`)**: Migrasikan file privat (`contracts`, `payment_proofs`, `reimbursements`, `expenses`, `chat_attachments`, `employees/photos`) ke disk `local` (`storage/app/private`) dan sajikan lewat route controller terotorisasi; ubah default `config/filesystems.php` dari `'public'` ke `'local'`. *(Membutuhkan migrasi terencana karena terdapat ~69 referensi tampilan di `resources/js` serta file fisik eksisting di `storage/app/public/`.)*

---

## P1 — Prioritas Menengah (Hardening & Kebocoran Info)

- [ ] **Audit & sanitasi pesan `$e->getMessage()` ke client**: Ganti controller yang masih mengembalikan `$e->getMessage()` mentah ke flash message / JSON dengan pesan ramah pengguna sambil menyimpan detail penuh ke `Log::error()`.
- [ ] **Pastikan konfigurasi `.env` Production aman**:
  - `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`/`error`.
  - Wajib isi `BACKUP_ARCHIVE_PASSWORD` di `.env` production agar arsip zip backup (yang mencakup `base_path()` / `.env`) terenkripsi.
  - Wajib isi `KIRIMINAJA_WEBHOOK_SECRET` di `.env` production (webhook KiriminAja kini fail-closed bila secret kosong).
  - Isi `TRUSTED_PROXIES` di `.env` production dengan IP reverse proxy / Cloudflare (kosongkan jika tidak memakai proxy).
- [ ] **Jalankan full `tests/Feature/*` terhadap database `tds_testing`**: `phpunit.xml` sudah dikunci ke `DB_DATABASE=tds_testing`; buat database `tds_testing` pada MySQL lokal (berikan hak akses user `tds`), lalu jalankan `php artisan test` untuk verifikasi penuh seluruh 27 Feature test pada Laravel 13.

---

## P2 — Future-Proof & Pemeliharaan Dependencies

- [ ] **Konversi Closure routes menjadi Controller** (`routes/web.php`, `routes/admin.php`) agar `php artisan route:cache` dan `php artisan optimize` dapat berjalan di production.
- [ ] **Evaluasi migrasi library legacy jangka panjang**:
  - Evaluasi migrasi `tecnickcom/tcpdf` v6 -> TCPDF v7 / `tecnickcom/tc-lib-pdf`.
  - Evaluasi pengganti `html5-qrcode` (unmaintained) ke library aktif (`vue-qrcode-reader` / `zxing`).
- [ ] **Integrasikan `composer audit` & `npm audit` di CI/CD**.
