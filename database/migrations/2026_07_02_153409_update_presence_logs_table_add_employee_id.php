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
        Schema::table('presence_logs', function (Blueprint $table) {
            // Drop the existing user_id foreign key and column
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
            
            // Add the new employee_id column and foreign key
            $table->foreignId('employee_id')->after('presence_session_id')->constrained()->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('presence_logs', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropColumn('employee_id');
            
            // Note: In the down method, we might not have a perfect rollback since we lost the original user_ids
            $table->foreignId('user_id')->nullable()->after('presence_session_id')->constrained('users', 'user_id')->onDelete('cascade');
        });
    }
};
