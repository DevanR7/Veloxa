<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_journals', function (Blueprint $table) {
            $table->id('recurring_journal_id');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('frequency'); // daily, weekly, monthly, yearly
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('next_run_date');
            $table->date('last_run_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->constrained('users', 'user_id');
            $table->timestamps();
        });

        Schema::create('recurring_journal_items', function (Blueprint $table) {
            $table->id('item_id');
            $table->foreignId('recurring_journal_id')->constrained('recurring_journals', 'recurring_journal_id')->cascadeOnDelete();
            $table->foreignId('chart_of_account_id')->constrained('chart_of_accounts', 'account_id')->restrictOnDelete();
            $table->decimal('debit', 20, 2)->default(0);
            $table->decimal('credit', 20, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('recurring_journal_logs', function (Blueprint $table) {
            $table->id('log_id');
            $table->foreignId('recurring_journal_id')->constrained('recurring_journals', 'recurring_journal_id')->cascadeOnDelete();
            $table->date('run_date');
            $table->string('status')->default('draft'); // draft (Parked), posted, failed
            $table->foreignId('manual_journal_id')->nullable()->constrained('manual_journals', 'journal_id')->nullOnDelete();
            $table->text('error_message')->nullable();
            $table->foreignId('posted_by')->nullable()->constrained('users', 'user_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_journal_logs');
        Schema::dropIfExists('recurring_journal_items');
        Schema::dropIfExists('recurring_journals');
    }
};
