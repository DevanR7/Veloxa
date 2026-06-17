<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id('item_id');
            $table->foreignId('invoice_id')
                ->constrained('invoices', 'invoice_id')
                ->onDelete('cascade');
            $table->foreignId('product_id')
                ->constrained('products', 'product_id');
            $table->decimal('quantity', 15, 2);
            $table->decimal('quantity_returned', 15, 2)->default(0);
            $table->decimal('price_per_unit', 20, 2);
            $table->decimal('hpp', 20, 2)->default(0);
            $table->json('discounts')->nullable();
            $table->decimal('subtotal', 20, 2);
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
