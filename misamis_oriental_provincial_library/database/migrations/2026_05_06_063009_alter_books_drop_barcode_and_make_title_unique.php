<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            // Drop 'barcode' column only if it exists
            if (Schema::hasColumn('books', 'barcode')) {
                $table->dropColumn('barcode');
            }

            // Make 'title' unique (if not already unique)
            $table->unique('title');
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            // Restore 'barcode' column if needed
            if (!Schema::hasColumn('books', 'barcode')) {
                $table->string('barcode')->unique();
            }

            // Drop the unique index from 'title'
            $table->dropUnique(['title']);
        });
    }
};