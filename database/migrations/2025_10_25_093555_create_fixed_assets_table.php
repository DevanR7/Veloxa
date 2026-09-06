<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id('asset_id');
            $table->string('asset_number', 50)->unique();
            $table->string('asset_name');
            $table->text('description')->nullable();
            $table->date('purchase_date');
            $table->date('placed_in_service_date')->nullable();
            $table->decimal('purchase_cost', 20, 2);
            $table->boolean('is_migrated')->default(false)->comment('Penanda aset hasil migrasi dari sistem lama');
            $table->decimal('accumulated_depreciation_at_migration', 15, 2)->default(0)->comment('Total akumulasi penyusutan di sistem lama');
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->foreignId('fixed_asset_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
            $table->foreignId('cash_bank_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
            $table->foreignId('accumulated_depreciation_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
            $table->foreignId('depreciation_expense_account_id')
                ->nullable()
                ->constrained('chart_of_accounts', 'account_id')
                ->nullOnDelete();
            $table->string('depreciation_method')->default('straight_line')->nullable();
            $table->integer('useful_life_months')->nullable();
            $table->decimal('salvage_value', 20, 2)->default(0);
            $table->decimal('current_book_value', 20, 2)->nullable();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            
            // Disposal & Status Columns
            $table->enum('status', ['draft', 'active', 'sold', 'written_off', 'cancelled'])->default('draft');
            $table->date('disposal_date')->nullable();
            $table->decimal('disposal_price', 20, 2)->nullable();
            $table->text('disposal_notes')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_assets');
    }
};
