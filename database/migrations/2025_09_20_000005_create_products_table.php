<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('products', function (Blueprint $table) {
            $table->id('product_id');
            $table->foreignId('supplier_id')->constrained('suppliers', 'supplier_id');
            $table->string('product_code', 50)->unique()->index();
            $table->string('product_name', 200)->index();
            $table->foreignId('category_id')->nullable()->constrained('categories', 'category_id')->nullOnDelete();
            
            // SUNTIKAN BRAND_ID (Pastikan tabel brands sudah dibuat sebelumnya)
            $table->foreignId('brand_id')->nullable()->constrained('brands', 'brand_id')->nullOnDelete();
            
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true); 
            $table->foreignId('unit_id')->nullable()->constrained('units', 'unit_id');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('product_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            
            $table->decimal('stock_quantity', 15, 2)->default(0); 
            $table->decimal('purchase_price', 20, 2)->nullable(); 
            $table->decimal('selling_price', 20, 2)->nullable();
            $table->decimal('average_cost', 24, 4)->default(0.00); 
            
            $table->timestamps();
            $table->unique(['product_id', 'branch_id']);
        });
    }
    
    public function down(): void {
        Schema::dropIfExists('product_stocks');
        Schema::dropIfExists('products');
    }
};