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
        Schema::create('production_orders', function (Blueprint $table) {
            $table->id();
            $table->string('po_number')->unique();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('cascade');
            $table->foreignId('bill_of_material_id')->nullable()->constrained('bill_of_materials')->onDelete('set null');
            $table->foreignId('product_id')->constrained('products', 'product_id')->onDelete('restrict');
            $table->decimal('quantity', 15, 2);
            $table->enum('status', ['draft', 'waiting_approval', 'approved', 'rejected', 'in_progress', 'completed', 'cancelled', 'void'])->default('draft');
            $table->date('start_date')->nullable();
            $table->date('completion_date')->nullable();
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users', 'user_id')->onDelete('set null');
            $table->foreignId('approved_by')->nullable()->constrained('users', 'user_id')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('production_orders');
    }
};
