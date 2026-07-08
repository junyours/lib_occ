<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            // Set default 'N/A' for these fields
            $table->string('id_type')->default('N/A')->change();
            $table->string('id_number')->default('N/A')->change();
            $table->string('city')->default('N/A')->change();
            $table->string('barangay')->default('N/A')->change();
            $table->string('street')->default('N/A')->change();
            $table->string('postal_code')->default('N/A')->change();
            $table->string('province')->default('N/A')->change(); // ✅ Added
            $table->string('country')->default('N/A')->change();  // ✅ Added
            
            // If 'dob' column exists, make it nullable or add default
            if (Schema::hasColumn('borrowers', 'dob')) {
                $table->date('dob')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('borrowers', function (Blueprint $table) {
            $table->string('id_type')->default(null)->change();
            $table->string('id_number')->default(null)->change();
            $table->string('city')->default(null)->change();
            $table->string('barangay')->default(null)->change();
            $table->string('street')->default(null)->change();
            $table->string('postal_code')->default(null)->change();
            $table->string('province')->default(null)->change();
            $table->string('country')->default(null)->change();
            if (Schema::hasColumn('borrowers', 'dob')) {
                $table->date('dob')->nullable(false)->change();
            }
        });
    }
};