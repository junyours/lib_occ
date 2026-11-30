<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\User;
use App\Models\Borrowing;
use App\Models\Borrower;
use App\Models\Category;
use App\Models\DamageReport;
use App\Models\LostReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        // === Core Metrics ===
        $totalBooks = Book::count();
        $totalBorrowers = User::where('role', 'borrower')->count();
        $totalStaff = User::where('role', 'staff')->count();

        // === Loans Metrics ===
        $activeLoans = Borrowing::whereNull('returned_at')->count();
        $borrowersWithActiveLoans = Borrowing::whereNull('returned_at')
            ->distinct('user_id')
            ->count('user_id');
        $overdueLoans = Borrowing::whereNull('returned_at')
            ->where('due_date', '<', now())
            ->count();

        // === Today's Activity ===
        $todayBorrowings = Borrowing::whereDate('borrowed_at', today())->count();
        $todayReturns = Borrowing::whereDate('returned_at', today())->count();

        // === Damage & Loss Reports ===
        $totalDamaged = DamageReport::where('status', 'pending')->count();
        $totalLost = LostReport::where('status', 'pending')->count();

        // === Recent Books ===
        $recentBooks = Book::latest()->take(5)->get();

        // === Time-based Stats ===
        $weeklyLoans = Borrowing::whereBetween('borrowed_at', [
            now()->startOfWeek(),
            now()->endOfWeek()
        ])->count();

        $monthlyLoans = Borrowing::whereMonth('borrowed_at', now()->month)->count();
        $booksAddedThisMonth = Book::whereMonth('created_at', now()->month)->count();

        // === Return Rate ===
        $totalBorrowings = Borrowing::count();
        $totalReturned = Borrowing::whereNotNull('returned_at')->count();
        $returnRate = $totalBorrowings > 0
            ? round(($totalReturned / $totalBorrowings) * 100)
            : 0;

        $totalCategories = Category::count();

        // === Pending Verifications ===
        $pendingVerifications = Borrower::whereNotNull('user_id')
            ->where('verification_status', 'pending')
            ->whereDoesntHave('borrowings', function ($q) {
                $q->where('is_manual', true);
            })
            ->count();

        // ========= NEW FOR UPDATED DASHBOARD =========

        // 1. Books by Category (with book counts)
        $categories = Category::withCount('books')->get();

        // 2. Monthly Borrowing Trend (FULL YEAR: Jan to Dec of current year)
        $monthlyBorrowings = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthName = date('M', mktime(0, 0, 0, $month, 1));
            $count = Borrowing::whereYear('borrowed_at', now()->year)
                ->whereMonth('borrowed_at', $month)
                ->count();
            $monthlyBorrowings[] = (object) [
                'month' => $monthName,
                'count' => $count,
            ];
        }

        // 3. Monthly Registrations (new borrowers per month, full year)
        $monthlyRegistrations = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthName = date('M', mktime(0, 0, 0, $month, 1));
            $count = Borrower::whereYear('created_at', now()->year)
                ->whereMonth('created_at', $month)
                ->count();
            $monthlyRegistrations[] = (object) [
                'month' => $monthName,
                'count' => $count,
            ];
        }

        // 4. Recently Added Books (latest 8 books)
        $recentlyAddedBooks = Book::with('category')
            ->latest('created_at')
            ->take(8)
            ->get();

        // 5. Most Borrowed Books (borrow_count >= 5, top 10)
        $mostBorrowed = Borrowing::select('book_id', DB::raw('COUNT(*) as borrow_count'))
            ->with('book')
            ->groupBy('book_id')
            ->having('borrow_count', '>=', 5)
            ->orderBy('borrow_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                $item->book_title = $item->book->title ?? 'Unknown';
                return $item;
            });

        // 6. Most Active Borrowers (borrow_count >= 5, top 10)
        $mostActiveBorrowers = Borrowing::select('borrower_id', DB::raw('COUNT(*) as borrow_count'))
            ->with('borrower.user')
            ->whereNotNull('borrower_id')
            ->whereHas('borrower')
            ->groupBy('borrower_id')
            ->having('borrow_count', '>=', 5)
            ->orderBy('borrow_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                $item->borrower_name = $item->borrower->full_name ?? 'N/A';
                return $item;
            });
        
        
        // ========= NEEDS ATTENTION MONITORING =========

        $now = Carbon::now('Asia/Manila');
        $nearDueLimit = $now->copy()->addDays(2);

        // 1. Transactions: overdue and near-due active transactions
        $transactionAttentionCount = Borrowing::where('status', 'borrowed')
            ->whereNull('returned_at')
            ->where('due_date', '<=', $nearDueLimit)
            ->count();

        // 2. Borrow Requests: pending Borrow-Out requests
        $borrowRequestCount = Borrowing::where('type', 'borrowed_out')
            ->where('is_manual', 0)
            ->where('status', 'pending')
            ->count();

        // 3. Borrower Verification: pending app registrations only
        $borrowerVerificationCount = Borrower::whereNotNull('user_id')
            ->where('verification_status', 'pending')
            ->whereDoesntHave('borrowings', function ($q) {
                $q->where('is_manual', true);
            })
            ->count();

        // 4. Book Damage Reports
        $damageReportCount = DamageReport::where('status', 'pending')
            ->count();

        // 5. Floor Layout: books not yet assigned to a shelf section row
        $floorLayoutCount = Book::whereNull('shelf_section_row_id')->count();

        // 6. Collection Management: all books
        $collectionCount = Book::count();

        // 7. Manual Transactions: active manual transactions
        $manualTransactionCount = Borrowing::where('is_manual', 1)
            ->whereIn('status', ['pending', 'borrowed'])
            ->count();

        // 8. Returns Monitoring: completed returned transactions
        $returnsMonitoringCount = Borrowing::where('status', 'returned')
            ->whereNotNull('returned_at')
            ->count();

        // 9. Staff Monitoring: inactive staff accounts
        $staffMonitoringCount = DB::table('staff')
            ->where('is_active', 0)
            ->count();

        // Build all nine categories
        $needsAttention = collect([
            [
                'name' => 'Transactions',
                'count' => $transactionAttentionCount,
                'priority' => 'Urgent',
                'priority_order' => 1,
            ],
            [
                'name' => 'Borrow Requests',
                'count' => $borrowRequestCount,
                'priority' => 'High',
                'priority_order' => 2,
            ],
            [
                'name' => 'Borrower Verification',
                'count' => $borrowerVerificationCount,
                'priority' => 'High',
                'priority_order' => 2,
            ],
            [
                'name' => 'Book Damage Reports',
                'count' => $damageReportCount,
                'priority' => 'High',
                'priority_order' => 2,
            ],
            [
                'name' => 'Floor Layout',
                'count' => $floorLayoutCount,
                'priority' => 'Medium',
                'priority_order' => 3,
            ],
            [
                'name' => 'Collection Management',
                'count' => $collectionCount,
                'priority' => 'Medium',
                'priority_order' => 3,
            ],
            [
                'name' => 'Manual Transactions',
                'count' => $manualTransactionCount,
                'priority' => 'Monitor',
                'priority_order' => 4,
            ],
            [
                'name' => 'Returns Monitoring',
                'count' => $returnsMonitoringCount,
                'priority' => 'Medium',
                'priority_order' => 3,
            ],
            [
                'name' => 'Staff Monitoring',
                'count' => $staffMonitoringCount,
                'priority' => 'Monitor',
                'priority_order' => 4,
            ],
        ]);

        // Highest count first; priority order breaks ties

        // Priority first: Urgent → High → Medium → Monitor
        // Within the same priority, highest count appears first.
        $needsAttention = $needsAttention
            ->sort(function ($a, $b) {
                $priorityComparison = $a['priority_order'] <=> $b['priority_order'];

                if ($priorityComparison !== 0) {
                    return $priorityComparison;
                }

                return $b['count'] <=> $a['count'];
            })
            ->values();

        return view('admin.dashboard', compact(
            'totalBooks',
            'totalBorrowers',
            'totalStaff',
            'activeLoans',
            'borrowersWithActiveLoans',
            'overdueLoans',
            'todayBorrowings',
            'todayReturns',
            'totalDamaged',
            'totalLost',
            'recentBooks',
            'weeklyLoans',
            'monthlyLoans',
            'booksAddedThisMonth',
            'returnRate',
            'totalCategories',
            'pendingVerifications',
            'categories',
            'monthlyBorrowings',
            'monthlyRegistrations',
            'recentlyAddedBooks',
            'mostBorrowed',
            'mostActiveBorrowers',
            'needsAttention'
        ));
    }
}