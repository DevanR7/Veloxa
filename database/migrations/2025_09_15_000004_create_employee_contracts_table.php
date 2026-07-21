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
        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->id('contract_id');
            $table->foreignId('employee_id')->constrained('employees', 'id')->cascadeOnDelete();
            $table->string('contract_number', 50)->unique();
            $table->enum('contract_type', ['pkwt', 'pkwtt', 'internship', 'freelance', 'daily'])->default('pkwt');
            $table->dateTime('start_date');
            $table->dateTime('end_date')->nullable();
            $table->string('document_path')->nullable();
            $table->enum('status', ['draft', 'pending', 'active', 'rejected', 'expired', 'terminated'])->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Indexing for faster reminder query
            $table->index(['status', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employee_contracts');
    }
};
