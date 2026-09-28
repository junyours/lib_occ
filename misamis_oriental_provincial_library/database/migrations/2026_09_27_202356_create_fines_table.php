<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('fines', function (Blueprint $table) {
            $table->id();

            // Foreign keys (maghimo og LINYA sa phpMyAdmin Designer)
            $table->foreignId('borrower_id')
                  ->constrained('borrowers')
                  ->cascadeOnDelete();

            $table->foreignId('borrowing_id')
                  ->nullable()
                  ->constrained('borrowings')
                  ->nullOnDelete();

            $table->foreignId('book_id')
                  ->constrained('books')
                  ->cascadeOnDelete();

            $table->foreignId('copy_id')
                  ->nullable()
                  ->constrained('book_copies')
                  ->nullOnDelete();

            // Specific copy info (redundant, pero dali ma-access)
            $table->string('barcode')->nullable();

            // Amounts
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('balance', 10, 2)->default(0);

            // Status: unpaid | partially_paid | paid | lost
            $table->string('status')->default('unpaid');

            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->index(['borrower_id', 'status']);
            $table->index('barcode');
        });
    }

    public function down()
    {
        Schema::dropIfExists('fines');
    }
};