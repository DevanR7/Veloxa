<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('taxes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tax_type')->default('ppn'); // ppn, pph_21, pph_23, pph_4_2
            $table->boolean('is_withholding')->default(false);
            $table->decimal('rate', 5, 2);
            $table->foreignId('chart_of_account_id')->nullable()->constrained('chart_of_accounts', 'account_id')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('taxes');
    }
};
