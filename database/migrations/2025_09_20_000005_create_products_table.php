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
            $table->string('slug', 255)->nullable()->unique();
            $table->foreignId('category_id')->nullable()->constrained('categories', 'category_id')->nullOnDelete();
            $table->foreignId('brand_id')->nullable()->constrained('brands', 'brand_id')->nullOnDelete();
            $table->text('description')->nullable();
            $table->decimal('rating_avg', 3, 2)->default(5.00);
            $table->unsignedInteger('rating_count')->default(0);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true); 
            $table->boolean('is_published_web')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->decimal('reorder_point', 10, 2)->default(0);
            $table->unsignedInteger('weight_gram')->default(0);
            $table->decimal('length_cm', 8, 2)->nullable();
            $table->decimal('width_cm', 8, 2)->nullable();
            $table->decimal('height_cm', 8, 2)->nullable();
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

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->string('image_path');
            $table->boolean('is_primary')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }
    
    public function down(): void {
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('product_stocks');
        Schema::dropIfExists('products');
    }
};
