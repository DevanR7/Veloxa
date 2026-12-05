<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 10)->unique();
            $table->boolean('is_hq')->default(false);
            $table->foreignId('inventory_source_branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('province_name', 100)->nullable();
            $table->string('city_name', 100)->nullable();
            $table->string('district_name', 100)->nullable();
            $table->unsignedBigInteger('subdistrict_id')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('contact_person', 100)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }
    public function down(): void {
        Schema::dropIfExists('branches');
    }
};
