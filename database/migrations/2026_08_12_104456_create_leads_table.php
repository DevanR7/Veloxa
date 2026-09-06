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
        Schema::create('leads', function (Blueprint $table) {
            $table->id('lead_id');
            $table->unsignedBigInteger('lead_stage_id')->nullable();
            $table->unsignedBigInteger('assigned_employee_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('company_name');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone_number')->nullable();
            $table->text('address')->nullable();
            $table->string('lead_source', 100)->nullable();
            $table->decimal('expected_value', 20, 2)->default(0);
            $table->decimal('actual_value', 20, 2)->default(0);
            $table->date('expected_closing_date')->nullable();
            $table->date('actual_closing_date')->nullable();
            $table->text('lost_reason')->nullable();
            $table->text('won_reason')->nullable();
            $table->unsignedBigInteger('converted_client_id')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('lead_stage_id')->references('lead_stage_id')->on('lead_stages')->onDelete('set null');
            $table->foreign('assigned_employee_id')->references('id')->on('employees')->onDelete('set null');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
            $table->foreign('converted_client_id')->references('client_id')->on('clients')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
