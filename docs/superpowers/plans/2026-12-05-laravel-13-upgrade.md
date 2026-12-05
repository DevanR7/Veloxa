# Laravel 13 & Core Dependency Upgrade Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Safely upgrade Trois Dinamika Sentosa ERP from Laravel 12.58 to Laravel 13.x (with PHP 8.4.28+/8.5.13, `maatwebsite/excel ^4.0` / PhpSpreadsheet v5, and hardened configuration) while keeping all ERP workflows and tests green.

**Architecture:** Prepare breaking-change touchpoints (`app/Exports`, `app/Imports`, `config/cache.php`, `bootstrap/app.php`) behind a green baseline test suite first, then bump Composer constraints atomically to Laravel 13 + Laravel-Excel 4, verify real spreadsheet generation and cache/CSRF behavior with dedicated Pest tests, and validate production caching (`config:cache`, `route:cache`, `npm run build`).

**Tech Stack:** PHP 8.4.28+ / 8.5.13, Laravel 13, Inertia.js v2 + Vue 3.5 + Vite 7, Spatie Permission v7, Spatie Backup v10, Laravel-Excel v4 (PhpSpreadsheet v5), Pest v4 (PHPUnit v12).

**Spec:** Derived from project dependency & security audit on 2026-12-05 (Laravel 12 security EOL: 2027-02-24; PHP 8.2 EOL: 2026-12-31; PHP 8.4.22 & PhpSpreadsheet 1.30.4 CVE remediation).

## Global Constraints

- Target PHP runtime: **PHP `8.4.28+`** (minimum patched) or **PHP `8.5.13+`** (recommended future-proof target). Do NOT target PHP 8.6 yet.
- `composer.json` PHP constraint: `"php": "^8.4"` (use `"^8.3"` only if a production server is locked to PHP 8.3).
- Target framework & core bumps: `laravel/framework: ^13.0`, `laravel/tinker: ^3.0`, `maatwebsite/excel: ^4.0`, `league/flysystem-aws-s3-v3: ^3.0`, `tecnickcom/tcpdf: ^6.11`.
- Zero regressions across existing Pest test suite (`tests/Feature/*`, `tests/Unit/*`) and Vite production build (`npm run build`).
- Never run destructive DB migrations or alter existing production table schemas as part of the framework upgrade.
- Prefix CLI commands with `rtk` in agent shells per `.agents/AGENTS.md` where applicable.

## Review Focus

1. **Cache object deserialization (`__PHP_Incomplete_Class`)**: Enabling Laravel 13's `'serializable_classes' => false` in `config/cache.php` can crash any code or package caching PHP objects/Eloquent models (including Spatie Permission or settings cache). Pinned in Task 4.
2. **Real `.xlsx` rendering under PhpSpreadsheet v5**: Existing `DataMigrationTest` uses `Excel::fake()`, which never executes `styles()`, `array()`, or PhpSpreadsheet writers — styling or marker-interface breakages in Laravel-Excel v4 would otherwise slip to production. Pinned in Task 2 & re-run in Task 3.
3. **Laravel 13 `PreventRequestForgery` (`Sec-Fetch-Site`) & webhooks**: Renamed CSRF middleware with stricter origin checks must still allow external POST webhooks (`api/midtrans/callback`, `api/kiriminaja/callback`) while protecting Admin/Client POST endpoints. Pinned in Task 4.
4. **Production `php artisan config:cache` breaking domain routing**: `bootstrap/app.php` and `routes/web.php` currently read `env('ADMIN_DOMAIN')` / `env('CLIENT_DOMAIN')` directly, which silently returns `null` when config is cached. Fixed & pinned in Task 4 & Task 5.
5. **Composer SSL / PHP runtime mismatch on local Windows or CI**: Local PHP is `8.4.22` (vulnerable to Nov 2026 CVEs) and Composer reported a local issuer CA error in sandbox; runtime upgrade and network-enabled `composer update` + `composer audit` must succeed cleanly before merging. Pinned in Task 1 & Task 3.

---

### Task 1: Baseline Verification & Isolated Upgrade Branch

