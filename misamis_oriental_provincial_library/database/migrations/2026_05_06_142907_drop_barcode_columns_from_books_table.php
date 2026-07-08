<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            if (Schema::hasColumn('books', 'barcode_number')) {
                $table->dropColumn('barcode_number');
            }
            if (Schema::hasColumn('books', 'barcode_image')) {
                $table->dropColumn('barcode_image');
            }
            if (Schema::hasColumn('books', 'barcode')) {
                $table->dropColumn('barcode');
            }
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            $table->string('barcode_number')->nullable();
            $table->string('barcode_image')->nullable();
            $table->string('barcode')->nullable();
        });
    }
};