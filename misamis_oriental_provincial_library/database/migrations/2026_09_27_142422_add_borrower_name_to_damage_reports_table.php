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
        Schema::table('damage_reports', function (Blueprint $table) {
            $table->string('borrower_name')->nullable()->after('reported_by');
        });
    }

    public function down()
    {
        Schema::table('damage_reports', function (Blueprint $table) {
            $table->dropColumn('borrower_name');
        });
    }
};
