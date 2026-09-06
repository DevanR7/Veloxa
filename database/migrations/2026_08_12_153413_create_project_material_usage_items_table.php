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
        Schema::create('project_material_usage_items', function (Blueprint $table) {
            $table->id('project_material_usage_item_id');
            $table->unsignedBigInteger('project_material_usage_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('unit_id');
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_cost', 15, 2)->default(0); // Harga pokok saat dikeluarkan (moving average)
            $table->decimal('subtotal', 15, 2)->default(0);
            
            $table->foreign('project_material_usage_id', 'pmu_id_foreign')->references('project_material_usage_id')->on('project_material_usages')->onDelete('cascade');
            $table->foreign('product_id')->references('product_id')->on('products')->onDelete('restrict');
            $table->foreign('unit_id')->references('unit_id')->on('units')->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_material_usage_items');
    }
};
