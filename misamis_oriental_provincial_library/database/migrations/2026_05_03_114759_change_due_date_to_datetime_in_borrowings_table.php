<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // 1. Fill existing NULL due_dates (if any)
        DB::statement("
            UPDATE borrowings 
            SET due_date = DATE_ADD(borrowed_at, INTERVAL 14 HOUR)
            WHERE due_date IS NULL AND type = 'borrowed_in'
        ");
        DB::statement("
            UPDATE borrowings 
            SET due_date = DATE_ADD(borrowed_at, INTERVAL 5 DAY)
            WHERE due_date IS NULL AND (type = 'borrowed_out' OR type IS NULL)
        ");

        // 2. Change column types to datetime (preserving NOT NULL)
        Schema::table('borrowings', function (Blueprint $table) {
            $table->datetime('due_date')->nullable(false)->change();
            $table->datetime('borrowed_at')->change(); // optional, but recommended
        });
    }

    public function down()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->date('due_date')->nullable(false)->change();
            $table->date('borrowed_at')->change();
        });
    }
};