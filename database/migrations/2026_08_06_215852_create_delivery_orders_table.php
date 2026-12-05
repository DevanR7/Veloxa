<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id('delivery_order_id');
            $table->unsignedBigInteger('branch_id')->nullable()->index();
            $table->unsignedBigInteger('client_id')->index();
            $table->unsignedBigInteger('invoice_id')->nullable()->index();
            $table->string('delivery_order_number')->unique();
            $table->date('delivery_date');
            $table->string('driver_name')->nullable();
            $table->string('license_plate')->nullable();
            $table->unsignedBigInteger('shipping_provider_id')->nullable()->index();
            $table->string('courier_code', 50)->nullable();
            $table->string('courier_service', 50)->nullable();
            $table->string('tracking_number', 100)->nullable();
            $table->string('booking_id', 100)->nullable();
            $table->decimal('shipping_cost', 15, 2)->default(0);
            $table->text('shipping_label_url')->nullable();
            $table->json('tracking_history')->nullable();
            $table->dateTime('pickup_scheduled_at')->nullable();
            $table->string('status')->default('draft')->comment('draft, pending, shipped, delivered, cancelled');
            $table->boolean('cuts_stock')->default(true)->comment('Whether this DO cuts stock or just a manual print');
            $table->text('notes')->nullable();
            $table->text('system_notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
            
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
            $table->foreign('client_id')->references('client_id')->on('clients')->onDelete('cascade');
            $table->foreign('invoice_id')->references('invoice_id')->on('invoices')->onDelete('set null');
            $table->foreign('shipping_provider_id')->references('shipping_provider_id')->on('shipping_providers')->onDelete('set null');
            $table->foreign('created_by')->references('user_id')->on('users')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_orders');
    }
};