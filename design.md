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

## UI/UX Design & Layout

### Concept: Modern ERP with a Classic Layout
The frontend design marries a **"Classic ERP Layout"** with **"Modern Aesthetics"**, ensuring familiarity for enterprise users while delivering a premium, highly responsive user experience.

#### Layout Structure (Classic)
- **Left Sidebar (Navigation):** A collapsible or fixed vertical sidebar containing all module links, categorized logically (Finance, HR, Inventory, etc.). Provides quick access to all areas of the system.
- **Top App Bar (Header):** Contains global search, breadcrumbs for navigation context, quick action buttons, notification bell, and the user profile dropdown.
- **Main Content Area:** A large working canvas where data tables, forms, and dashboards are displayed. Uses a clean, card-based layout to organize information.

#### Aesthetic & Styling (Simple, Modern & Lightweight)
- **Clean & Minimalist:** Fokus pada fungsionalitas dan keterbacaan data (data-density). Menggunakan *whitespace* yang cukup agar antarmuka tidak terasa sesak namun tetap informatif sebagai sebuah ERP.
- **Lightweight Performance:** Desain dioptimalkan agar ringan dimuat (*fast load times*) tanpa efek visual berlebihan yang dapat membebani *rendering* browser pada data yang besar.
- **Typography:** Memanfaatkan font yang bersih dan sangat mudah dibaca (seperti Figtree atau Inter) untuk menampilkan tabel dan angka dengan presisi.
- **Warna & Kontras:** Menggunakan skema warna yang *simple* (putih/abu-abu terang sebagai latar, dengan warna aksen yang profesional untuk *button* dan status).

#### Component Strategy
- **Custom Components:** Pengembangan UI akan secara maksimal memanfaatkan komponen yang telah Anda bangun dan terstruktur di dalam folder `resources/js/Components` (seperti komponen dalam folder `Card`, `Form`, `Navigation`, `UI`, dan `Dashboard`).
- **Konsistensi UI:** Dengan menggunakan komponen internal ini, kita memastikan setiap halaman memiliki tampilan yang seragam dan mempercepat proses *development* fitur-fitur baru tanpa harus bergantung sepenuhnya pada desain komponen bawaan pihak ketiga.

## Directory Structure Highlights
- `app/Models/` - Eloquent Models representing the database schema.
- `resources/js/` - Vue 3 frontend components, pages, layouts, and Pinia stores.
- `routes/` - Route definitions for web (Inertia), admin, and client portals.

## Design Principles
1. **Modularity:** Ensure clear boundaries between different domains (e.g., HR logic shouldn't bleed into Accounting logic).
2. **Reusability:** UI components should be highly reusable using PrimeVue and Tailwind CSS.
3. **Traceability:** Any critical financial or data change must be logged via the Audit Log system.
