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
        $query = Borrower::with('user');

        // 1. Base logic / Date Filter
        if ($request->filled('borrowed_date')) {
            $date = $request->borrowed_date;
            
            // ✅ Kuhaon ang mga borrower nga naay active (wala pa nauli) niadtong petsaha
            // APAN dili apilon ang mga rejected
            $query->whereHas('borrowings', function ($q) use ($date) {
                $q->whereDate('created_at', $date)
                  ->whereNull('returned_at')
                  ->where('status', '!=', Borrowing::STATUS_REJECTED); 
            });
            
            $query->withMax(['borrowings' => function ($q) use ($date) {
                $q->whereDate('created_at', $date)
                  ->whereNull('returned_at')
                  ->where('status', '!=', Borrowing::STATUS_REJECTED);
            }], 'created_at');
            
        } else {
            // Kung wala'y filter, ipakita kadtong naay active loans karon
            // APAN dili apilon ang mga rejected
            $query->whereHas('borrowings', function ($q) {
                $q->whereNull('returned_at')
                  ->where('status', '!=', Borrowing::STATUS_REJECTED);
            });
            
            $query->withMax('borrowings', 'created_at');
        }

        // 2. Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('middle_name', 'like', "%{$search}%")
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"]);
            });
        }

        // 3. Status
        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'overdue') {
                $query->whereHas('borrowings', function ($q) {
                    $q->whereNull('returned_at')
                      ->where('status', '!=', Borrowing::STATUS_REJECTED) // ✅ DILI APILON ANG REJECTED
                      ->where('due_date', '<', now());
                });
            } elseif ($status === 'returned') {
                $query->whereHas('borrowings', function ($q) {
                    $q->whereNotNull('returned_at');
                });
            }
        }

        // 4. Fetch and Sort
        $borrowers = $query
            ->with([
                'borrowings' => function ($q) use ($request) {
                    if ($request->filled('borrowed_date')) {
                        $q->whereDate('created_at', $request->borrowed_date)
                          ->whereNull('returned_at')
                          ->where('status', '!=', Borrowing::STATUS_REJECTED);
                    }
                    $q->orderBy('borrowed_at', 'desc')->with(['book', 'copy', 'processedBy', 'returnedBy']);
                }
            ])
            ->orderByDesc('borrowings_max_created_at') 
            ->paginate(15);

        // 5. Count (Para sigurado nga sakto ang numero sa "Currently Borrowed")
        foreach ($borrowers as $borrower) {
            if ($request->filled('borrowed_date')) {
                $borrower->currently_borrowed = $borrower->borrowings()
                    ->whereDate('created_at', $request->borrowed_date)
                    ->whereNull('returned_at')
                    ->where('status', '!=', Borrowing::STATUS_REJECTED) // ✅ DILI APILON
                    ->count();
            } else {
                $borrower->currently_borrowed = $borrower->borrowings()
                    ->whereNull('returned_at')
                    ->where('status', '!=', Borrowing::STATUS_REJECTED) // ✅ DILI APILON
                    ->count();
            }
        }

        // 6. Stats (Top Cards)
        $stats = [
            'total'    => Borrowing::count(),
            // ✅ Dili apilon ang rejected sa active count
            'active'   => Borrowing::whereNull('returned_at')->where('status', '!=', Borrowing::STATUS_REJECTED)->count(),
            'overdue'  => Borrowing::whereNull('returned_at')->where('status', '!=', Borrowing::STATUS_REJECTED)->where('due_date', '<', now())->count(),
            'returned' => Borrowing::whereNotNull('returned_at')->count(),
        ];

    return view('admin.loans.index', compact('borrowers', 'stats'));
}
    // ================= DETAILED LOANS FOR A SINGLE BORROWER (only currently borrowed) =================
