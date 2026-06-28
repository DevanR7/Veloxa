<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_reconciliations', function (Blueprint $table) {
            $table->id('reconciliation_id');
            $table->string('reconciliation_number', 50)->unique();
            $table->foreignId('chart_of_account_id')
                ->constrained('chart_of_accounts', 'account_id');
            $table->foreignId('company_bank_account_id')
                ->nullable()
                ->constrained('company_bank_accounts', 'company_bank_account_id')
                ->nullOnDelete();
            $table->date('statement_date');
            $table->decimal('statement_balance', 20, 2);
            $table->decimal('closing_balance', 20, 2)->default(0);
            $table->decimal('difference', 20, 2)->default(0);
            $table->enum('status', ['draft', 'reconciled', 'cancelled'])->default('draft');
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('bank_reconciliations');
    }
};
