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
        });
    }

    public function down()
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->enum('borrower_type', ['insider', 'outsider'])->default('insider')->after('postal_code');
        });
    }
};