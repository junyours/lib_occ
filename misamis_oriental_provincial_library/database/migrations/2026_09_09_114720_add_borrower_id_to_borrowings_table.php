<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            // Add borrower_id FK referencing the borrowers table
            if (!Schema::hasColumn('borrowings', 'borrower_id')) {
                $table->foreignId('borrower_id')
                      ->nullable()
                      ->after('id')
                      ->constrained('borrowers')
                      ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowings', function (Blueprint $table) {
            if (Schema::hasColumn('borrowings', 'borrower_id')) {
                $table->dropForeign(['borrower_id']);
                $table->dropColumn('borrower_id');
            }
        });
    }
};
