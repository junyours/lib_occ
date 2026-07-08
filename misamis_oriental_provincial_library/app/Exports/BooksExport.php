<?php

namespace App\Exports;

use App\Models\Book;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BooksExport implements FromCollection, WithHeadings, WithMapping
{
    protected $books;

    public function __construct($books = null)
    {
        $this->books = $books;
    }

    public function collection()
    {
        if ($this->books) {
            return $this->books;
        }
        return Book::with('category')->get();
    }

    public function headings(): array
    {
        return ['ID', 'Title', 'Author', 'ISBN', 'Category', 'Location', 'Year', 'Total Copies', 'Available Copies', 'Status'];
    }

    public function map($book): array
    {
        return [
            $book->id,
            $book->title,
            $book->author,
            $book->isbn,
            $book->category->name ?? 'N/A',
            $book->location ?? 'N/A',
            $book->year ?? 'N/A',
            $book->total_copies,
            $book->available_copies,
            $book->available_copies > 0 ? 'Available' : 'Borrowed',
        ];
    }
}