**Files:**
- Modify: none (branch creation and baseline checks only)

**Interfaces:**
- Consumes: existing working tree and test suite
- Produces: clean git branch `upgrade/laravel-13`, verified PHP runtime (`>=8.4.28` or `>=8.5.13`), recorded baseline test/build status

- [ ] **Step 1: Verify clean git state and create upgrade branch**

Run: `git status --short` and `git checkout -b upgrade/laravel-13`
Expected: Clean working tree (or stash unrelated changes first) on new branch `upgrade/laravel-13`.

- [ ] **Step 2: Verify local & target server PHP runtime version**

Run: `php -v`
Expected: PHP `8.4.28+` or `8.5.13+`. If local PHP is still `8.4.22`, upgrade the PHP binary first (Laragon / Flyenv / `C:\php`) before proceeding to production deployment, and verify required extensions (`pdo_mysql`, `mbstring`, `openssl`, `gd`, `zip`, `xml`, `curl`, `bcmath`, `intl`) via `php -m`.

- [ ] **Step 3: Run baseline test suite and frontend build**

Run: `php artisan test` and `npm run build`
Expected: Record exact baseline count of passing/failing tests and confirm `vite build` exits with code 0. Fix or document any pre-existing failures before upgrading so upgrade regressions are unambiguous.

---

### Task 2: Prepare Laravel-Excel Exports & Imports for v4 Strict Typing

**Files:**
- Modify: `app/Exports/StockCardExport.php:156`
- Modify: `app/Exports/StockOpnameWorksheetExport.php:128-215`
- Modify: `app/Exports/Sheets/BranchInfoSheet.php:1-15`
- Modify: `app/Exports/Sheets/ClientDataSheet.php:1-30`
- Modify: `app/Exports/TemplateProductExport.php:1-27`
- Modify: `app/Imports/ClientImport.php:1-20`
- Modify: `app/Imports/ProductImport.php:1-25`
- Create: `tests/Feature/ExcelExportImportCompatibilityTest.php`

**Interfaces:**
- Consumes: `Maatwebsite\Excel\Concerns\{FromArray, FromCollection, WithStyles, ToModel}`, `Illuminate\Support\Collection`, `Illuminate\Database\Eloquent\Model`
- Produces: v4-compliant Export/Import classes whose strict return types work on both Laravel-Excel 3.1 (pre-bump) and 4.0 (post-bump)

- [ ] **Step 1: Write real (non-faked) Excel export & import compatibility tests**

Create `tests/Feature/ExcelExportImportCompatibilityTest.php` covering:
1. `Excel::raw(new TemplateProductExport(), \Maatwebsite\Excel\Excel::XLSX)` returns non-empty binary string starting with `PK` (valid ZIP/XLSX).
2. `Excel::raw(new TemplateClientExport(), \Maatwebsite\Excel\Excel::XLSX)` returns non-empty valid XLSX (exercising `WithMultipleSheets`, `ClientDataSheet`, and `BranchInfoSheet::collection(): Collection`).
3. `Excel::raw(new StockCardExport(...), \Maatwebsite\Excel\Excel::XLSX)` returns non-empty valid XLSX (exercising `StockCardExport::styles(Worksheet $sheet): array`).
4. `Excel::raw(new StockOpnameWorksheetExport(...), \Maatwebsite\Excel\Excel::XLSX)` returns non-empty valid XLSX (exercising `StockOpnameWorksheetExport::styles(Worksheet $sheet): array` and Excel formulas).
5. Calling `(new ClientImport())->model(['client_name' => ''])` returns `null`, and valid row returns `App\Models\Client` instance (confirming `?Model` return type).
6. Calling `(new ProductImport())->model(['product_name' => ''])` returns `null`, and valid row returns `App\Models\Product` instance (confirming `?Model` return type).

- [ ] **Step 2: Run the new Excel test suite to establish baseline**

Run: `php artisan test tests/Feature/ExcelExportImportCompatibilityTest.php`
Expected: PASS on current 3.1 (confirming test setup is valid before refactoring signatures).

- [ ] **Step 3: Update Export & Import signatures for Laravel-Excel 4.0 strict typing**

