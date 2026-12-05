<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id('client_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('employee_id_sales')->nullable();
            $table->string('client_name', 150);
            $table->string('email', 100)->nullable();
            $table->string('nik', 30)->nullable();
            $table->string('npwp', 30)->nullable();
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('person_in_charge', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('province_name', 100)->nullable();
            $table->string('city_name', 100)->nullable();
            $table->string('district_name', 100)->nullable();
            $table->unsignedBigInteger('subdistrict_id')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->json('phone_numbers')->nullable();
            $table->boolean('has_credit_limit')->default(false);
            $table->decimal('credit_limit', 20, 2)->default(0);
            $table->boolean('show_deposit_balance')->default(true);
            $table->boolean('allow_deposit_usage')->default(true);
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
            $table->foreign('employee_id_sales')->references('id')->on('employees')->onDelete('set null');
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
