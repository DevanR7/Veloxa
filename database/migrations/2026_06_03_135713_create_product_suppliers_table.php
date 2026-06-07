<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel jembatan many-to-many antara products dan suppliers.
     * Menyimpan atribut spesifik relasi produk-supplier:
     * - is_taxable: apakah pembelian dari supplier ini dikenakan PPN
     * - is_primary: penanda supplier utama/default untuk produk ini
     */
    public function up(): void
    {
        Schema::create('product_suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers', 'supplier_id')->cascadeOnDelete();

            // Flag bisnis
            $table->boolean('is_primary')->default(false)->comment('Supplier utama/default untuk produk ini');
            $table->boolean('is_taxable')->default(false)->comment('Apakah PO dari supplier ini dikenakan PPN');
            $table->boolean('is_active')->default(true);

            // Data master harga & logistik
            $table->string('supplier_product_code', 50)->nullable()->comment('Kode SKU produk ini versi supplier');
            $table->string('supplier_product_name', 200)->nullable()->comment('Nama produk versi supplier');
            $table->decimal('purchase_price', 20, 2)->nullable()->comment('Harga beli standar dari supplier ini');
            $table->decimal('minimum_order_qty', 15, 2)->nullable()->comment('Minimum Order Quantity');
            $table->integer('lead_time_days')->nullable()->comment('Estimasi hari pengiriman');
            $table->text('notes')->nullable();

            $table->timestamps();

            // Satu produk hanya bisa didaftarkan satu kali ke supplier yang sama
            $table->unique(['product_id', 'supplier_id']);
            $table->index(['product_id', 'is_primary']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_suppliers');
    }
};
