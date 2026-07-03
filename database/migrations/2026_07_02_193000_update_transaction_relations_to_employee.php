<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Integrasi Modul Sales: Orders (ClientOrder)
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id_sales']);
            $table->dropColumn('user_id_sales');
            $table->foreignId('salesperson_employee_id')->nullable()->after('client_id')->constrained('employees')->nullOnDelete();
        });

        // 2. Integrasi Modul Sales: Invoices
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['user_id_sales']);
            $table->dropColumn('user_id_sales');
            $table->foreignId('salesperson_employee_id')->nullable()->after('client_id')->constrained('employees')->nullOnDelete();
        });

        // 3. Integrasi Modul Purchasing: Purchase Orders
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['requester_user_id']);
            $table->dropColumn('requester_user_id');
            $table->foreignId('requester_employee_id')->nullable()->after('supplier_id')->constrained('employees')->nullOnDelete();
        });

        // 4. Integrasi Modul Finance: Expenses
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            $table->foreignId('employee_id')->nullable()->after('amount')->constrained('employees')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropColumn('employee_id');
            $table->foreignId('user_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['requester_employee_id']);
            $table->dropColumn('requester_employee_id');
            $table->foreignId('requester_user_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['salesperson_employee_id']);
            $table->dropColumn('salesperson_employee_id');
            $table->foreignId('user_id_sales')->nullable()->constrained('users', 'user_id')->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['salesperson_employee_id']);
            $table->dropColumn('salesperson_employee_id');
            $table->foreignId('user_id_sales')->nullable()->constrained('users', 'user_id')->nullOnDelete();
        });
    }
};
