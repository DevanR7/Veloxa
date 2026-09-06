<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_change_requests', function (Blueprint $table) {
            $table->id('request_id');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('order_id')
                ->constrained('orders', 'order_id')
                ->cascadeOnDelete();
            $table->foreignId('client_id')
                ->constrained('clients', 'client_id')
                ->cascadeOnDelete();
            $table->string('request_number')->nullable()->unique();
            $table->enum('request_type', ['cancel', 'modify']);
            $table->enum('status', ['pending', 'approved', 'rejected', 'negotiation'])->default('pending');
            $table->text('client_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->json('admin_reconciled_data')->nullable();
            $table->decimal('reconciled_subtotal', 15, 2)->nullable();
            $table->decimal('reconciled_discount_percentage', 5, 2)->nullable();
            $table->decimal('reconciled_discount_amount', 15, 2)->nullable();
            $table->decimal('reconciled_total', 15, 2)->nullable();
            $table->timestamp('reconciled_at')->nullable();
            $table->unsignedSmallInteger('negotiation_round')->default(0);
            $table->foreignId('processed_by_user_id')
                ->nullable()
                ->constrained('users', 'user_id')
                ->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('order_change_requests');
    }
};
