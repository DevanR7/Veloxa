<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add target_audience column
        Schema::table('announcements', function (Blueprint $table) {
            $table->enum('target_audience', ['client', 'staff'])->default('client')->after('content');
        });

        // 2. Migrate existing data
        DB::table('announcements')->where('type', 'internal')->update([
            'target_audience' => 'staff',
            'type' => 'broadcast'
        ]);
        
        DB::table('announcements')->whereIn('type', ['broadcast', 'targeted'])->update([
            'target_audience' => 'client'
        ]);

        // 3. Modify type column to remove 'internal'
        DB::statement("ALTER TABLE announcements MODIFY COLUMN type ENUM('broadcast', 'targeted') DEFAULT 'broadcast'");

        // 4. Create pivot table for staff
        Schema::create('announcement_user', function (Blueprint $table) {
            $table->foreignId('announcement_id')
                  ->constrained('announcements')
                  ->onDelete('cascade');
            $table->foreignId('user_id')
                  ->constrained('users', 'user_id')
                  ->onDelete('cascade');
            $table->primary(['announcement_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('announcement_user');

        DB::statement("ALTER TABLE announcements MODIFY COLUMN type ENUM('broadcast', 'targeted', 'internal') DEFAULT 'broadcast'");
        
        DB::table('announcements')->where('target_audience', 'staff')->update([
            'type' => 'internal'
        ]);

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropColumn('target_audience');
        });
    }
};
