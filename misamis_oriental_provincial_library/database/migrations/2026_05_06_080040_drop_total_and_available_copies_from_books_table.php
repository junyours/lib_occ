<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('books', function (Blueprint $table) {
            if (Schema::hasColumn('books', 'total_copies')) {
                $table->dropColumn('total_copies');
            }
            if (Schema::hasColumn('books', 'available_copies')) {
                $table->dropColumn('available_copies');
            }
        });
    }

    public function down()
    {
        Schema::table('books', function (Blueprint $table) {
            $table->integer('total_copies')->nullable()->after('year');
            $table->integer('available_copies')->nullable()->after('total_copies');
        });
    }
};