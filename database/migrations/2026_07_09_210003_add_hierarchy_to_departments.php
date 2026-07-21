<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add hierarchy support to departments.
     * Enables multi-level organizational structure (SAP OM style).
     */
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->foreignId('parent_department_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('departments')
                  ->nullOnDelete();

            $table->unsignedSmallInteger('level')
                  ->default(0)
                  ->after('parent_department_id');

            $table->text('description')
                  ->nullable()
                  ->after('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->dropForeign(['parent_department_id']);
            $table->dropColumn(['parent_department_id', 'level', 'description']);
        });
    }
};
