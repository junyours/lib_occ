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
        $borrowings = Borrowing::with(['book', 'copy'])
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
                    'type'         => $borrowing->type,
                    'status'       => $borrowing->status,
                ];
            });
        return response()->json($borrowings);
    }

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

    // ==================== NEW BORROW-OUT WORKFLOW METHODS ====================

    /**
     * Step 1: Borrower submits a borrow-out request.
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

        // Prevent duplicate active/pending requests
        $existing = Borrowing::where('borrower_id', $borrower->id)
            ->where('book_id', $request->book_id)
            ->whereIn('status', [
                Borrowing::STATUS_PENDING,
                Borrowing::STATUS_APPROVED,
                Borrowing::STATUS_LOCATED,
                Borrowing::STATUS_BORROWED,
            ])
            ->exists();

        if ($existing) {
            return response()->json(['message' => 'You already have an active or pending request for this book.'], 400);
        }

        // Check if at least one copy is available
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

    /**
     * Step 3: Borrower confirms they have located the book.
     * Now accepts a borrowing ID and manually fetches the model for better error handling.
     */
    public function confirmLocation(Request $request, $borrowingId)
    {
        $request->validate([
            'copy_id' => 'required|exists:book_copies,id',
        ]);

        // Manually fetch the borrowing – allows custom "not found" handling
        $borrowing = Borrowing::find($borrowingId);

        if (!$borrowing) {
            return response()->json([
                'message' => 'Borrowing record not found. It may have been cancelled or already processed.'
            ], 404);
        }

        $borrower = Borrower::where('user_id', auth()->id())->firstOrFail();
        if ($borrowing->borrower_id !== $borrower->id) {
            abort(403, 'Unauthorized');
        }

        if ($borrowing->status !== Borrowing::STATUS_APPROVED) {
            return response()->json(['message' => 'This request is not approved yet.'], 400);
        }

        // Verify that the scanned copy belongs to the requested book
        $copy = BookCopy::findOrFail($request->copy_id);
        if ($copy->book_id !== $borrowing->book_id) {
            return response()->json([
                'message' => 'The scanned copy does not belong to the requested book. Please scan the correct copy.'
            ], 400);
        }

        try {
            DB::transaction(function () use ($request, $borrowing, $copy) {
                $borrowing->copy_id = $copy->id;
                $borrowing->markLocationConfirmed();
                $borrowing->save();

                // Notify borrower
                Notification::create([
                    'user_id'  => auth()->id(),
                    'type'     => 'location_confirmed',
                    'title'    => 'Book Located',
                    'message'  => 'You have confirmed the location. Please proceed to the second floor staff to finalize the borrowing.',
                ]);

                // Notify staff
                $staffUsers = User::where('role', 'staff')->get();
                foreach ($staffUsers as $staff) {
                    AdminNotification::create([
                        'admin_id'         => $staff->id,
                        'notifiable_type'  => Borrowing::class,
                        'notifiable_id'    => $borrowing->id,
                        'type'             => 'borrow_location_confirmed',
                        'title'            => 'Book Location Confirmed',
                        'message'          => $borrowing->borrower->full_name . ' has confirmed the location for "' . $borrowing->book->title . '". Ready for staff issuance.',
                        'data'             => ['borrowing_id' => $borrowing->id, 'book_id' => $borrowing->book_id],
                    ]);
                }
            });

            Log::info('Location confirmed', ['borrowing_id' => $borrowing->id, 'copy_id' => $request->copy_id]);

            return response()->json(['message' => 'Location confirmed. Please go to staff.'], 200);

        } catch (\Throwable $e) {
            Log::error('Location confirmation failed: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred. Please try again.'], 500);
        }
    }

    /**
     * Look up a copy by barcode (for borrower app).
     */
    public function getCopyByBarcode($barcode)
    {
        $copy = BookCopy::where('barcode', $barcode)->first();
        if (!$copy) {
            return response()->json(['message' => 'No copy found with that barcode.'], 404);
        }
        return response()->json([
            'id'       => $copy->id,
            'barcode'  => $copy->barcode,
            'book_id'  => $copy->book_id,
            'status'   => $copy->status,
        ]);
    }

    // ==================== OTHER METHODS ====================

    public function borrowOut(Request $request)
    {
        // Existing direct borrow-out – keep for backward compatibility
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