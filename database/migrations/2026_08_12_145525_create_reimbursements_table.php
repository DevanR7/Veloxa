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
        Schema::create('reimbursements', function (Blueprint $table) {
            $table->id('reimbursement_id');
            $table->string('reimbursement_number')->unique();
            $table->foreignId('employee_id')->constrained('employees', 'id')->restrictOnDelete();
            $table->date('date');
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['draft', 'submitted', 'pending_approval', 'approved', 'rejected', 'paid', 'void'])->default('draft');
            $table->foreignId('expense_account_id')->nullable()->constrained('chart_of_accounts', 'account_id')->nullOnDelete();
            $table->string('accrual_journal_group_id')->nullable();
            $table->string('payment_journal_group_id')->nullable();
            $table->date('payment_date')->nullable();
            $table->foreignId('bank_account_id')->nullable()->constrained('company_bank_accounts', 'company_bank_account_id')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reimbursements');
    }
};
