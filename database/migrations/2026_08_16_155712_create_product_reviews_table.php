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
        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products', 'product_id')->onDelete('cascade');
            $table->foreignId('client_id')->nullable()->constrained('clients', 'client_id')->onDelete('set null'); // Optional relation to client table
            $table->string('reviewer_name'); // Allow guest or manual reviewer name
            $table->integer('rating')->default(5); // 1-5 rating
            $table->text('comment')->nullable();
            $table->string('image_path')->nullable(); // Foto ulasan
            $table->boolean('is_visible')->default(true); // Toggle visibility for moderation
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
