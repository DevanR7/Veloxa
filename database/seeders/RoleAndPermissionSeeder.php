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
            'view-categories', 'create-categories', 'edit-categories', 'delete-categories',
            'view-units', 'create-units', 'edit-units', 'delete-units',
            'view-clients', 'create-clients', 'edit-clients', 'delete-clients',
            'view-suppliers', 'create-suppliers', 'edit-suppliers', 'delete-suppliers',

            // --- Sales Module (Penjualan) ---
            'view-client-orders', 'create-client-orders', 'edit-client-orders', 'delete-client-orders',
            'approve-client-orders', 'reject-client-orders',
            'view-order-change-requests', 'process-order-change-requests',
            'view-invoices', 'create-invoices', 'edit-invoices', 'delete-invoices', 'cancel-invoices',
            'view-invoice-returns', 'create-invoice-returns', 'delete-invoice-returns',
            'view-invoice-adjustments', 'create-invoice-adjustments', 'delete-invoice-adjustments',

            // --- Purchasing & Inventory Module (Pembelian & Gudang) ---
            'view-purchase-orders', 'create-purchase-orders', 'edit-purchase-orders', 'delete-purchase-orders', 'cancel-purchase-orders', 'receive-purchase-orders',
            'view-purchase-returns', 'create-purchase-returns', 'delete-purchase-returns',
            'view-purchase-adjustments', 'create-purchase-adjustments', 'delete-purchase-adjustments',
            'view-stock-opnames', 'create-stock-opnames', 'delete-stock-opnames',
            'view-stock-transfers', 'create-stock-transfers', 'process-stock-transfers', 'delete-stock-transfers',

            // --- Finance Module (Keuangan) ---
            'view-expenses', 'create-expenses', 'edit-expenses', 'delete-expenses',
            'view-loans', 'create-loans', 'edit-loans', 'delete-loans',
            'view-fixed-assets', 'create-fixed-assets', 'edit-fixed-assets', 'delete-fixed-assets',
            'view-bank-accounts', 'create-bank-accounts', 'edit-bank-accounts', 'delete-bank-accounts',
            'view-payment-methods', 'create-payment-methods', 'edit-payment-methods', 'delete-payment-methods',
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
            'view-internal-transfers', 'create-internal-transfers', 'delete-internal-transfers',

            // --- System & Core (Khusus Petinggi) ---
            'view-users', 'create-users', 'edit-users', 'delete-users',
            'view-roles', 'create-roles', 'edit-roles', 'delete-roles',
            'view-settings', 'edit-settings',
            'view-currencies', 'manage-currencies',
            'view-company-gallery', 'manage-company-gallery',
            'view-announcements', 'create-announcements', 'edit-announcements', 'delete-announcements',
            'view-audit-logs',
            'process-data-migration',

            // --- Human Resources (HR) ---
            'view-departments', 'create-departments', 'edit-departments', 'delete-departments',
            'view-job-titles', 'create-job-titles', 'edit-job-titles', 'delete-job-titles',
            'view-employees', 'create-employees', 'edit-employees', 'delete-employees',
            'view-employee-contracts', 'create-employee-contracts', 'edit-employee-contracts', 'delete-employee-contracts',

            // --- Presence / Presensi Module ---
            'view-presence-schedules', 'create-presence-schedules', 'edit-presence-schedules', 'delete-presence-schedules',
            'view-presence-sessions', 'manage-presence-sessions',
            'view-presence-logs', 'manage-presence-logs',
            'view-my-presences', 'create-my-presences',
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
        ]);

        // LEVEL 3: POS Operator (Kasir HQ) & Branch Cashier
        $posOperator->syncPermissions([
            'view-dashboard', 'view-dashboard-sales', 'view-dashboard-invoices',
            'view-brands', 'view-products', 'view-categories', 'view-units',
            'view-clients', 'create-clients',
            'view-client-orders', 'create-client-orders',
            'view-invoices', 'create-invoices',
            'create-single-payments', 
            'view-my-presences', 'create-my-presences',
        ]);
        $branchCashier->syncPermissions($posOperator->permissions);

        // LEVEL 4: Sales Executive (HQ) & Branch Sales
        $salesExecutive->syncPermissions([
            'view-dashboard', 'view-dashboard-sales', 'view-dashboard-invoices',
            'view-brands', 'view-products', 'view-categories', 'view-units',
            'view-clients', 'create-clients', 'edit-clients',
            'view-client-orders', 'create-client-orders', 'edit-client-orders',
            'view-invoices', 'create-invoices', 'edit-invoices',
            'view-my-presences', 'create-my-presences',
        ]);
        $branchSales->syncPermissions($salesExecutive->permissions);

        // LEVEL 5: Branch Manager (Sub-owner) & Branch Admin
        $branchManager->syncPermissions([
            'view-dashboard', 'view-dashboard-finance', 'view-dashboard-sales', 'view-dashboard-invoices', 'view-dashboard-purchases', 'view-dashboard-inventory',
            'view-brands', 'view-products', 'view-categories', 'view-units',
            'view-clients', 'create-clients', 'edit-clients',
            'view-suppliers', 'create-suppliers',
            'view-client-orders', 'create-client-orders', 'edit-client-orders', 'approve-client-orders', 'reject-client-orders',
            'view-invoices', 'create-invoices', 'edit-invoices',
            'view-purchase-orders', 'create-purchase-orders', 'edit-purchase-orders', 'receive-purchase-orders',
            'view-stock-opnames', 'create-stock-opnames',
            'view-stock-transfers', 'create-stock-transfers', 'process-stock-transfers',
            'view-expenses', 'create-expenses',
            'create-single-payments',
            'view-my-presences', 'create-my-presences',
        ]);
        $branchAdmin->syncPermissions($branchManager->permissions);
    }
}
