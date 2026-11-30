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
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Borrower; // IDUGANG KIN

class ReportController extends Controller
{
    public function index()
    {
        // Basic counts
        $totalBooks = Book::count();
        $totalBorrowers = Borrower::whereNotNull('user_id')
            ->where('verification_status', Borrower::VERIFICATION_VERIFIED)
            ->where('is_active', true)
            ->count();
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
        
        // ✅ NEW: Return Rate Calculation
        $totalBorrowings = Borrowing::count();
        $returnedCount = Borrowing::whereNotNull('returned_at')->count();
        $returnRate = $totalBorrowings > 0 ? round(($returnedCount / $totalBorrowings) * 100, 1) : 0;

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
            'totalLostReports',
            'returnRate' // ✅ Gidugang dinhi
        ));
    }

    // ==================== REPORT VIEW PAGES (WITH DATA) ====================

    public function unreturned(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book'])
            ->whereNull('returned_at');

        // ✅ 1. Day Filter
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
        }

        // ✅ 2. Week Filter Logic
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
        }

        // ✅ 3. Month Filter
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }

        // ✅ 4. Year Filter
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }

        // ✅ 5. Transaction Type Filter (Borrowed-In / Borrowed-Out)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // ✅ 6. Giusab ngadto sa 'borrowed_at', 'desc' para newest first
        $activeLoans = $query->orderBy('borrowed_at', 'desc')->paginate(20);

        return view('admin.reports.unreturned', compact('activeLoans'));
    }

    public function inventoryReport(Request $request)
    {
        // ✅ Gidugang ang withCount para sa Borrowed ug Lost/Damaged
        $query = Book::with('category')
            ->withCount(['copies as borrowed_copies' => function ($q) {
                $q->whereHas('borrowings', function ($b) {
                    $b->whereNull('returned_at'); // Kadtong wala pa na-uli
                });
            }])
            ->withCount(['copies as lost_damaged_copies' => function ($q) {
                $q->whereIn('status', ['lost', 'damaged']); // Kadtong nawala o naguba
            }]);

        // Filter by category
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        // Filter by Day, Weekly, or Month
        if ($request->filled('report_date')) {
            $date = $request->report_date;
            $filterType = $request->input('filter_type', 'day');

            if ($filterType === 'day') {
                $query->whereDate('created_at', $date);
            } elseif ($filterType === 'weekly') {
                $start = \Carbon\Carbon::parse($date)->startOfWeek();
                $end = \Carbon\Carbon::parse($date)->endOfWeek();
                $query->whereBetween('created_at', [$start, $end]);
            } elseif ($filterType === 'month') {
                $query->whereYear('created_at', \Carbon\Carbon::parse($date)->year)
                      ->whereMonth('created_at', \Carbon\Carbon::parse($date)->month);
            } elseif ($filterType === 'year') {
                $query->whereYear('created_at', \Carbon\Carbon::parse($date)->year);
            }
        }
        // Fallback sa karaan nga year filter
        elseif ($request->filled('year')) {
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

        // ✅ 1. Day Filter
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
        }

        // ✅ 2. Weekly Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
        }

        // ✅ 3. Month Filter
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }

        // ✅ 4. Year Filter
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }

        $limit = $request->get('limit', 10);
        $mostBorrowed = $query->orderBy('borrow_count', 'desc')
            ->limit($limit)
            ->get();

        // Pagination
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

        // Filters
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
        }

        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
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

        // I-sort base sa pinakabag-ong transaction
        $borrowings = $query->orderBy('borrowed_at', 'desc')->paginate(20);

        // Add a `borrower_name` attribute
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

        // ✅ 1. Day Filter
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
        }

        // ✅ 2. Week Filter Logic
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
        }

        // ✅ 3. Month Filter
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                ->whereMonth('borrowed_at', substr($request->month, 5, 2));
        }

        // ✅ 4. Year Filter
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
        }

        // ✅ 5. Transaction Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // ✅ Giusab ngadto sa 'borrowed_at', 'desc' para newest first
        $overdueLoans = $query->orderBy('borrowed_at', 'desc')->paginate(20);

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

        // Apply filters
        if ($request->filled('type')) {
            $combined = $combined->where('report_type', $request->type);
        }

        // ✅ NEW: Day Filter
        if ($request->filled('day')) {
            $date = $request->day;
            $combined = $combined->filter(function($item) use ($date) {
                return $item->created_at && $item->created_at->format('Y-m-d') === $date;
            });
        }

        // ✅ NEW: Week Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $combined = $combined->filter(function($item) use ($startOfWeek, $endOfWeek) {
                return $item->created_at && $item->created_at->between($startOfWeek, $endOfWeek);
            });
        }

        // ✅ NEW: Month Filter
        if ($request->filled('month')) {
            $month = substr($request->month, 5, 2);
            $year = substr($request->month, 0, 4);
            $combined = $combined->filter(function($item) use ($month, $year) {
                return $item->created_at && 
                       $item->created_at->format('m') == $month && 
                       $item->created_at->format('Y') == $year;
            });
        }

        // ✅ Year Filter
        if ($request->filled('year')) {
            $combined = $combined->filter(function($item) use ($request) {
                return $item->created_at && $item->created_at->year == $request->year;
            });
        }

        // Sort by latest report date
        $combined = $combined->sortByDesc('created_at');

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
        // ✅ 1. Base data mapping
        $damages = DamageReport::with(['book', 'copy'])->get()->map(function($item) {
            $item->report_type = 'damaged';
            $item->reason = $item->description;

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

        // Combine both Damaged and Lost
        $combined = $damages->concat($losses);

        // ✅ 2. Apply Filters & Generate Filter Text
        $filterArray = [];

        // TYPE Filter (Damaged / Lost)
        if ($request->filled('type')) {
            $combined = $combined->where('report_type', $request->type);
            $filterArray[] = 'Type: ' . ucfirst($request->type);
        }

        // DAY Filter
        if ($request->filled('day')) {
            $date = $request->day;
            $combined = $combined->filter(function($item) use ($date) {
                return $item->created_at && $item->created_at->format('Y-m-d') === $date;
            });
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($date)->format('F d, Y');
        }

        // WEEK Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $combined = $combined->filter(function($item) use ($startOfWeek, $endOfWeek) {
                return $item->created_at && $item->created_at->between($startOfWeek, $endOfWeek);
            });
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        // MONTH Filter
        if ($request->filled('month')) {
            $month = substr($request->month, 5, 2);
            $year = substr($request->month, 0, 4);
            $combined = $combined->filter(function($item) use ($month, $year) {
                return $item->created_at && 
                       $item->created_at->format('m') == $month && 
                       $item->created_at->format('Y') == $year;
            });
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        // YEAR Filter
        if ($request->filled('year')) {
            $combined = $combined->filter(function($item) use ($request) {
                return $item->created_at && $item->created_at->year == $request->year;
            });
            $filterArray[] = 'Year: ' . $request->year;
        }

        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Records';
        
        // Sort by latest
        $combined = $combined->sortByDesc('created_at');

        // ✅ 3. Excel Export Class
        $export = new class($combined, $filterText) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $data;
            private $filterText;

            public function __construct($data, $filterText) { 
                $this->data = $data; 
                $this->filterText = $filterText;
            }

            public function collection() {
                return $this->data->map(function ($item) {
                    return [
                        $item->book->title ?? '—',
                        $item->book->isbn ?? '—',
                        $item->borrower_name ?? '—',
                        $item->guarantor_name ?? '—',
                        ucfirst($item->report_type),
                        $item->reason ?? '—',
                        $item->created_at ? $item->created_at->format('M d, Y') : '—',
                    ];
                });
            }

            public function headings(): array {
                return ['Book Title', 'ISBN', 'Borrower', 'Guarantor', 'Status', 'Reason', 'Reported Date'];
            }

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        $sheet->insertNewRowBefore(1, 3);
                        
                        // Title
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:G1');
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Report & Filter Text
                        $sheet->setCellValue('A2', 'Lost & Damaged Books Report - ' . $this->filterText);
                        $sheet->mergeCells('A2:G2');
                        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Table Headers
                        $headerRow = 4;
                        $lastRow = $headerRow + $this->data->count();
                        
                        $sheet->getStyle('A'.$headerRow.':G'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':G'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':G'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F4C2A');
                        $sheet->getStyle('A'.$headerRow.':G'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Border
                        $sheet->getStyle('A'.$headerRow.':G'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // Auto-resize
                        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
            }
        };

        return Excel::download($export, 'lost_damaged_' . date('Y-m-d') . '.xlsx');
    }

    public function exportLostDamagedPdf(Request $request)
    {
        // ✅ 1. Base data mapping
        $damages = DamageReport::with(['book', 'copy'])->get()->map(function($item) {
            $item->report_type = 'damaged';
            $item->reason = $item->description;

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

        // ✅ 2. Apply Filters & Generate Filter Text
        $filterArray = [];

        if ($request->filled('type')) {
            $combined = $combined->where('report_type', $request->type);
            $filterArray[] = 'Type: ' . ucfirst($request->type);
        }

        if ($request->filled('day')) {
            $date = $request->day;
            $combined = $combined->filter(function($item) use ($date) {
                return $item->created_at && $item->created_at->format('Y-m-d') === $date;
            });
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($date)->format('F d, Y');
        }

        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $combined = $combined->filter(function($item) use ($startOfWeek, $endOfWeek) {
                return $item->created_at && $item->created_at->between($startOfWeek, $endOfWeek);
            });
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        if ($request->filled('month')) {
            $month = substr($request->month, 5, 2);
            $year = substr($request->month, 0, 4);
            $combined = $combined->filter(function($item) use ($month, $year) {
                return $item->created_at && 
                       $item->created_at->format('m') == $month && 
                       $item->created_at->format('Y') == $year;
            });
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        if ($request->filled('year')) {
            $combined = $combined->filter(function($item) use ($request) {
                return $item->created_at && $item->created_at->year == $request->year;
            });
            $filterArray[] = 'Year: ' . $request->year;
        }

        // ✅ 3. Combine Filter Text
        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Records';
        
        // Sort by latest
        $combined = $combined->sortByDesc('created_at');

        // ✅ 4. Pass $filterText to view
        $pdf = Pdf::loadView('admin.reports.pdf.lost-damaged', [
            'items' => $combined,
            'filterText' => $filterText
        ]);
        
        return $pdf->download('lost_damaged_' . date('Y-m-d') . '.pdf');
    }
    // ==================== MOST BORROWED EXPORTS (Excel & PDF) ====================

    public function exportMostBorrowedExcel(Request $request)
    {
        $query = Borrowing::select('book_id')
            ->with('book.category')
            ->selectRaw('COUNT(*) as borrow_count')
            ->groupBy('book_id');

        // ✅ 1. Generate Filter Text
        $filterArray = [];
        
        // Day Filter
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        // ✅ Week Filter Logic
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        // Month Filter
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        // Year Filter
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // Limit
        $limit = $request->get('limit', 10);
        if ($request->filled('limit')) {
            $filterArray[] = 'Top ' . $limit . ' Books';
        }

        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Time';

        $mostBorrowed = $query->orderBy('borrow_count', 'desc')->limit($limit)->get();

        // ✅ 2. Idugang ang WithEvents para sa custom Header Design
        $export = new class($mostBorrowed, $filterText) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $data;
            private $filterText;

            public function __construct($data, $filterText) { 
                $this->data = $data; 
                $this->filterText = $filterText;
            }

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

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        // I-insert ang 3 rows sa ibabaw para sa Title ug Filter
                        $sheet->insertNewRowBefore(1, 3);
                        
                        // Row 1: Title
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:E1');
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 2: Most Borrowed Report ug Filter
                        $sheet->setCellValue('A2', 'Most Borrowed Books Report - ' . $this->filterText);
                        $sheet->mergeCells('A2:E2');
                        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 4: Table Headers Design
                        $headerRow = 4;
                        $lastRow = $headerRow + $this->data->count();
                        
                        $sheet->getStyle('A'.$headerRow.':E'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':E'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':E'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F4C2A');
                        $sheet->getStyle('A'.$headerRow.':E'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Border sa data
                        $sheet->getStyle('A'.$headerRow.':E'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // Auto-resize
                        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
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

        // ✅ 1. Generate Filter Text
        $filterArray = [];
        
        // Day Filter
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        // ✅ Week Filter Logic
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        // Month Filter
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        // Year Filter
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // Limit
        $limit = $request->get('limit', 10);
        if ($request->filled('limit')) {
            $filterArray[] = 'Top ' . $limit . ' Books';
        }

        // ✅ 2. I-combine ang mga filter
        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Time';

        $mostBorrowed = $query->orderBy('borrow_count', 'desc')->limit($limit)->get();

        // ✅ 3. I-pasa ang $filterText ngadto sa view
        $pdf = Pdf::loadView('admin.reports.pdf.most-borrowed', compact('mostBorrowed', 'filterText'));
        return $pdf->download('most_borrowed_' . date('Y-m-d') . '.pdf');
    }
    // ==================== EXCEL EXPORTS ====================

    public function exportBooksExcel()
    {
        return Excel::download(new BooksExport, 'books_' . date('Y-m-d') . '.xlsx');
    }

    public function exportActiveLoansExcel(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book'])->whereNull('returned_at');
        $filterArray = [];

        // ✅ 1. Day Filter
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        // ✅ 2. Week Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        // ✅ 3. Month Filter
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        // ✅ 4. Year Filter
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // ✅ 5. Transaction Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
            $filterArray[] = 'Type: ' . ($request->type == 'borrowed_out' ? 'Home Use' : 'Library Use');
        }

        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Active Loans';
        
        // ✅ 6. Gi-usab ngadto sa 'borrowed_at', 'desc' para newest first
        $loans = $query->orderBy('borrowed_at', 'desc')->get();

        $export = new class($loans, $filterText) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $data;
            private $filterText;

            public function __construct($data, $filterText) { 
                $this->data = $data; 
                $this->filterText = $filterText;
            }

            public function collection() {
                return $this->data->map(function ($loan) {
                    return [
                        $loan->borrower->full_name ?? '—',
                        $loan->book->title ?? '—',
                        $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y') : '—',
                        $loan->due_date ? $loan->due_date->format('M d, Y') : '—',
                        ($loan->due_date && $loan->due_date->isPast()) ? $loan->due_date->diffInDays(now()) . ' days' : '—',
                    ];
                });
            }

            public function headings(): array {
                return ['Borrower Name', 'Book Title', 'Borrow Date', 'Due Date', 'Days Overdue'];
            }

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        // I-insert ang 3 rows sa ibabaw para sa Title ug Filter
                        $sheet->insertNewRowBefore(1, 3);
                        
                        // Row 1: Title
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:E1');
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 2: Active Loans Report ug Filter
                        $sheet->setCellValue('A2', 'Active Loans Report - ' . $this->filterText);
                        $sheet->mergeCells('A2:E2');
                        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 4: Table Headers Design
                        $headerRow = 4;
                        $lastRow = $headerRow + $this->data->count();
                        
                        $sheet->getStyle('A'.$headerRow.':E'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':E'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':E'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F4C2A');
                        $sheet->getStyle('A'.$headerRow.':E'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Border sa data
                        $sheet->getStyle('A'.$headerRow.':E'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // Auto-resize
                        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
            }
        };

        return Excel::download($export, 'active_loans_' . date('Y-m-d') . '.xlsx');
    }

    public function exportOverdueLoansExcel(Request $request)
    {
        // ✅ 1. Base Query
        $query = Borrowing::with(['borrower', 'book'])
            ->whereNull('returned_at')
            ->where('due_date', '<', now());
            
        $filterArray = [];

        // Apply filters
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // ✅ Transaction Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
            // Giilisan gikan Home Use/Library Use ngadto sa Borrowed-Out/In
            $filterArray[] = 'Type: ' . ($request->type == 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In');
        }

        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Overdue Loans';

        $loans = $query->orderBy('borrowed_at', 'desc')->get(); // Giusab balik sa borrowed_at desc

        // ✅ Kalkulahon ang Summary
        $totalOverdue = $loans->count();
        $totalBorrowedIn = $loans->where('type', 'borrowed_in')->count();
        $totalBorrowedOut = $loans->where('type', 'borrowed_out')->count();

        // ✅ 2. Custom Export Class
        $export = new class($loans, $filterText, $totalOverdue, $totalBorrowedIn, $totalBorrowedOut) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $data;
            private $filterText;
            private $totalOverdue;
            private $totalBorrowedIn;
            private $totalBorrowedOut;

            public function __construct($data, $filterText, $totalOverdue, $totalBorrowedIn, $totalBorrowedOut) { 
                $this->data = $data; 
                $this->filterText = $filterText;
                $this->totalOverdue = $totalOverdue;
                $this->totalBorrowedIn = $totalBorrowedIn;
                $this->totalBorrowedOut = $totalBorrowedOut;
            }

            public function collection() {
                return $this->data->map(function ($loan) {
                    return [
                        $loan->borrower->full_name ?? '—',
                        $loan->book->title ?? '—',
                        // ✅ Giilisan gikan Home Use/Library Use
                        $loan->type === 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In',
                        $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y') : '—',
                        $loan->due_date ? $loan->due_date->format('M d, Y') : '—',
                        ($loan->due_date && $loan->due_date->isPast()) ? $loan->due_date->diffInDays(now()) . ' days' : '—',
                    ];
                });
            }

            public function headings(): array {
                return ['Borrower Name', 'Book Title', 'Type', 'Borrow Date', 'Due Date', 'Days Overdue'];
            }

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        // I-insert ang 3 rows sa ibabaw para sa Title ug Filter
                        $sheet->insertNewRowBefore(1, 3);
                        
                        // Row 1: Title
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:F1');
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 2: Overdue Report ug Filter
                        $sheet->setCellValue('A2', 'Overdue Loans Report - ' . $this->filterText);
                        $sheet->mergeCells('A2:F2');
                        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 4: Table Headers Design
                        $headerRow = 4;
                        $lastRow = $headerRow + $this->data->count();
                        
                        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF991B1B'); // Red background for Overdue
                        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Border sa data
                        $sheet->getStyle('A'.$headerRow.':F'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // ✅ SUMMARY SA UBOS
                        $summaryStartRow = $lastRow + 2;

                        $sheet->setCellValue('A'.$summaryStartRow, 'TOTAL OVERDUE');
                        $sheet->setCellValue('B'.$summaryStartRow, 'TOTAL BORROWED-IN');
                        $sheet->setCellValue('C'.$summaryStartRow, 'TOTAL BORROWED-OUT');
                        
                        $summaryValueRow = $summaryStartRow + 1;
                        $sheet->setCellValue('A'.$summaryValueRow, $this->totalOverdue);
                        $sheet->setCellValue('B'.$summaryValueRow, $this->totalBorrowedIn);
                        $sheet->setCellValue('C'.$summaryValueRow, $this->totalBorrowedOut);

                        // Design sa Summary
                        $sheet->getStyle('A'.$summaryStartRow.':C'.$summaryStartRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$summaryStartRow.':C'.$summaryStartRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFFADBD8'); // Light Red bg
                        $sheet->getStyle('A'.$summaryValueRow.':C'.$summaryValueRow)->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A'.$summaryStartRow.':C'.$summaryValueRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle('A'.$summaryStartRow.':C'.$summaryValueRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // Auto-resize
                        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
            }
        };

        return Excel::download($export, 'overdue_loans_' . date('Y-m-d') . '.xlsx');
    }

    /**
     * Export Inventory Report to Excel with filters.
     */
    public function exportInventoryExcel(Request $request)
    {
        // ✅ 1. Direkta nato i-count gikan sa Borrowing table ang mga active loans
        // ug gikan sa BookCopy table ang mga damaged/lost
        $query = Book::with('category')
            ->withCount(['borrowings as borrowed_copies' => function ($q) {
                $q->whereNull('returned_at'); 
            }])
            ->withCount(['copies as lost_damaged_copies' => function ($q) {
                $q->whereIn('status', ['lost', 'damaged', 'Damaged', 'Lost']); // Gisiguro nato ang capital ug small letters
            }]);

        $filterText = 'All Inventory';

        // Filters
        if ($request->filled('category')) {
            $categoryName = \App\Models\Category::find($request->category)->name ?? 'Unknown';
            $filterText = 'Category: ' . $categoryName;
            $query->where('category_id', $request->category);
        }
        if ($request->filled('report_date')) {
            $date = \Carbon\Carbon::parse($request->report_date);
            $filterType = $request->input('filter_type', 'day');

            if ($filterType === 'day') {
                $filterText = 'Date: ' . $date->format('F d, Y');
                $query->whereDate('created_at', $date);
            } elseif ($filterType === 'weekly') {
                $start = $date->copy()->startOfWeek();
                $end = $date->copy()->endOfWeek();
                $filterText = 'Week of ' . $start->format('F d, Y') . ' to ' . $end->format('F d, Y');
                $query->whereBetween('created_at', [$start, $end]);
            } elseif ($filterType === 'month') {
                $filterText = 'Month of ' . $date->format('F Y');
                $query->whereYear('created_at', $date->year)->whereMonth('created_at', $date->month);
            } elseif ($filterType === 'year') {
                $filterText = 'Year: ' . $date->format('Y');
                $query->whereYear('created_at', $date->year);
            }
        } elseif ($request->filled('year')) {
            $filterText = 'Year: ' . $request->year;
            $query->whereYear('created_at', $request->year);
        }

        $books = $query->orderBy('title')->get();

        // Summaries
        $totalTitles = $books->count();
        $totalCopies = $books->sum('total_copies');
        $available = $books->sum('available_copies');
        $borrowed = $books->sum('borrowed_copies');
        $lostDamaged = $books->sum('lost_damaged_copies');

        $export = new class($books, $filterText, $totalTitles, $totalCopies, $available, $borrowed, $lostDamaged) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $books;
            private $filterText;
            private $totalTitles, $totalCopies, $available, $borrowed, $lostDamaged;

            public function __construct($books, $filterText, $totalTitles, $totalCopies, $available, $borrowed, $lostDamaged) { 
                $this->books = $books; 
                $this->filterText = $filterText;
                $this->totalTitles = $totalTitles;
                $this->totalCopies = $totalCopies;
                $this->available = $available;
                $this->borrowed = $borrowed;
                $this->lostDamaged = $lostDamaged;
            }
            
            public function collection() {
                $data = [];
                foreach ($this->books as $book) {
                    $data[] = [
                        $book->title,
                        $book->author,
                        $book->isbn,
                        $book->category->name ?? '',
                        $book->total_copies,
                        $book->available_copies,
                        $book->borrowed_copies ?? 0,
                        $book->lost_damaged_copies ?? 0,
                    ];
                }
                return collect($data);
            }
            
            public function headings(): array {
                return ['Title', 'Author', 'ISBN', 'Category', 'Total Copies', 'Available', 'Borrowed', 'Lost/Damaged'];
            }

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        $sheet->insertNewRowBefore(1, 3);
                        
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:H1');
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        $sheet->setCellValue('A2', 'Inventory Report - ' . $this->filterText);
                        $sheet->mergeCells('A2:H2');
                        $sheet->getStyle('A2')->getFont()->setSize(12);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        $headerRow = 4;
                        
                        $sheet->getStyle('A'.$headerRow.':H'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':H'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':H'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F4C2A');
                        $sheet->getStyle('A'.$headerRow.':H'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        $lastBookRow = $headerRow + $this->books->count(); 

                        $sheet->getStyle('A'.$headerRow.':H'.$lastBookRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        $summaryStartRow = $lastBookRow + 2;

                        $sheet->setCellValue('A'.$summaryStartRow, 'TOTAL TITLES');
                        $sheet->setCellValue('B'.$summaryStartRow, 'TOTAL COPIES');
                        $sheet->setCellValue('C'.$summaryStartRow, 'AVAILABLE');
                        $sheet->setCellValue('D'.$summaryStartRow, 'BORROWED');
                        $sheet->setCellValue('E'.$summaryStartRow, 'LOST/DAMAGED');

                        $summaryValueRow = $summaryStartRow + 1;
                        $sheet->setCellValue('A'.$summaryValueRow, $this->totalTitles);
                        $sheet->setCellValue('B'.$summaryValueRow, $this->totalCopies);
                        $sheet->setCellValue('C'.$summaryValueRow, $this->available);
                        $sheet->setCellValue('D'.$summaryValueRow, $this->borrowed);
                        $sheet->setCellValue('E'.$summaryValueRow, $this->lostDamaged);

                        $sheet->getStyle('A'.$summaryStartRow.':E'.$summaryStartRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$summaryStartRow.':E'.$summaryStartRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9EAD3');
                        $sheet->getStyle('A'.$summaryValueRow.':E'.$summaryValueRow)->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A'.$summaryStartRow.':E'.$summaryValueRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle('A'.$summaryStartRow.':E'.$summaryValueRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        $confidentialRow = $summaryValueRow + 2;
                        $sheet->mergeCells('A'.$confidentialRow.':H'.$confidentialRow);
                        $sheet->setCellValue('A'.$confidentialRow, 'CONFIDENTIAL');
                        $sheet->getStyle('A'.$confidentialRow)->getFont()->setBold(true)->getColor()->setARGB('FFB91C1C');
                        $sheet->getStyle('A'.$confidentialRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        $sheet->getColumnDimension('D')->setWidth(20); 
                        foreach (['A', 'B', 'C', 'E', 'F', 'G', 'H'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
            }
        };

        $fileName = 'inventory_' . str_replace(' ', '_', strtolower($filterText)) . '_' . date('Y-m-d') . '.xlsx';
        return Excel::download($export, $fileName);
    }





    // ==================== PDF EXPORTS ====================

    public function exportBooksPdf()
    {
        $books = Book::with('category')->get();
        $pdf = Pdf::loadView('admin.reports.pdf.books', compact('books'));
        return $pdf->download('books_' . date('Y-m-d') . '.pdf');
    }

    public function exportActiveLoansPdf(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book'])->whereNull('returned_at');
        
        // ✅ 1. Himoag array para sa mga filter
        $filterArray = [];

        // Day Filter
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        // ✅ Week Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        // Month Filter
        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        // Year Filter
        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // ✅ Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
            $filterArray[] = 'Type: ' . ($request->type == 'borrowed_out' ? 'Home Use' : 'Library Use');
        }

        // ✅ 2. I-combine ang mga filter
        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Active Loans';

        // ✅ 3. Gi-usab ngadto sa 'borrowed_at', 'desc' para newest first
        $loans = $query->orderBy('borrowed_at', 'desc')->get();

        // ✅ 4. I-pasa ang $filterText ngadto sa PDF view
        $pdf = Pdf::loadView('admin.reports.pdf.loans', compact('loans', 'filterText'));
        return $pdf->download('active_loans_' . date('Y-m-d') . '.pdf');
    }

    public function exportOverdueLoansPdf(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book'])
            ->whereNull('returned_at')
            ->where('due_date', '<', now());
            
        $filterArray = [];

        // Apply filters
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // ✅ Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
            $filterArray[] = 'Type: ' . ($request->type == 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In');
        }

        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Overdue Loans';

        // ✅ Giusab ngadto sa 'borrowed_at', 'desc' para newest first
        $loans = $query->orderBy('borrowed_at', 'desc')->get();

        // ✅ Kalkulahon ang Summary
        $totalOverdue = $loans->count();
        $totalBorrowedIn = $loans->where('type', 'borrowed_in')->count();
        $totalBorrowedOut = $loans->where('type', 'borrowed_out')->count();

        // ✅ I-pasa ang tanan ngadto sa view
        $pdf = Pdf::loadView('admin.reports.pdf.overdue', compact('loans', 'filterText', 'totalOverdue', 'totalBorrowedIn', 'totalBorrowedOut'));
        
        return $pdf->download('overdue_loans_' . date('Y-m-d') . '.pdf');
    }

    /**
     * Export Inventory Report to PDF with filters.
     */
        public function exportInventoryPdf(Request $request)
        {
            // ✅ Gidugang ang withCount para mogawas ang numero sa Borrowed ug Lost/Damaged
            $query = Book::with('category')
                ->withCount(['borrowings as borrowed_copies' => function ($q) {
                    $q->whereNull('returned_at'); 
                }])
                ->withCount(['copies as lost_damaged_copies' => function ($q) {
                    $q->whereIn('status', ['lost', 'damaged', 'Damaged', 'Lost']);
                }]);

            // ✅ 1. Himoag array para ma-combine tanan filters
            $filterArray = [];

            // Filter by category
            if ($request->filled('category')) {
                $categoryName = \App\Models\Category::find($request->category)->name ?? 'Unknown';
                $filterArray[] = 'Category: ' . $categoryName;
                $query->where('category_id', $request->category);
            }

            // ✅ 2. Filter by Date (Day, Week, Month, Year)
            if ($request->filled('report_date')) {
                $date = \Carbon\Carbon::parse($request->report_date);
                $filterType = $request->input('filter_type', 'day');

                if ($filterType === 'day') {
                    $filterArray[] = 'Date: ' . $date->format('F d, Y');
                    $query->whereDate('created_at', $date);
                } elseif ($filterType === 'weekly') {
                    $start = $date->copy()->startOfWeek();
                    $end = $date->copy()->endOfWeek();
                    $filterArray[] = 'Week of ' . $start->format('M d, Y') . ' to ' . $end->format('M d, Y');
                    $query->whereBetween('created_at', [$start, $end]);
                } elseif ($filterType === 'month') {
                    $filterArray[] = 'Month of ' . $date->format('F Y');
                    $query->whereYear('created_at', $date->year)
                        ->whereMonth('created_at', $date->month);
                } elseif ($filterType === 'year') {
                    $filterArray[] = 'Year: ' . $date->format('Y');
                    $query->whereYear('created_at', $date->year);
                }
            } elseif ($request->filled('year')) {
                $filterArray[] = 'Year: ' . $request->year;
                $query->whereYear('created_at', $request->year);
            }

            // ✅ 3. I-combine ang mga filter (e.g., "Category: Medicine | Date: October 27, 2026")
            $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Inventory';

            $books = $query->orderBy('title')->get();

            // ✅ I-pass ang $filterText ug $books ngadto sa view
            $pdf = Pdf::loadView('admin.reports.pdf.inventory', compact('books', 'filterText'));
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
        $filterArray = [];

        // ✅ 1. Apply Filters & Generate Filter Text
        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        // ✅ 2. Week Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // ✅ 3. Combine Filter Text
        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Books';

        $books = $query->orderBy('created_at', 'desc')->get();

        // ✅ Kalkulahon ang Total
        $totalBooks = $books->count();
        $totalCopies = $books->sum('total_copies');

        // ✅ 4. Custom Export Class nga naay Design
        $export = new class($books, $filterText, $totalBooks, $totalCopies) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $books;
            private $filterText;
            private $totalBooks;
            private $totalCopies;

            public function __construct($books, $filterText, $totalBooks, $totalCopies) { 
                $this->books = $books; 
                $this->filterText = $filterText;
                $this->totalBooks = $totalBooks;
                $this->totalCopies = $totalCopies;
            }

            public function collection() {
                return $this->books->map(function ($book) {
                    return [
                        $book->title,
                        $book->author,
                        $book->isbn,
                        $book->category->name ?? '',
                        $book->available_copies . ' / ' . $book->total_copies,
                        $book->created_at ? $book->created_at->format('M d, Y') : '—',
                    ];
                });
            }

            public function headings(): array {
                return ['Title', 'Author', 'ISBN', 'Category', 'Copies (Avail/Total)', 'Added Date'];
            }

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        // I-insert ang 3 rows sa ibabaw para sa Title ug Filter
                        $sheet->insertNewRowBefore(1, 3);
                        
                        // Row 1: Title
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:F1');
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 2: Book List Report ug Filter
                        $sheet->setCellValue('A2', 'Book List Report - ' . $this->filterText);
                        $sheet->mergeCells('A2:F2');
                        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 4: Table Headers Design
                        $headerRow = 4;
                        $lastRow = $headerRow + $this->books->count();
                        
                        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F4C2A');
                        $sheet->getStyle('A'.$headerRow.':F'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Border sa data
                        $sheet->getStyle('A'.$headerRow.':F'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // ✅ SUMMARY SA UBOS
                        $summaryStartRow = $lastRow + 2;

                        $sheet->setCellValue('A'.$summaryStartRow, 'TOTAL BOOKS');
                        $sheet->setCellValue('B'.$summaryStartRow, 'TOTAL COPIES');
                        
                        $summaryValueRow = $summaryStartRow + 1;
                        $sheet->setCellValue('A'.$summaryValueRow, $this->totalBooks);
                        $sheet->setCellValue('B'.$summaryValueRow, $this->totalCopies);

                        // Design sa Summary
                        $sheet->getStyle('A'.$summaryStartRow.':B'.$summaryStartRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$summaryStartRow.':B'.$summaryStartRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9EAD3');
                        $sheet->getStyle('A'.$summaryValueRow.':B'.$summaryValueRow)->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A'.$summaryStartRow.':B'.$summaryValueRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle('A'.$summaryStartRow.':B'.$summaryValueRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // Auto-resize
                        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
            }
        };

        return Excel::download($export, 'books_list_' . date('Y-m-d') . '.xlsx');
    }

    public function exportBooksListPdf(Request $request)
    {
        $query = Book::with('category');
        $filterArray = [];

        // ✅ 1. Day Filter
        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        // ✅ 2. Week Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        // ✅ 3. Month Filter
        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        // ✅ 4. Year Filter
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // ✅ 5. I-combine ang mga filter
        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Books';

        $books = $query->orderBy('created_at', 'desc')->get();

        // ✅ Kalkulahon ang Total para sa Summary sa ubos
        $totalBooks = $books->count();
        $totalCopies = $books->sum('total_copies');

        // ✅ 6. I-pasa ang $filterText ug totals ngadto sa view
        $pdf = Pdf::loadView('admin.reports.pdf.books_list', compact('books', 'filterText', 'totalBooks', 'totalCopies'));
        
        return $pdf->download('books_list_' . date('Y-m-d') . '.pdf');
    }

    public function exportBorrowedListPdf(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book']);
        $filterArray = [];

        // Filters
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        if ($request->filled('status')) {
            if ($request->status == 'borrowed') {
                $query->whereNull('returned_at');
                $filterArray[] = 'Status: Borrowed';
            } elseif ($request->status == 'returned') {
                $query->whereNotNull('returned_at');
                $filterArray[] = 'Status: Returned';
            }
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
            $filterArray[] = 'Type: ' . ($request->type == 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In');
        }

        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Transactions';

        $loans = $query->orderBy('borrowed_at', 'desc')->get();

        $loans->each(function ($loan) {
            $loan->borrower_name = $loan->borrower
                ? $loan->borrower->first_name . ' ' . $loan->borrower->last_name
                : '—';
        });

        // ✅ Kalkulahon ang Total
        $totalBorrowed = $loans->count();
        $totalBorrowedIn = $loans->where('type', 'borrowed_in')->count();
        $totalBorrowedOut = $loans->where('type', 'borrowed_out')->count();

        // ✅ I-pasa ang $filterText ug totals ngadto sa view
        $pdf = Pdf::loadView('admin.reports.pdf.borrowed-list', compact('loans', 'filterText', 'totalBorrowed', 'totalBorrowedIn', 'totalBorrowedOut'));
        return $pdf->download('borrowed_list_' . date('Y-m-d') . '.pdf');
    }
    /**
     * Export Borrowed List to Excel with filters.
     */
    public function exportBorrowedListExcel(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book']);
        $filterArray = [];

        // Filters
        if ($request->filled('day')) {
            $query->whereDate('borrowed_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        // ✅ Week Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('borrowed_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        if ($request->filled('month')) {
            $query->whereYear('borrowed_at', substr($request->month, 0, 4))
                  ->whereMonth('borrowed_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        if ($request->filled('year')) {
            $query->whereYear('borrowed_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        if ($request->filled('status')) {
            if ($request->status == 'borrowed') {
                $query->whereNull('returned_at');
                $filterArray[] = 'Status: Borrowed';
            } elseif ($request->status == 'returned') {
                $query->whereNotNull('returned_at');
                $filterArray[] = 'Status: Returned';
            }
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
            $filterArray[] = 'Type: ' . ($request->type == 'borrowed_out' ? 'Home Use' : 'Library Use');
        }

        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Transactions';

        $borrowings = $query->orderBy('borrowed_at', 'desc')->get();

        // Add borrower_name attribute
        $borrowings->each(function ($borrow) {
            $borrow->borrower_name = $borrow->borrower
                ? $borrow->borrower->first_name . ' ' . $borrow->borrower->last_name
                : '—';
        });

        $export = new class($borrowings, $filterText) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $data;
            private $filterText;

            public function __construct($data, $filterText) { 
                $this->data = $data; 
                $this->filterText = $filterText;
            }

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

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        // I-insert ang 3 rows sa ibabaw para sa Title ug Filter
                        $sheet->insertNewRowBefore(1, 3);
                        
                        // Row 1: Title
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:G1');
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 2: Borrowed List Report ug Filter
                        $sheet->setCellValue('A2', 'List of Borrowed Books - ' . $this->filterText);
                        $sheet->mergeCells('A2:G2');
                        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 4: Table Headers Design
                        $headerRow = 4;
                        $lastRow = $headerRow + $this->data->count();
                        
                        $sheet->getStyle('A'.$headerRow.':G'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':G'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':G'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F4C2A');
                        $sheet->getStyle('A'.$headerRow.':G'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Border sa data
                        $sheet->getStyle('A'.$headerRow.':G'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // Auto-resize
                        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
            }
        };

        return Excel::download($export, 'borrowed_list_' . date('Y-m-d') . '.xlsx');
    }
    public function borrowers(Request $request)
    {
        $query = \App\Models\Borrower::with('user')
            ->withCount(['borrowings as total_borrowed'])
            ->withCount(['borrowings as active_loans' => function ($q) {
                $q->whereNull('returned_at');
            }])
            ->withCount(['borrowings as returned_books' => function ($q) {
                $q->whereNotNull('returned_at');
            }]);

        // Apply filters
        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
        }
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
        }
        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }
        if ($request->filled('status')) {
            $query->where('verification_status', $request->status);
        }

        $borrowers = $query->orderBy('created_at', 'desc')->paginate(20);

        // Stats for summary cards
        $stats = [
            'total'    => \App\Models\Borrower::count(),
            'verified' => \App\Models\Borrower::where('verification_status', 'verified')->count(),
            'pending'  => \App\Models\Borrower::where('verification_status', 'pending')->count(),
            'rejected' => \App\Models\Borrower::where('verification_status', 'rejected')->count(),
        ];

        return view('admin.reports.borrowers', compact('borrowers', 'stats'));
    }

    public function exportBorrowersExcel(Request $request)
    {
        $query = \App\Models\Borrower::with('user')
            ->withCount(['borrowings as total_borrowed'])
            ->withCount(['borrowings as active_loans' => function ($q) {
                $q->whereNull('returned_at');
            }])
            ->withCount(['borrowings as returned_books' => function ($q) {
                $q->whereNotNull('returned_at');
            }]);

        $filterArray = [];

        // Filters
        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }
        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }
        if ($request->filled('status')) {
            $query->where('verification_status', $request->status);
            $filterArray[] = 'Status: ' . ucfirst($request->status);
        }

        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Borrowers';

        $borrowers = $query->orderBy('created_at', 'desc')->get();

        $totalBorrowers = Borrower::whereNotNull('user_id')
            ->where('verification_status', Borrower::VERIFICATION_VERIFIED)
            ->where('is_active', true)
            ->count();

        $export = new class($borrowers, $filterText, $totalBorrowers) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $data;
            private $filterText;
            private $totalBorrowers;

            public function __construct($data, $filterText, $totalBorrowers) { 
                $this->data = $data; 
                $this->filterText = $filterText;
                $this->totalBorrowers = $totalBorrowers;
            }

            public function collection() {
                return $this->data->map(function ($b) {
                    return [
                        // ✅ Gitangtang ang $b->id dinhi
                        $b->last_name . ', ' . $b->first_name . ' ' . $b->middle_name,
                        $b->user->email ?? '—',
                        $b->phone ?? '—',
                        ($b->street ?? '') . ' ' . ($b->barangay ?? '') . ' ' . ($b->city ?? ''),
                        $b->created_at->format('M d, Y'),
                        $b->total_borrowed ?? 0,
                        $b->active_loans ?? 0,
                        $b->returned_books ?? 0,
                        ucfirst($b->verification_status),
                    ];
                });
            }

            public function headings(): array {
                // ✅ Gitangtang ang 'ID' dinhi
                return ['Full Name', 'Email', 'Phone', 'Address', 'Registered Date', 'Total Borrowed', 'Currently Borrowed', 'Returned', 'Status'];
            }

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        // I-insert ang 3 rows sa ibabaw para sa Title ug Filter
                        $sheet->insertNewRowBefore(1, 3);
                        
                        // Row 1: Title
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:I1'); // ✅ Gi-usab gikan J ngadto I kay 9 nalang ka columns
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 2: Borrowers Report ug Filter
                        $sheet->setCellValue('A2', 'Borrowers Report - ' . $this->filterText);
                        $sheet->mergeCells('A2:I2');
                        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 4: Table Headers Design
                        $headerRow = 4;
                        $lastRow = $headerRow + $this->data->count();
                        
                        $sheet->getStyle('A'.$headerRow.':I'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':I'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':I'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F4C2A');
                        $sheet->getStyle('A'.$headerRow.':I'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Border sa data
                        $sheet->getStyle('A'.$headerRow.':I'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // ✅ SUMMARY SA UBOS
                        $summaryStartRow = $lastRow + 2;

                        $sheet->setCellValue('A'.$summaryStartRow, 'TOTAL BORROWERS');
                        
                        $summaryValueRow = $summaryStartRow + 1;
                        $sheet->setCellValue('A'.$summaryValueRow, $this->totalBorrowers);

                        // Design sa Summary
                        $sheet->getStyle('A'.$summaryStartRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$summaryStartRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9EAD3');
                        $sheet->getStyle('A'.$summaryValueRow)->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A'.$summaryStartRow.':A'.$summaryValueRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle('A'.$summaryStartRow.':A'.$summaryValueRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // Auto-resize
                        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
            }
        };

        return Excel::download($export, 'borrowers_list_' . date('Y-m-d') . '.xlsx');
    }

    public function exportBorrowersPdf(Request $request)
    {
        $query = \App\Models\Borrower::with('user')
            ->withCount(['borrowings as total_borrowed'])
            ->withCount(['borrowings as active_loans' => fn($q) => $q->whereNull('returned_at')])
            ->withCount(['borrowings as returned_books' => fn($q) => $q->whereNotNull('returned_at')]);

        $filterArray = [];

        // ✅ 1. Day Filter
        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        // ✅ 2. Week Filter
        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        // ✅ 3. Month Filter
        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
            $filterArray[] = 'Month: ' . \Carbon\Carbon::parse($request->month . '-01')->format('F Y');
        }

        // ✅ 4. Year Filter
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
            $filterArray[] = 'Year: ' . $request->year;
        }

        // ✅ 5. Status Filter
        if ($request->filled('status')) {
            $query->where('verification_status', $request->status);
            $filterArray[] = 'Status: ' . ucfirst($request->status);
        }

        // ✅ 6. Combine Filter Text
        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Borrowers';

        $borrowers = $query->orderBy('created_at', 'desc')->get();

        // ✅ Kalkulahon ang Total
        $totalBorrowers = Borrower::whereNotNull('user_id')
            ->where('verification_status', Borrower::VERIFICATION_VERIFIED)
            ->where('is_active', true)
            ->count();

        // ✅ I-pasa ang $filterText ug $totalBorrowers ngadto sa view
        $pdf = Pdf::loadView('admin.reports.pdf.borrowers', compact('borrowers', 'filterText', 'totalBorrowers'));
        return $pdf->download('borrowers_list_' . date('Y-m-d') . '.pdf');
    }
    public function transactionsReport(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book', 'copy', 'processedBy', 'returnedBy']);

        // Filters
        if ($request->filled('search_borrower')) {
            $search = $request->search_borrower;
            $query->whereHas('borrower', function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
        }
        if ($request->filled('search_book')) {
            $search = $request->search_book;
            $query->whereHas('book', function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%");
            });
        }
        if ($request->filled('status')) {
            if ($request->status == 'active') {
                $query->whereNull('returned_at');
            } elseif ($request->status == 'returned') {
                $query->whereNotNull('returned_at');
            }
        }
        // ✅ NEW: Transaction Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
        }
        if ($request->filled('week')) {
            $query->whereBetween('created_at', [\Carbon\Carbon::parse($request->week)->startOfWeek(), \Carbon\Carbon::parse($request->week)->endOfWeek()]);
        }
        if ($request->filled('month')) {
            $query->whereYear('created_at', substr($request->month, 0, 4))
                  ->whereMonth('created_at', substr($request->month, 5, 2));
        }
        if ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        $transactions = $query->orderBy('created_at', 'desc')->paginate(20);

        // Stats for summary cards
        $stats = [
            'total' => Borrowing::count(),
            'active' => Borrowing::whereNull('returned_at')->count(),
            'returned' => Borrowing::whereNotNull('returned_at')->count(),
        ];

        return view('admin.reports.transactions', compact('transactions', 'stats'));
    }

    public function exportTransactionsExcel(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book', 'copy', 'processedBy', 'returnedBy']);
        $filterArray = [];

        // ✅ 1. Apply Filters
        if ($request->filled('search_borrower')) {
            $search = $request->search_borrower;
            $query->whereHas('borrower', function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
            $filterArray[] = 'Borrower: ' . $search;
        }

        if ($request->filled('search_book')) {
            $search = $request->search_book;
            $query->whereHas('book', function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%");
            });
            $filterArray[] = 'Book: ' . $search;
        }

        // ✅ Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
            $filterArray[] = 'Type: ' . ($request->type == 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In');
        }

        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        if ($request->filled('status')) {
            if ($request->status == 'active') {
                $query->whereNull('returned_at');
                $filterArray[] = 'Status: Borrowed';
            } elseif ($request->status == 'returned') {
                $query->whereNotNull('returned_at');
                $filterArray[] = 'Status: Returned';
            }
        }

        // ✅ 2. Generate Filter Text
        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Transactions';

        $transactions = $query->orderBy('created_at', 'desc')->get();

        // ✅ 3. Kalkulahon ang Summary
        $totalTransactions = $transactions->count();
        $totalBorrowedIn = $transactions->where('type', 'borrowed_in')->count();
        $totalBorrowedOut = $transactions->where('type', 'borrowed_out')->count();

        // ✅ 4. Custom Export Class
        $export = new class($transactions, $filterText, $totalTransactions, $totalBorrowedIn, $totalBorrowedOut) implements \Maatwebsite\Excel\Concerns\FromCollection, \Maatwebsite\Excel\Concerns\WithHeadings, \Maatwebsite\Excel\Concerns\WithEvents {
            private $data;
            private $filterText;
            private $totalTransactions;
            private $totalBorrowedIn;
            private $totalBorrowedOut;

            public function __construct($data, $filterText, $totalTransactions, $totalBorrowedIn, $totalBorrowedOut) { 
                $this->data = $data; 
                $this->filterText = $filterText;
                $this->totalTransactions = $totalTransactions;
                $this->totalBorrowedIn = $totalBorrowedIn;
                $this->totalBorrowedOut = $totalBorrowedOut;
            }

            public function collection() {
                return $this->data->map(function ($t) {
                    return [
                        $t->borrower->first_name . ' ' . $t->borrower->last_name,
                        $t->book->title ?? '—',
                        $t->copy->barcode ?? '—',
                        $t->type === 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In',
                        $t->created_at->format('M d, Y'),
                        $t->due_date ? $t->due_date->format('M d, Y') : '—',
                        $t->returned_at ? $t->returned_at->format('M d, Y') : '—',
                        $t->returned_at ? 'Returned' : 'Borrowed',
                        $t->processedBy->name ?? '—',
                        $t->returnedBy->name ?? '—',
                    ];
                });
            }

            public function headings(): array {
                return ['Borrower Name', 'Book Title', 'Copy Barcode', 'Type', 'Transaction Date', 'Due Date', 'Returned Date', 'Status', 'Confirmed By', 'Returned By'];
            }

            public function registerEvents(): array
            {
                return [
                    \Maatwebsite\Excel\Events\AfterSheet::class => function(\Maatwebsite\Excel\Events\AfterSheet $event) {
                        $sheet = $event->sheet->getDelegate();
                        
                        // I-insert ang 3 rows sa ibabaw para sa Title ug Filter
                        $sheet->insertNewRowBefore(1, 3);
                        
                        // Row 1: Title
                        $sheet->setCellValue('A1', 'MISAMIS ORIENTAL PROVINCIAL LIBRARY');
                        $sheet->mergeCells('A1:J1');
                        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 2: Transactions Report ug Filter
                        $sheet->setCellValue('A2', 'Transactions Report - ' . $this->filterText);
                        $sheet->mergeCells('A2:J2');
                        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
                        $sheet->getStyle('A2')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Row 4: Table Headers Design
                        $headerRow = 4;
                        $lastRow = $headerRow + $this->data->count();
                        
                        $sheet->getStyle('A'.$headerRow.':J'.$headerRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$headerRow.':J'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
                        $sheet->getStyle('A'.$headerRow.':J'.$headerRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F4C2A');
                        $sheet->getStyle('A'.$headerRow.':J'.$headerRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);

                        // Border sa data
                        $sheet->getStyle('A'.$headerRow.':J'.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // ✅ SUMMARY SA UBOS
                        $summaryStartRow = $lastRow + 2;

                        $sheet->setCellValue('A'.$summaryStartRow, 'TOTAL TRANSACTIONS');
                        $sheet->setCellValue('B'.$summaryStartRow, 'TOTAL BORROWED-IN');
                        $sheet->setCellValue('C'.$summaryStartRow, 'TOTAL BORROWED-OUT');
                        
                        $summaryValueRow = $summaryStartRow + 1;
                        $sheet->setCellValue('A'.$summaryValueRow, $this->totalTransactions);
                        $sheet->setCellValue('B'.$summaryValueRow, $this->totalBorrowedIn);
                        $sheet->setCellValue('C'.$summaryValueRow, $this->totalBorrowedOut);

                        // Design sa Summary
                        $sheet->getStyle('A'.$summaryStartRow.':C'.$summaryStartRow)->getFont()->setBold(true);
                        $sheet->getStyle('A'.$summaryStartRow.':C'.$summaryStartRow)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FFD9EAD3');
                        $sheet->getStyle('A'.$summaryValueRow.':C'.$summaryValueRow)->getFont()->setBold(true)->setSize(14);
                        $sheet->getStyle('A'.$summaryStartRow.':C'.$summaryValueRow)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
                        $sheet->getStyle('A'.$summaryStartRow.':C'.$summaryValueRow)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN);

                        // Auto-resize
                        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'] as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }
                    },
                ];
            }
        };

        return Excel::download($export, 'transactions_' . date('Y-m-d') . '.xlsx');
    }

    public function exportTransactionsPdf(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book', 'copy', 'processedBy', 'returnedBy']);
        $filterArray = [];

        // ✅ 1. Apply Filters
        if ($request->filled('search_borrower')) {
            $search = $request->search_borrower;
            $query->whereHas('borrower', function($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%");
            });
            $filterArray[] = 'Borrower: ' . $search;
        }

        if ($request->filled('search_book')) {
            $search = $request->search_book;
            $query->whereHas('book', function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%");
            });
            $filterArray[] = 'Book: ' . $search;
        }

        // ✅ NEW: Transaction Type Filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
            $filterArray[] = 'Type: ' . ($request->type == 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In');
        }

        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
            $filterArray[] = 'Date: ' . \Carbon\Carbon::parse($request->day)->format('F d, Y');
        }

        if ($request->filled('week')) {
            $startOfWeek = \Carbon\Carbon::parse($request->week)->startOfWeek();
            $endOfWeek = \Carbon\Carbon::parse($request->week)->endOfWeek();
            $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            
            $weekNum = \Carbon\Carbon::parse($request->week)->weekOfYear;
            $filterArray[] = 'Week ' . $weekNum . ' (' . $startOfWeek->format('M d') . ' - ' . $endOfWeek->format('M d, Y') . ')';
        }

        if ($request->filled('status')) {
            if ($request->status == 'active') {
                $query->whereNull('returned_at');
                $filterArray[] = 'Status: Borrowed';
            } elseif ($request->status == 'returned') {
                $query->whereNotNull('returned_at');
                $filterArray[] = 'Status: Returned';
            }
        }

        // ✅ 2. Generate Filter Text
        $filterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : 'All Transactions';

        $transactions = $query->orderBy('created_at', 'desc')->get();

        // ✅ 3. Kalkulahon ang Total
        $totalTransactions = $transactions->count();
        $totalBorrowedIn = $transactions->where('type', 'borrowed_in')->count();
        $totalBorrowedOut = $transactions->where('type', 'borrowed_out')->count();

        // ✅ 4. I-pasa ang $filterText, totals ngadto sa view
        $pdf = Pdf::loadView('admin.reports.pdf.transactions', compact('transactions', 'filterText', 'totalTransactions', 'totalBorrowedIn', 'totalBorrowedOut'));
        
        return $pdf->download('transactions_' . date('Y-m-d') . '.pdf');
    }
}

/////////////////////