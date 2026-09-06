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
        Schema::create('sales_quotations', function (Blueprint $table) {
            $table->id('quotation_id');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients', 'client_id')->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders', 'order_id')->nullOnDelete();
            $table->string('quotation_number')->unique();
            $table->date('quotation_date');
            $table->date('valid_until')->nullable();
            
            // Financials
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_percentage', 5, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->boolean('apply_disc_fee')->default(false);
            $table->decimal('disc_fee_percent', 5, 2)->nullable();
            $table->decimal('disc_fee_amount', 15, 2)->nullable();
            $table->boolean('apply_rounding_discount')->default(false);
            $table->decimal('rounding_discount_amount', 15, 2)->nullable();
            $table->boolean('use_custom_dpp_factor')->default(false);
            $table->decimal('custom_dpp_factor', 8, 4)->nullable();
            $table->decimal('taxable_amount', 15, 2)->nullable();
            $table->decimal('dpp', 15, 2)->nullable();
            $table->decimal('ppn', 15, 2)->nullable();
            $table->decimal('total_amount', 15, 2)->default(0);
            
            // Status & Notes
            $table->enum('status', [
                'draft',
                'pending_internal_approval',
                'approved_internal',
                'sent',
                'revision_requested',
                'negotiation',
                'accepted',
                'rejected',
                'cancelled',
                'expired'
            ])->default('draft');
            $table->text('notes')->nullable();
            $table->text('terms_conditions')->nullable();
            $table->text('client_note')->nullable();
            
            // Audit
            $table->foreignId('created_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales_quotations');
    }
};
