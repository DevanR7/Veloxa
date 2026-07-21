<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fix employment_status enum mismatch.
     * Database had only 3 values but controller validated 6+.
     * Now aligned to: permanent, contract, probation, intern, freelance, part_time, daily
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE employees MODIFY COLUMN employment_status ENUM('permanent','contract','probation','intern','freelance','part_time','daily') DEFAULT 'permanent'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE employees MODIFY COLUMN employment_status ENUM('permanent','contract','intern') DEFAULT 'permanent'");
    }
};
