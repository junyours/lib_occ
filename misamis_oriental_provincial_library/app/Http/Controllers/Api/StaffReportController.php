<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BookCopy;
use App\Models\DamageReport;
use App\Models\LostReport;
use App\Models\Borrower;      // ✅ add
use App\Models\Category;      // ✅ add
use Illuminate\Http\Request;

class StaffReportController extends Controller
{
    // Unreturned books (currently borrowed)
    public function unreturned()
    {
        $borrowings = Borrowing::with(['book', 'borrower'])
            ->whereNull('returned_at')
            ->get()
            ->map(fn($b) => [
                'title' => $b->book->title,
                'borrower_name' => $b->borrower?->full_name ?? 'N/A',
                'due_date' => $b->due_date,
                'overdue' => $b->due_date && $b->due_date->isPast(),
            ]);
        return response()->json($borrowings);
    }

    // Inventory report
    public function inventory()
    {
        $books = Book::withCount(['copies as total_copies'])
            ->withCount(['copies as available_copies' => fn($q) => $q->where('status', 'available')])
            ->get(['id', 'title']);
        return response()->json($books);
    }

    // Most borrowed books
    public function mostBorrowed()
    {
        $books = Borrowing::select('book_id', \DB::raw('COUNT(*) as borrow_count'))
            ->with('book')
            ->groupBy('book_id')
            ->orderBy('borrow_count', 'desc')
            ->limit(10)
            ->get()
            ->map(fn($b) => [
                'title' => $b->book->title,
                'borrow_count' => $b->borrow_count,
            ]);
        return response()->json($books);
    }

    // List of borrowed books (currently active)
    public function borrowedList()
    {
        $borrowings = Borrowing::with(['book', 'borrower'])
            ->whereNull('returned_at')
            ->get()
            ->map(fn($b) => [
                'title' => $b->book->title,
                'borrower_name' => $b->borrower?->full_name ?? 'N/A',
                'borrowed_at' => $b->borrowed_at,
            ]);
        return response()->json($borrowings);
    }

    // List of overdue books
    public function overdueList()
    {
        $borrowings = Borrowing::with(['book', 'borrower'])
            ->whereNull('returned_at')
            ->where('due_date', '<', now())
            ->get()
            ->map(fn($b) => [
                'title' => $b->book->title,
                'borrower_name' => $b->borrower?->full_name ?? 'N/A',
                'due_date' => $b->due_date,
            ]);
        return response()->json($borrowings);
    }

    // Lost & Damage reports
    public function lostDamage()
    {
        $damage = DamageReport::with('book')->get()
            ->map(fn($d) => [
                'title' => $d->book->title,
                'report_type' => 'Damage',
                'status' => $d->status,
            ]);
        $lost = LostReport::with('book')->get()
            ->map(fn($l) => [
                'title' => $l->book->title,
                'report_type' => 'Lost',
                'status' => $l->status,
            ]);
        return response()->json($damage->concat($lost));
    }

    // ✅ NEW: Summary statistics for the reports dashboard
    public function summaryStats()
    {
        $totalBooks = Book::count();
        $totalBorrowers = Borrower::where('is_active', true)->count();
        $activeCirculation = Borrowing::whereNull('returned_at')->count();
        $overdue = Borrowing::whereNull('returned_at')
            ->where('due_date', '<', now())
            ->count();
        $categoriesCount = Category::count();
        $damageReports = DamageReport::where('status', 'pending')->count();
        $lostReports = LostReport::where('status', 'pending')->count();

        $totalBorrowings = Borrowing::count();
        $returned = Borrowing::whereNotNull('returned_at')->count();
        $returnRate = $totalBorrowings > 0 ? round(($returned / $totalBorrowings) * 100) : 0;

        return response()->json([
            'total_books' => $totalBooks,
            'total_borrowers' => $totalBorrowers,
            'active_circulation' => $activeCirculation,
            'overdue' => $overdue,
            'categories_count' => $categoriesCount,
            'damage_reports' => $damageReports,
            'lost_reports' => $lostReports,
            'return_rate' => $returnRate,
        ]);
    }
}