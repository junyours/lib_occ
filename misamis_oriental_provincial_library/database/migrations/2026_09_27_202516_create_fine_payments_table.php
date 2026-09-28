<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('fine_payments', function (Blueprint $table) {
            $table->id();

            // ✅ FOREIGN KEY #1: fine_id → fines.id
            $table->foreignId('fine_id')
                  ->constrained('fines')
                  ->cascadeOnDelete();

            // ✅ FOREIGN KEY #2: borrower_id → borrowers.id
            $table->foreignId('borrower_id')
                  ->constrained('borrowers')
                  ->cascadeOnDelete();

            // ✅ FOREIGN KEY #3: received_by → users.id (staff/admin)
            $table->foreignId('received_by')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            // Payment details
            $table->decimal('amount', 10, 2);
            $table->string('payment_method')->default('cash');
            $table->timestamp('paid_at');

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['fine_id', 'paid_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('fine_payments');
    }
};