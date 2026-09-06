<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id('expense_id');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            
            $table->string('expense_number')->unique();
            $table->string('reference_number')->nullable();
            $table->string('status', 30)->default('draft'); // Diubah defaultnya ke draft
            
            $table->date('expense_date');
            $table->unsignedBigInteger('project_id')->nullable();
            $table->string('category')->nullable(); 
            $table->text('description');
            $table->decimal('amount', 20, 2);
            
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
                
            // --- FITUR BARU: AUDIT TRAIL PERSETUJUAN ---
            $table->foreignId('approved_by')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
                
            $table->foreignId('chart_of_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
                
            $table->foreignId('cash_bank_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();

            $table->foreignId('cost_center_id')
                ->nullable()
                ->constrained('cost_centers', 'id')
                ->nullOnDelete();
                
            $table->string('attachment_path')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};