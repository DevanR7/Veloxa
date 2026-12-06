# Security Hardening & Upgrade Progress Tracker

Dokumen ini mencatat daftar pekerjaan keamanan, konfigurasi, dan pemeliharaan yang **belum selesai**.
Aturan pemeliharaan: **setiap item yang sudah selesai diperbaiki wajib dihapus dari daftar ini** agar dokumen selalu mencerminkan pekerjaan tersisa secara akurat.

---

## P0 — Prioritas Kritis & Tinggi (Keamanan & Kebocoran Data)

*(Semua temuan P0 telah selesai diperbaiki.)*

---

## P1 — Prioritas Menengah (Hardening & Kebocoran Info)

- [ ] **Verifikasi `.env` & migrasi file privat di Server Production saat deploy**:
    - Set `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`, `FILESYSTEM_DISK=local`, `BACKUP_ARCHIVE_PASSWORD`, `KIRIMINAJA_WEBHOOK_SECRET`, dan `TRUSTED_PROXIES` (IP proxy/Cloudflare, bukan `*`).
    - Jalankan `php artisan storage:migrate-private` sekali di server production.
    - Jalankan `php artisan security:check-production` dan pastikan seluruh 11 pengecekan berstatus **PASS**.

---

## P2 — Future-Proof & Pemeliharaan Dependencies

- [ ] **Evaluasi migrasi library legacy jangka panjang**:
  - Evaluasi migrasi `tecnickcom/tcpdf` v6 -> TCPDF v7 / `tecnickcom/tc-lib-pdf`.
  - Evaluasi pengganti `html5-qrcode` (unmaintained) ke library aktif (`vue-qrcode-reader` / `zxing`).
- [ ] **Penyelarasan assertion Feature test lama dengan alur bisnis terbaru**:
  - Sesuaikan ekspektasi status/validasi pada `InvoiceIntegrationTest`, `ManualJournalIntegrationTest`, `ExpenseIntegrationTest`, serta hapus/sesuaikan test boilerplate Breeze `tests/Feature/Auth/*`.
