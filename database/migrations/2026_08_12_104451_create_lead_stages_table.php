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
        Schema::create('lead_stages', function (Blueprint $table) {
            $table->id('lead_stage_id');
            $table->string('name', 100);
            $table->string('color_hex', 7)->default('#3B82F6'); // Default blue
            $table->integer('sequence_order')->default(0);
            $table->integer('probability_percent')->default(0);
            $table->boolean('is_terminal_state')->default(false);
            $table->boolean('is_won_state')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lead_stages');
    }
};
