<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Matikan Foreign Key Check secara Global
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Schema::disableForeignKeyConstraints();

        try {
            // 2. Kosongkan Tabel (Urutan: Anak -> Induk)
            $this->truncateTables();

            // 3. Panggil Seeder (Data Baru)
            $this->call([
                // A. System & Auth (Pondasi)
                RoleAndPermissionSeeder::class, 
                BranchSeeder::class,
                DepartmentSeeder::class,
                JobTitleSeeder::class,
                UserSeeder::class,
                EmployeeSeeder::class,
                
                // B. Master Data Akuntansi & Keuangan
                ChartOfAccountsSeeder::class,   
                // CurrencySeeder::class,
                SettingSeeder::class, // Setting butuh COA
                CompanyBankAccountSeeder::class, // Bank butuh COA
                PaymentMethodSeeder::class,
                ShippingProviderSeeder::class,
                TaxSeeder::class,
                //UnitSeeder::class,
                
                // C. Master Data Bisnis
                SupplierSeeder::class,
                ClientSeeder::class,
                LeadStageSeeder::class,
                //ProductSeeder::class,     
                //CategorySeeder::class,
                CostCenterSeeder::class,
                DisposalAccountsSeeder::class,
                PrintTemplateSeeder::class,
                
                // D. Data Transaksi Awal (Opsional - untuk demo)
                // PurchaseOrderSeeder::class,      
                // ClientOrderSeeder::class,
                // InvoiceSeeder::class, // Ini sekaligus buat item dan payment dummy
                // ClientOrderReviewSeeder::class,
                // OrderChangeRequestSeeder::class,
            ]);

        } finally {
            // 4. Hidupkan kembali Foreign Key Check (Wajib)
            Schema::enableForeignKeyConstraints();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }
    }

    private function truncateTables()
    {
        // List semua tabel yang perlu dikosongkan
        // Urutan: Tabel Anak (yang punya foreign key) -> Tabel Induk
        $tables = [
            // Level 4 (Paling Bawah - Detail Transaksi)
            'general_ledgers', 'manual_journal_entries', 
            'purchase_order_item_discounts', 'purchase_order_items', 'purchase_order_payments',
            'purchase_returns', 'purchase_return_items', 
            'stock_opname_items', 
            'invoice_items', 'invoice_tax', 'invoice_additional_costs', 'invoice_adjustments',
            'invoice_return_items', 
            'client_ledgers', 'supplier_ledgers', 
            'loan_payments', 'depreciations', 
            'order_items', 'order_change_request_items',
            'payment_gateway_callbacks', 'announcement_client',

            // Level 3 (Header Transaksi)
            'manual_journals', 'audit_logs',
            'stock_opnames', 
            'purchase_order_adjustments', 
            'payments', 'invoice_returns', 
            'expenses', 'loans', 
            'fixed_assets', 'equity_transactions', 'bank_reconciliations',
            'bulk_sales_payments', 'bulk_purchase_payments', 
            'order_change_requests', 
            
            // Level 2 (Transaksi Utama)
            'orders', 'purchase_orders', 'invoices',

            // Level 1 (Master Data)
            'products', 
            'categories', 'clients', 'suppliers', 'company_bank_accounts', 'payment_methods', 'shipping_providers',
            'taxes', 'units', 'currencies', 'announcements', 'print_templates',

            // Level 0 (System Core)
            'model_has_roles', 'model_has_permissions', 'role_has_permissions',
            'employee_contracts', 'employees', 'users', 'branches', 'departments', 'job_titles', 'roles', 'permissions', 'settings', 'chart_of_accounts',
            'po_counters', 'invoice_counters', 'client_order_counters', 
            'product_stocks', 'product_histories', 'purchase_return_counters', 'invoice_return_counters', 'bulk_payment_counters', 'sales_targets', 'dashboard_daily_snapshots'
        ];

        $isTesting = app()->runningUnitTests();

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                if ($isTesting) {
                    // Hindari TRUNCATE saat testing karena menyebabkan implicit commit di MySQL
                    // yang merusak transaksi RefreshDatabase (SAVEPOINT trans2 does not exist)
                    DB::table($table)->delete();
                } else {
                    DB::table($table)->truncate();
                }
            }
        }
    }
}
