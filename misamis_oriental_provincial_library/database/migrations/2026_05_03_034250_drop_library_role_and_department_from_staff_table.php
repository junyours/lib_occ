<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('staff', function (Blueprint $table) {
            if (Schema::hasColumn('staff', 'library_role')) {
                $table->dropColumn('library_role');
            }
            if (Schema::hasColumn('staff', 'department')) {
                $table->dropColumn('department');
            }
        });
    }

    public function down()
    {
        Schema::table('staff', function (Blueprint $table) {
            $table->string('library_role')->nullable();
            $table->string('department')->nullable();
        });
    }
};