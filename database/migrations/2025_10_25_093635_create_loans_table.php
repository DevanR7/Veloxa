<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id('loan_id');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            
            // Kolom Penomoran Dokumen
            $table->string('loan_number')->unique();
            $table->string('reference_number')->nullable();
            
            $table->string('lender_name');
            $table->text('description')->nullable();
            $table->date('loan_date');
            $table->decimal('principal_amount', 20, 2);
            $table->decimal('remaining_balance', 20, 2);
            
            // --- FITUR BARU: WORKFLOW ERP ---
            $table->enum('status', ['draft', 'pending', 'active', 'paid_off', 'cancelled'])->default('draft');
            
            // --- FITUR BARU: AUDIT TRAIL ---
            $table->foreignId('user_id')->nullable()->constrained('users', 'user_id')->nullOnDelete(); // Pembuat
            $table->foreignId('approved_by')->nullable()->constrained('users', 'user_id')->nullOnDelete(); // Penyetuju
            $table->timestamp('approved_at')->nullable();

            $table->foreignId('loan_account_id')->nullable()->constrained('chart_of_accounts', 'account_id')->nullOnDelete();
            $table->foreignId('cash_bank_account_id')->nullable()->constrained('chart_of_accounts', 'account_id')->nullOnDelete();
                
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};