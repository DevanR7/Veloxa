<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('orders', function (Blueprint $table) {
            $table->id('order_id');
            
            // SUNTIKAN BRANCH_ID
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();

            $table->string('order_number')->unique();
            $table->foreignId('client_id')->constrained('clients', 'client_id');
            $table->foreignId('employee_id_sales')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('serving_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->decimal('primary_commission_percentage', 5, 2)->default(100.00);
            $table->decimal('serving_commission_percentage', 5, 2)->default(0.00);
            $table->foreignId('invoice_id')->nullable()->constrained('invoices', 'invoice_id');
            $table->date('order_date');
            $table->date('due_date')->nullable();
            $table->decimal('total_amount', 20, 2);
            $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'invoiced', 'pending_review', 'revision_requested', 'cancelled'])->default('pending');
            $table->string('order_source')->default('sales');
            $table->text('notes')->nullable();
            $table->text('system_notes')->nullable();
            $table->json('original_items_snapshot')->nullable();
            $table->foreignId('shipping_provider_id')->nullable()->constrained('shipping_providers', 'shipping_provider_id')->nullOnDelete();
            $table->decimal('shipping_cost', 15, 2)->default(0);
            $table->string('shipping_courier_code', 50)->nullable();
            $table->string('shipping_courier_service', 50)->nullable();
            
            // Discount & DPP fields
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

            $table->softDeletes();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('orders');
    }
};
