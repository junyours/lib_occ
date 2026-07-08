<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Add civil status column after gender (or wherever appropriate)
            $table->enum('civil_status', ['single', 'married', 'divorced', 'widowed'])
                  ->nullable()
                  ->after('gender');
        });
    }

    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn('civil_status');
        });
    }
};