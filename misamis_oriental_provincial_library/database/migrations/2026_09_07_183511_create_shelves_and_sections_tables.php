<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Shelves table (Stores X, Y coordinates and dimensions)
        Schema::create('shelves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('floor_layout_id')->constrained()->onDelete('cascade');
            $table->string('code');          // e.g., "SHELF-A"
            $table->string('name')->nullable(); // e.g., "Science Fiction Bookshelf"
            $table->integer('x_position')->default(100);
            $table->integer('y_position')->default(100);
            $table->integer('width')->default(120);
            $table->integer('height')->default(60);
            $table->integer('rotation')->default(0); // 0, 90, 180 degrees
            $table->timestamps();
        });

        // 2. Shelf Sections table (e.g., Tier 1, Tier 2, Shelf A - Side 1)
        Schema::create('shelf_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shelf_id')->constrained()->onDelete('cascade');
            $table->string('section_code'); // e.g., "SEC-1", "TIER-3"
            $table->string('label')->nullable();  // e.g., "Top Shelf - Left Side"
            $table->timestamps();
        });

        // 3. Update Books table to link to shelf_sections instead of floor directly
        Schema::table('books', function (Blueprint $table) {
            $table->foreignId('shelf_section_id')->nullable()->constrained()->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('books', function (Blueprint $table) {
            $table->dropForeign(['shelf_section_id']);
        });
        Schema::dropIfExists('shelf_sections');
        Schema::dropIfExists('shelves');
    }
};