<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            if (Schema::hasColumn('borrowers', 'borrower_type')) {
                $table->dropColumn('borrower_type');
            }
            if (Schema::hasColumn('borrowers', 'city_pass_path')) {
                $table->dropColumn('city_pass_path');
            }
        });
    }

    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->enum('borrower_type', ['insider', 'outsider'])->nullable()->after('postal_code');
            $table->string('city_pass_path')->nullable()->after('borrower_type');
        });
    }
};