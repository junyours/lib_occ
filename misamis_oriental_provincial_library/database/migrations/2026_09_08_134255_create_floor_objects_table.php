<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('floor_objects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('floor_layout_id')->constrained('floor_layouts')->onDelete('cascade');
            $table->string('type', 50); // table, chair, entrance, counter, pillar, custom
            $table->string('label', 100)->nullable();
            $table->integer('x_position')->default(100);
            $table->integer('y_position')->default(100);
            $table->integer('width')->default(80);
            $table->integer('height')->default(60);
            $table->integer('rotation')->default(0);
            $table->string('color', 20)->nullable(); // hex color
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('floor_objects');
    }
};
