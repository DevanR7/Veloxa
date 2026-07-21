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
        Schema::table('employees', function (Blueprint $table) {
            // employment_status made nullable, no default.
            $table->enum('employment_status', ['permanent', 'contract', 'probation', 'intern', 'freelance', 'part_time', 'daily'])
                  ->nullable()
                  ->default(null)
                  ->change();
            
            // change status default to 'inactive'
            $table->enum('status', ['active', 'inactive', 'terminated', 'resigned'])
                  ->default('inactive')
                  ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            // Revert changes if needed
            $table->enum('employment_status', ['permanent', 'contract', 'intern'])
                  ->default('permanent')
                  ->change();
                  
            $table->enum('status', ['active', 'inactive', 'terminated', 'resigned'])
                  ->default('active')
                  ->change();
        });
    }
};
