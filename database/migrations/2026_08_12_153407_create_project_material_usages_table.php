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
        Schema::create('project_material_usages', function (Blueprint $table) {
            $table->id('project_material_usage_id');
            $table->string('usage_number')->unique();
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('branch_id'); // dari gudang mana
            $table->unsignedBigInteger('issued_by')->nullable(); // user id
            $table->date('usage_date');
            $table->text('notes')->nullable();
            $table->decimal('total_cost', 15, 2)->default(0);
            $table->enum('status', ['draft', 'posted', 'void'])->default('draft');
            $table->timestamps();
            $table->softDeletes();
            
            $table->foreign('project_id')->references('project_id')->on('projects')->onDelete('restrict');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('restrict');
            $table->foreign('issued_by')->references('user_id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('project_material_usages');
    }
};
