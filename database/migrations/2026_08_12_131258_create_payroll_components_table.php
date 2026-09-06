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
        Schema::create('payroll_components', function (Blueprint $table) {
            $table->id('component_id');
            $table->string('name');
            $table->enum('type', ['earning', 'deduction']); // Penambah atau Pengurang
            $table->enum('amount_type', ['fixed', 'percentage', 'formula'])->default('fixed');
            $table->decimal('default_amount', 15, 2)->nullable();
            $table->string('formula', 500)->nullable(); // e.g. "basic_salary * 0.05"
            $table->enum('prorate_method', ['full_month', 'working_days', 'calendar_days', 'actual_attendance'])->default('working_days');
            $table->date('effective_date')->nullable();
            $table->boolean('is_taxable')->default(true);
            $table->foreignId('account_id')->nullable()->constrained('chart_of_accounts', 'account_id')->nullOnDelete(); // Akun GL mapping
            $table->boolean('is_active')->default(true); // Tidak boleh dihapus jika pernah dipakai
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_components');
    }
};
