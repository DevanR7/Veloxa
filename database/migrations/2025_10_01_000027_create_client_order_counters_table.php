<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_order_counters', function (Blueprint $table) {
            $table->id(); // KEMBALIKAN ID STANDAR
            $table->string('ym', 6); // HILANGKAN ->primary() DARI SINI
            $table->unsignedInteger('last_sequence')->default(0);
            $table->foreignId('branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->timestamps();
            
            // GUNAKAN UNIQUE INDEX SEBAGAI GANTI PRIMARY KEY
            $table->unique(['branch_id', 'ym']);
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('client_order_counters');
    }
};
