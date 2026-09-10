<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Borrower;
use App\Models\Notification;
use App\Models\AdminNotification;
use App\Models\User;
use App\Traits\BorrowingPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BorrowerBorrowingController extends Controller
{
    use BorrowingPolicy;

    // Helper to get the borrower ID from the authenticated user
    private function getBorrowerId()
    {
        $borrower = Borrower::where('user_id', auth()->id())->first();
        if (!$borrower) {
            abort(403, 'Borrower profile not found.');
        }
        return $borrower->id;
    }

    // ==================== EXISTING METHODS ====================

    public function index()
    {
        $borrowerId = $this->getBorrowerId();
        $borrowings = Borrowing::with(['book', 'copy', 'processedBy', 'returnedBy'])
            ->where('borrower_id', $borrowerId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($borrowing) {
                return [
                    'id'           => $borrowing->id,
                    'book'         => $borrowing->book,
                    'copy_barcode' => $borrowing->copy->barcode ?? null,
                    'borrowed_at'  => $borrowing->borrowed_at,
                    'due_date'     => $borrowing->due_date,
                    'returned_at'  => $borrowing->returned_at, // ✅ ADD THIS
                    'updated_at'   => $borrowing->updated_at, // ✅ ADD THIS
                    'type'         => $borrowing->type,
                    'status'       => $borrowing->status,
                    // ✅ Add staff names
                    'confirmed_by' => $borrowing->processedBy?->name ?? '—',
                    'returned_by'  => $borrowing->returnedBy?->name ?? '—',
                ];
            });
        return response()->json($borrowings);
    }

    /**
     * Direct borrow-in (legacy – kept for backward compatibility).
     * Instantly borrows the book without staff confirmation.
     */
    public function borrowIn(Request $request)
    {
        if (!$this->isWithinOperatingHours()) {
            return $this->borrowingNotAllowedResponse();
        }

        $request->validate(['book_id' => 'required|exists:books,id']);

        $book = Book::findOrFail($request->book_id);
        $borrowerId = $this->getBorrowerId();

        $active = Borrowing::where('borrower_id', $borrowerId)
            ->where('book_id', $book->id)
            ->whereNull('returned_at')
            ->first();
        if ($active) {
            return response()->json(['message' => 'You already have an active borrowing for this book.'], 400);
        }

        $copy = BookCopy::where('book_id', $book->id)
            ->where('status', 'available')
            ->first();
        if (!$copy) {
            return response()->json(['message' => 'No available copies for this book.'], 400);
        }

        $copy->update(['status' => 'borrowed']);

        $borrowing = Borrowing::create([
            'borrower_id' => $borrowerId,
            'user_id'     => auth()->id(),
            'book_id'     => $book->id,
            'copy_id'     => $copy->id,
            'borrowed_at' => $this->now(),
            'due_date'    => $this->getInLibraryDueDate(),
            'type'        => 'borrowed_in',
        ]);

        return response()->json([
            'message'   => 'Book borrowed-in successfully.',
            'borrowing' => $borrowing,
            'barcode'   => $copy->barcode,
        ], 201);
    }

    // ==================== BORROW-OUT WORKFLOW (REVISED) ====================

    /**
     * Step 1: Borrower submits a borrow-out request.
     * 
     * Business Rules enforced:
     * 1. Borrower may have only one active borrow-out at a time.
     * 2. Only one approved request may exist per book at a time.
     */
    public function requestBorrowOut(Request $request)
    {
        $request->validate([
            'book_id'                      => 'required|exists:books,id',
            'borrower_data.first_name'     => 'required|string|max:255',
            'borrower_data.last_name'      => 'required|string|max:255',
            'borrower_data.email'          => 'required|email|max:255',
            'borrower_data.phone'          => 'required|string|max:20',
            'borrower_data.middle_name'    => 'nullable|string|max:255',
            'borrower_data.address'        => 'nullable|string|max:500',
        ]);

        $borrower = Borrower::where('user_id', auth()->id())->firstOrFail();

        // 🔥 RULE 1: Only one active borrow-out per borrower
        $activeBorrowOut = Borrowing::where('borrower_id', $borrower->id)
            ->where('type', 'borrowed_out')
            ->whereNull('returned_at')
            ->whereIn('status', [
                Borrowing::STATUS_PENDING,
                Borrowing::STATUS_APPROVED,
                Borrowing::STATUS_LOCATED,
                Borrowing::STATUS_BORROWED,
            ])
            ->exists();

        if ($activeBorrowOut) {
            return response()->json([
                'message' => 'You already have an active borrow-out transaction. Please return your borrowed book before requesting another borrow-out.'
            ], 400);
        }

        // 🔥 RULE 2: Only one approved request per book
        $existingApproved = Borrowing::where('book_id', $request->book_id)
            ->where('type', 'borrowed_out')
            ->whereNull('returned_at')
            ->whereIn('status', [
                Borrowing::STATUS_APPROVED,
                Borrowing::STATUS_LOCATED,
            ])
            ->exists();

        if ($existingApproved) {
            return response()->json([
                'message' => 'This book already has an approved borrow-out request.'
            ], 400);
        }

        // Extra: prevent duplicate pending request for same book (optional)
        $existingPending = Borrowing::where('borrower_id', $borrower->id)
            ->where('book_id', $request->book_id)
            ->where('type', 'borrowed_out')
            ->where('status', Borrowing::STATUS_PENDING)
            ->exists();

        if ($existingPending) {
            return response()->json([
                'message' => 'You already have a pending request for this book. Please wait for admin approval.'
            ], 400);
        }

        // Check copy availability
        $availableCopy = BookCopy::where('book_id', $request->book_id)
            ->where('status', 'available')
            ->exists();

        if (!$availableCopy) {
            return response()->json(['message' => 'No available copies for this book at the moment.'], 400);
        }

        try {
            DB::transaction(function () use ($request, $borrower, &$borrowing) {
                $borrowing = Borrowing::create([
                    'borrower_id'    => $borrower->id,
                    'book_id'        => $request->book_id,
                    'type'           => 'borrowed_out',
                    'status'         => Borrowing::STATUS_PENDING,
                    'requested_data' => $request->borrower_data,
                ]);

                // Notify admins
                $admins = User::where('role', 'admin')->get();
                foreach ($admins as $admin) {
                    AdminNotification::create([
                        'admin_id'         => $admin->id,
                        'notifiable_type'  => Borrowing::class,
                        'notifiable_id'    => $borrowing->id,
                        'type'             => 'borrow_out_request',
                        'title'            => 'New Borrow-Out Request',
                        'message'          => "Borrower {$borrower->full_name} requests to borrow '{$borrowing->book->title}'",
                        'data'             => ['borrowing_id' => $borrowing->id, 'book_id' => $borrowing->book_id],
                    ]);
                }
            });

            Log::info('Borrow-out request submitted', ['borrowing_id' => $borrowing->id]);

            return response()->json([
                'message'   => 'Request submitted. Awaiting admin approval.',
                'borrowing' => $borrowing,
            ], 201);

        } catch (\Throwable $e) {
            Log::error('Borrow-out request failed: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred. Please try again.'], 500);
        }
    }

    // ==================== NEW BORROW-IN REQUEST (STAFF-CONFIRMED) ====================

    /**
     * Step 1: Borrower submits a borrow-in request (staff will confirm by scanning).
     * The status becomes 'approved' immediately; staff confirmation via scanning completes it.
     */
    public function requestBorrowIn(Request $request)
    {
        $request->validate([
            'book_id' => 'required|exists:books,id',
        ]);

        $borrower = Borrower::where('user_id', auth()->id())->firstOrFail();

        // Check if already has an active borrowing for this book (approved or borrowed)
        $existing = Borrowing::where('borrower_id', $borrower->id)
            ->where('book_id', $request->book_id)
            ->whereNull('returned_at')
            ->whereIn('status', [Borrowing::STATUS_APPROVED, Borrowing::STATUS_BORROWED])
            ->exists();

        if ($existing) {
            return response()->json(['message' => 'You already have an active borrowing for this book.'], 400);
        }

        // Check copy availability
        $availableCopy = BookCopy::where('book_id', $request->book_id)
            ->where('status', 'available')
            ->exists();

        if (!$availableCopy) {
            return response()->json(['message' => 'No available copies for this book at the moment.'], 400);
        }

        try {
            DB::transaction(function () use ($request, $borrower, &$borrowing) {
                $borrowing = Borrowing::create([
                    'borrower_id' => $borrower->id,
                    'book_id'     => $request->book_id,
                    'type'        => 'borrowed_in',
                    'status'      => Borrowing::STATUS_APPROVED, // staff will confirm by scanning
                ]);

                // Notify staff
                $staffUsers = User::where('role', 'staff')->get();
                foreach ($staffUsers as $staff) {
                    AdminNotification::create([
                        'admin_id'         => $staff->id,
                        'notifiable_type'  => Borrowing::class,
                        'notifiable_id'    => $borrowing->id,
                        'type'             => 'borrow_in_request',
                        'title'            => 'New Borrow-In Request',
                        'message'          => "Borrower {$borrower->full_name} requests to borrow '{$borrowing->book->title}' for in-library use.",
                        'data'             => ['borrowing_id' => $borrowing->id, 'book_id' => $borrowing->book_id],
                    ]);
                }
            });

            Log::info('Borrow-in request submitted', ['borrowing_id' => $borrowing->id]);

            return response()->json([
                'message'   => 'Request submitted. Please locate the book and proceed to staff for confirmation.',
                'borrowing' => $borrowing,
            ], 201);

        } catch (\Throwable $e) {
            Log::error('Borrow-in request failed: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred. Please try again.'], 500);
        }
    }

    // ==================== OTHER METHODS ====================

    /**
     * Direct borrow-out (legacy, kept for backward compatibility).
     */
    public function borrowOut(Request $request)
    {
        if (!$this->isWithinOperatingHours()) {
            return $this->borrowingNotAllowedResponse();
        }

        $request->validate(['book_id' => 'required|exists:books,id']);

        $book = Book::findOrFail($request->book_id);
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

        $borrowing = Borrowing::create([
            'borrower_id' => $borrowerId,
            'user_id'     => auth()->id(),
            'book_id'     => $book->id,
            'copy_id'     => $copy->id,
            'borrowed_at' => $this->now(),
            'due_date'    => $this->getTakeHomeDueDate(),
            'type'        => 'borrowed_out',
        ]);

        return response()->json([
            'message'   => 'Book borrowed-out successfully.',
            'borrowing' => $borrowing,
            'barcode'   => $copy->barcode,
        ], 201);
    }
}