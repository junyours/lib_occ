<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // First null-out all books so the FK drop succeeds
        Schema::table('books', function (Blueprint $table) {
            $table->dropForeign(['shelf_section_id']);
            $table->dropColumn('shelf_section_id');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('shelf_section_row_id')
                  ->nullable()
                  ->constrained('shelf_section_rows')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropForeign(['shelf_section_row_id']);
            $table->dropColumn('shelf_section_row_id');
        });

        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('shelf_section_id')
                  ->nullable()
                  ->constrained()
                  ->onDelete('set null');
        });
    }
};
