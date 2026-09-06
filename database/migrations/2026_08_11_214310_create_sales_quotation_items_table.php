<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales_quotation_items', function (Blueprint $table) {
            $table->id('item_id');
            $table->foreignId('quotation_id')->constrained('sales_quotations', 'quotation_id')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products', 'product_id')->nullOnDelete();
            
            $table->string('description')->nullable(); // For custom items without product_id
            $table->decimal('quantity', 15, 2);
            $table->decimal('price_per_unit', 20, 2);
            $table->json('discounts')->nullable();
            $table->decimal('subtotal', 20, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_quotation_items');
    }
};