Apply exact signature updates:
1. `app/Exports/StockCardExport.php`: change `public function styles(Worksheet $sheet)` to `public function styles(Worksheet $sheet): array`.
2. `app/Exports/StockOpnameWorksheetExport.php`: change `public function styles(Worksheet $sheet)` to `public function styles(Worksheet $sheet): array` and add `return [];` at the end of `styles()`.
3. `app/Exports/Sheets/BranchInfoSheet.php`: import `Illuminate\Support\Collection` and change `public function collection()` to `public function collection(): Collection`.
4. `app/Exports/Sheets/ClientDataSheet.php`: implement `Maatwebsite\Excel\Concerns\FromArray` and add `public function array(): array { return []; }` so it satisfies the v4 `Export` marker interface inside `WithMultipleSheets`.
5. `app/Exports/TemplateProductExport.php`: implement `Maatwebsite\Excel\Concerns\FromArray` and add `public function array(): array { return []; }` so it satisfies the v4 `Export` marker interface.
6. `app/Imports/ClientImport.php`: import `Illuminate\Database\Eloquent\Model` and change `public function model(array $row)` to `public function model(array $row): ?Model`.
7. `app/Imports/ProductImport.php`: import `Illuminate\Database\Eloquent\Model` and change `public function model(array $row)` to `public function model(array $row): ?Model`.

- [ ] **Step 4: Run Excel and DataMigration tests**

Run: `php artisan test tests/Feature/ExcelExportImportCompatibilityTest.php tests/Feature/DataMigrationTest.php`
Expected: All tests PASS with 0 warnings.

- [ ] **Step 5: Commit**

```bash
git add app/Exports app/Imports tests/Feature/ExcelExportImportCompatibilityTest.php
git commit -m "chore: align Excel exports and imports with Laravel-Excel v4 strict types"
```

---

### Task 3: Upgrade Composer Dependencies to Laravel 13 & Laravel-Excel v4

**Files:**
- Modify: `composer.json:9-37`
- Modify: `composer.lock` (generated by Composer)

**Interfaces:**
- Consumes: Task 2 strict-typed Exports/Imports, PHP 8.4+/8.5 runtime
- Produces: Laravel 13.x runtime, `laravel/tinker ^3.0`, `maatwebsite/excel ^4.0` (`phpoffice/phpspreadsheet ^5.11`), unpinned `league/flysystem-aws-s3-v3 ^3.0` and `tecnickcom/tcpdf ^6.11`

- [ ] **Step 1: Update dependency constraints in `composer.json`**

Update these exact keys in `composer.json`:
- `"php": "^8.4"` *(or `"^8.3"` if a production host still runs PHP 8.3)*
- `"laravel/framework": "^13.0"`
- `"laravel/tinker": "^3.0"`
- `"maatwebsite/excel": "^4.0"`
- `"league/flysystem-aws-s3-v3": "^3.0"` *(was exact `"3.0"`)*
- `"tecnickcom/tcpdf": "^6.11"` *(was exact `"6.11"`)*

Verify compatibility of remaining direct packages during resolution (`inertiajs/inertia-laravel ^2.0`, `intervention/image-laravel ^4.0`, `laravel/sanctum ^4.0`, `laravel/socialite ^5.27`, `milon/barcode ^13.1`, `spatie/laravel-backup ^10.3`, `spatie/laravel-permission ^7.4`, `tightenco/ziggy ^2.0`, `barryvdh/laravel-ide-helper ^3.7`, `laravel/breeze ^2.4`, `nunomaduro/collision ^8.6`, `pestphp/pest ^4.7`, `pestphp/pest-plugin-laravel ^4.1`). If `laravel/breeze` or `barryvdh/laravel-ide-helper` blocks resolution, check their latest Laravel 13 compatible constraint or remove unused `laravel/breeze` from `require-dev`.

- [ ] **Step 2: Run Composer upgrade and clear compiled caches**

Run (outside sandbox / with network & valid CA bundle):
```powershell
composer update -W --no-interaction
php artisan optimize:clear
php artisan --version
```
Expected: Composer resolves cleanly without conflicts; `php artisan --version` prints `Laravel Framework 13.x.x`.

