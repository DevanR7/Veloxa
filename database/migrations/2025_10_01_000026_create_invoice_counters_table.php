<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('invoice_counters', function (Blueprint $table) {
            $table->id();
            // SUNTIKAN BRANCH_ID (Menggunakan cascadeOnDelete)
            $table->foreignId('branch_id')->nullable()->constrained('branches')->cascadeOnDelete();
            
            $table->string('ym', 6); 
            $table->string('counter_group', 20)->default('GENERAL'); 
            $table->unsignedInteger('last_sequence')->default(0);
            $table->timestamps();
            
            // JADIKAN KOMBINASI 3 KOLOM INI UNIQUE
            $table->unique(['branch_id', 'ym', 'counter_group'], 'inv_counters_branch_ym_group_unique');
        });
    }
    public function down(): void {
        Schema::dropIfExists('invoice_counters');
    }
};
