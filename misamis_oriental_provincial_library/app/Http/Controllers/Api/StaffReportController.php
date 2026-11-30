<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\DamageReport;
use App\Models\LostReport;
use App\Models\Borrower;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffReportController extends Controller
{
    // 1. Unreturned books
    public function unreturned(Request $request)
    {
        $query = Borrowing::with(['book.category', 'borrower'])
            ->whereNull('returned_at');

        if ($request->filled('date_from')) {
            $query->whereDate('due_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('due_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('book', fn($b) => $b->where('title', 'like', "%{$search}%"))
                  ->orWhereHas('borrower', fn($b) => $b->where('full_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('category')) {
            $category = $request->category;
            $query->whereHas('book.category', fn($q) => $q->where('name', $category));
        }

        $rows = $query->get()->map(fn($b) => [
            'title' => $b->book?->title ?? 'Unknown Book',
            'category' => $b->book?->category?->name ?? '',
            'borrower_name' => $b->borrower?->full_name ?? 'N/A',
            'borrowed_at' => $b->borrowed_at,
            'due_date' => $b->due_date,
            'status' => $b->due_date && $b->due_date->isPast() ? 'overdue' : 'borrowed',
            'overdue' => $b->due_date && $b->due_date->isPast(),
        ]);

        if ($request->status === 'overdue') {
            $rows = $rows->where('overdue', true);
        } elseif ($request->status === 'borrowed') {
            $rows = $rows->where('overdue', false);
        }

        return response()->json($rows->values());
    }

    // 2. Inventory
    public function inventory(Request $request)
    {
        $query = Book::with('category')
            ->withCount(['copies as total_copies'])
            ->withCount([
                'copies as available_copies' => fn($q) => $q->where('status', 'available')
            ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn($q) =>
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('author', 'like', "%{$search}%")
            );
        }

        if ($request->filled('category')) {
            $category = $request->category;
            $query->whereHas('category', fn($q) => $q->where('name', $category));
        }

        $books = $query->get()->map(fn($book) => [
            'title' => $book->title,
            'author' => $book->author,
            'category' => $book->category?->name ?? '',
            'total_copies' => $book->total_copies,
            'available_copies' => $book->available_copies,
        ]);

        return response()->json($books);
    }

    // 3. Most borrowed books
    public function mostBorrowed(Request $request)
    {
        $query = Borrowing::select('book_id', DB::raw('COUNT(*) as borrow_count'))
            ->with('book.category')
            ->groupBy('book_id');

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('book', fn($q) => $q->where('title', 'like', "%{$search}%"));
        }

        if ($request->filled('category')) {
            $category = $request->category;
            $query->whereHas('book.category', fn($q) => $q->where('name', $category));
        }

        $books = $query->orderByDesc('borrow_count')
            ->get()
            ->map(fn($b) => [
                'title' => $b->book?->title ?? 'Unknown Book',
                'category' => $b->book?->category?->name ?? '',
                'borrow_count' => (int) $b->borrow_count,
            ]);

        return response()->json($books);
    }

    // 4. Borrowed books list
    public function borrowedList(Request $request)
    {
        $query = Borrowing::with(['book.category', 'borrower'])
            ->whereNull('returned_at');

        if ($request->filled('date_from')) {
            $query->whereDate('borrowed_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('borrowed_at', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('book', fn($b) => $b->where('title', 'like', "%{$search}%"))
                  ->orWhereHas('borrower', fn($b) => $b->where('full_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('category')) {
            $category = $request->category;
            $query->whereHas('book.category', fn($q) => $q->where('name', $category));
        }

        $rows = $query->get()->map(fn($b) => [
            'title' => $b->book?->title ?? 'Unknown Book',
            'category' => $b->book?->category?->name ?? '',
            'borrower_name' => $b->borrower?->full_name ?? 'N/A',
            'borrowed_at' => $b->borrowed_at,
            'due_date' => $b->due_date,
        ]);

        return response()->json($rows);
    }

    // 5. Overdue books
    public function overdueList(Request $request)
    {
        $query = Borrowing::with(['book.category', 'borrower'])
            ->whereNull('returned_at')
            ->where('due_date', '<', now());

        if ($request->filled('date_from')) {
            $query->whereDate('due_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('due_date', '<=', $request->date_to);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('book', fn($b) => $b->where('title', 'like', "%{$search}%"))
                  ->orWhereHas('borrower', fn($b) => $b->where('full_name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('category')) {
            $category = $request->category;
            $query->whereHas('book.category', fn($q) => $q->where('name', $category));
        }

        $rows = $query->get()->map(fn($b) => [
            'title' => $b->book?->title ?? 'Unknown Book',
            'category' => $b->book?->category?->name ?? '',
            'borrower_name' => $b->borrower?->full_name ?? 'N/A',
            'borrowed_at' => $b->borrowed_at,
            'due_date' => $b->due_date,
            'status' => 'overdue',
            'overdue' => true,
        ]);

        return response()->json($rows);
    }

    // 6. Lost and damaged reports
    public function lostDamage(Request $request)
    {
        $damage = DamageReport::with(['book', 'copy', 'reporter', 'borrowing'])
            ->get()
            ->map(function ($d) {
                return [
                    'id' => $d->id,
                    'title' => $d->book?->title ?? 'N/A',
                    'report_type' => 'Damage',
                    'status' => $d->status,
                    'borrower_name' => $d->borrower_name ?? 'N/A',
                    'description' => $d->description,
                    'category' => $d->book?->category?->name ?? 'N/A',
                    'reported_at' => $d->created_at,
                ];
            });

        $lost = LostReport::with(['book', 'reporter'])
            ->get()
            ->map(function ($l) {
                return [
                    'id' => $l->id,
                    'title' => $l->book?->title ?? 'N/A',
                    'report_type' => 'Lost',
                    'status' => $l->status,
                    'borrower_name' => 'N/A',
                    'description' => $l->description,
                    'category' => $l->book?->category?->name ?? 'N/A',
                    'reported_at' => $l->created_at,
                ];
            });

        $reports = $damage->concat($lost)->values();

        return response()->json($reports);
    }

    // Summary statistics
    public function summaryStats()
    {
        $totalBooks = Book::count();

        $totalBorrowers = Borrower::whereNotNull('user_id')
            ->where('verification_status', Borrower::VERIFICATION_VERIFIED)
            ->where('is_active', true)
            ->count();

        $activeCirculation = Borrowing::where('status', 'borrowed')
            ->whereNull('returned_at')
            ->count();

        $overdue = Borrowing::whereNull('returned_at')
            ->where('due_date', '<', now())
            ->count();

        $categoriesCount = Category::count();
        $damageReports = DamageReport::where('status', 'pending')->count();
        $lostReports = LostReport::where('status', 'pending')->count();

        $totalBorrowings = Borrowing::count();
        $returned = Borrowing::whereNotNull('returned_at')->count();
        $returnRate = $totalBorrowings > 0
            ? round(($returned / $totalBorrowings) * 100)
            : 0;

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
