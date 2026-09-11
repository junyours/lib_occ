<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = ['phone', 'department', 'library_role', 'hire_date', 'reference_code', 'is_active'];

            foreach ($columns as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Re-add columns here if you ever need to rollback
            $table->string('phone')->nullable();
            $table->string('department')->nullable();
            $table->string('library_role')->nullable();
            $table->date('hire_date')->nullable();
            $table->string('reference_code')->nullable();
            $table->boolean('is_active')->default(true);
        });
    }
};