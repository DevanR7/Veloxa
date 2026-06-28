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
            'view-dashboard-financials',  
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
            'view-client-orders', 'approve-client-orders', 'reject-client-orders',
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
            'view-client-order-reviews',

            // --- System & Core (Khusus Petinggi) ---
            'view-users', 'create-users', 'edit-users', 'delete-users',
            'view-roles', 'create-roles', 'edit-roles', 'delete-roles',
            'view-settings', 'edit-settings',
            'view-currencies', 'manage-currencies',
            'view-company-gallery', 'manage-company-gallery',
            'view-announcements', 'create-announcements', 'edit-announcements', 'delete-announcements',
            'view-audit-logs',
            'process-data-migration',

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
        $superadmin   = Role::updateOrCreate(['name' => 'superadmin']); 
        $admin        = Role::updateOrCreate(['name' => 'admin']);      
        $adminKantor  = Role::updateOrCreate(['name' => 'admin_kantor']);    
        $sales        = Role::updateOrCreate(['name' => 'sales']);    

        $allPermissions = Permission::pluck('name')->toArray();

        // =====================================================================
        // 4. DISTRIBUSI KEKUASAAN
        // =====================================================================

        // LEVEL 1: Superadmin & Admin (Full Access Global)
        $superadmin->syncPermissions($allPermissions);
        $admin->syncPermissions($allPermissions);

        // LEVEL 2: Admin Kantor (Kasir, CS, dan Operasional Gudang Dasar)
        // Mereka bisa transaksi, tapi TIDAK BISA hapus data, ubah setting, atau lihat laporan Laba/Rugi.
        $adminKantor->syncPermissions([
            'view-dashboard', 'view-dashboard-inventory',
            'view-brands', 'view-products', 'view-categories', 'view-units',
            'view-clients', 'create-clients', 'edit-clients',
            'view-suppliers', 'create-suppliers', 'edit-suppliers',
            'view-client-orders', 'create-client-orders', 'edit-client-orders',
            'view-invoices', 'create-invoices', 'edit-invoices',
            'view-client-orders', 'approve-client-orders', 'reject-client-orders',
            'view-order-change-requests', 'process-order-change-requests',
            'view-purchase-orders', 'create-purchase-orders', 'edit-purchase-orders', 'receive-purchase-orders',
            'view-stock-opnames', 'create-stock-opnames',
            'view-stock-transfers', 'create-stock-transfers', 'process-stock-transfers',
            'view-invoice-returns', 'create-invoice-returns',
            'view-purchase-returns', 'create-purchase-returns',
            'view-invoice-adjustments', 'create-invoice-adjustments',
            'view-purchase-adjustments', 'create-purchase-adjustments',
            'view-expenses', 'create-expenses',
            'create-single-payments', // Untuk Menerima Uang Kasir
            
            // Presence
            'view-my-presences', 'create-my-presences',
        ]);

        // LEVEL 3: Sales (Khusus Operasional Penjualan di Lapangan/Toko)
        $sales->syncPermissions([
            'view-dashboard',
            'view-brands', 'view-products', 'view-categories', 'view-units',
            'view-clients', 'create-clients', 'edit-clients',
            'view-client-orders', 'create-client-orders', 'edit-client-orders',
            'view-invoices', 'create-invoices', 'edit-invoices',
            'view-client-orders', 'approve-client-orders', 'reject-client-orders',
            'view-invoice-returns', 'create-invoice-returns',
            
            // Presence
            'view-my-presences', 'create-my-presences',
        ]);
    }
}
