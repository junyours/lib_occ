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
        Schema::create('floor_layouts', function (Blueprint $table) {
            $table->id();
            $table->string('name');               // e.g., "Ground Floor"
            $table->string('slug')->unique();     // "ground", "second", "third"
            $table->string('background_image')->nullable();
            $table->integer('entrance_x')->default(50);
            $table->integer('entrance_y')->default(400);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('floor_layouts');
    }
};
