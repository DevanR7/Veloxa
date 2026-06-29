<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->string('code', 3)->primary(); // IDR, USD, EUR
            $table->string('name'); // Indonesian Rupiah, US Dollar
            $table->string('symbol', 10); // Rp, $
            $table->decimal('exchange_rate', 20, 6)->default(1.000000); // 1 USD = 15000 IDR (Base currency IDR = 1)
            $table->boolean('is_base')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Add currency code and exchange rate to Invoices
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('IDR')->after('discount_amount');
            $table->decimal('exchange_rate', 20, 6)->default(1.000000)->after('currency_code');
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        // Add currency code and exchange rate to Purchase Orders
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('IDR')->after('subtotal');
            $table->decimal('exchange_rate', 20, 6)->default(1.000000)->after('currency_code');
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });

        // Add currency code and exchange rate to Adjustments
        Schema::table('invoice_adjustments', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('IDR')->after('amount');
            $table->decimal('exchange_rate', 20, 6)->default(1.000000)->after('currency_code');
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });
        
        Schema::table('purchase_order_adjustments', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('IDR')->after('amount');
            $table->decimal('exchange_rate', 20, 6)->default(1.000000)->after('currency_code');
            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['currency_code']);
            $table->dropColumn(['currency_code', 'exchange_rate']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['currency_code']);
            $table->dropColumn(['currency_code', 'exchange_rate']);
        });

        Schema::table('invoice_adjustments', function (Blueprint $table) {
            $table->dropForeign(['currency_code']);
            $table->dropColumn(['currency_code', 'exchange_rate']);
        });

        Schema::table('purchase_order_adjustments', function (Blueprint $table) {
            $table->dropForeign(['currency_code']);
            $table->dropColumn(['currency_code', 'exchange_rate']);
        });

        Schema::dropIfExists('currencies');
    }
};
