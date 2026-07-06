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
        Schema::create('dashboard_daily_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('snapshot_date');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete(); // null = agregat semua cabang
            $table->decimal('revenue', 20, 2)->default(0);
            $table->decimal('expense', 20, 2)->default(0);
            $table->decimal('cogs', 20, 2)->default(0);
            $table->decimal('ar_outstanding', 20, 2)->default(0);
            $table->decimal('ap_outstanding', 20, 2)->default(0);
            $table->decimal('cash_balance', 20, 2)->default(0);
            $table->decimal('stock_value', 20, 2)->default(0);
            $table->timestamps();
            $table->unique(['snapshot_date', 'branch_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dashboard_daily_snapshots');
    }
};
