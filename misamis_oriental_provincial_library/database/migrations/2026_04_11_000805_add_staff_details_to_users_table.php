<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
        $table->string('phone')->nullable();
        $table->string('department')->nullable();
        $table->string('library_role')->nullable();
        $table->date('hire_date')->nullable();
        $table->string('reference_code')->unique()->nullable();
        $table->boolean('is_active')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['phone', 'department', 'library_role', 'hire_date', 'reference_code', 'is_active']);
        });
    }
};
