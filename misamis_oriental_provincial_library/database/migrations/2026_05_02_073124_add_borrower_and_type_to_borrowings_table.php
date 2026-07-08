<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            // Add 'type' column if it doesn't already exist
            if (!Schema::hasColumn('borrowings', 'type')) {
                $table->enum('type', ['borrowed_in', 'borrowed_out'])
                      ->after('status')
                      ->default('borrowed_out');
            }

            // Make due_date nullable (required for borrow-in)
            // This step requires the doctrine/dbal package
            if (Schema::hasColumn('borrowings', 'due_date')) {
                $table->date('due_date')->nullable()->change();
            }
        });
    }

    public function down()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropColumn('type');
            // Revert due_date to not nullable (if needed)
            $table->date('due_date')->nullable(false)->change();
        });
    }
};