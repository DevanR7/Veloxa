<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_user_access', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_user_id')
                ->constrained('client_users', 'client_user_id')
                ->cascadeOnDelete();
            $table->foreignId('client_id')
                ->constrained('clients', 'client_id')
                ->cascadeOnDelete();
            $table->boolean('is_default')->default(false);
            $table->string('role', 50)->default('staff');
            $table->timestamps();

            $table->unique(['client_user_id', 'client_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_user_access');
    }
};
