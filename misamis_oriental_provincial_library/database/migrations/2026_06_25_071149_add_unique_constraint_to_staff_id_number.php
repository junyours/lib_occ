<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            // Check if column exists; if not, create it first
            if (!Schema::hasColumn('staff', 'id_number')) {
                $table->string('id_number')->nullable()->unique();
            } else {
                // If the column already exists, just add the unique index
                $table->unique('id_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            if (Schema::hasColumn('staff', 'id_number')) {
                $table->dropUnique(['id_number']);
            }
        });
    }
};