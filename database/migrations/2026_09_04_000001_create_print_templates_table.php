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
        Schema::create('print_templates', function (Blueprint $table) {
            $table->id();
            $table->string('module')->index(); // 'stock_opname', 'invoice', 'delivery_order', etc.
            $table->string('name');            // e.g. 'Format Standar Fisik', 'Format Ringkas Lapangan'
            $table->text('description')->nullable();
            $table->string('paper_size')->default('A4'); // 'A4', 'F4', 'Letter', 'faktur_half', 'faktur_full'
            $table->string('orientation')->default('P');  // 'P' (Portrait) or 'L' (Landscape)
            $table->json('margins')->nullable();         // {"top": 6, "bottom": 6, "left": 6, "right": 6}
            $table->json('header_config')->nullable();   // custom_title, show_logo, show_company_info, show_metadata, etc.
            $table->json('columns_config')->nullable();  // array of column items: key, label, width_pct, align, visible
            $table->json('footer_config')->nullable();   // signatures array, custom_notes, etc.
            $table->json('styling_config')->nullable();  // theme, font_size, border_width, border_color
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('print_templates');
    }
};
