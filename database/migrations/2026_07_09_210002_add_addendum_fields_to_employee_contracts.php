<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add addendum/amendment support fields to employee_contracts.
     * Enables contract chain: Original → Renewal → Addendum → Amendment
     */
    public function up(): void
    {
        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->unsignedBigInteger('parent_contract_id')->nullable()->after('employee_id');
            $table->foreign('parent_contract_id')
                  ->references('contract_id')
                  ->on('employee_contracts')
                  ->nullOnDelete();

            $table->enum('contract_category', ['new', 'renewal', 'addendum', 'amendment'])
                  ->default('new')
                  ->after('contract_type');

            $table->unsignedInteger('sequence_number')
                  ->default(1)
                  ->after('contract_category');

            $table->date('effective_date')
                  ->nullable()
                  ->after('start_date');

            // Index for faster contract chain queries
            $table->index(['employee_id', 'sequence_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->dropForeign(['parent_contract_id']);
            $table->dropIndex(['employee_id', 'sequence_number']);
            $table->dropColumn([
                'parent_contract_id',
                'contract_category',
                'sequence_number',
                'effective_date',
            ]);
        });
    }
};
