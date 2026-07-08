<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Add missing columns (if they don't already exist)
            if (!Schema::hasColumn('borrowers', 'country')) {
                $table->string('country')->after('id_number')->nullable();
            }
            if (!Schema::hasColumn('borrowers', 'province')) {
                $table->string('province')->after('country')->nullable();
            }
            if (!Schema::hasColumn('borrowers', 'gender')) {
                $table->enum('gender', ['male', 'female', 'prefer_not_to_say'])->nullable()->after('phone');
            }
            if (!Schema::hasColumn('borrowers', 'civil_status')) {
                $table->enum('civil_status', ['single', 'married', 'widowed', 'separated', 'annulled'])->nullable()->after('gender');
            }
            // Remove dob if it still exists
            if (Schema::hasColumn('borrowers', 'dob')) {
                $table->dropColumn('dob');
            }
        });
    }

    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->dropColumn(['country', 'province', 'gender', 'civil_status']);
            $table->date('dob')->nullable();
        });
    }
};