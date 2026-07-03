<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For sqlite/mysql, best to use raw or recreate. Since it's string, we can just use string()->change() but requires doctrine/dbal.
        // Actually, since it's an enum, in some DBs we just change to string.
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employment_status')->default('permanent')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Revert back is hard for sqlite if there's data, we'll just leave it or change back to string
            $table->string('employment_status')->default('permanent')->change();
        });
    }
};
