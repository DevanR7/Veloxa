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
            $table->string('ip_address')->nullable()->after('notes');
            $table->string('latitude')->nullable()->after('ip_address');
            $table->string('longitude')->nullable()->after('latitude');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('presence_logs', function (Blueprint $table) {
            $table->dropColumn(['ip_address', 'latitude', 'longitude']);
        });
    }
};
