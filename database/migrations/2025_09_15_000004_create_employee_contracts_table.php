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
            
            // Addendum & ERP fields
            $table->unsignedBigInteger('parent_contract_id')->nullable();
            $table->foreign('parent_contract_id')->references('contract_id')->on('employee_contracts')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('job_title_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('basic_salary', 15, 2)->nullable();
            
            $table->string('contract_number', 50)->unique();
            $table->enum('contract_type', ['pkwt', 'pkwtt', 'internship', 'freelance', 'daily'])->default('pkwt');
            $table->enum('contract_category', ['new', 'renewal', 'addendum', 'amendment'])->default('new');
            $table->unsignedInteger('sequence_number')->default(1);
            $table->dateTime('start_date');
            $table->dateTime('effective_date')->nullable();
            $table->dateTime('end_date')->nullable();
            $table->dateTime('probation_end_date')->nullable();
            
            $table->string('document_path')->nullable();
            $table->enum('status', ['draft', 'pending', 'active', 'rejected', 'expired', 'terminated'])->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            // Indexing for faster reminder query and contract chain
            $table->index(['status', 'end_date']);
            $table->index(['employee_id', 'sequence_number']);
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
