<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\DamageReport;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Borrower;
use Illuminate\Support\Facades\DB;

class MonitoringController extends Controller
{
    public function damageReports(Request $request)
    {
        $search = $request->input('search');

        $damageReports = DamageReport::with([
            'book',
            'copy'
        ])
        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('borrower_name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('book', function ($bookQuery) use ($search) {
                    $bookQuery->where('title', 'like', "%{$search}%");
                });
            });
        })
        ->latest('created_at')
        ->paginate(10)
        ->withQueryString();

        return view('admin.monitoring.damage-reports', compact(
            'damageReports',
            'search'
        ));
    }
    public function floorLayout(Request $request)
    {
        $search = $request->input('search');

        $books = Book::with('category')
            ->whereNull('shelf_section_row_id')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.monitoring.floor-layout', compact(
            'books',
            'search'
        ));
    }

    public function transactions(Request $request)
    {
        $search = $request->input('search');

        $transactions = Borrowing::with([
            'borrower',
            'book.category',
            'copy'
        ])
        ->where('status', 'borrowed')
        ->whereNull('returned_at')
        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('borrower', function ($borrowerQuery) use ($search) {
                    $borrowerQuery->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                })
                ->orWhereHas('book', function ($bookQuery) use ($search) {
                    $bookQuery->where('title', 'like', "%{$search}%");
                });
            });
        })
        ->latest('borrowed_at')
        ->paginate(10)
        ->withQueryString();

        return view('admin.monitoring.transactions', compact(
            'transactions',
            'search'
        ));
    }

    public function borrowerVerification(Request $request)
    {
        $search = $request->input('search');

        $borrowers = Borrower::whereNotNull('user_id')
            ->where('verification_status', 'pending')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('middle_name', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.monitoring.borrower-verification', compact(
            'borrowers',
            'search'
        ));
    }

    public function borrowRequests(Request $request)
    {
        $search = $request->input('search');

        $borrowRequests = Borrowing::with([
            'borrower',
            'book'
        ])
        ->where('type', 'borrowed_out')
        ->where('is_manual', 0)
        ->where('status', 'pending')
        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('borrower', function ($borrowerQuery) use ($search) {
                    $borrowerQuery->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                })
                ->orWhereHas('book', function ($bookQuery) use ($search) {
                    $bookQuery->where('title', 'like', "%{$search}%");
                })
                ->orWhere('requested_data->voucher_full_name', 'like', "%{$search}%");
            });
        })
        ->latest('created_at')
        ->paginate(10)
        ->withQueryString();

        return view('admin.monitoring.borrow-requests', compact(
            'borrowRequests',
            'search'
        ));
    }

    public function collectionManagement(Request $request)
    {
        $search = $request->input('search');

        $books = Book::with('category')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhereHas('category', function ($categoryQuery) use ($search) {
                            $categoryQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.monitoring.collection-management', compact(
            'books',
            'search'
        ));
    }

    public function returnedMonitoring(Request $request)
    {
        $search = $request->input('search');

        $returnedTransactions = Borrowing::with([
            'borrower',
            'book.category',
            'returnedBy'
        ])
        ->where('status', 'returned')
        ->whereNotNull('returned_at')
        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('borrower', function ($borrowerQuery) use ($search) {
                    $borrowerQuery->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                })
                ->orWhereHas('book', function ($bookQuery) use ($search) {
                    $bookQuery->where('title', 'like', "%{$search}%");
                })
                ->orWhereHas('returnedBy', function ($staffQuery) use ($search) {
                    $staffQuery->where('name', 'like', "%{$search}%");
                });
            });
        })
        ->latest('returned_at')
        ->paginate(10)
        ->withQueryString();

        return view('admin.monitoring.returned-monitoring', compact(
            'returnedTransactions',
            'search'
        ));
    }


    public function manualTransactions(Request $request)
    {
        $search = $request->input('search');

        $manualTransactions = Borrowing::with([
            'borrower',
            'book.category',
            'processedBy'
        ])
        ->where('is_manual', 1)
        ->whereIn('status', ['pending', 'borrowed'])
        ->when($search, function ($query) use ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('borrower', function ($borrowerQuery) use ($search) {
                    $borrowerQuery->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                })
                ->orWhereHas('book', function ($bookQuery) use ($search) {
                    $bookQuery->where('title', 'like', "%{$search}%");
                })
                ->orWhereHas('processedBy', function ($staffQuery) use ($search) {
                    $staffQuery->where('name', 'like', "%{$search}%");
                });
            });
        })
        ->latest('borrowed_at')
        ->paginate(10)
        ->withQueryString();

        return view('admin.monitoring.manual-transactions', compact(
            'manualTransactions',
            'search'
        ));
    }



    public function staffMonitoring(Request $request)
    {
        $search = $request->input('search');

        $todayStart = \Carbon\Carbon::now('Asia/Manila')->startOfDay()->utc();
        $todayEnd = \Carbon\Carbon::now('Asia/Manila')->endOfDay()->utc();

        $staffMonitoring = DB::table('staff')
            ->join('users', 'staff.user_id', '=', 'users.id')
            ->select(
                'staff.id',
                'staff.user_id',
                'users.name'
            )
            ->selectSub(function ($query) use ($todayStart, $todayEnd) {
                $query->from('borrowings')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('borrowings.borrowed_by', 'staff.user_id')
                    ->whereBetween('borrowings.borrowed_at', [$todayStart, $todayEnd]);
            }, 'books_borrowed_today')
            ->selectSub(function ($query) use ($todayStart, $todayEnd) {
                $query->from('borrowings')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('borrowings.returned_by', 'staff.user_id')
                    ->whereBetween('borrowings.returned_at', [$todayStart, $todayEnd]);
            }, 'books_returned_today')
            ->when($search, function ($query) use ($search) {
                $query->where('users.name', 'like', "%{$search}%");
            })
            ->orderBy('users.name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.monitoring.staff-monitoring', compact(
            'staffMonitoring',
            'search'
        ));
    }

}