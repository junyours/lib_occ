<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('book_copies', function (Blueprint $table) {
            $table->string('barcode_image')->nullable()->after('barcode');
        });
    }

    public function down()
    {
        Schema::table('book_copies', function (Blueprint $table) {
            $table->dropColumn('barcode_image');
        });
    }
};