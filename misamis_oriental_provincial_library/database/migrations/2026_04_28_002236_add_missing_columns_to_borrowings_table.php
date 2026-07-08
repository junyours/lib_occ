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
            // Add borrowed_by column (staff who processed the loan)
            if (!Schema::hasColumn('borrowings', 'borrowed_by')) {
                $table->foreignId('borrowed_by')->nullable()->after('book_id')->constrained('users')->onDelete('set null');
            }
            
            // Add notes column
            if (!Schema::hasColumn('borrowings', 'notes')) {
                $table->text('notes')->nullable()->after('status');
            }
        });
        
        // Modify status enum to include 'overdue'
        DB::statement("ALTER TABLE borrowings MODIFY COLUMN status ENUM('borrowed', 'returned', 'overdue') NOT NULL DEFAULT 'borrowed'");
    }

    public function down()
    {
        Schema::table('borrowings', function (Blueprint $table) {
            $table->dropForeign(['borrowed_by']);
            $table->dropColumn(['borrowed_by', 'notes']);
        });
        
        // Revert status enum back to original
        DB::statement("ALTER TABLE borrowings MODIFY COLUMN status ENUM('borrowed', 'returned') NOT NULL DEFAULT 'borrowed'");
    }
};