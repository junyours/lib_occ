<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;

class BookCopyMigrationSeeder extends Seeder
{
    public function run()
    {
        $books = Book::all();
        foreach ($books as $book) {
            // Use getOriginal() to bypass the accessor
            $total = $book->getOriginal('total_copies');
            $available = $book->getOriginal('available_copies');
            
            for ($i = 1; $i <= $total; $i++) {
                $status = ($i <= $available) ? 'available' : 'borrowed';
                $barcode = 'BK-' . $book->id . '-' . str_pad($i, 3, '0', STR_PAD_LEFT);
                BookCopy::create([
                    'book_id' => $book->id,
                    'barcode' => $barcode,
                    'status' => $status,
                ]);
            }
            $this->command->info("Created $total copies for book ID {$book->id}");
        }

        $borrowings = Borrowing::whereNull('returned_at')->where('status', 'borrowed')->get();
        foreach ($borrowings as $borrowing) {
            $copy = BookCopy::where('book_id', $borrowing->book_id)
                ->where('status', 'borrowed')
                ->whereDoesntHave('borrowings', function ($q) {
                    $q->whereNull('returned_at');
                })
                ->first();

            if ($copy) {
                $borrowing->copy_id = $copy->id;
                $borrowing->save();
                $this->command->info("Assigned copy {$copy->barcode} to borrowing #{$borrowing->id}");
            } else {
                $copy = BookCopy::create([
                    'book_id' => $borrowing->book_id,
                    'barcode' => 'BK-' . $borrowing->book_id . '-FALLBACK',
                    'status' => 'borrowed',
                ]);
                $borrowing->copy_id = $copy->id;
                $borrowing->save();
                $this->command->warn("Created fallback copy for borrowing #{$borrowing->id}");
            }
        }

        $this->command->info('Migration completed.');
    }
}