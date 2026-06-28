<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equity_transactions', function (Blueprint $table) {
            $table->id('transaction_id');
            $table->string('transaction_number', 50)->unique();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            
            // --- ALUR WORKFLOW ---
            $table->string('status', 30)->default('draft');
            
            $table->date('transaction_date')->index();
            $table->enum('type', ['investment', 'drawing']); 
            $table->text('description'); 
            $table->decimal('amount', 20, 2);
            
            // --- JEJAK AUDIT ---
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
                
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
                
            // --- PEMETAAN AKUN ---
            $table->foreignId('equity_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
                
            $table->foreignId('cash_bank_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
                
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equity_transactions');
    }
};