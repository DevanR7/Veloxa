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
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products', 'product_id')->onDelete('cascade');
            $table->string('reference_type'); // e.g. 'purchase_order', 'invoice', 'stock_transfer', 'stock_opname', 'purchase_return', 'invoice_return'
            $table->unsignedBigInteger('reference_id')->nullable(); // Polymorphic ID
            $table->string('reference_number')->nullable();
            $table->string('description')->nullable();
            
            $table->decimal('qty_in', 15, 2)->default(0);
            $table->decimal('qty_out', 15, 2)->default(0);
            $table->decimal('balance_after', 15, 2)->default(0);
            
            // Optional: for valuation
            $table->decimal('cost_per_unit', 15, 2)->default(0); 

            $table->foreignId('created_by')->nullable()->constrained('users', 'user_id')->onDelete('set null');
            $table->date('movement_date');
            
            $table->timestamps();

            // Indexes for fast querying
            $table->index(['product_id', 'branch_id']);
            $table->index('reference_type');
            $table->index('movement_date');
            $table->index(['product_id', 'branch_id', 'movement_date', 'id'], 'sm_prod_branch_date_id_idx');
            $table->index(['product_id', 'movement_date', 'id'], 'sm_prod_date_id_idx');
            $table->index(['branch_id', 'movement_date'], 'sm_branch_date_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
