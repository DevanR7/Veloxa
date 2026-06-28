<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_transfers', function (Blueprint $table) {
            $table->id('transfer_id');
            $table->string('transfer_number', 50)->unique();
            
            $table->foreignId('from_bank_account_id')
                  ->constrained('company_bank_accounts', 'company_bank_account_id')
                  ->restrictOnDelete();
                  
            $table->foreignId('to_bank_account_id')
                  ->constrained('company_bank_accounts', 'company_bank_account_id')
                  ->restrictOnDelete();
                  
            $table->decimal('amount', 20, 2);
            $table->date('transfer_date');
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            
            $table->decimal('admin_fee_amount', 20, 2)->default(0);
            $table->foreignId('admin_fee_account_id')
                  ->nullable()
                  ->constrained('chart_of_accounts', 'account_id')
                  ->restrictOnDelete();

            $table->enum('status', ['draft', 'pending', 'completed', 'cancelled'])->default('draft');
            
            $table->foreignId('user_id')
                  ->nullable()
                  ->constrained('users', 'user_id')
                  ->nullOnDelete();
                  
            $table->foreignId('branch_id')
                  ->nullable()
                  ->constrained('branches')
                  ->restrictOnDelete();
                  
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_transfers');
    }
};
