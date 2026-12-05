<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_providers', function (Blueprint $table) {
            $table->id('shipping_provider_id');
            $table->string('name', 150);
            $table->string('code', 50)->unique();
            $table->enum('type', ['manual', 'gateway'])->default('manual');
            $table->string('gateway_provider', 50)->nullable(); // kiriminaja, biteship, etc.
            $table->enum('pricing_type', ['free', 'flat', 'calculated_api', 'manual_input'])->default('manual_input');
            $table->decimal('flat_rate', 15, 2)->default(0);
            $table->json('config')->nullable(); // couriers list, cod settings, etc.
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available_for_admin')->default(true);
            $table->boolean('is_available_for_client')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_providers');
    }
};
