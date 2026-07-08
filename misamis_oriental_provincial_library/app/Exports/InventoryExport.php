<?php

namespace App\Exports;

use App\Models\Book;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class InventoryExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return Book::with('category')->get();
    }

    public function headings(): array
    {
        return ['ID', 'Title', 'Author', 'ISBN', 'Category', 'Location', 'Total Copies', 'Available Copies', 'Borrowed Copies'];
    }

    public function map($book): array
    {
        $borrowedCopies = $book->total_copies - $book->available_copies;
        
        return [
            $book->id,
            $book->title,
            $book->author,
            $book->isbn,
            $book->category->name ?? 'N/A',
            $book->location ?? 'N/A',
            $book->total_copies,
            $book->available_copies,
            $borrowedCopies,
        ];
    }
}