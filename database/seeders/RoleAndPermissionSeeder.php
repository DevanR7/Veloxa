<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Bersihkan cache permission bawaan Spatie
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // =====================================================================
        // 2. DAFTAR PERMISSION (GRANULAR & INDEPENDEN 100%)
        // =====================================================================
        $permissions = [
            // --- Dashboard Metrik Khusus ---
            'view-dashboard',             
            'view-dashboard-finance',  
            'view-dashboard-sales',
            'view-dashboard-invoices',
            'view-dashboard-purchases',
            'view-dashboard-inventory',   

            // --- Master Data ---
            'view-brands', 'create-brands', 'edit-brands', 'delete-brands',
            'view-products', 'create-products', 'edit-products', 'delete-products',
            'view-product-reviews', 'create-product-reviews', 'edit-product-reviews', 'delete-product-reviews',
            'view-categories', 'create-categories', 'edit-categories', 'delete-categories',
            'view-units', 'create-units', 'edit-units', 'delete-units',
            'view-clients', 'create-clients', 'edit-clients', 'delete-clients',
            'view-client-users', 'create-client-users', 'edit-client-users', 'delete-client-users',
            'view-suppliers', 'create-suppliers', 'edit-suppliers', 'delete-suppliers', 'restore-suppliers',

            // --- Sales & Logistics Module (Penjualan & Logistik) ---
            'view-sales-orders', 'create-sales-orders', 'edit-sales-orders', 'delete-sales-orders',
            'approve-sales-orders', 'reject-sales-orders',
            'view-client-orders', 'approve-client-orders', 'reject-client-orders',
            'view-order-change-requests', 'process-order-change-requests',
            'view-invoices', 'create-invoices', 'edit-invoices', 'delete-invoices', 'cancel-invoices', 'request-approval-invoices', 'post-invoices', 'cancel-approval-invoices',
            'view-invoice-returns', 'create-invoice-returns', 'update-invoice-returns', 'delete-invoice-returns', 'request-approval-invoice-returns', 'approve-invoice-returns', 'deny-invoice-returns',
            'view-invoice-adjustments', 'create-invoice-adjustments', 'delete-invoice-adjustments',
            'view-delivery-orders', 'create-delivery-orders', 'edit-delivery-orders', 'delete-delivery-orders', 'request-approval-delivery-orders', 'cancel-approval-delivery-orders', 'approve-delivery-orders', 'process-delivery-orders', 'cancel-delivery-orders',

            // --- Purchasing & Inventory Module (Pembelian & Gudang) ---
            'view-purchase-orders', 'create-purchase-orders', 'edit-purchase-orders', 'delete-purchase-orders', 'cancel-purchase-orders', 'receive-purchase-orders', 'pay-purchase-orders',
            'view-purchase-returns', 'create-purchase-returns', 'delete-purchase-returns',
            'view-purchase-adjustments', 'create-purchase-adjustments', 'delete-purchase-adjustments',
            'view-stock-opnames', 'create-stock-opnames', 'edit-stock-opnames', 'delete-stock-opnames', 'submit-stock-opnames', 'approve-stock-opnames', 'reject-stock-opnames', 'revert-stock-opnames', 'cancel-stock-opnames', 'reorganize-stock-opnames',
            'view-stock-transfers', 'create-stock-transfers', 'edit-stock-transfers', 'delete-stock-transfers', 'submit-stock-transfers', 'approve-stock-transfers', 'reject-stock-transfers', 'revert-stock-transfers', 'cancel-stock-transfers', 'process-stock-transfers', 'reorganize-stock-transfers',

            // --- Finance Module (Keuangan) ---
            'view-expenses', 'create-expenses', 'edit-expenses', 'delete-expenses',
            'view-loans', 'create-loans', 'edit-loans', 'delete-loans',
            'view-fixed-assets', 'create-fixed-assets', 'edit-fixed-assets', 'delete-fixed-assets',
            'view-bank-accounts', 'create-bank-accounts', 'edit-bank-accounts', 'delete-bank-accounts',
            'view-payment-methods', 'create-payment-methods', 'edit-payment-methods', 'delete-payment-methods',
            'view-shipping-providers', 'create-shipping-providers', 'edit-shipping-providers', 'delete-shipping-providers',
            'view-taxes', 'create-taxes', 'edit-taxes', 'delete-taxes',
            
            // --- Payments & Clearance (Pembayaran) ---
            'view-payment-clearance', 'process-payment-clearance',
            'view-bulk-payments', 'create-bulk-payments', 'process-bulk-payments', 'delete-bulk-payments',
            'create-single-payments', 'delete-single-payments',

            // --- Accounting Module (Akuntansi) ---
            'view-reports',
            'view-chart-of-accounts', 'create-chart-of-accounts', 'edit-chart-of-accounts', 'delete-chart-of-accounts',
            'view-manual-journals', 'create-manual-journals', 'edit-manual-journals', 'delete-manual-journals',
            'view-general-ledger', 
            'view-equity-transactions', 'create-equity-transactions', 'edit-equity-transactions', 'delete-equity-transactions',
            'view-bank-reconciliations', 'create-bank-reconciliations', 'process-bank-reconciliations', 'delete-bank-reconciliations', 'edit-bank-reconciliations',
            'view-closing-book', 'process-closing-book',
            'view-recurring-journals', 'create-recurring-journals', 'edit-recurring-journals', 'delete-recurring-journals',
            'view-budgets', 'create-budgets', 'edit-budgets', 'delete-budgets',
            'view-cost-centers', 'create-cost-centers', 'edit-cost-centers', 'delete-cost-centers',

            // --- Cabang & Transfer Internal ---
            'view-branches', 'create-branches', 'edit-branches', 'delete-branches',
            'view-internal-transfers', 'create-internal-transfers', 'edit-internal-transfers', 'delete-internal-transfers',

            // --- System & Core (Khusus Petinggi) ---
            'view-users', 'create-users', 'edit-users', 'delete-users',
            'view-roles', 'create-roles', 'edit-roles', 'delete-roles',
            'view-settings', 'edit-settings',
            'view-print-templates', 'create-print-templates', 'edit-print-templates', 'delete-print-templates',
            'view-currencies', 'manage-currencies',
            'view-company-gallery', 'manage-company-gallery',
            'view-announcements', 'create-announcements', 'edit-announcements', 'delete-announcements', 'manage-announcements',
            'view-audit-logs', 'manage-backups',
            'process-data-migration',

            // --- Human Resources (HR) & Payroll ---
            'view-departments', 'create-departments', 'edit-departments', 'delete-departments',
            'view-job-titles', 'create-job-titles', 'edit-job-titles', 'delete-job-titles',
            'view-employees', 'create-employees', 'edit-employees', 'delete-employees',
            'view-employee-contracts', 'create-employee-contracts', 'edit-employee-contracts', 'delete-employee-contracts',
            'view-payroll', 'create-payroll', 'edit-payroll', 'delete-payroll', 'generate-payroll', 'approve-payroll', 'pay-payroll', 'void-payroll',
            'view-reimbursements', 'create-reimbursements', 'edit-reimbursements', 'delete-reimbursements', 'approve-reimbursements', 'reject-reimbursements', 'pay-reimbursements', 'void-reimbursements',
            'view-leaves', 'create-leaves', 'edit-leaves', 'delete-leaves', 'approve-leaves', 'reject-leaves', 'cancel-leaves',
            'view-shifts', 'create-shifts', 'edit-shifts', 'delete-shifts',
            'view-overtime-requests', 'create-overtime-requests', 'approve-overtime-requests',

            // --- Presence / Presensi Module ---
            'view-presence-schedules', 'create-presence-schedules', 'edit-presence-schedules', 'delete-presence-schedules',
            'view-presence-sessions', 'create-presence-sessions', 'edit-presence-sessions', 'delete-presence-sessions',
            'view-presence-logs', 'create-presence-logs', 'edit-presence-logs', 'delete-presence-logs',
            'view-my-presences', 'create-my-presences',

            // --- Manufaktur (BOM & Produksi) ---
            'view-boms', 'create-boms', 'edit-boms', 'delete-boms', 'submit-boms', 'approve-boms', 'reject-boms', 'post-boms', 'void-boms',
            'view-production-orders', 'create-production-orders', 'edit-production-orders', 'delete-production-orders', 'submit-production-orders', 'approve-production-orders', 'reject-production-orders', 'post-production-orders', 'void-production-orders',

            // --- CRM & Projects ---
            'view-leads', 'create-leads', 'edit-leads', 'delete-leads', 'update-stage-leads', 'convert-leads',
            'view-projects', 'create-projects', 'edit-projects', 'delete-projects',
            'view-sales-commissions', 'mark-paid-sales-commissions',
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission]);
        }

        // =====================================================================
        // 3. SETUP ROLES BARU
        // =====================================================================
        $administrator = Role::updateOrCreate(['name' => 'administrator']);
        $executiveAdmin = Role::updateOrCreate(['name' => 'executive_admin']);
        $generalManager = Role::updateOrCreate(['name' => 'general_manager']);
        $operationsManager = Role::updateOrCreate(['name' => 'operations_manager']);
        $financeOperator = Role::updateOrCreate(['name' => 'finance_operator']);
        $posOperator = Role::updateOrCreate(['name' => 'pos_operator']);
        $salesExecutive = Role::updateOrCreate(['name' => 'sales_executive']);
        $branchManager = Role::updateOrCreate(['name' => 'branch_manager']);
        $branchAdmin = Role::updateOrCreate(['name' => 'branch_admin']);
        $branchCashier = Role::updateOrCreate(['name' => 'branch_cashier']);
        $branchSales = Role::updateOrCreate(['name' => 'branch_sales']);

        $allPermissions = Permission::pluck('name')->toArray();

        // =====================================================================
        // 4. DISTRIBUSI KEKUASAAN
        // =====================================================================

        // LEVEL 1: Support / Bypass & Global Manager
        $administrator->syncPermissions($allPermissions);
        $executiveAdmin->syncPermissions($allPermissions);
        $generalManager->syncPermissions($allPermissions);
        $operationsManager->syncPermissions($allPermissions);

        // LEVEL 2: Finance Operator (HQ)
        $financeOperator->syncPermissions([
            'view-dashboard', 'view-dashboard-finance', 'view-dashboard-invoices', 'view-dashboard-purchases',
            'view-expenses', 'create-expenses', 'edit-expenses',
            'view-bank-accounts', 'view-payment-methods',
            'view-bulk-payments', 'create-bulk-payments', 'process-bulk-payments',
            'view-payment-clearance', 'process-payment-clearance',
            'view-reports', 'view-chart-of-accounts', 'view-general-ledger',
            'view-my-presences', 'create-my-presences',
            'view-invoices', 'request-approval-invoices', 'post-invoices', 'cancel-approval-invoices',
        ]);

        // LEVEL 3: POS Operator (Kasir HQ) & Branch Cashier
        $posOperator->syncPermissions([
            'view-dashboard', 'view-dashboard-sales', 'view-dashboard-invoices',
            'view-brands', 'view-products', 'view-categories', 'view-units',
            'view-clients', 'create-clients',
            'view-sales-orders', 'create-sales-orders',
            'view-invoices', 'create-invoices', 'edit-invoices', 'request-approval-invoices', 'cancel-approval-invoices',
            'create-single-payments', 
            'view-my-presences', 'create-my-presences',
        ]);
        $branchCashier->syncPermissions($posOperator->permissions);

        // LEVEL 4: Sales Executive (HQ) & Branch Sales
        $salesExecutive->syncPermissions([
            'view-dashboard', 'view-dashboard-sales', 'view-dashboard-invoices',
            'view-brands', 'view-products', 'view-categories', 'view-units',
            'view-clients', 'create-clients', 'edit-clients',
            'view-sales-orders', 'create-sales-orders', 'edit-sales-orders',
            'view-invoices', 'create-invoices', 'edit-invoices', 'request-approval-invoices', 'cancel-approval-invoices',
            'view-my-presences', 'create-my-presences',
        ]);
        $branchSales->syncPermissions($salesExecutive->permissions);

        // LEVEL 5: Branch Manager (Sub-owner) & Branch Admin
        // FULL AUTHORITY FOR TESTING
        $branchManager->syncPermissions($allPermissions);
        $branchAdmin->syncPermissions($allPermissions);
    }
}
