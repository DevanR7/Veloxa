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
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id('leave_type_id');
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('is_paid')->default(true);
            $table->boolean('is_half_day_allowed')->default(false);
            $table->enum('accrual_type', ['yearly_upfront', 'monthly_accrual', 'none'])->default('monthly_accrual');
            $table->decimal('accrual_rate', 5, 2)->default(1.0); // e.g. 1.0 days per month
            $table->integer('max_balance')->nullable(); // e.g. 12 days per year
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_types');
    }
};
