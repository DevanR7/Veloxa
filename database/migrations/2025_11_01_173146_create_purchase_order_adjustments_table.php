<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_order_adjustments', function (Blueprint $table) {
            $table->id('adjustment_id');
            $table->foreignId('purchase_order_id')
                ->constrained('purchase_orders', 'po_id');
            $table->string('adjustment_number', 50)->nullable()->unique();
            $table->foreignId('user_id')
                ->constrained('users', 'user_id');
            $table->date('adjustment_date');
            $table->enum('type', ['credit_note', 'debit_note']);
            $table->decimal('amount', 20, 2);
            $table->string('currency_code', 3)->default('IDR');
            $table->decimal('exchange_rate', 20, 6)->default(1.000000);
            // $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->boolean('is_calculation_adjustment')->default(true);
            $table->text('reason');
            $table->json('details')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_adjustments');
    }
};
