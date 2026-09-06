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
        Schema::create('efaktur_ranges', function (Blueprint $table) {
            $table->id('efaktur_range_id');
            $table->string('prefix', 10)->default('010.000'); // Kode Faktur (010) + Tahun
            $table->string('start_number', 50);
            $table->string('end_number', 50);
            $table->string('current_number', 50);
            $table->boolean('is_active')->default(true);
            $table->date('issue_date');
            
            // Audit fields
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('efaktur_ranges');
    }
};
