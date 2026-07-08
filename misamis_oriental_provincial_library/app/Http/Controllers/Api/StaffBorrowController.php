<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Borrower;
use App\Models\DamageReport;
use App\Models\Notification;
use App\Traits\BorrowingPolicy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StaffBorrowController extends Controller
{
    use BorrowingPolicy;

    /**
     * Borrow a book for a user (staff action).
     * Enforces operating hours and calculates due date based on loan type.
     */
    public function borrow(Request $request)
    {
        if (!$this->isWithinOperatingHours()) {
            return $this->borrowingNotAllowedResponse();
        }

        $request->validate([
            'user_id'  => 'required|exists:users,id',
            'barcode'  => 'required|exists:book_copies,barcode',
            'type'     => 'required|in:borrowed_in,borrowed_out',
        ]);

        $copy = BookCopy::where('barcode', $request->barcode)->first();
        if ($copy->status !== 'available') {
            return response()->json(['message' => 'This copy is not available.'], 400);
        }

        $borrower = Borrower::where('user_id', $request->user_id)->first();
        if (!$borrower) {
            return response()->json(['message' => 'Borrower profile not found.'], 404);
        }

        $dueDate = ($request->type === 'borrowed_in')
            ? $this->getInLibraryDueDate()
            : $this->getTakeHomeDueDate();

        $copy->update(['status' => 'borrowed']);

        $borrowing = Borrowing::create([
            'user_id'      => $request->user_id,
            'borrower_id'  => $borrower->id,
            'book_id'      => $copy->book_id,
            'copy_id'      => $copy->id,
            'borrowed_by'  => auth()->id(),
            'borrowed_at'  => $this->now(),
            'due_date'     => $dueDate,
            'type'         => $request->type,
        ]);

        return response()->json([
            'message' => 'Book borrowed successfully.',
            'borrowing' => $borrowing,
        ], 201);
    }

    /**
     * Return a book by scanning its barcode (staff action).
     */
    public function returnBook(Request $request)
    {
        $request->validate(['barcode' => 'required|exists:book_copies,barcode']);

        $copy = BookCopy::where('barcode', $request->barcode)->first();
        $borrowing = Borrowing::where('copy_id', $copy->id)
            ->whereNull('returned_at')
            ->first();

        if (!$borrowing) {
            return response()->json(['message' => 'No active borrowing found for this barcode.'], 400);
        }

        $copy->update(['status' => 'available']);
        $borrowing->markAsReturned();

        return response()->json(['message' => 'Book returned successfully.']);
    }

    /**
     * Return a book and mark it as damaged (staff action).
     */
    public function returnWithDamage(Request $request)
    {
        $request->validate([
            'barcode'     => 'required|exists:book_copies,barcode',
            'description' => 'nullable|string|max:500',
        ]);

        $copy = BookCopy::where('barcode', $request->barcode)->first();
        $borrowing = Borrowing::where('copy_id', $copy->id)
            ->whereNull('returned_at')
            ->first();

        if (!$borrowing) {
            return response()->json(['message' => 'No active borrowing found for this barcode.'], 400);
        }

        $copy->update(['status' => 'damaged']);
        $borrowing->markAsReturned();

        DamageReport::create([
            'book_id'     => $copy->book_id,
            'copy_id'     => $copy->id,
            'reported_by' => auth()->id(),
            'description' => $request->input('description', 'Damaged during return'),
            'status'      => 'pending',
        ]);

        return response()->json(['message' => 'Book returned and marked as damaged.']);
    }

    /**
     * Get all active borrowings (not returned) for the staff dashboard.
     * Uses null-safe operators to handle missing relationships gracefully.
     */
    public function activeBorrowings(Request $request)
    {
        $borrowings = Borrowing::with(['book', 'copy', 'borrower'])
            ->whereNull('returned_at')
            ->orderBy('borrowed_at', 'desc')
            ->get()
            ->map(function ($borrowing) {
                return [
                    'id'           => $borrowing->id,
                    'title'        => $borrowing->book->title ?? 'Unknown Book',
                    'barcode'      => $borrowing->copy->barcode ?? 'N/A',
                    'status'       => ($borrowing->due_date && $borrowing->due_date->isPast()) ? 'overdue' : 'borrowed',
                    'borrower_name'=> $borrowing->borrower
                        ? ($borrowing->borrower->full_name ?? $borrowing->borrower->first_name . ' ' . $borrowing->borrower->last_name)
                        : 'Unknown Borrower',
                ];
            });

        return response()->json($borrowings);
    }

    /**
     * Get dashboard statistics for staff: borrowed, returned (today), overdue, damage.
     */
    public function dashboardStats(Request $request)
    {
        $today = now()->toDateString();

        $borrowed = Borrowing::whereNull('returned_at')->count();
        $returnedToday = Borrowing::whereDate('returned_at', $today)->count();
        $overdue = Borrowing::whereNull('returned_at')
            ->where('due_date', '<', now())
            ->count();
        $damage = DamageReport::where('status', 'pending')->count();

        return response()->json([
            'borrowed' => $borrowed,
            'returned_today' => $returnedToday,
            'overdue' => $overdue,
            'damage' => $damage,
        ]);
    }

    /**
     * Issue a borrow-out request after the borrower has located the book.
     * This is the final step in the approval workflow.
     * Only requires the book barcode; the system finds the borrower.
     */
    public function issueBorrowOut(Request $request)
    {
        $request->validate([
            'barcode' => 'required|exists:book_copies,barcode',
        ]);

        $copy = BookCopy::where('barcode', $request->barcode)->firstOrFail();

        // Find the active borrowing for this copy that is in 'located' status
        $borrowing = Borrowing::where('copy_id', $copy->id)
            ->where('status', Borrowing::STATUS_LOCATED)
            ->whereNull('returned_at')
            ->first();

        if (!$borrowing) {
            return response()->json([
                'message' => 'No borrow-out request found for this barcode. The borrower may not have confirmed location yet.'
            ], 400);
        }

        if ($copy->status !== 'available') {
            return response()->json(['message' => 'This copy is not available.'], 400);
        }

        if ($copy->book_id !== $borrowing->book_id) {
            return response()->json([
                'message' => 'The scanned book copy does not belong to the requested book.'
            ], 400);
        }

        try {
            DB::transaction(function () use ($borrowing, $copy) {
                $copy->update(['status' => 'borrowed']);

                $borrowing->copy_id = $copy->id;
                $borrowing->markAsBorrowed();
                $borrowing->save();

                Notification::create([
                    'user_id'  => $borrowing->borrower->user_id,
                    'type'     => 'borrow_success',
                    'title'    => 'Book Borrowed Successfully',
                    'message'  => 'You have successfully borrowed "' . $borrowing->book->title . '". Due date: ' . $borrowing->due_date->format('M d, Y h:i A'),
                    'data'     => ['borrowing_id' => $borrowing->id],
                ]);

                Log::info('Book issued by staff', ['borrowing_id' => $borrowing->id, 'staff_id' => auth()->id()]);
            });

            return response()->json([
                'message' => 'Book issued successfully to ' . $borrowing->borrower->full_name,
                'borrower' => $borrowing->borrower->full_name,
                'book_title' => $borrowing->book->title,
            ], 200);

        } catch (\Throwable $e) {
            Log::error('Issuance failed: ' . $e->getMessage());
            return response()->json(['message' => 'An error occurred while issuing the book.'], 500);
        }
    }
}