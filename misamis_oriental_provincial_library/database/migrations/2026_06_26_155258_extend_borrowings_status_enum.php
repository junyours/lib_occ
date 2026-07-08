<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Modify the ENUM to include all new status values
        DB::statement("ALTER TABLE borrowings MODIFY COLUMN status ENUM('pending','approved','located','borrowed','returned','rejected','overdue') NOT NULL DEFAULT 'pending'");
    }

    public function down()
    {
        // Revert to original ENUM (optional)
        DB::statement("ALTER TABLE borrowings MODIFY COLUMN status ENUM('borrowed','returned') NOT NULL DEFAULT 'borrowed'");
    }
};

