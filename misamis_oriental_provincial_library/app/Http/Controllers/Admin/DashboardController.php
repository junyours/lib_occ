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
        $pendingVerifications = Borrower::where('verification_status', 'pending')->count();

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

        // 4. Weekly Registrations (last 8 weeks) – for the registration chart
        $weeklyRegistrations = [];
        for ($i = 7; $i >= 0; $i--) {
            $weekStart = Carbon::now('Asia/Manila')->subWeeks($i)->startOfWeek();
            $weekEnd = $weekStart->copy()->endOfWeek();
            $weekLabel = $weekStart->format('M d') . ' - ' . $weekEnd->format('M d');
            $count = Borrower::whereBetween('created_at', [$weekStart, $weekEnd])->count();
            $weeklyRegistrations[] = (object) [
                'week' => $weekLabel,
                'count' => $count,
            ];
        }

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
            'weeklyRegistrations',
            'mostBorrowed',
            'mostActiveBorrowers'
        ));
    }
}