<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::create('general_ledgers', function (Blueprint $table) {
        $table->id('ledger_id');
        $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
        $table->string('journal_group_id', 50)->index();
        $table->foreignId('chart_of_account_id')
            ->constrained('chart_of_accounts', 'account_id');
        $table->date('entry_date')->index();
        $table->decimal('debit', 20, 2)->default(0);
        $table->decimal('credit', 20, 2)->default(0);
        $table->string('description');
        $table->morphs('reference');
        $table->foreignId('user_id')
            ->nullable()
            ->constrained('users', 'user_id')
            ->nullOnDelete();
        $table->foreignId('bank_reconciliation_id')
            ->nullable()
            ->constrained('bank_reconciliations', 'reconciliation_id')
            ->nullOnDelete();
        $table->timestamps();

        // Tambahkan Composite Index dari file optimize di sini
        $table->index(['chart_of_account_id', 'entry_date']);
        
        // Composite index for fast reporting (branch, date, and COA combination is very common)
        $table->index(['branch_id', 'entry_date', 'chart_of_account_id'], 'gl_reporting_idx');
    });
}
    
    public function down(): void
    {
        Schema::dropIfExists('general_ledgers');
    }
};
