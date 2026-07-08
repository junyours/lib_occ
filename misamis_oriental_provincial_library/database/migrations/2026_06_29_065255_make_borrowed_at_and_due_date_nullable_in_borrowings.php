<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE borrowings MODIFY borrowed_at TIMESTAMP NULL");
        DB::statement("ALTER TABLE borrowings MODIFY due_date TIMESTAMP NULL");
    }

    public function down()
    {
        DB::statement("ALTER TABLE borrowings MODIFY borrowed_at TIMESTAMP NOT NULL");
        DB::statement("ALTER TABLE borrowings MODIFY due_date TIMESTAMP NOT NULL");
    }
};