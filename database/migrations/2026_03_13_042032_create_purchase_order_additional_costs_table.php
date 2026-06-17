<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // HANYA Buat tabel biaya tambahan PO (Perintah Drop dihapus dari sini)
        Schema::create('purchase_order_additional_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')
                  ->constrained('purchase_orders', 'po_id')
                  ->onDelete('cascade');
            $table->string('description');
            $table->decimal('amount', 20, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_additional_costs');
    }
};
