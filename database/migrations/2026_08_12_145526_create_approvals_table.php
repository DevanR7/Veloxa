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
        Schema::create('approvals', function (Blueprint $table) {
            $table->id('approval_id');
            $table->morphs('approvable'); // For generic relation to Reimbursement or LeaveRequest
            $table->integer('level'); // e.g. 1 (Manager), 2 (Finance), 3 (Director)
            $table->foreignId('approver_id')->constrained('users', 'user_id')->cascadeOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('action_at')->nullable();
            $table->timestamps();
            
            $table->unique(['approvable_type', 'approvable_id', 'level'], 'unique_approval_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approvals');
    }
};
