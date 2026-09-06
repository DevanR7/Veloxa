<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id('transfer_id');
            $table->string('transfer_number', 50)->unique();
            
            // Cabang Asal (Null = Kantor Pusat/HQ)
            $table->foreignId('origin_branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            
            // Cabang Tujuan (Null = Kantor Pusat/HQ)
            $table->foreignId('destination_branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            
            $table->foreignId('created_by')->constrained('users', 'user_id');
            $table->foreignId('approved_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users', 'user_id');
            
            $table->date('transfer_date');
            $table->date('received_date')->nullable();
            
            // Status: draft, in_transit (Dikirim), completed (Diterima), cancelled
            $table->string('status', 20)->default('draft');
            $table->boolean('returns_processed')->default(false);
            $table->text('notes')->nullable();
            $table->text('reject_notes')->nullable();
            $table->text('approval_notes')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
