<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // 1. Update existing NULL due_dates
        // For borrowings with type column (if exists) – use 14 days for borrow_out, 14 hours for borrow_in
        if (Schema::hasColumn('borrowings', 'type')) {
            DB::statement("
                UPDATE borrowings 
                SET due_date = DATE_ADD(borrowed_at, INTERVAL 14 DAY) 
                WHERE due_date IS NULL AND (type = 'borrowed_out' OR type IS NULL)
            ");
            DB::statement("
                UPDATE borrowings 
                SET due_date = DATE_ADD(borrowed_at, INTERVAL 14 HOUR) 
                WHERE due_date IS NULL AND type = 'borrowed_in'
            ");
        } else {
            // If no type column, default 14 days
            DB::statement("
                UPDATE borrowings 
                SET due_date = DATE_ADD(borrowed_at, INTERVAL 14 DAY) 
                WHERE due_date IS NULL
            ");
        }

        // 2. Make sure due_date is NOT NULL (if it became nullable due to earlier alter)
        Schema::table('borrowings', function (Blueprint $table) {
            $table->date('due_date')->nullable(false)->change();
        });
    }

    public function down()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->date('due_date')->nullable()->change();
        });
    }
};