<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Remove date of birth column
            $table->dropColumn('dob');
            // Add gender column after phone (or wherever appropriate)
            $table->enum('gender', ['male', 'female', 'other'])->nullable()->after('phone');
        });
    }

    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Revert changes
            $table->date('dob')->nullable()->after('middle_name');
            $table->dropColumn('gender');
        });
    }
};