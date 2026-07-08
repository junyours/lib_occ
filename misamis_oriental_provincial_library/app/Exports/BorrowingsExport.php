<?php

namespace App\Exports;

use App\Models\Borrowing;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BorrowingsExport implements FromCollection, WithHeadings, WithMapping
{
    protected $status;

    public function __construct($status = null)
    {
        $this->status = $status;
    }

    public function collection()
    {
        $query = Borrowing::with(['borrower', 'book']);
        
        if ($this->status === 'active') {
            $query->where('status', 'borrowed');
        } elseif ($this->status === 'overdue') {
            $query->where('status', 'borrowed')->where('due_date', '<', now());
        }
        
        return $query->get();
    }

    public function headings(): array
    {
        return ['ID', 'Borrower Name', 'Borrower Email', 'Book Title', 'Book Author', 'Borrowed Date', 'Due Date', 'Returned Date', 'Status', 'Days Overdue'];
    }

    public function map($loan): array
    {
        $daysOverdue = 0;
        if ($loan->status === 'borrowed' && $loan->due_date < now()) {
            $daysOverdue = now()->diffInDays($loan->due_date);
        }

        return [
            $loan->id,
            $loan->borrower->name ?? 'N/A',
            $loan->borrower->email ?? 'N/A',
            $loan->book->title ?? 'N/A',
            $loan->book->author ?? 'N/A',
            $loan->borrowed_at->format('Y-m-d'),
            $loan->due_date->format('Y-m-d'),
            $loan->returned_at ? $loan->returned_at->format('Y-m-d') : 'Not returned',
            $loan->status === 'returned' ? 'Returned' : ($loan->isOverdue() ? 'Overdue' : 'Active'),
            $daysOverdue,
        ];
    }
}