<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->id('po_id');
            
            // SUNTIKAN BRANCH_ID
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();

            $table->string('po_number', 50)->unique();
            $table->string('efaktur_number', 100)->nullable();
            $table->string('supplier_invoice_number')->nullable();
            $table->foreignId('supplier_id')->constrained('suppliers', 'supplier_id');
            $table->unsignedBigInteger('project_id')->nullable();
            $table->foreignId('requester_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('user_id_admin')->constrained('users', 'user_id');
            $table->date('order_date')->index();
            $table->date('due_date')->nullable();
            $table->date('expected_delivery_date')->nullable();
            $table->decimal('total_amount', 20, 2);
            $table->decimal('subtotal', 20, 2)->nullable();
            
            $table->string('currency_code', 3)->default('IDR');
            $table->decimal('exchange_rate', 20, 6)->default(1.000000);
            // $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            
            $table->foreignId('tax_id')->nullable()->constrained('taxes')->nullOnDelete();
            $table->foreignId('withholding_tax_id')->nullable()->constrained('taxes')->nullOnDelete();
            $table->decimal('withholding_tax_amount', 15, 2)->default(0);
            $table->boolean('apply_disc_fee')->default(false);
            $table->decimal('disc_fee_percent', 5, 2)->nullable();
            $table->decimal('disc_fee_amount', 20, 2)->nullable();
            $table->boolean('apply_rounding_discount')->default(false);
            $table->decimal('rounding_discount_amount', 20, 2)->nullable();
            $table->boolean('use_custom_dpp_factor')->default(false);
            $table->decimal('custom_dpp_factor', 12, 8)->nullable();
            $table->decimal('taxable_amount', 20, 2)->nullable();
            $table->decimal('dpp', 20, 2)->nullable();
            $table->decimal('ppn', 20, 2)->nullable();
            $table->decimal('grand_total', 20, 2)->nullable();
            $table->decimal('amount_paid', 20, 2)->default(0);
            $table->decimal('total_refunded', 20, 2)->default(0);
            $table->decimal('total_returned', 20, 2)->default(0);
            $table->enum('status', ['draft', 'ordered', 'completed', 'cancelled'])->default('draft')->index();
            $table->enum('payment_status', ['unpaid', 'paid', 'partially_paid'])->default('unpaid');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('purchase_orders');
    }
};
