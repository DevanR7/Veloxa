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
            $table->string('lender_name');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            
            // Kolom Reference Number tetap kita pertahankan
            $table->string('reference_number')->nullable();
            
            $table->text('description')->nullable();
            $table->date('loan_date');
            $table->decimal('principal_amount', 20, 2);
            $table->decimal('remaining_balance', 20, 2);
            $table->enum('status', ['active', 'paid_off'])->default('active');
            
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
                
            $table->foreignId('loan_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
                
            $table->foreignId('cash_bank_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
                
            $table->timestamps();

            // Keterangan: branch_id dihapus dari sini karena akan disuntikkan
            // secara otomatis oleh file migrasi 2026_03_02_054714...
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
