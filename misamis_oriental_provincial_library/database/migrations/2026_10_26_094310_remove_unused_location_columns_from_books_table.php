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
        Schema::table('books', function (Blueprint $table) {
            // ✅ Tangtangon ang mga columns nga wala nay gamit
            $table->dropColumn([
                'target_x', 
                'target_y', 
                'route_data'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            // Ibalik ang columns kung kinahanglan i-rollback
            $table->decimal('target_x', 8, 2)->nullable();
            $table->decimal('target_y', 8, 2)->nullable();
            $table->json('route_data')->nullable();
        });
    }
};