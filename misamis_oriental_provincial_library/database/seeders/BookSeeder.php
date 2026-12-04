<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $fiction     = Category::where('name', 'Fiction')->first();
        $nonFiction  = Category::where('name', 'Non-Fiction')->first();
        $science     = Category::where('name', 'Science')->first();
        $technology  = Category::where('name', 'Technology')->first();
        $history     = Category::where('name', 'History')->first();

        // Get actual shelf row IDs from shelf_section_rows
        $getRowId = function ($sectionCode) {
            return DB::table('shelf_section_rows')
                ->join(
                    'shelf_sections',
                    'shelf_section_rows.shelf_section_id',
                    '=',
                    'shelf_sections.id'
                )
                ->where('shelf_sections.section_code', $sectionCode)
                ->orderBy('shelf_section_rows.id')
                ->value('shelf_section_rows.id');
        };

        $sectionA1 = $getRowId('A-1');
        $sectionA2 = $getRowId('A-2');
        $sectionB1 = $getRowId('B-1');
        $sectionC1 = $getRowId('C-1');

        $books = [
            [
                'title'                => 'The Great Gatsby',
                'author'               => 'F. Scott Fitzgerald',
                'isbn'                 => '978-0743273565',
                'call_number'          => 'FIC-001',
                'category_id'          => $fiction?->id,
                'shelf_section_row_id' => $sectionA1,
                'year'                 => 1925,
                'is_active'            => true,
                'copies'               => 3,
            ],
            [
                'title'                => 'To Kill a Mockingbird',
                'author'               => 'Harper Lee',
                'isbn'                 => '978-0061935466',
                'call_number'          => 'FIC-002',
                'category_id'          => $fiction?->id,
                'shelf_section_row_id' => $sectionA1,
                'year'                 => 1960,
                'is_active'            => true,
                'copies'               => 2,
            ],
            [
                'title'                => 'Sapiens: A Brief History of Humankind',
                'author'               => 'Yuval Noah Harari',
                'isbn'                 => '978-0062316097',
                'call_number'          => 'SCI-001',
                'category_id'          => $nonFiction?->id,
                'shelf_section_row_id' => $sectionA2,
                'year'                 => 2011,
                'is_active'            => true,
                'copies'               => 4,
            ],
            [
                'title'                => 'A Brief History of Time',
                'author'               => 'Stephen Hawking',
                'isbn'                 => '978-0553380163',
                'call_number'          => 'SCI-002',
                'category_id'          => $science?->id,
                'shelf_section_row_id' => $sectionB1,
                'year'                 => 1988,
                'is_active'            => true,
                'copies'               => 2,
            ],
            [
                'title'                => 'Clean Code',
                'author'               => 'Robert C. Martin',
                'isbn'                 => '978-0132350884',
                'call_number'          => 'TECH-001',
                'category_id'          => $technology?->id,
                'shelf_section_row_id' => $sectionB1,
                'year'                 => 2008,
                'is_active'            => true,
                'copies'               => 2,
            ],
            [
                'title'                => 'The Art of War',
                'author'               => 'Sun Tzu',
                'isbn'                 => '978-1599869773',
                'call_number'          => 'HIST-001',
                'category_id'          => $history?->id,
                'shelf_section_row_id' => $sectionC1,
                'year'                 => null,
                'is_active'            => true,
                'copies'               => 3,
            ],
            [
                'title'                => 'Thinking, Fast and Slow',
                'author'               => 'Daniel Kahneman',
                'isbn'                 => '978-0374533557',
                'call_number'          => 'NFIC-001',
                'category_id'          => $nonFiction?->id,
                'shelf_section_row_id' => $sectionA2,
                'year'                 => 2011,
                'is_active'            => true,
                'copies'               => 2,
            ],
            [
                'title'                => 'Introduction to Algorithms',
                'author'               => 'Thomas H. Cormen',
                'isbn'                 => '978-0262033848',
                'call_number'          => 'TECH-002',
                'category_id'          => $technology?->id,
                'shelf_section_row_id' => $sectionB1,
                'year'                 => 2009,
                'is_active'            => true,
                'copies'               => 1,
            ],
        ];

        foreach ($books as $bookData) {
            $copies = $bookData['copies'];
            unset($bookData['copies']);

            $book = Book::updateOrCreate(
                ['isbn' => $bookData['isbn']],
                $bookData
            );

            // Seed book copies only if none exist yet
            if ($book->copies()->count() === 0) {
                for ($i = 1; $i <= $copies; $i++) {
                    BookCopy::create([
                        'book_id' => $book->id,
                        'barcode' => 'BK-' .
                            str_pad($book->id, 4, '0', STR_PAD_LEFT) . '-' .
                            str_pad($i, 3, '0', STR_PAD_LEFT),
                        'status' => 'available',
                    ]);
                }
            }

            $this->command->info(
                "Seeded \"{$book->title}\" with {$copies} copy/copies."
            );
        }
    }
}
