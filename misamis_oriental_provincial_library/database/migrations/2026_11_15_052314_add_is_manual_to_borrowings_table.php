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
    Schema::table('borrowings', function (Blueprint $table) {
        // ✅ Default false, aron ang tanang existing records kay NOT manual
        $table->boolean('is_manual')->default(false)->after('type');
    });
}

public function down()
{
    Schema::table('borrowings', function (Blueprint $table) {
        $table->dropColumn('is_manual');
    });
}
};
