<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Enhance job_titles with level/grade system and salary banding.
     * Aligns with SAP HCM Pay Scale Group concept.
     */
    public function up(): void
    {
        Schema::table('job_titles', function (Blueprint $table) {
            $table->string('code', 20)
                  ->nullable()
                  ->unique()
                  ->after('id');

            $table->unsignedSmallInteger('level')
                  ->default(1)
                  ->after('name')
                  ->comment('1=Staff, 2=Senior, 3=Supervisor, 4=Manager, 5=Director');

            $table->decimal('min_salary', 15, 2)
                  ->nullable()
                  ->after('level');

            $table->decimal('max_salary', 15, 2)
                  ->nullable()
                  ->after('min_salary');

            $table->text('description')
                  ->nullable()
                  ->after('max_salary');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_titles', function (Blueprint $table) {
            $table->dropColumn(['code', 'level', 'min_salary', 'max_salary', 'description']);
        });
    }
};
