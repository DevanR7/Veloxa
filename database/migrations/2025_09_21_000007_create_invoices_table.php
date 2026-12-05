<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id('invoice_id');
            
            // SUNTIKAN BRANCH_ID
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();

            $table->string('invoice_number', 50)->unique();
            $table->string('efaktur_number', 100)->nullable();
            $table->boolean('is_efaktur_exported')->default(false);
            $table->dateTime('efaktur_exported_at')->nullable();
            $table->foreignId('client_id')->constrained('clients', 'client_id');
            $table->unsignedBigInteger('project_id')->nullable();
            $table->foreignId('tax_id')->nullable()->constrained('taxes')->nullOnDelete();
            $table->foreignId('withholding_tax_id')->nullable()->constrained('taxes')->nullOnDelete();
            $table->decimal('withholding_tax_amount', 15, 2)->default(0);
            $table->foreignId('employee_id_sales')->nullable()->constrained('employees')->nullOnDelete();
            $table->foreignId('serving_employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->decimal('primary_commission_percentage', 5, 2)->default(100.00);
            $table->decimal('serving_commission_percentage', 5, 2)->default(0.00);
            $table->date('order_date')->index();
            $table->date('due_date');
            
            // Calculator Fields
            $table->decimal('subtotal', 20, 2)->default(0);
            $table->decimal('discount_percentage', 5, 2)->default(0); 
            $table->decimal('discount_amount', 20, 2)->default(0);
            
            $table->string('currency_code', 3)->default('IDR');
            $table->decimal('exchange_rate', 20, 6)->default(1.000000);
            // $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            
            // Flexibilitas PKP / Diskon tambahan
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
            
            // total_amount di sistem lama Invoice adalah Grand Total. Kita tetap pertahankan agar tidak pecah.
            $table->decimal('total_amount', 20, 2)->default(0.00); 
            
            $table->decimal('amount_paid', 20, 2)->default(0.00);
            $table->decimal('total_refunded', 20, 2)->default(0);
            
            $table->enum('status', ['draft','pending_approval','unpaid', 'partially_paid', 'paid', 'overdue', 'cancelled'])->default('draft')->index();
            $table->enum('delivery_status', ['pending', 'processing', 'packing', 'shipping', 'delivered', 'returned'])->default('pending')->index();
            $table->foreignId('shipping_provider_id')->nullable()->constrained('shipping_providers', 'shipping_provider_id')->nullOnDelete();
            $table->decimal('shipping_cost', 20, 2)->default(0);
            $table->string('shipping_courier_code', 50)->nullable();
            $table->string('shipping_courier_service', 50)->nullable();
            $table->string('shipping_tracking_number', 100)->nullable();
            $table->string('pending_snap_token')->nullable();
            $table->string('pending_snap_order_id')->nullable();
            $table->timestamp('pending_snap_expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->text('system_notes')->nullable();
            $table->string('payment_link')->nullable();
            $table->dateTime('payment_link_expires_at')->nullable();
            $table->integer('total_coly')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('invoices');
    }
};
