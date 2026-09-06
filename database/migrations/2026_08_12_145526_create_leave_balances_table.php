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
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id('leave_balance_id');
            $table->foreignId('employee_id')->constrained('employees', 'id')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types', 'leave_type_id')->cascadeOnDelete();
            $table->decimal('total_accrued', 5, 2)->default(0);
            $table->decimal('total_used', 5, 2)->default(0);
            $table->decimal('reserved_balance', 5, 2)->default(0);
            $table->integer('year'); // Track balances per year
            $table->timestamps();

            $table->unique(['employee_id', 'leave_type_id', 'year'], 'unique_leave_balance');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_balances');
    }
};
