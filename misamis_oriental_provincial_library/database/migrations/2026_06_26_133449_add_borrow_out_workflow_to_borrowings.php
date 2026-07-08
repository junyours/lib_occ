<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->json('requested_data')->nullable()->after('status');
        });

        // If your status column is an ENUM, add new values.
        // If it's a string, skip this.
        // Example: existing ENUM('borrowed','returned') becomes:
        // DB::statement("ALTER TABLE borrowings MODIFY COLUMN status ENUM('pending','approved','located','borrowed','returned','rejected','overdue') NOT NULL DEFAULT 'pending'");
    }

    public function down()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropColumn('requested_data');
        });
    }
};