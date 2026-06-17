<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bulk_invoice_payments', function (Blueprint $table) {
            $table->id('bulk_invoice_payment_id');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->foreignId('client_id')
                ->constrained('clients', 'client_id');
            $table->foreignId('processed_by_user_id')
                ->nullable()
                ->constrained('users', 'user_id');
            $table->date('payment_date');
            $table->decimal('total_amount', 20, 2);
            $table->foreignId('payment_method_id')
                ->nullable()
                ->constrained('payment_methods', 'payment_method_id')
                ->onDelete('set null');
            $table->foreignId('company_bank_account_id')
                ->nullable()
                ->constrained('company_bank_accounts', 'company_bank_account_id')
                ->nullOnDelete();
            $table->string('status', 20)->default('completed');
            $table->text('notes')->nullable();
            $table->json('details')->nullable(); 
            $table->string('reference_number')->nullable();
            $table->string('proof_of_payment_path')->nullable();
            $table->string('payment_number', 50)->nullable()->unique();
            $table->foreignId('approved_by_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            
            $table->foreignId('rejected_by_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('bulk_invoice_payments');
    }
};
