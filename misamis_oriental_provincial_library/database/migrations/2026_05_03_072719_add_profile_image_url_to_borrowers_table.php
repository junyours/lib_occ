<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->string('profile_image_url')->nullable()->after('postal_code');
        });
    }

    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn('profile_image_url');
        });
    }
};