<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Set default 'N/A' for these fields so manual staff entries won't fail
            $table->string('id_type')->default('N/A')->change();
            $table->string('id_number')->default('N/A')->change();
            $table->string('city')->default('N/A')->change();
            $table->string('barangay')->default('N/A')->change();
            $table->string('street')->default('N/A')->change();
            $table->string('postal_code')->default('N/A')->change();
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Revert – removing defaults (be cautious, this may fail if there are nulls)
            $table->string('id_type')->default(null)->change();
            $table->string('id_number')->default(null)->change();
            $table->string('city')->default(null)->change();
            $table->string('barangay')->default(null)->change();
            $table->string('street')->default(null)->change();
            $table->string('postal_code')->default(null)->change();
        });
    }
};