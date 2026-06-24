<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('expenses', function (Blueprint $table) {
            // Tambahkan kolom yang kurang jika belum ada
            if (!Schema::hasColumn('expenses', 'expense_number')) {
                $table->string('expense_number')->unique()->after('branch_id');
            }
            if (!Schema::hasColumn('expenses', 'status')) {
                $table->string('status', 30)->default('completed')->after('reference_number');
            }
            if (!Schema::hasColumn('expenses', 'cost_center_id')) {
                $table->foreignId('cost_center_id')->nullable()->constrained('cost_centers', 'id')->nullOnDelete()->after('cash_bank_account_id');
            }
            if (!Schema::hasColumn('expenses', 'attachment_path')) {
                $table->string('attachment_path')->nullable()->after('cost_center_id');
            }
        });
    }
    public function down(): void {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['cost_center_id']);
            $table->dropColumn(['expense_number', 'status', 'cost_center_id', 'attachment_path']);
        });
    }
};