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
        Schema::create('document_cancellation_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('document_type'); // e.g., App\Models\ManualJournal
            $table->unsignedBigInteger('document_id');
            $table->string('original_number'); // e.g., JUM-202606-0001
            $table->string('cancelled_number'); // e.g., JUM-202606-0001-CANC-123456
            $table->unsignedBigInteger('cancelled_by');
            $table->text('cancel_reason');
            $table->timestamps();

            // Indexes for fast lookup
            $table->index(['document_type', 'document_id']);
            $table->index('original_number');
            $table->foreign('cancelled_by')->references('user_id')->on('users')->onDelete('cascade');
            $table->foreign('branch_id')->references('id')->on('branches')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_cancellation_logs');
    }
};
