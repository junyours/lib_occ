<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('damage_reports', function (Blueprint $table) {
            // Add copy_id column after book_id
            $table->foreignId('copy_id')
                  ->nullable()
                  ->after('book_id')
                  ->constrained('book_copies')
                  ->nullOnDelete();
        });
    }

    public function down()
    {
        Schema::table('damage_reports', function (Blueprint $table) {
            $table->dropForeign(['copy_id']);
            $table->dropColumn('copy_id');
        });
    }
};