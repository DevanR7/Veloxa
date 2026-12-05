# Security Hardening & Upgrade Progress Tracker

Dokumen ini mencatat daftar pekerjaan keamanan, konfigurasi, dan pemeliharaan yang **belum selesai**.
Aturan pemeliharaan: **setiap item yang sudah selesai diperbaiki wajib dihapus dari daftar ini** agar dokumen selalu mencerminkan pekerjaan tersisa secara akurat.

---

## P0 — Prioritas Kritis & Tinggi (Keamanan & Kebocoran Data)

- [ ] **Hapus `dd()` di `InvoiceController`**: Hapus `dd('STORE ERROR: ...')` (baris 515) dan `dd('CONFIRM ERROR: ...')` (baris 1139) di `app/Http/Controllers/Admin/InvoiceController.php`, ganti dengan `DB::rollBack()`, `Log::error(...)`, dan redirect dengan pesan error aman.
- [ ] **Hapus / amankan route debug publik**:
  - Hapus atau batasi `GET /setup-storage` (`Artisan::call('storage:link')`) di `routes/web.php:47-50`.
  - Batasi `/error-preview/{code}` dan `/inertia-error-preview/{code}` di `routes/web.php:55-77` agar hanya aktif di `local` (atau hapus).
  - Pindahkan `/velx/playground` di `routes/admin.php:122-124` ke dalam middleware `auth` (atau hapus jika tidak dipakai).
- [ ] **Tambahkan verifikasi autentikasi / signature pada Webhook KiriminAja**: Validasi signature/secret token pada `POST /api/kiriminaja/callback` di `app/Http/Controllers/Api/KiriminAjaCallbackController.php` dan hentikan kebocoran `$e->getMessage()` pada response 500 (baris 162).
- [ ] **Perketat verifikasi signature & error handling Midtrans**: Ganti perbandingan `!==` menjadi `hash_equals()` di `app/Http/Controllers/Admin/MidtransController.php:51`, dan jangan kembalikan `$e->getMessage()` mentah ke client JSON (baris 149 & 239).
- [ ] **Pindahkan dokumen sensitif keluar dari disk `public` (`public/storage/`)**: Migrasikan file privat (`contracts`, `payment_proofs`, `reimbursements`, `expenses`, `chat_attachments`, `employees/photos`) ke disk `local` (`storage/app/private`) dan sajikan lewat route controller terotorisasi; ubah default `config/filesystems.php` dari `'public'` ke `'local'`.

---

## P1 — Prioritas Menengah (Hardening & Kebocoran Info)

- [ ] **Patch kerentanan NPM (`npm audit fix`)**: Ditemukan 7 kerentanan runtime NPM (`vue`/`@vue/server-renderer <=3.5.41` High XSS, `echarts <6.1.0` Moderate XSS, `postcss <=8.5.22`, `ws`, `nanoid`, `source-map-js`) yang dapat diperbaiki dengan `npm audit fix` + rebuild `npm run build`.
- [ ] **Perketat `$middleware->trustProxies(at: '*')`**: Ubah di `bootstrap/app.php` agar hanya mempercayai IP reverse proxy / Cloudflare tertentu di production melalui variabel env (`TRUSTED_PROXIES`).
- [ ] **Audit & sanitasi pesan `$e->getMessage()` ke client**: Ganti controller yang mengembalikan `$e->getMessage()` mentah ke flash message / JSON dengan pesan ramah pengguna sambil menyimpan detail penuh ke `Log::error()`.
- [ ] **Hardening Backup & Validasi Path**:
  - Pastikan `BACKUP_ARCHIVE_PASSWORD` wajib terisi di `.env` production (karena `config/backup.php` mem-backup `base_path()` termasuk `.env`).
  - Sanitasi `$request->file_name` di `app/Http/Controllers/Admin/BackupController.php` (`download()` & `delete()`) menggunakan `basename()` dan validasi ekstensi `.zip`.
- [ ] **Pastikan konfigurasi `.env` Production aman**: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=warning`/`error`.
- [ ] **Tambahkan database testing terpisah (`tds_testing`) untuk Feature test**: Tambahkan `.env.testing` atau `<env name="DB_DATABASE" value="tds_testing"/>` di `phpunit.xml` dan jalankan seluruh `tests/Feature/*` dengan MySQL aktif (agar `RefreshDatabase` tidak pernah menyentuh database lokal `tds`).

---

## P2 — Future-Proof & Pemeliharaan Dependencies

- [ ] **Konversi Closure routes menjadi Controller** (`routes/web.php`, `routes/admin.php`) agar `php artisan route:cache` dan `php artisan optimize` dapat berjalan di production.
- [ ] **Evaluasi migrasi library legacy jangka panjang**:
  - Evaluasi migrasi `tecnickcom/tcpdf` v6 -> TCPDF v7 / `tecnickcom/tc-lib-pdf`.
  - Evaluasi pengganti `html5-qrcode` (unmaintained) ke library aktif (`vue-qrcode-reader` / `zxing`).
- [ ] **Integrasikan `composer audit` & `npm audit` di CI/CD**.
