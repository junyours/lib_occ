<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->integer('age')->nullable()->after('civil_status');
        });
    }

    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn('age');
        });
    }
};
