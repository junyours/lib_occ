<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('books', function (Blueprint $table) {
            // Drop foreign key first before dropping column
            $table->dropForeign(['floor_layout_id']);
            $table->dropColumn('floor_layout_id');

            // Drop shelf_id if it exists on your books table
            // $table->dropForeign(['shelf_id']);
            // $table->dropColumn('shelf_id');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('floor_layout_id')->nullable()->constrained('floor_layouts')->nullOnDelete();
            // $table->foreignId('shelf_id')->nullable()->constrained('shelves')->nullOnDelete();
        });
    }
};