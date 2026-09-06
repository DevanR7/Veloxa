<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id('payment_id');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->string('payment_number', 50)->nullable()->unique();
            $table->foreignId('invoice_id')
                ->constrained('invoices', 'invoice_id')
                ->onDelete('restrict'); 
            $table->foreignId('bulk_invoice_payment_id')
                ->nullable()
                ->constrained('bulk_invoice_payments', 'bulk_invoice_payment_id')
                ->nullOnDelete();
            $table->foreignId('received_by_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->date('payment_date')->index();
            $table->decimal('amount', 20, 2);
            $table->decimal('exchange_rate', 15, 6)->default(1.0);
            $table->foreignId('payment_method_id')
                ->nullable()
                ->constrained('payment_methods', 'payment_method_id')
                ->nullOnDelete();
            $table->foreignId('company_bank_account_id')
                ->nullable()
                ->constrained('company_bank_accounts', 'company_bank_account_id')
                ->nullOnDelete();
            $table->string('reference_number')->nullable()->index();
            $table->string('proof_of_payment_path')->nullable();
            $table->string('transaction_id')->nullable()->index();
            $table->enum('status', ['completed', 'pending_verification', 'failed', 'pending_clearance'])->default('completed')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
