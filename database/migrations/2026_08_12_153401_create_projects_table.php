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
        Schema::create('projects', function (Blueprint $table) {
            $table->id('project_id');
            $table->string('project_number')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('manager_id')->nullable(); // PIC Employee
            
            $table->date('start_date');
            $table->date('end_date')->nullable();
            
            $table->decimal('estimated_budget', 15, 2)->default(0);
            $table->decimal('estimated_revenue', 15, 2)->default(0);
            
            $table->enum('status', ['draft', 'active', 'on_hold', 'completed', 'cancelled'])->default('draft');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('set null');
            $table->foreign('client_id')->references('client_id')->on('clients')->onDelete('restrict');
            $table->foreign('manager_id')->references('id')->on('employees')->onDelete('set null');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->foreign('project_id')->references('project_id')->on('projects')->onDelete('set null');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->foreign('project_id')->references('project_id')->on('projects')->onDelete('set null');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreign('project_id')->references('project_id')->on('projects')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
        });

        Schema::dropIfExists('projects');
    }
};
