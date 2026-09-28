<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\User;
use App\Models\Category;
use App\Models\DamageReport;
use App\Models\LostReport;
use App\Exports\BooksExport;
use App\Exports\BorrowingsExport;
use App\Exports\InventoryExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index()
    {
        // Basic counts
        $totalBooks = Book::count();
        $totalBorrowers = User::where('role', 'borrower')->count();
        $activeLoans = Borrowing::where('status', 'borrowed')->count();
        $overdueLoans = Borrowing::where('status', 'borrowed')
            ->where('due_date', '<', now())
            ->count();
        
        // Today's activity
        $todayBorrowings = Borrowing::whereDate('borrowed_at', now())->count();
        $todayReturns = Borrowing::whereDate('returned_at', now())->count();
        
        // Category distribution
        $categories = Category::withCount('books')->get();
        
        // NEW STATISTICS
        $totalCategories = Category::count();
        $totalDamageReports = DamageReport::count();
        $totalLostReports = LostReport::count();
        
        // Monthly borrowing trend (last 6 months)
        $monthlyBorrowings = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $count = Borrowing::whereYear('borrowed_at', $month->year)
                ->whereMonth('borrowed_at', $month->month)
                ->count();
            $monthlyBorrowings[] = [
                'month' => $month->format('M Y'),
                'count' => $count,
            ];
        }
        
        // Most borrowed books (top 5)
        $mostBorrowed = Borrowing::select('book_id')
            ->with('book')
            ->selectRaw('COUNT(*) as borrow_count')
            ->groupBy('book_id')
            ->orderBy('borrow_count', 'desc')
            ->limit(5)
            ->get();
        
        // Most active borrowers (top 5)
        $mostActiveBorrowers = Borrowing::select('user_id')
            ->with('borrower')
            ->selectRaw('COUNT(*) as borrow_count')
            ->groupBy('user_id')
            ->orderBy('borrow_count', 'desc')
            ->limit(5)
            ->get();
        
        return view('admin.reports.index', compact(
            'totalBooks',
            'totalBorrowers',
            'activeLoans',
            'overdueLoans',
            'todayBorrowings',
            'todayReturns',
            'categories',
            'monthlyBorrowings',
            'mostBorrowed',
            'mostActiveBorrowers',
            'totalCategories',
            'totalDamageReports',
            'totalLostReports'
        ));
    }

    // ==================== REPORT VIEW PAGES (WITH DATA) ====================

    public function unreturned(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book'])
        ->whereNull('returned_at');

        // Apply date filters (day, month, year)
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
        }
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }

        $activeLoans = $query->orderBy('due_date', 'asc')->paginate(20);

        return view('admin.reports.unreturned', compact('activeLoans'));
    }

    public function inventoryReport(Request $request)
    {
        $query = Book::with('category');

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        // Filter by year added
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        $books = $query->orderBy('title')->paginate(20);
        
        // For category filter dropdown
        $categories = Category::orderBy('name')->get();

        return view('admin.reports.inventory', compact('books', 'categories'));
    }

    public function mostBorrowed(Request $request)
    {
        $query = Borrowing::select('book_id')
            ->with('book.category')
            ->selectRaw('COUNT(*) as borrow_count')
            ->groupBy('book_id');

        // Apply date filters (month/year)
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }

        $limit = $request->get('limit', 10);
        $mostBorrowed = $query->orderBy('borrow_count', 'desc')
            ->limit($limit)
            ->get();

        // Convert to pagination manually (or use LengthAwarePaginator if needed)
        // For simplicity, we'll keep as collection and use paginate in view if needed.
        // But you can also use a custom paginator. Here we'll use simplePaginate.
        // Let's use paginate by converting to a paginator instance.
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $currentItems = $mostBorrowed->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $mostBorrowedPaginated = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentItems,
            $mostBorrowed->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.reports.most-borrowed', compact('mostBorrowedPaginated'));
    }

    /**
     * Display list of borrowed books (all borrowings)
     * Now includes a `borrower_name` attribute for display.
     */
    public function borrowedList(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book']);

        // Apply filters
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
        }
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }
        if ($request->filled('status')) {
            if ($request->status == 'borrowed') {
                $query->whereNull('returned_at');
            } elseif ($request->status == 'returned') {
                $query->whereNotNull('returned_at');
            }
        }

        if ($request->filled('type')) {
        $query->where('type', $request->type);
        }       

        $borrowings = $query->orderBy('borrowed_at', 'desc')->paginate(20);

        // ✅ Add a `borrower_name` attribute to each borrowing
        $borrowings->getCollection()->transform(function ($borrow) {
            $borrow->borrower_name = $borrow->borrower
                ? $borrow->borrower->first_name . ' ' . $borrow->borrower->last_name
                : '—';
            return $borrow;
        });

        return view('admin.reports.borrowed-list', compact('borrowings'));
    }

    public function overdue(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book'])
            ->whereNull('returned_at')
            ->where('due_date', '<', now());

        // Apply optional date filters
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
        }
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }

        $overdueLoans = $query->orderBy('due_date', 'asc')->paginate(20);

        $overdueLoans->getCollection()->transform(function ($loan) {
            $loan->borrower_name = $loan->borrower
                ? $loan->borrower->full_name
                : '—';
            return $loan;
        });
        return view('admin.reports.overdue', compact('overdueLoans'));
    }

    public function lostDamaged(Request $request)
    {
        // ✅ FIXED: Map 'description' → 'reason' + kuhaon ang borrower name
        $damages = DamageReport::with(['book', 'copy'])->get()->map(function($item) {
            $item->report_type = 'damaged';
            $item->reason = $item->description;   // Map description → reason

            // ✅ NEW: Get borrower name — try column first, fallback to Borrowing relationship
            if (empty($item->borrower_name)) {
                $borrowing = \App\Models\Borrowing::with('borrower')
                    ->where('copy_id', $item->copy_id)
                    ->whereNotNull('returned_at')
                    ->latest('returned_at')
                    ->first();
                $item->borrower_name = $borrowing?->borrower?->full_name;
            }
            return $item;
        });
        
        $losses = LostReport::with('book')->get()->map(function($item) {
            $item->report_type = 'lost';
            $item->reason = $item->description ?? $item->reason ?? null;

            // ✅ NEW: Same fallback for lost reports
            if (empty($item->borrower_name) && !empty($item->copy_id)) {
                $borrowing = \App\Models\Borrowing::with('borrower')
                    ->where('copy_id', $item->copy_id)
                    ->whereNotNull('returned_at')
                    ->latest('returned_at')
                    ->first();
                $item->borrower_name = $borrowing?->borrower?->full_name;
            }
            return $item;
        });

        $combined = $damages->concat($losses);

        // Apply filters (type, year)
        if ($request->filled('type')) {
            $combined = $combined->where('report_type', $request->type);
        }
        if ($request->filled('year')) {
            $combined = $combined->filter(function($item) use ($request) {
                return $item->created_at && $item->created_at->year == $request->year;
            });
        }

        // Paginate manually
        $currentPage = \Illuminate\Pagination\LengthAwarePaginator::resolveCurrentPage();
        $perPage = 20;
        $currentItems = $combined->slice(($currentPage - 1) * $perPage, $perPage)->values();
        $lostDamagedBooks = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentItems,
            $combined->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.reports.lost-damaged', compact('lostDamagedBooks'));
    }

    // ==================== LOST/DAMAGED EXPORTS (Excel & PDF) ====================

    public function exportLostDamagedExcel(Request $request)
    {
        // ✅ FIXED: Add borrower + guarantor name mapping
        $damages = DamageReport::with(['book', 'copy'])->get()->map(function($item) {
            $item->report_type = 'damaged';
            $item->reason = $item->description;

            // ✅ Get borrower name — try column first, fallback to Borrowing relationship
            if (empty($item->borrower_name)) {
                $borrowing = \App\Models\Borrowing::with('borrower')
                    ->where('copy_id', $item->copy_id)
                    ->whereNotNull('returned_at')
                    ->latest('returned_at')
                    ->first();
                $item->borrower_name = $borrowing?->borrower?->full_name;
            }
            // ✅ Guarantor name kay direkta na gikan sa DamageReport column (wala nay fallback)
            return $item;
        });
        $losses = LostReport::with('book')->get()->map(function($item) {
            $item->report_type = 'lost';
            $item->reason = $item->description ?? $item->reason ?? null;

            // ✅ Same fallback for lost reports
            if (empty($item->borrower_name) && !empty($item->copy_id)) {
                $borrowing = \App\Models\Borrowing::with('borrower')
                    ->where('copy_id', $item->copy_id)
                    ->whereNotNull('returned_at')
                    ->latest('returned_at')
                    ->first();
                $item->borrower_name = $borrowing?->borrower?->full_name;
            }
            return $item;
        });

        $combined = $damages->concat($losses);

        if ($request->filled('type')) {
            $combined = $combined->where('report_type', $request->type);
        }
        if ($request->filled('year')) {
            $combined = $combined->filter(function($item) use ($request) {
                return $item->created_at && $item->created_at->year == $request->year;
            });
        }

        $combined = $combined->sortByDesc('created_at');

        $export = new class($combined) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings {
            private $data;
            public function __construct($data) { $this->data = $data; }
            public function collection() {
                return $this->data->map(function ($item) {
                    return [
                        $item->book->title ?? '—',
                        $item->book->isbn ?? '—',
                        $item->borrower_name ?? '—',
                        $item->guarantor_name ?? '—',       // ✅ NEW: Guarantor column
                        ucfirst($item->report_type),
                        $item->reason ?? '—',
                        $item->created_at ? $item->created_at->format('M d, Y') : '—',
                    ];
                });
            }
            public function headings(): array {
                return ['Book Title', 'ISBN', 'Borrower', 'Guarantor', 'Status', 'Reason', 'Reported Date'];   // ✅ NEW
            }
        };

        return Excel::download($export, 'lost_damaged_' . date('Y-m-d') . '.xlsx');
    }

    public function exportLostDamagedPdf(Request $request)
    {
        // ✅ FIXED: Add borrower + guarantor name mapping
        $damages = DamageReport::with(['book', 'copy'])->get()->map(function($item) {
            $item->report_type = 'damaged';
            $item->reason = $item->description;

            // ✅ Get borrower name
            if (empty($item->borrower_name)) {
                $borrowing = \App\Models\Borrowing::with('borrower')
                    ->where('copy_id', $item->copy_id)
                    ->whereNotNull('returned_at')
                    ->latest('returned_at')
                    ->first();
                $item->borrower_name = $borrowing?->borrower?->full_name;
            }
            // ✅ Guarantor name kay direkta na gikan sa DamageReport column
            return $item;
        });
        $losses = LostReport::with('book')->get()->map(function($item) {
            $item->report_type = 'lost';
            $item->reason = $item->description ?? $item->reason ?? null;

            // ✅ Same fallback for lost reports
            if (empty($item->borrower_name) && !empty($item->copy_id)) {
                $borrowing = \App\Models\Borrowing::with('borrower')
                    ->where('copy_id', $item->copy_id)
                    ->whereNotNull('returned_at')
                    ->latest('returned_at')
                    ->first();
                $item->borrower_name = $borrowing?->borrower?->full_name;
            }
            return $item;
        });

        $combined = $damages->concat($losses);

        if ($request->filled('type')) {
            $combined = $combined->where('report_type', $request->type);
        }
        if ($request->filled('year')) {
            $combined = $combined->filter(function($item) use ($request) {
                return $item->created_at && $item->created_at->year == $request->year;
            });
        }

        $combined = $combined->sortByDesc('created_at');

        $pdf = Pdf::loadView('admin.reports.pdf.lost-damaged', ['items' => $combined]);
        return $pdf->download('lost_damaged_' . date('Y-m-d') . '.pdf');
    }
    // ==================== MOST BORROWED EXPORTS (Excel & PDF) ====================

    public function exportMostBorrowedExcel(Request $request)
    {
        $query = Borrowing::select('book_id')
            ->with('book.category')
            ->selectRaw('COUNT(*) as borrow_count')
            ->groupBy('book_id');

        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }

        $limit = $request->get('limit', 10);
        $mostBorrowed = $query->orderBy('borrow_count', 'desc')->limit($limit)->get();

        $export = new class($mostBorrowed) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings {
            private $data;
            public function __construct($data) { $this->data = $data; }
            public function collection() {
                return $this->data->map(function ($item, $index) {
                    return [
                        $index + 1,
                        $item->book->title ?? '—',
                        $item->book->author ?? '—',
                        $item->book->category->name ?? '—',
                        $item->borrow_count,
                    ];
                });
            }
            public function headings(): array {
                return ['Rank', 'Title', 'Author', 'Category', 'Times Borrowed'];
            }
        };

        return Excel::download($export, 'most_borrowed_' . date('Y-m-d') . '.xlsx');
    }

    public function exportMostBorrowedPdf(Request $request)
    {
        $query = Borrowing::select('book_id')
            ->with('book.category')
            ->selectRaw('COUNT(*) as borrow_count')
            ->groupBy('book_id');

        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }

        $limit = $request->get('limit', 10);
        $mostBorrowed = $query->orderBy('borrow_count', 'desc')->limit($limit)->get();

        $pdf = Pdf::loadView('admin.reports.pdf.most-borrowed', compact('mostBorrowed'));
        return $pdf->download('most_borrowed_' . date('Y-m-d') . '.pdf');
    }

    // ==================== EXCEL EXPORTS ====================

    public function exportBooksExcel()
    {
        return Excel::download(new BooksExport, 'books_' . date('Y-m-d') . '.xlsx');
    }

    public function exportActiveLoansExcel()
    {
        return Excel::download(new BorrowingsExport('active'), 'active_loans_' . date('Y-m-d') . '.xlsx');
    }

    public function exportOverdueLoansExcel()
    {
        return Excel::download(new BorrowingsExport('overdue'), 'overdue_loans_' . date('Y-m-d') . '.xlsx');
    }

    /**
     * Export Inventory Report to Excel with filters.
     */
    public function exportInventoryExcel(Request $request)
    {
        $query = Book::with('category');

        // ✅ Apply the same filters as inventoryReport
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        $books = $query->orderBy('title')->get();

        $export = new class($books) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings {
            private $books;
            public function __construct($books) { $this->books = $books; }
            public function collection() {
                return $this->books->map(function ($book) {
                    return [
                        $book->title,
                        $book->author,
                        $book->isbn,
                        $book->category->name ?? '',
                        $book->total_copies,
                        $book->available_copies,
                        $book->borrowed_copies ?? 0,
                        $book->lost_damaged_copies ?? 0,
                    ];
                });
            }
            public function headings(): array {
                return ['Title', 'Author', 'ISBN', 'Category', 'Total Copies', 'Available', 'Borrowed', 'Lost/Damaged'];
            }
        };

        return Excel::download($export, 'inventory_' . date('Y-m-d') . '.xlsx');
    }

    // ==================== PDF EXPORTS ====================

    public function exportBooksPdf()
    {
        $books = Book::with('category')->get();
        $pdf = Pdf::loadView('admin.reports.pdf.books', compact('books'));
        return $pdf->download('books_' . date('Y-m-d') . '.pdf');
    }

    public function exportActiveLoansPdf()
    {
        $loans = Borrowing::with(['borrower', 'book'])
            ->where('status', 'borrowed')
            ->get();
        $pdf = Pdf::loadView('admin.reports.pdf.loans', compact('loans'));
        return $pdf->download('active_loans_' . date('Y-m-d') . '.pdf');
    }

    public function exportOverdueLoansPdf()
    {
        $loans = Borrowing::with(['borrower', 'book'])
            ->where('status', 'borrowed')
            ->where('due_date', '<', now())
            ->get();
        $pdf = Pdf::loadView('admin.reports.pdf.overdue', compact('loans'));
        return $pdf->download('overdue_loans_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Export Inventory Report to PDF with filters.
     */
    public function exportInventoryPdf(Request $request)
    {
        $query = Book::with('category');

        // ✅ Apply the same filters as inventoryReport
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        $books = $query->orderBy('title')->get();

        $pdf = Pdf::loadView('admin.reports.pdf.inventory', compact('books'));
        return $pdf->download('inventory_' . date('Y-m-d') . '.pdf');
    }

    // ==================== FILTERED PERIODIC PDF EXPORTS ====================

    public function exportDailyLoansPdf()
    {
        $loans = Borrowing::with(['borrower', 'book'])
            ->whereDate('borrowed_at', now())
            ->get();

        $reportDate = now()->format('F d, Y');
        $period = 'Daily';

        $pdf = Pdf::loadView('admin.reports.pdf.loans-filtered', compact('loans', 'reportDate', 'period'));

        return $pdf->download('daily_loans_' . date('Y-m-d') . '.pdf');
    }

    public function exportWeeklyLoansPdf()
    {
        $startOfWeek = now()->startOfWeek();
        $endOfWeek = now()->endOfWeek();

        $loans = Borrowing::with(['borrower', 'book'])
            ->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek])
            ->get();

        $reportDate = $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y');
        $period = 'Weekly';

        $pdf = Pdf::loadView('admin.reports.pdf.loans-filtered', compact('loans', 'reportDate', 'period'));

        return $pdf->download('weekly_loans_' . date('Y-m-d') . '.pdf');
    }

    public function exportMonthlyLoansPdf()
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        $loans = Borrowing::with(['borrower', 'book'])
            ->whereBetween('borrowed_at', [$startOfMonth, $endOfMonth])
            ->get();

        $reportDate = now()->format('F Y');
        $period = 'Monthly';

        $pdf = Pdf::loadView('admin.reports.pdf.loans-filtered', compact('loans', 'reportDate', 'period'));

        return $pdf->download('monthly_loans_' . date('Y-m-d') . '.pdf');
    }

    public function exportYearlyLoansPdf()
    {
        $startOfYear = now()->startOfYear();
        $endOfYear = now()->endOfYear();

        $loans = Borrowing::with(['borrower', 'book'])
            ->whereBetween('borrowed_at', [$startOfYear, $endOfYear])
            ->get();

        $reportDate = now()->format('Y');
        $period = 'Yearly';

        $pdf = Pdf::loadView('admin.reports.pdf.loans-filtered', compact('loans', 'reportDate', 'period'));

        return $pdf->download('yearly_loans_' . date('Y-m-d') . '.pdf');
    }

    // ==================== CUSTOM DATE RANGE PDF ====================

    public function exportCustomLoansPdf(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);
        
        $startDate = $request->start_date;
        $endDate = $request->end_date;
        
        $loans = Borrowing::with(['borrower', 'book'])
            ->whereBetween('borrowed_at', [$startDate, $endDate])
            ->get();
        
        $reportDate = date('M d, Y', strtotime($startDate)) . ' - ' . date('M d, Y', strtotime($endDate));
        $period = 'Custom (' . $reportDate . ')';
        
        $pdf = Pdf::loadView('admin.reports.pdf.loans-filtered', compact('loans', 'reportDate', 'period'));

        return $pdf->download('loans_' . $startDate . '_to_' . $endDate . '.pdf');
    }

    // ==================== BOOK LIST REPORT (FILTERABLE) ====================

    public function bookList(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
        }
        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        $books = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.reports.books', compact('books'));
    }

    public function exportBooksListExcel(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
        }
        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        $books = $query->orderBy('created_at', 'desc')->get();

        $export = new class($books) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings {
            private $books;
            public function __construct($books) { $this->books = $books; }
            public function collection() {
                return $this->books->map(function ($book) {
                    return [
                        $book->title,
                        $book->author,
                        $book->isbn,
                        $book->category->name ?? '',
                        $book->available_copies . '/' . $book->total_copies,
                        $book->created_at->format('Y-m-d'),
                    ];
                });
            }
            public function headings(): array {
                return ['Title', 'Author', 'ISBN', 'Category', 'Copies (Avail/Total)', 'Added Date'];
            }
        };

        return Excel::download($export, 'books_list_' . date('Y-m-d') . '.xlsx');
    }

    public function exportBooksListPdf(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
        }
        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        $books = $query->orderBy('created_at', 'desc')->get();

        $pdf = Pdf::loadView('admin.reports.pdf.books_list', compact('books'));
        return $pdf->download('books_list_' . date('Y-m-d') . '.pdf');
    }

    public function exportBorrowedListPdf(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book']);

        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
        }
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }
        if ($request->filled('status')) {
            if ($request->status == 'borrowed') {
                $query->whereNull('returned_at');
            } elseif ($request->status == 'returned') {
                $query->whereNotNull('returned_at');
            }
        }

        // para sa filter sa loan type
        if ($request->filled('type')) {
        $query->where('type', $request->type);
        }

        $loans = $query->orderBy('borrowed_at', 'desc')->get();

        $loans->each(function ($loan) {
            $loan->borrower_name = $loan->borrower
                ? $loan->borrower->first_name . ' ' . $loan->borrower->last_name
                : '—';
        });

        $pdf = Pdf::loadView('admin.reports.pdf.borrowed-list', compact('loans'));
        return $pdf->download('borrowed_list_' . date('Y-m-d') . '.pdf');


    }

    /**
     * Export Borrowed List to Excel with filters.
     */
    public function exportBorrowedListExcel(Request $request)
    {
    $query = Borrowing::with(['borrower', 'book']);

    if ($request->filled('day')) {
        $query->whereDate('borrowed_at', $request->day);
    }
    if ($request->filled('month')) {
        $query->whereYear('borrowed_at', substr($request->month, 0, 4))
              ->whereMonth('borrowed_at', substr($request->month, 5, 2));
    }
    if ($request->filled('year')) {
        $query->whereYear('borrowed_at', $request->year);
    }
    if ($request->filled('status')) {
        if ($request->status == 'borrowed') {
            $query->whereNull('returned_at');
        } elseif ($request->status == 'returned') {
            $query->whereNotNull('returned_at');
        }
    }
    // ✅ Loan type filter
    if ($request->filled('type')) {
        $query->where('type', $request->type);
    }

    $borrowings = $query->orderBy('borrowed_at', 'desc')->get();

    // Add borrower_name attribute
    $borrowings->each(function ($borrow) {
        $borrow->borrower_name = $borrow->borrower
            ? $borrow->borrower->first_name . ' ' . $borrow->borrower->last_name
            : '—';
    });

    $export = new class($borrowings) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings {
        private $data;
        public function __construct($data) { $this->data = $data; }
        public function collection() {
            return $this->data->map(function ($borrow) {
                return [
                    $borrow->borrower_name,
                    $borrow->book->title ?? '—',
                    $borrow->type === 'borrowed_out' ? 'Home Use' : 'Library Use',
                    $borrow->borrowed_at ? $borrow->borrowed_at->format('M d, Y') : '—',
                    $borrow->due_date ? $borrow->due_date->format('M d, Y') : '—',
                    $borrow->returned_at ? $borrow->returned_at->format('M d, Y') : '—',
                    $borrow->returned_at ? 'Returned' : ($borrow->due_date && $borrow->due_date->isPast() ? 'Overdue' : 'Borrowed'),
                ];
            });
        }
        public function headings(): array {
            return ['Borrower', 'Book Title', 'Loan Type', 'Borrowed Date', 'Due Date', 'Returned Date', 'Status'];
        }
    };

    return Excel::download($export, 'borrowed_list_' . date('Y-m-d') . '.xlsx');
    }   
}

/////////////////////