- [ ] **Step 3: Audit Composer packages for vulnerabilities**

Run: `composer audit`
Expected: `No security vulnerability advisories found.` Confirm `phpoffice/phpspreadsheet` is `>= 5.10.0` (resolving `CVE-2026-34084`, `CVE-2026-40902`, `CVE-2026-108358`).

- [ ] **Step 4: Run Excel compatibility test and full Pest test suite**

Run:
```powershell
php artisan test tests/Feature/ExcelExportImportCompatibilityTest.php
php artisan test
```
Expected: All Excel tests pass under PhpSpreadsheet v5 (confirming zero styling/formula regressions) and full test suite matches or exceeds Task 1 baseline. If any PhpSpreadsheet v5 style/method deprecation surfaces in `StockCardExport` or `StockOpnameWorksheetExport`, fix inline and re-run.

- [ ] **Step 5: Commit**

```bash
git add composer.json composer.lock
git commit -m "chore: upgrade framework to Laravel 13 and Laravel-Excel v4"
```

---

### Task 4: Laravel 13 Config Hardening, Middleware Cleanup & Domain Config Fix

**Files:**
- Modify: `config/cache.php:105-117`
- Modify: `config/app.php:55-60`
- Modify: `bootstrap/app.php:26-63,97-147,177-210`
- Modify: `routes/web.php:10-27`
- Create: `tests/Feature/Laravel13UpgradeVerificationTest.php`

**Interfaces:**
- Consumes: Laravel 13 `PreventRequestForgery` middleware, `config/cache.php` `serializable_classes` option, `config('app.admin_domain')` and `config('app.client_domain')`
- Produces: hardened cache deserialization, clean `web` middleware stack without duplicate cookie middleware, `config:cache`-safe domain routing, and automated regression tests

- [ ] **Step 1: Write failing/verification tests in `tests/Feature/Laravel13UpgradeVerificationTest.php`**

Add tests asserting:
1. `config('cache.serializable_classes')` is `false`.
2. Spatie Permission cache (`app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions()` followed by `$user->getAllPermissions()`) succeeds twice (cache miss + cache hit) with `serializable_classes => false` and throws no incomplete-class errors.
3. `Setting::getAllSettings()` cache miss + cache hit returns an array cleanly with `serializable_classes => false`.
4. `config('app.admin_domain')` and `config('app.client_domain')` keys exist in `config/app.php` (not `env()` in routes/bootstrap).
5. External webhook endpoints (`POST /api/midtrans/callback`, `POST /api/kiriminaja/callback`) are NOT rejected with HTTP 419 under Laravel 13 `PreventRequestForgery`, whereas an unauthenticated/tokenless state-changing `POST` to a protected web route fails with 419/302.

- [ ] **Step 2: Run the new verification test to observe expected failures before config edits**

Run: `php artisan test tests/Feature/Laravel13UpgradeVerificationTest.php`
Expected: FAIL on `config('cache.serializable_classes') === false` and missing `config('app.admin_domain')`.

- [ ] **Step 3: Apply Laravel 13 config & bootstrap updates**

1. `config/cache.php`: add `'serializable_classes' => false,` at the bottom of the returned array (matching Laravel 13 default security hardening).
2. `config/app.php`: add:
   ```php
   'admin_domain' => env('ADMIN_DOMAIN'),
   'client_domain' => env('CLIENT_DOMAIN'),
   ```
3. `bootstrap/app.php`:
   - Replace all `env('ADMIN_DOMAIN')` / `env('CLIENT_DOMAIN')` calls (lines 27–28, 99–100, 135–136, 179, 202) with `config('app.admin_domain')` / `config('app.client_domain')` (note: inside `withRouting(then: ...)` `config()` is already loaded).
   - Remove the redundant `\Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class` and `\Illuminate\Cookie\Middleware\EncryptCookies::class` appended at the end of `$middleware->web(append: [...])` (lines 56–57), since Laravel's `web` middleware group already registers them in the correct order at the start of the pipeline.
