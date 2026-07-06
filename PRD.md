# Veloxa - Product Requirements Document (PRD)

## 1. Product Overview
**Veloxa** is a unified Enterprise Resource Planning (ERP) and Management System designed to streamline core business operations. It integrates Finance, Human Resources, Sales, CRM, and Inventory into a single cohesive platform.

### Target Audience
- **Internal Staff (Admins/Managers):** Managing daily operations, financial tracking, HR, and inventory.
- **Clients (Customers):** Accessing a self-service portal to view orders, invoices, make payments, and receive announcements.

## 2. Core Modules & Features

### 2.1 Accounting & Finance Module
*The backbone of the ERP, handling all financial recording via a double-entry ledger system.*
- **Chart of Accounts (CoA):** Management of account codes, types, and financial structure.
- **General Ledger:** Automated tracking of all financial transactions across all modules.
- **Manual Journals:** Ability for accountants to post custom/adjusting journal entries.
- **Bank Reconciliation:** Matching company bank account statements with system records.
- **Fixed Assets & Depreciation:** Tracking asset lifecycles and calculating automated depreciation.
- **Cost Centers & Budgets:** Allocating and monitoring budgets per department.
- **Equity Management:** Tracking equity transactions and investments.

### 2.2 Sales & Invoicing Module
*Handles the order-to-cash cycle.*
- **Invoicing:** Generate invoices, handle adjustments, add additional costs, and process invoice returns.
- **Payments:** Process individual or bulk payments.
- **Payment Gateway:** Midtrans integration for automated online client payments (Payment Gateway Callbacks).
- **Client Orders:** Track orders placed by clients and handle Order Change Requests.

### 2.3 Human Resources (HR) Module
*Manages employee lifecycles and attendance.*
- **Employee Management:** Database of employee profiles, assigned to Departments and Job Titles.
- **Contracts:** Tracking employee contracts and employment durations.
- **Attendance (Presence):** Management of presence schedules, tracking presence sessions, and daily presence logs.
- **Loans:** Management of employee loans and automated/manual loan repayments.

### 2.4 CRM & Client Portal Module
*Manages external relationships and provides client self-service.*
- **Client Profiles:** Database of all clients and their associated data.
- **Client Ledger:** Tracking individual client balances, unbilled amounts, and payment history.
- **Announcements:** Broadcast messages targeted to specific clients or all clients.
- **Client Portal:** A dedicated secure area for clients to view their transaction history, download invoices, and make payments.

### 2.5 Inventory & Product Module
*Manages items sold or consumed by the company.*
- **Product Catalog:** Management of products, SKUs, and pricing.
- **Categorization:** Grouping products by Categories and Brands.

## 3. System-Wide Features & Security
- **Multi-Tenancy (Branching):** Data scoping by Branch or Company entity to allow multiple branches to use one system.
- **Audit Logging:** Every critical action (create, update, delete, restore) is logged tracking the User, Action, Subject, IP Address, and payload changes (before/after).
- **Document Numbering:** Auto-generation of unique, sequential document numbers (e.g., INV-2023-0001) for financial and operational records.
- **Role-Based Access Control (RBAC):** Granular permissions to ensure staff only access authorized modules.
- **Soft Deletes:** Critical records are never permanently deleted from the database to maintain referential data integrity.

## 4. Rencana Pengembangan (Future Roadmap)
*(Dapat diisi dengan rencana fitur selanjutnya)*
- Pengembangan modul *Payroll* (Penggajian) yang terintegrasi langsung dengan *Attendance* dan *General Ledger*.
- Pengembangan siklus *Purchasing* (Purchase Orders & Bills).
- *Advanced Analytics & Reporting* untuk Dashboard Eksekutif.
