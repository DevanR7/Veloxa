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
        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id('lead_activity_id');
            $table->unsignedBigInteger('lead_id');
            $table->unsignedBigInteger('user_id')->nullable(); // The user who created the activity
            $table->enum('type', ['call', 'email', 'whatsapp', 'meeting', 'note', 'task', 'system'])->default('note');
            $table->text('description');
            $table->dateTime('due_date')->nullable();
            $table->boolean('is_completed')->default(true);
            $table->timestamps();

            $table->foreign('lead_id')->references('lead_id')->on('leads')->onDelete('cascade');
            $table->foreign('user_id')->references('user_id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
    }
};
