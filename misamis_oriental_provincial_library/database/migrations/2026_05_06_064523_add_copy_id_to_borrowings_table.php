<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->foreignId('copy_id')->nullable()->after('book_id')->constrained('book_copies')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropForeign(['copy_id']);
            $table->dropColumn('copy_id');
        });
    }
};