4. `routes/web.php`: replace `env('ADMIN_DOMAIN')` and `env('CLIENT_DOMAIN')` (lines 10–11) with `config('app.admin_domain')` and `config('app.client_domain')`.

- [ ] **Step 4: Run verification tests and full suite**

Run:
```powershell
php artisan test tests/Feature/Laravel13UpgradeVerificationTest.php
php artisan test
```
Expected: All tests PASS.

- [ ] **Step 5: Commit**

```bash
git add config/cache.php config/app.php bootstrap/app.php routes/web.php tests/Feature/Laravel13UpgradeVerificationTest.php
git commit -m "chore: harden cache serialization and align bootstrap config for Laravel 13"
```

---

### Task 5: Production Cache, Frontend Build & Final End-to-End Verification

**Files:**
- Modify: `package.json:12` (optional cleanup: remove unused `@tailwindcss/vite` if staying on Tailwind v3; keep `package-lock.json` synced)

**Interfaces:**
- Consumes: completed Laravel 13 application from Tasks 2–4
- Produces: verified production-cached Laravel 13 build, clean `npm run build`, regenerated IDE helpers (local only, gitignored), and deployment checklist

- [ ] **Step 1: Verify production optimization commands (`config:cache`, `view:cache`, `route:list`)**

Run:
```powershell
php artisan config:cache
php artisan view:cache
php artisan route:list --except-vendor
php artisan optimize:clear
```
Expected: `config:cache`, `view:cache`, and `route:list` succeed with exit code 0 (zero `env()` breakage on domain routing, zero broken controller references). *(Note: `routes/web.php` and `routes/admin.php` currently contain Closure routes such as `/setup-storage`, `/error-preview`, `/velx/playground`, and `/`, so `php artisan route:cache` cannot run until those closures are removed or moved to controllers in the follow-up hardening pass.)*

- [ ] **Step 2: Clean up duplicate Tailwind v4 Vite plugin (optional, recommended)**

Verify `vite.config.js` does not import `@tailwindcss/vite`, then run:
```powershell
npm uninstall @tailwindcss/vite
npm audit
npm run build
```
Expected: `npm run build` compiles all 4 entry points (`Admin/app.js`, `Client/app.js`, `web/app.css`, `web/app.js`) with exit code 0.

- [ ] **Step 3: Smoke-test critical runtime flows & full test suite**

Run:
```powershell
php artisan test
```
Manually verify in browser (local dev server):
1. Admin login (`/velx/login`) + dashboard load + Inertia navigation + sidebar badges.
2. Client login (`/client/login`) + switch active client + invoice list.
3. Download Excel template (`/velx/system/data-migration/template/products` & `clients`) and Stock Card Excel export.
4. Generate a TCPDF PDF (Invoice / Payroll slip) to confirm `tecnickcom/tcpdf ^6.11` renders identically.
5. Trigger a queue job or check `php artisan schedule:list` for zero deprecation/signature errors.

- [ ] **Step 4: Commit final cleanup & document deployment order**

```bash
git add package.json package-lock.json
git commit -m "chore: remove unused @tailwindcss/vite and verify Laravel 13 build"
```

**Production Deployment Order (when merging `upgrade/laravel-13`):**
1. Upgrade production PHP-FPM & CLI to **PHP `8.4.28+` or `8.5.13+`** first.
2. Put app in maintenance mode (`php artisan down`).
3. Deploy code, run `composer install --no-dev --optimize-autoloader` and `npm ci && npm run build`.
4. Clear & warm caches (`php artisan optimize:clear && php artisan config:cache && php artisan view:cache && php artisan event:cache`) and restart queue workers (`php artisan queue:restart`). *(Use `php artisan optimize` only after Closure routes in `routes/web.php` and `routes/admin.php` are removed/converted to controllers.)*
5. Bring app up (`php artisan up`) and check `storage/logs/laravel.log` for errors.
6. Follow up immediately with the separate **Security Hardening Plan** (removing `dd()` in `InvoiceController`, securing `/setup-storage`, `/velx/playground`, KiriminAja webhook verification, and moving private uploads off the `public` disk).
