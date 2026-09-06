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
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id('payroll_id');
            $table->foreignId('employee_id')->constrained('employees', 'id')->restrictOnDelete();
            $table->string('payroll_number', 50)->nullable()->unique();
            $table->string('period', 7); // e.g. "2026-08"
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('basic_salary', 15, 2);
            $table->decimal('total_earnings', 15, 2)->default(0);
            $table->decimal('total_deductions', 15, 2)->default(0);
            $table->decimal('take_home_pay', 15, 2)->default(0);
            $table->enum('status', ['draft', 'calculated', 'pending_approval', 'approved', 'paid', 'rejected', 'void', 'closed'])->default('draft');
            $table->string('journal_group_id')->nullable(); // Reference to general_ledgers journal_group_id for accrual
            $table->string('payment_journal_group_id')->nullable(); // Reference for payment
            $table->date('payment_date')->nullable();
            $table->foreignId('bank_account_id')->nullable()->constrained('company_bank_accounts', 'company_bank_account_id')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            
            // 1 Karyawan 1 Payroll per Bulan (idempotency)
            $table->unique(['employee_id', 'period', 'deleted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
