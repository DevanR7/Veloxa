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
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'subtotal')) {
                $table->decimal('subtotal', 15, 2)->default(0)->after('notes');
            }
            if (!Schema::hasColumn('orders', 'discount_percentage')) {
                $table->decimal('discount_percentage', 5, 2)->default(0)->after('subtotal');
            }
            if (!Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 15, 2)->default(0)->after('discount_percentage');
            }
            if (!Schema::hasColumn('orders', 'apply_disc_fee')) {
                $table->boolean('apply_disc_fee')->default(false)->after('discount_amount');
            }
            if (!Schema::hasColumn('orders', 'disc_fee_percent')) {
                $table->decimal('disc_fee_percent', 5, 2)->nullable()->after('apply_disc_fee');
            }
            if (!Schema::hasColumn('orders', 'disc_fee_amount')) {
                $table->decimal('disc_fee_amount', 15, 2)->nullable()->after('disc_fee_percent');
            }
            if (!Schema::hasColumn('orders', 'apply_rounding_discount')) {
                $table->boolean('apply_rounding_discount')->default(false)->after('disc_fee_amount');
            }
            if (!Schema::hasColumn('orders', 'rounding_discount_amount')) {
                $table->decimal('rounding_discount_amount', 15, 2)->nullable()->after('apply_rounding_discount');
            }
            if (!Schema::hasColumn('orders', 'use_custom_dpp_factor')) {
                $table->boolean('use_custom_dpp_factor')->default(false)->after('rounding_discount_amount');
            }
            if (!Schema::hasColumn('orders', 'custom_dpp_factor')) {
                $table->decimal('custom_dpp_factor', 8, 4)->nullable()->after('use_custom_dpp_factor');
            }
            if (!Schema::hasColumn('orders', 'taxable_amount')) {
                $table->decimal('taxable_amount', 15, 2)->nullable()->after('custom_dpp_factor');
            }
            if (!Schema::hasColumn('orders', 'dpp')) {
                $table->decimal('dpp', 15, 2)->nullable()->after('taxable_amount');
            }
            if (!Schema::hasColumn('orders', 'ppn')) {
                $table->decimal('ppn', 15, 2)->nullable()->after('dpp');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal', 'discount_percentage', 'discount_amount',
                'apply_disc_fee', 'disc_fee_percent', 'disc_fee_amount',
                'apply_rounding_discount', 'rounding_discount_amount',
                'use_custom_dpp_factor', 'custom_dpp_factor',
                'taxable_amount', 'dpp', 'ppn'
            ]);
        });
    }
};
