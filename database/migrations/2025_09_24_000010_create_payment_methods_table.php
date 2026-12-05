<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id('payment_method_id');
            $table->string('name');
            $table->enum('type', ['direct', 'pending', 'gateway'])->default('direct');
            $table->string('gateway_provider', 50)->nullable(); // Menyiapkan landasan untuk multi-gateway (midtrans, xendit, stripe, dll)
            $table->enum('client_input_config', [
                'none',                 
                'proof_only',           
                'reference_only',       
                'proof_and_reference'   
            ])->default('proof_and_reference');
            $table->enum('client_status_default', ['completed', 'pending_verification'])
                ->default('pending_verification');
            $table->enum('internal_input_config', [
                'none',                 
                'proof_only',           
                'reference_only',       
                'proof_and_reference'   
            ])->default('none');
            $table->enum('internal_status_default', ['completed', 'pending_verification'])
                ->default('completed');
            $table->enum('web_input_config', [
                'none',                 
                'proof_only',           
                'reference_only',       
                'proof_and_reference'   
            ])->default('proof_only');
            $table->enum('web_status_default', ['completed', 'pending_verification'])
                ->default('pending_verification');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available_for_client')->default(true);
            $table->boolean('is_available_for_admin')->default(true);
            $table->boolean('is_available_for_web')->default(false);
            $table->softDeletes();
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
