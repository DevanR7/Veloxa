# Trois Dinamika Sentosa (TDS) ERP

Trois Dinamika Sentosa (TDS) ERP is a web-based Enterprise Resource Planning platform, B2B Client Portal, and public product catalog built with Laravel 12, Vue 3, and Inertia.js 2. The application centralizes double-entry financial accounting, sales and order-to-cash, procurement and multi-branch inventory, light manufacturing, CRM, and human resources with payroll in one codebase.

## Table of Contents

- [Architecture Overview](#architecture-overview)
- [Core Modules](#core-modules)
- [Tech Stack](#tech-stack)
- [Prerequisites](#prerequisites)
- [Installation and Local Setup](#installation-and-local-setup)
- [Environment Configuration](#environment-configuration)
- [Scheduled Tasks and Artisan Commands](#scheduled-tasks-and-artisan-commands)
- [Testing and Code Quality](#testing-and-code-quality)
- [Project Structure](#project-structure)
- [Security Considerations](#security-considerations)
- [License](#license)

## Architecture Overview

The application serves three isolated web surfaces from a single Laravel backend, configured in `bootstrap/app.php`, `routes/`, and `vite.config.js`:

| Surface | Route File | Frontend Entry | Auth Guard & Access |
| :--- | :--- | :--- | :--- |
| Public Web & Catalog | `routes/web.php` | Blade (`resources/views/web/`) | Public access for company profile, catalog (`/katalog`), and RFQ inquiries |
| Admin ERP Portal | `routes/admin.php`, `routes/admin-auth.php` | `resources/js/Admin/app.js` | `web` guard, Spatie RBAC, optional Google OAuth and OTP verification, isolated via `ADMIN_DOMAIN` or configured route prefix |
| B2B Client Portal | `routes/client.php` | `resources/js/Client/app.js` | `client` guard (`/client`), multi-company switcher, approval and lock checks, profile completion middleware |
| Webhook & API Endpoints | `routes/api.php` | JSON API | Sanctum user endpoint plus Midtrans and KiriminAja webhook callbacks |

Key architectural patterns implemented across the codebase:

- **Automated double-entry posting:** Operational transactions (invoices, invoice returns, adjustments, payments, expenses, payroll accruals, purchase orders, and asset depreciation) post balanced entries to the General Ledger through `AccountingService`.
- **Late numbering for audit integrity:** Draft documents receive temporary `DRAFT-*` or `PROFORMA-INV-*` identifiers and lock into sequential official document numbers only upon submission or approval using database locking.
- **Maker-Checker approval and period locking:** Financial workflows support multi-level approvals (`Approval`), direct posting permissions, soft/hard accounting period closing (`ClosingBookController`), and immutable audit logging (`AuditLog`, `DocumentCancellationLog`).
- **Multi-branch isolation and localization:** Branches isolate operational records and inventory stock, while `SetLocale` and `lang/` (`en.json`, `id.json`) support English and Indonesian interfaces.

## Core Modules

### Accounting and Finance (FICO)

- **Ledger and journals:** Chart of Accounts (`ChartOfAccount`), General Ledger (`GeneralLedger`), Manual Journals (`ManualJournal`), and Recurring Journals (`RecurringJournal`).
- **Treasury and controls:** Company Bank Accounts, Bank Reconciliation, Cost Centers, Budgets, Expenses, Equity Transactions, and Payment Clearance.
- **Fixed assets:** Asset register (`FixedAsset`) and monthly depreciation simulation and posting (`AssetDepreciationService`).
- **Tax and compliance:** Tax configuration, Indonesian e-Faktur range management and export (`EfakturRangeController`, `EfakturExportController`), and period-end book closing.
- **Financial reporting:** General Ledger reports, Financial Statements, and Aging Schedules (`resources/js/Admin/Pages/Reports/`).

### Sales, CRM, and Order-to-Cash (SD)

- **CRM pipeline:** Lead management Kanban board, lead stages, and activity logging (`resources/js/Admin/Pages/CRM/`).
- **Quotation to order flow:** Sales Quotations with reconciliation panels, B2B Client Orders, Order Change Requests, and Sales Orders with client credit limit checks.
- **Fulfillment and billing:** Delivery Orders, Proforma and Official Invoices, Invoice Adjustments, Credit Memo Returns, Client Ledgers, and Sales Targets and Commissions.
- **Payments:** Single and bulk invoice payments (`BulkInvoicePayment`) supporting bank transfer verification and Midtrans Snap integration (`MidtransGateway`).

### Procurement, Inventory, and Production (MM / PP)

- **Procurement:** Supplier directory, Supplier Ledgers, Purchase Orders (`PurchaseOrder`), PO Adjustments, Purchase Returns, and Bulk Purchase Payments.
- **Receiving and warehouse:** Goods Receipt Notes (`GoodsReceiptNote`), multi-branch `ProductStock`, Stock Transfers, Internal Transfers, Stock Opname with stock freeze middleware (`CheckStockFreeze`), Stock Cards, and Product History reports.
- **Catalog and logistics:** Products with multi-image galleries, categories, brands, units, barcode printing (`milon/barcode`), product/order reviews, and shipping calculation/tracking via `ShippingGatewayFactory` (`KiriminAjaGateway` and `ManualShippingGateway`).
- **Production and projects:** Bill of Materials (`BillOfMaterial`), Production Orders (`ProductionOrder`), and Project Material Usages (`Project`, `ProjectMaterialUsage`).

### Human Resources and Payroll (HR)

- **Organization structure:** Branches, hierarchical Departments, Job Titles, Employee directory, and Employee Contracts with automated expiration checks.
- **Attendance and time off:** Shifts, Presence Schedules, Presence Sessions, Presence Logs, employee self-service `MyPresence`, Leave Types, Leave Balances, Leave Requests, and Overtime Requests.
- **Compensation and claims:** Reimbursements with attachments, Employee Loans and Loan Payments, Payroll Components, and monthly Payroll runs (`PayrollService`).

### Platform Services and Client Portal

- **Self-service client portal:** Multi-company account switching, order drafting and change requests, quotation review, invoice history, single/bulk payment submission, announcements, and client activity logs.
- **Real-time messaging:** Admin-to-client chat threads (`ChatThread`, `ChatMessage`) and payment status broadcasts over Ably or Pusher (`laravel-echo`).
- **Document templates and exports:** Configurable print templates (`PrintTemplate`) covering paper margins, header kop, table columns, signers, and company stamps, alongside PDF (`tecnickcom/tcpdf`) and Excel (`maatwebsite/excel`) exports.
- **Data migration and backups:** Spreadsheet template exports and import tooling (`DataMigrationController`) plus scheduled application and database backups (`spatie/laravel-backup`).

## Tech Stack

| Layer | Technologies |
| :--- | :--- |
| Backend | PHP `^8.2`, Laravel `^12.0`, Laravel Sanctum `^4.0`, Laravel Socialite `^5.27`, Spatie Permission `^7.4`, Spatie Backup `^10.3` |
| Frontend | Vue `^3.4`, Inertia.js `^2.0`, PrimeVue `^4.5`, Tailwind CSS `^3.2` / `@tailwindcss/vite`, Pinia `^3.0`, Vite `^7.0`, Ziggy `^2.0` |
| Visualization & Utilities | ECharts `^6.0` (`vue-echarts`), Lucide Vue Next, PrimeIcons, CropperJS, html5-qrcode, Day.js, Lodash |
| Documents & Media | `tecnickcom/tcpdf`, `maatwebsite/excel`, `milon/barcode`, `intervention/image-laravel` |
| Integrations | Midtrans (`midtrans/midtrans-php`), KiriminAja API, Ably (`ably/ably-php`, `ably`), Pusher (`pusher-js`), AWS S3 / Cloudflare R2 (`league/flysystem-aws-s3-v3`) |
| Testing & Tooling | Pest PHP `^4.7`, `pest-plugin-laravel`, Laravel Pint `^1.24`, Laravel Pail, Laravel Sail |

## Prerequisites

- PHP `^8.2` with required extensions (`pdo`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd` or `imagick`, `zip`)
- Composer 2.x
- Node.js (LTS) and npm
- Database engine: SQLite (default in `.env.example`), MySQL/MariaDB, or PostgreSQL

## Installation and Local Setup

### Automated setup

`composer.json` provides a `setup` script that installs backend and frontend dependencies, initializes `.env`, generates the application key, runs database migrations, and builds frontend assets:

```bash
git clone <repository-url>
cd Trois-Dinamika-Sentosa
composer run setup
```

### Manual setup

1. Install PHP and Node dependencies:

```bash
composer install
npm install
```

2. Create the environment file and generate an application key:

```bash
cp .env.example .env
php artisan key:generate
```

3. Configure your database connection in `.env`, then run migrations and link storage:

```bash
php artisan migrate
php artisan storage:link
```

4. Populate baseline master data (roles, permissions, branches, departments, chart of accounts, taxes, payment methods, and print templates):

```bash
php artisan db:seed
```

5. Create an Executive Admin account interactively without storing credentials in source files:

```bash
php artisan app:create-admin
```

6. Build production assets or start all development watchers (`serve`, `queue:listen`, `pail`, and `vite`) in one command:

```bash
# Development (runs PHP server, queue listener, log tail, and Vite concurrently)
composer run dev

# Production asset build
npm run build
```

## Environment Configuration

Copy `.env.example` to `.env` and set values for the integrations you enable. Never commit `.env` or real secrets to version control.

| Group | Variables | Purpose |
| :--- | :--- | :--- |
| Application & Routing | `APP_NAME`, `APP_ENV`, `APP_KEY`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE`, `APP_LOCALE`, `ADMIN_DOMAIN`, `CLIENT_DOMAIN`, `ALLOW_ADMIN_REGISTRATION` | Core app behavior, domain-based portal routing, registration toggle, and `Asia/Jakarta` default timezone |
| Database & Queues | `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, `CACHE_STORE` | Persistence, session storage, background jobs, and cache backend |
| Object Storage | `FILESYSTEM_DISK`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `CLOUDFLARE_R2_ACCESS_KEY_ID`, `CLOUDFLARE_R2_SECRET_ACCESS_KEY`, `CLOUDFLARE_R2_BUCKET`, `CLOUDFLARE_R2_ENDPOINT`, `CLOUDFLARE_R2_URL` | Local `public` storage, AWS S3, or Cloudflare R2 (`FILESYSTEM_DISK=r2`) |
| Real-Time Broadcasting | `BROADCAST_CONNECTION`, `ABLY_KEY`, `VITE_ABLY_KEY`, `PUSHER_APP_ID`, `PUSHER_APP_KEY`, `PUSHER_APP_SECRET`, `PUSHER_APP_CLUSTER` | Live chat and payment notification broadcasting via Ably or Pusher |
| Payment Gateway | `MIDTRANS_MERCHANT_ID`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_IS_PRODUCTION` | Midtrans Snap checkout and webhook signature verification |
| Shipping Gateway | `KIRIMINAJA_API_TOKEN`, `KIRIMINAJA_PIN`, `KIRIMINAJA_MODE`, `KIRIMINAJA_BASE_URL` | KiriminAja shipping rates and tracking (`sandbox` or `production`) |
| OAuth, Security & Backups | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`, `GOOGLE_CLIENT_ID_CLIENT`, `GOOGLE_CLIENT_SECRET_CLIENT`, `GOOGLE_REDIRECT_URI_CLIENT`, `RECAPTCHA_SITE_KEY`, `RECAPTCHA_SECRET_KEY`, `BACKUP_ARCHIVE_PASSWORD` | Separate Google OAuth credentials for Admin and Client portals, reCAPTCHA verification, and encrypted backup archives |

## Scheduled Tasks and Artisan Commands

`routes/console.php` registers recurring operational jobs. Ensure the Laravel scheduler runs every minute on your server:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

| Command | Schedule | Description |
| :--- | :--- | :--- |
| `presence:generate-sessions` | Daily at `00:00` | Generates scheduled employee presence sessions |
| `presence:close-sessions` | Every 5 minutes | Closes expired or completed presence sessions |
| `contracts:check-expirations` | Daily at `00:00` | Evaluates expiring employee contracts |
| `app:sync-contract-statuses` | Daily at `00:00` | Synchronizes contract active/expired statuses |
| `dashboard:snapshot` | Daily at `01:00` | Builds daily analytical snapshots for the dashboard |
| `backup:clean` | Daily at `01:30` | Prunes old Spatie backup archives |
| `backup:run` | Daily at `02:00` | Runs scheduled database and file backups |

Additional operational commands available via `php artisan`:

- `php artisan app:create-admin` creates an Executive Admin user interactively.
- `php artisan journal:process-recurring` processes due recurring journals into draft journal logs.
- `php artisan asset:run-depreciation {period?}` generates monthly fixed asset depreciation simulations for a given `Y-m` period.

Run a queue worker in production to process emails, exports, and asynchronous jobs:

```bash
php artisan queue:work --tries=3
```

## Testing and Code Quality

The test suite uses Pest PHP (`tests/Feature/` and `tests/Unit/`) with `RefreshDatabase` configured in `tests/Pest.php` for feature tests:

```bash
# Run the full test suite (clears config cache first)
composer test

# Run tests directly via Artisan or Pest
php artisan test
./vendor/bin/pest

# Run a specific feature test
php artisan test tests/Feature/PayrollWorkflowTest.php
```

Code formatting follows Laravel Pint:

```bash
./vendor/bin/pint
```

## Project Structure

```text
.
├── app/
│   ├── Console/Commands/       # Scheduled & operational Artisan commands
│   ├── Contracts/              # Payment & shipping gateway interfaces
│   ├── Events/                 # Broadcast events (chat, payment updates)
│   ├── Exports/                # Excel export sheets & stock/template exports
│   ├── Helpers/                # Global helpers & SKU generator
│   ├── Http/
│   │   ├── Controllers/        # Admin, Api, Auth, Client, and Web controllers
│   │   ├── Middleware/         # Locale, Inertia, client approval/lock, stock freeze, money sanitizer
│   │   └── Requests/           # Form validation requests
│   ├── Models/                 # Eloquent domain models across Finance, Sales, HR, Inventory, CRM
│   └── Services/               # Accounting, Payroll, Inventory, PrintTemplate, Tax, Gateway services
├── config/                     # Framework and integration configs (Midtrans, KiriminAja, R2, etc.)
├── database/
│   ├── migrations/             # Schema definitions
│   └── seeders/                # Master data, RBAC, COA, and print template seeders
├── lang/                       # Localization files (en.json, id.json)
├── resources/
│   ├── js/
│   │   ├── Admin/              # Admin ERP Vue 3 + Inertia pages & components
│   │   ├── Client/             # B2B Client Portal Vue 3 + Inertia pages
│   │   ├── Components/         # Shared UI components
│   │   └── Composables/        # Reusable Vue composables (drafts, translations)
│   └── views/                  # Blade layouts, public web pages, print views, emails, error pages
├── routes/                     # web.php, admin.php, admin-auth.php, client.php, api.php, console.php
└── tests/                      # Pest Feature and Unit tests
```

## Security Considerations

- **Access isolation:** Keep `APP_DEBUG=false` and `ALLOW_ADMIN_REGISTRATION=false` in production, and configure dedicated `ADMIN_DOMAIN` and `CLIENT_DOMAIN` hostnames where applicable.
- **Credential hygiene:** Do not commit `.env`, service account keys, Midtrans server keys, KiriminAja tokens/PINs, OAuth client secrets, or database dumps.
- **Encrypted backups:** Set `BACKUP_ARCHIVE_PASSWORD` when enabling `spatie/laravel-backup` in production environments.
- **Admin route configuration:** Manage the Admin Portal URL prefix or subdomain via `bootstrap/app.php` and environment variables rather than hardcoding internal administrative paths in public documentation.

## License

This project uses the MIT license declared in `composer.json`. Review internal repository ownership terms before redistributing proprietary business modules.
