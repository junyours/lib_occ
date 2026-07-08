<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('borrowers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            
            // Personal Information
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->date('dob'); // date of birth
            $table->string('phone');
            
            // Valid ID
            $table->string('id_type');
            $table->string('id_number');
            
            // Address
            $table->string('city');
            $table->string('barangay');
            $table->string('street');
            $table->string('postal_code');
            
            // Borrower Type
            $table->enum('borrower_type', ['insider', 'outsider'])->default('insider');
            
            // For outsiders only
            $table->string('city_pass_path')->nullable();
            
            // Verification & Status
            $table->enum('verification_status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('borrowers');
    }
};