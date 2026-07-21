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
        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('employee_id')->constrained()->nullOnDelete();
            $table->foreignId('job_title_id')->nullable()->after('department_id')->constrained()->nullOnDelete();
            $table->decimal('basic_salary', 15, 2)->nullable()->after('job_title_id');
            $table->date('probation_end_date')->nullable()->after('end_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('employee_contracts', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropForeign(['job_title_id']);
            $table->dropColumn(['department_id', 'job_title_id', 'basic_salary', 'probation_end_date']);
        });
    }
};
