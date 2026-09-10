<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Borrowing;
use App\Models\Book;
use App\Models\User;
use App\Models\Borrower;
use App\Models\BookCopy;
use App\Models\AdminNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LoanController extends Controller
{
    // ================= INDEX (grouped by borrower) =================
    public function index(Request $request)
    {
        $query = Borrower::whereHas('borrowings', function ($q) {
            $q->whereNull('returned_at');
        })->with('user');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('middle_name', 'like', "%{$search}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
            });
        }

        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'overdue') {
                $query->whereHas('borrowings', function ($q) {
                    $q->whereNull('returned_at')->where('due_date', '<', now());
                });
            } elseif ($status === 'returned') {
                $query->whereHas('borrowings', function ($q) {
                    $q->whereNotNull('returned_at');
                });
            }
        }

        $borrowers = $query
            ->with([
                'borrowings' => function ($q) {
                    $q->orderBy('borrowed_at', 'desc')->with(['book', 'copy', 'processedBy', 'returnedBy']);
                }
            ])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        foreach ($borrowers as $borrower) {
            $borrower->currently_borrowed = $borrower->borrowings()
                ->whereNull('returned_at')
                ->count();
        }

        $stats = [
            'total'    => Borrowing::count(),
            'active'   => Borrowing::whereNull('returned_at')->count(),
            'overdue'  => Borrowing::whereNull('returned_at')
                                ->where('due_date', '<', now())
                                ->count(),
            'returned' => Borrowing::whereNotNull('returned_at')->count(),
        ];

        return view('admin.loans.index', compact('borrowers', 'stats'));
    }

    // ================= DETAILED LOANS FOR A SINGLE BORROWER (only currently borrowed) =================
    public function borrowerLoans(Borrower $borrower)
    {
        $loans = Borrowing::where('borrower_id', $borrower->id)
            ->whereNull('returned_at')
            ->with(['book', 'copy', 'processedBy', 'returnedBy'])
            ->orderBy('borrowed_at', 'desc')
            ->get();

        return view('admin.loans.borrower_loans', compact('borrower', 'loans'));
    }

    // ================= CREATE FORM (Manual Entry) =================
    public function create()
    {
        $books = Book::with('copies')->get();
        return view('admin.loans.create', compact('books'));
    }

    // ================= STORE (full manual entry – supports both web & API) =================
    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name'   => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',
            'middle_name'  => 'nullable|string|max:255',
            'email'        => 'required|email|max:255',
            'phone'        => 'required|string|size:11|regex:/^09\d{9}$/',
            'id_type'      => 'required|string',
            'id_number'    => 'required|string',
            'city'         => 'required|string|max:255',
            'barangay'     => 'required|string|max:255',
            'street'       => 'required|string|max:255',
            'postal_code'  => 'required|string|max:6',
            'book_id'      => 'required|exists:books,id',
            'copy_id'      => 'required|exists:book_copies,id',
            'type'         => 'required|in:borrowed_out,borrowed_in',
            'notes'        => 'nullable|string',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            $randomPassword = Str::random(16);
            $user = User::create([
                'name'     => $validated['first_name'] . ' ' . $validated['last_name'],
                'email'    => $validated['email'],
                'password' => Hash::make($randomPassword),
                'role'     => 'borrower',
            ]);
        }

        $borrower = Borrower::where('user_id', $user->id)->first();

        if (!$borrower) {
            $borrower = Borrower::create([
                'user_id'              => $user->id,
                'first_name'           => $validated['first_name'],
                'last_name'            => $validated['last_name'],
                'middle_name'          => $validated['middle_name'] ?? null,
                'phone'                => $validated['phone'],
                'id_type'              => $validated['id_type'],
                'id_number'            => $validated['id_number'],
                'city'                 => $validated['city'],
                'barangay'             => $validated['barangay'],
                'street'               => $validated['street'],
                'postal_code'          => $validated['postal_code'],
                'verification_status'  => 'verified',
                'is_active'            => true,
            ]);
        } else {
            $borrower->update([
                'first_name'    => $validated['first_name'],
                'last_name'     => $validated['last_name'],
                'middle_name'   => $validated['middle_name'] ?? null,
                'phone'         => $validated['phone'],
                'id_type'       => $validated['id_type'],
                'id_number'     => $validated['id_number'],
                'city'          => $validated['city'],
                'barangay'      => $validated['barangay'],
                'street'        => $validated['street'],
                'postal_code'   => $validated['postal_code'],
            ]);
        }

        $copy = BookCopy::findOrFail($validated['copy_id']);

        if ($copy->status !== 'available') {
            $errorMsg = 'This copy is not available.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $errorMsg], 422);
            }
            return back()->with('error', $errorMsg);
        }

        $borrowedAt = Carbon::now();
        $dueDate = Borrowing::calculateDueDate(
            $validated['type'],
            $borrowedAt
        );

        $copy->update(['status' => 'borrowed']);

        $borrowing = Borrowing::create([
            'borrower_id'  => $borrower->id,
            'book_id'      => $copy->book_id,
            'copy_id'      => $copy->id,
            'borrowed_by'  => auth()->id(),
            'borrowed_at'  => $borrowedAt,
            'due_date'     => $dueDate,
            'type'         => $validated['type'],
            'notes'        => $validated['notes'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Borrowing record created successfully!',
                'borrowing' => $borrowing,
                'due_date' => $dueDate->format('Y-m-d H:i:s'),
            ], 201);
        }

        return redirect()
            ->route('admin.loans.index')
            ->with('success', "Book borrowed. Due: {$dueDate->format('M d, Y h:i A')}");
    }

    // ✅ Staff submits a manual borrow-out request (pending admin approval)
    public function storeBorrowOutRequest(Request $request)
    {
        $validated = $request->validate([
            'first_name'      => 'required|string|max:255',
            'last_name'       => 'required|string|max:255',
            'middle_name'     => 'nullable|string|max:255',
            'email'           => 'required|email|max:255',
            'phone'           => 'required|string|max:20',
            'gender'          => 'nullable|string|max:50',
            'civil_status'    => 'nullable|string|max:50',
            'age'             => 'nullable|integer|min:1|max:120',
            'country'         => 'nullable|string|max:255',
            'province'        => 'nullable|string|max:255',
            'id_type'         => 'required|string|max:50',
            'id_number'       => 'required|string|max:255',
            'city'            => 'required|string|max:255',
            'barangay'        => 'required|string|max:255',
            'street'          => 'required|string|max:255',
            'postal_code'     => 'required|string|max:20',
            'address'         => 'nullable|string|max:500',
            'capitol_employee'=> 'nullable|string|max:255',
            'office'          => 'nullable|string|max:255',
            'status'          => 'nullable|string|max:255',
            'book_id'         => 'required|exists:books,id',
            'copy_id'         => 'required|exists:book_copies,id',
            'type'            => 'required|in:borrowed_out,borrowed_in',
            'due_date'        => 'required|date',
            'notes'           => 'nullable|string|max:500',
        ]);

        $staff = auth()->user();
        if (!$staff || !$staff->hasRole('staff')) {
            return response()->json(['message' => 'Unauthorized. Staff only.'], 403);
        }

        $copy = BookCopy::findOrFail($validated['copy_id']);
        if ($copy->status !== 'available') {
            return response()->json(['message' => 'The selected copy is not available.'], 400);
        }

        // ✅ Update or create borrower – now stores ALL fields from the form
        $borrower = Borrower::updateOrCreate(
            ['email' => $validated['email']],
            [
                'first_name'   => $validated['first_name'],
                'last_name'    => $validated['last_name'],
                'middle_name'  => $validated['middle_name'] ?? null,
                'phone'        => $validated['phone'],
                'gender'       => $validated['gender'] ?? null,
                'civil_status' => $validated['civil_status'] ?? null,
                'age'          => $validated['age'] ?? null,
                'country'      => $validated['country'] ?? null,
                'province'     => $validated['province'] ?? null,
                'id_type'      => $validated['id_type'],
                'id_number'    => $validated['id_number'],
                'city'         => $validated['city'],
                'barangay'     => $validated['barangay'],
                'street'       => $validated['street'],
                'postal_code'  => $validated['postal_code'],
                'user_id'      => null,
                'is_verified'  => false,
            ]
        );

        try {
            DB::transaction(function () use ($validated, $borrower, $staff, &$borrowing) {
                $borrowing = Borrowing::create([
                    'borrower_id'    => $borrower->id,
                    'book_id'        => $validated['book_id'],
                    'copy_id'        => $validated['copy_id'],
                    'type'           => 'borrowed_out',
                    'status'         => Borrowing::STATUS_PENDING,
                    'due_date'       => $validated['due_date'],
                    'created_by'     => $staff->id,
                    'requested_data' => [
                        'id_type'         => $validated['id_type'],
                        'id_number'       => $validated['id_number'],
                        'city'            => $validated['city'],
                        'barangay'        => $validated['barangay'],
                        'street'          => $validated['street'],
                        'postal_code'     => $validated['postal_code'],
                        'address'         => $validated['address'] ?? null,
                        'capitol_employee'=> $validated['capitol_employee'] ?? null,
                        'office'          => $validated['office'] ?? null,
                        'status'          => $validated['status'] ?? null,
                        'notes'           => $validated['notes'] ?? null,
                        'gender'          => $validated['gender'] ?? null,
                        'civil_status'    => $validated['civil_status'] ?? null,
                        'age'             => $validated['age'] ?? null,
                        'country'         => $validated['country'] ?? null,
                        'province'        => $validated['province'] ?? null,
                    ],
                ]);

                // Notify admins
                $admins = User::where('role', 'admin')->get();
                foreach ($admins as $admin) {
                    AdminNotification::create([
                        'admin_id'        => $admin->id,
                        'notifiable_type' => Borrowing::class,
                        'notifiable_id'   => $borrowing->id,
                        'type'            => 'borrow_out_request',
                        'title'           => 'New Manual Borrow-Out Request',
                        'message'         => "Staff {$staff->name} submitted a manual request for borrower {$borrower->full_name} - '{$borrowing->book->title}'",
                        'data'            => ['borrowing_id' => $borrowing->id, 'book_id' => $borrowing->book_id],
                    ]);
                }
            });

            Log::info('Manual borrow-out request created', ['staff_id' => $staff->id, 'borrowing_id' => $borrowing->id]);

            return response()->json(['message' => 'Request submitted for admin approval.'], 201);

        } catch (\Throwable $e) {
            Log::error('Manual borrow-out request failed: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred. Please try again.'], 500);
        }
    }

    // ================= SHOW SINGLE LOAN DETAILS =================
    public function show(Borrowing $loan)
    {
        $loan->load(['borrower', 'book', 'processedBy', 'copy']);
        return view('admin.loans.show', compact('loan'));
    }

    // ================= EDIT LOAN =================
    public function edit(Borrowing $loan)
    {
        return view('admin.loans.edit', compact('loan'));
    }

    public function update(Request $request, Borrowing $loan)
    {
        $request->validate([
            'due_date' => 'required|date',
        ]);

        if ($loan->returned_at) {
            return back()->with('error', 'Cannot edit a returned loan.');
        }

        $loan->update([
            'due_date' => Carbon::parse($request->due_date),
        ]);

        return redirect()
            ->route('admin.loans.index')
            ->with('success', 'Loan due date updated successfully.');
    }

    // ================= MARK AS RETURNED =================
    public function returnBook(Borrowing $loan)
    {
        if ($loan->returned_at) {
            return back()->with('error', 'Book already returned.');
        }

        $loan->returned_by = auth()->id();
        
        $loan->markAsReturned();

        return redirect()
            ->route('admin.loans.index')
            ->with('success', 'Book returned successfully.');
    }

    // ================= DELETE LOAN =================
    public function destroy(Borrowing $loan)
    {
        if (!$loan->returned_at) {
            return back()->with(
                'error',
                'Cannot delete active loan. Please return the book first.'
            );
        }

        $loan->delete();

        return redirect()
            ->route('admin.loans.index')
            ->with('success', 'Loan record deleted.');
    }

    // ================= OVERDUE LOANS LIST =================
    public function overdue()
    {
        $overdueLoans = Borrowing::whereNull('returned_at')
            ->where('due_date', '<', Carbon::now())
            ->with(['borrower', 'book', 'copy', 'processedBy', 'returnedBy'])
            ->orderBy('due_date', 'asc')
            ->paginate(20);

        return view('admin.loans.overdue', compact('overdueLoans'));
    }

    // ================= MANUAL BORROWINGS (staff-created) =================
    public function manualBorrowings(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book', 'copy', 'createdBy', 'processedBy', 'returnedBy'])
            ->where(function ($q) {
                $q->whereNotNull('created_by')   // pending/staff-created borrow-out requests
                  ->orWhereNotNull('borrowed_by'); // staff-processed borrow-in/out transactions
            })
            ->orderBy('created_at', 'desc');

        // Optional search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('borrower', function ($b) use ($search) {
                    $b->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%");
                })->orWhereHas('book', function ($b) use ($search) {
                    $b->where('title', 'like', "%{$search}%");
                });
            });
        }

        $loans = $query->paginate(20);
        return view('admin.loans.manual', compact('loans'));
    }
}