// ================= DETAILED LOANS FOR A SINGLE BORROWER =================
    public function borrowerLoans(Borrower $borrower)
    {
        $loans = Borrowing::where('borrower_id', $borrower->id)
            // ✅ KINI ANG MAG-TANGGAL SA REJECTED
            ->where('status', '!=', Borrowing::STATUS_REJECTED)
            
            ->where(function ($query) {
                // Show active borrowed transactions (wala pa na-return)
                $query->whereNull('returned_at')
                    // Also show pending requests
                    ->orWhere('status', Borrowing::STATUS_PENDING);
            })
            ->with(['book', 'copy', 'processedBy', 'returnedBy'])
            ->orderBy('created_at', 'desc')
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
                'verification_status'  => 'pending',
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
            'created_by'   => auth()->id(),
            'borrowed_at'  => $borrowedAt,
            'due_date'     => $dueDate,
            'type'         => $validated['type'],
            'status'       => Borrowing::STATUS_BORROWED,
            'is_manual'    => true, // ✅ MAG-TAG AS MANUAL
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
    // ✅ Staff submits a manual borrow-out request (pending admin approval)
    public function storeBorrowOutRequest(Request $request)
    {
        $validated = $request->validate([
            // Borrower base info
            'first_name'        => 'required|string|max:255',
            'last_name'         => 'required|string|max:255',
            'middle_name'       => 'nullable|string|max:255',
            'email'             => 'required|email|max:255',
            'phone'             => 'required|string|max:20',
            'gender'            => 'nullable|string|max:50',
            'civil_status'      => 'nullable|string|max:50',
            'age'               => 'nullable|integer|min:1|max:120',
            'country'           => 'nullable|string|max:255',
            'province'          => 'nullable|string|max:255',
            'id_type'           => 'required|string|max:50',
            'id_number'         => 'required|string|max:255',
            'city'              => 'required|string|max:255',
            'barangay'          => 'required|string|max:255',
            'street'            => 'required|string|max:255',
            'postal_code'       => 'required|string|max:20',

            // Patron's Profile
            'full_name'         => 'required|string|max:255',
            'address'           => 'required|string|max:500',
            'status'            => 'required|string|max:255',

            // Voucher — now required to match frontend
            'voucher_full_name' => 'required|string|max:255',
            'office'            => 'required|string|max:255',
            'voucher_phone'     => ['required', 'string', 'size:11', 'regex:/^\d{11}$/'],
            'voucher_email'     => 'required|email|max:255',

            // Legacy/optional
            'capitol_employee'  => 'nullable|string|max:255',

            // Book & Loan
            'book_id'           => 'required|exists:books,id',
            'copy_id'           => 'required|exists:book_copies,id',
            'type'              => 'required|in:borrowed_out,borrowed_in',
            'due_date'          => 'required|date',
            'notes'             => 'nullable|string|max:500',
        ]);

        $staff = auth()->user();
        if (!$staff || !$staff->hasRole('staff')) {
            return response()->json(['message' => 'Unauthorized. Staff only.'], 403);
        }

        $copy = BookCopy::findOrFail($validated['copy_id']);
        if ($copy->status !== 'available') {
            return response()->json(['message' => 'The selected copy is not available.'], 400);
        }

        // ✅ Update or create borrower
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
                    'is_manual'      => true, // ✅ KINI ANG KULANG KAGANINA
                    'requested_data' => [
                        // Base Borrower Info
                        'first_name'        => $validated['first_name'],
                        'last_name'         => $validated['last_name'],
                        'middle_name'       => $validated['middle_name'] ?? null,
                        'email'             => $validated['email'],
                        'phone'             => $validated['phone'],
                        'gender'            => $validated['gender'] ?? null,
                        'civil_status'      => $validated['civil_status'] ?? null,
                        'age'               => $validated['age'] ?? null,
                        'country'           => $validated['country'] ?? null,
                        'province'          => $validated['province'] ?? null,
                        'id_type'           => $validated['id_type'],
                        'id_number'         => $validated['id_number'],
                        'city'              => $validated['city'],
                        'barangay'          => $validated['barangay'],
                        'street'            => $validated['street'],
                        'postal_code'       => $validated['postal_code'],

                        // Patron's Profile
                        'full_name'         => $validated['full_name'],
                        'address'           => $validated['address'],
                        'status'            => $validated['status'],

                        // Voucher
                        'voucher_full_name' => $validated['voucher_full_name'],
                        'office'            => $validated['office'],
                        'voucher_phone'     => $validated['voucher_phone'],
                        'voucher_email'     => $validated['voucher_email'],

                        // Legacy/Other
                        'capitol_employee'  => $validated['capitol_employee'] ?? null,
                        'notes'             => $validated['notes'] ?? null,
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

    // ================= OTHER METHODS ====================

    /**
     * Direct borrow-out (legacy, kept for backward compatibility).
     */
    public function borrowOut(Request $request)
    {
        if (!$this->isWithinOperatingHours()) {
            return $this->borrowingNotAllowedResponse();
        }

        // Add validation for the new fields sent by the React Native app
        $validated = $request->validate([
            'book_id'           => 'required|exists:books,id',
            
            // Base borrower info
            'first_name'        => 'required|string|max:255',
            'last_name'         => 'required|string|max:255',
            'middle_name'       => 'nullable|string|max:255',
            'email'             => 'nullable|email|max:255',
            'phone'             => 'required|string|max:20',
            'id_type'           => 'nullable|string|max:50',
            'id_number'         => 'nullable|string|max:255',
            'city'              => 'nullable|string|max:255',
            'barangay'          => 'nullable|string|max:255',
            'street'            => 'nullable|string|max:255',
            'postal_code'       => 'nullable|string|max:20',
            'country'           => 'nullable|string|max:255',
            'province'          => 'nullable|string|max:255',

            // Patron's Profile
            'full_name'         => 'required|string|max:255',
            'address'           => 'required|string|max:500',
            'status'            => 'required|string|max:255',

            // Voucher
            'voucher_full_name' => 'nullable|string|max:255',
            'office'            => 'nullable|string|max:255',
            'voucher_phone'     => 'nullable|string|max:20',
            'voucher_email'     => 'nullable|email|max:255',
        ]);

        $book = Book::findOrFail($validated['book_id']);
        $borrowerId = $this->getBorrowerId();

        $active = Borrowing::where('borrower_id', $borrowerId)
            ->where('book_id', $book->id)
            ->whereNull('returned_at')
            ->where('type', 'borrowed_out')
            ->first();
        if ($active) {
            return response()->json(['message' => 'You already have this book taken home. Return it first.'], 400);
        }

        $copy = BookCopy::where('book_id', $book->id)
            ->where('status', 'available')
            ->first();
        if (!$copy) {
            return response()->json(['message' => 'No available copies for this book.'], 400);
        }

        $copy->update(['status' => 'borrowed']);

        // Add the new fields to the requested_data payload
        $borrowing = Borrowing::create([
            'borrower_id' => $borrowerId,
            'user_id'     => auth()->id(),
            'book_id'     => $book->id,
            'copy_id'     => $copy->id,
            'borrowed_at' => $this->now(),
            'due_date'    => $this->getTakeHomeDueDate(),
            'type'        => 'borrowed_out',
            
            // Store the form data here so the Admin Panel can display it
            'requested_data' => [
                'first_name'        => $validated['first_name'],
                'last_name'         => $validated['last_name'],
                'middle_name'       => $validated['middle_name'] ?? null,
                'email'             => $validated['email'] ?? null,
                'phone'             => $validated['phone'],
                'id_type'           => $validated['id_type'] ?? null,
                'id_number'         => $validated['id_number'] ?? null,
                'city'              => $validated['city'] ?? null,
                'barangay'          => $validated['barangay'] ?? null,
                'street'            => $validated['street'] ?? null,
                'postal_code'       => $validated['postal_code'] ?? null,
                'country'           => $validated['country'] ?? null,
                'province'          => $validated['province'] ?? null,

                // Patron's Profile
                'full_name'         => $validated['full_name'],
                'address'           => $validated['address'],
                'status'            => $validated['status'],

                // Voucher
                'voucher_full_name' => $validated['voucher_full_name'] ?? null,
                'office'            => $validated['office'] ?? null,
                'voucher_phone'     => $validated['voucher_phone'] ?? null,
                'voucher_email'     => $validated['voucher_email'] ?? null,
            ],
        ]);

        return response()->json([
            'message'   => 'Book borrowed-out successfully.',
            'borrowing' => $borrowing,
            'barcode'   => $copy->barcode,
        ], 201);
    }

    // ================= SHOW SINGLE LOAN DETAILS =================
    public function show(Borrowing $loan)
    {
        // ✅ Load all relationships needed for the detail page
        $loan->load(['borrower', 'book', 'copy', 'processedBy', 'createdBy', 'returnedBy']);
        
        // ✅ Compute stats para sa borrower (para sa summary card)
        $borrowerStats = [
            'total'       => Borrowing::where('borrower_id', $loan->borrower_id)->count(),
            'active'      => Borrowing::where('borrower_id', $loan->borrower_id)->whereNull('returned_at')->count(),
            'returned'    => Borrowing::where('borrower_id', $loan->borrower_id)->whereNotNull('returned_at')->count(),
            'overdue'     => Borrowing::where('borrower_id', $loan->borrower_id)->whereNull('returned_at')->where('due_date', '<', now())->count(),
        ];

        return view('admin.loans.show', compact('loan', 'borrowerStats'));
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
    // ================= MANUAL BORROWINGS (staff-created) =================
    public function manualBorrowings(Request $request)
    {
        $query = Borrowing::with(['borrower', 'book', 'copy', 'processedBy', 'returnedBy', 'createdBy'])
            // ✅ KINI RA ANG BASEHAN: Katong mga transaction nga gi-tag as manual (Walk-In)
            ->where('is_manual', true)
            // ✅ Siguroha nga naay aktwal nga Borrower ug Book (dili null)
            ->whereHas('borrower')
            ->whereHas('book')
            ->orderBy('created_at', 'desc');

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

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $loans = $query->paginate(15);

        return view('admin.loans.manual', compact('loans'));
    }
}