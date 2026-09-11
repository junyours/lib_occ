<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shelf_section_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shelf_section_id')->constrained()->onDelete('cascade');
            $table->string('row_code');          // e.g. "ROW-1", "TOP"
            $table->string('label')->nullable(); // e.g. "Top Row"
            $table->integer('sort_order')->default(0);
            $table->integer('max_capacity')->default(20);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shelf_section_rows');
    }
};
