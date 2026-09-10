<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            if (!Schema::hasColumn('borrowings', 'created_by')) {
                if (Schema::hasColumn('borrowings', 'borrower_id')) {
                    $table->foreignId('created_by')->nullable()->after('borrower_id')->constrained('users')->nullOnDelete();
                } else {
                    $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            if (Schema::hasColumn('borrowings', 'created_by')) {
                $table->dropForeign(['created_by']);
                $table->dropColumn('created_by');
            }
        });
    }
};