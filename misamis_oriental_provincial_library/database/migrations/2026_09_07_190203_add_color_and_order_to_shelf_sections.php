<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shelf_sections', function (Blueprint $table) {
            $table->string('color')->default('#3b82f6')->after('label'); // Hex color for canvas rendering
            $table->integer('sort_order')->default(0)->after('color');   // Display order within a shelf
        });
    }

    public function down(): void
    {
        Schema::table('shelf_sections', function (Blueprint $table) {
            $table->dropColumn(['color', 'sort_order']);
        });
    }
};
