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
        Schema::create('goods_receipt_note_items', function (Blueprint $table) {
            $table->id('item_id');
            $table->foreignId('grn_id')->constrained('goods_receipt_notes', 'grn_id')->cascadeOnDelete();
            $table->foreignId('purchase_order_item_id')->nullable()->constrained('purchase_order_items', 'item_id')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products', 'product_id')->nullOnDelete();
            
            $table->decimal('expected_quantity', 10, 2);
            $table->decimal('received_quantity', 10, 2);
            $table->decimal('rejected_quantity', 10, 2)->default(0);
            
            $table->string('notes')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_note_items');
    }
};
