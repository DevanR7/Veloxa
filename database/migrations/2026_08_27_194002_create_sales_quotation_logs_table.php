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
        Schema::create('sales_quotation_logs', function (Blueprint $table) {
            $table->id('log_id');
            $table->foreignId('quotation_id')->constrained('sales_quotations', 'quotation_id')->cascadeOnDelete();
            $table->string('actor_type'); // 'admin' or 'client'
            $table->unsignedBigInteger('actor_id'); // user_id or client_id
            $table->string('action'); // draft_created, pending_internal_approval, approved_internal, sent, revision_requested, accepted, rejected, cancelled
            $table->text('notes')->nullable();
            $table->json('payload')->nullable(); // For proposed revisions or other data
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_quotation_logs');
    }
};
