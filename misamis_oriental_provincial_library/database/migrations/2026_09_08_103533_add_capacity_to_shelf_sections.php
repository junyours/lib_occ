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
        Schema::table('shelf_sections', function (Blueprint $table) {
            $table->integer('max_capacity')->default(20)->after('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shelf_sections', function (Blueprint $table) {
            $table->dropColumn('max_capacity');
        });
    }
};
