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
        Schema::table('stock_transfers', function (Blueprint $table) {
            // Note: Since 'status' might be a string or enum, we just add the comments for the new status.
            // If it's a string, we don't need to alter the schema, but we'll add new columns.
            $table->text('reject_notes')->nullable()->after('notes');
            $table->boolean('returns_processed')->default(false)->after('status');
        });

        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->decimal('received_quantity', 15, 2)->default(0)->after('quantity');
            $table->decimal('rejected_quantity', 15, 2)->default(0)->after('received_quantity');
            $table->text('reject_reason')->nullable()->after('rejected_quantity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->dropColumn(['received_quantity', 'rejected_quantity', 'reject_reason']);
        });

        Schema::table('stock_transfers', function (Blueprint $table) {
            $table->dropColumn(['reject_notes', 'returns_processed']);
        });
    }
};
