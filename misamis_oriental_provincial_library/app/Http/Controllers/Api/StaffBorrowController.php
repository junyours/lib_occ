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

        $borrowing->returned_by = auth()->id();

        $copy->update(['status' => 'available']);
        $borrowing->markAsReturned();

        return response()->json(['message' => 'Book returned successfully.']);
    }

    /**
     * Return a book and mark it as damaged (staff action).
     */
    public function returnWithDamage(Request $request)
    {
        // 👇 1. UPDATED VALIDATION (Gi-usab ngadto sa array) 👇
        $request->validate([
            'barcode'             => 'required|exists:book_copies,barcode',
            'damage_description'  => 'nullable|string|max:500',
            'description'         => 'nullable|string|max:500',
            'borrower_name'       => 'nullable|string|max:255',
            'guarantor_name'      => 'nullable|string|max:255',
            'damage_images'       => 'nullable|array', // ✅ ARRAY NA
            'damage_images.*'     => 'image|mimes:jpeg,png,jpg,webp|max:5120', // ✅ VALIDATION SA MATAG PIC
        ]);

        $copy = BookCopy::where('barcode', $request->barcode)->first();
        $borrowing = Borrowing::where('copy_id', $copy->id)
            ->whereNull('returned_at')
            ->first();

        if (!$borrowing) {
            return response()->json(['message' => 'No active borrowing found for this barcode.'], 400);
        }

        $damageDescription = $request->input('damage_description')
                        ?? $request->input('description')
                        ?? 'Damaged during return';

        $borrowerName  = $request->input('borrower_name');
        $guarantorName = $request->input('guarantor_name');

        // 👇 2. UPDATED IMAGE SAVING (Loop para sa tanan pictures) 👇
        $imagePaths = [];
        if ($request->hasFile('damage_images')) {
            foreach ($request->file('damage_images') as $image) {
                // I-save ang matag file sa folder nga 'damage-reports'
                $path = $image->store('damage-reports', 'public');
                $imagePaths[] = $path;
            }
        }
        
        // I-join ang tanan paths into one string nga gibuwag og koma ( , )
        // Example output: "damage-reports/pic1.jpg,damage-reports/pic2.jpg"
        $finalImagePath = count($imagePaths) > 0 ? implode(',', $imagePaths) : null;

        $borrowing->returned_by = auth()->id();
        $copy->update(['status' => 'damaged']);
        $borrowing->markAsReturned();

        DamageReport::create([
            'book_id'        => $copy->book_id,
            'copy_id'        => $copy->id,
            'reported_by'    => auth()->id(),
            'description'    => $damageDescription,
            'borrower_name'  => $borrowerName,
            'guarantor_name' => $guarantorName,
            'image_path'     => $finalImagePath, // ✅ I-save ang gi-join nga string dinhi
            'status'         => 'pending',
        ]);

        return response()->json(['message' => 'Book returned and marked as damaged.']);
    }
    /**
     * Get all active borrowings (not returned) for the staff dashboard.
     */
    public function activeBorrowings(Request $request)
    {
        $borrowings = Borrowing::with(['book', 'copy', 'borrower'])
            ->whereNull('returned_at')
            ->whereNotNull('borrowed_by') 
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

        $borrowed = Borrowing::whereNull('returned_at')
            ->whereNotNull('borrowed_by')
            ->count();

        $returnedToday = Borrowing::whereDate('returned_at', $today)->count();

        $overdue = Borrowing::whereNull('returned_at')
            ->whereNotNull('borrowed_by')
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
     * Issue a borrow-out or borrow-in request (final step).
     * Staff scans the barcode; system finds the unique approved request for that book.
     * 
     * UPDATED: Now supports both 'borrowed_in' and 'borrowed_out' types.
     * The system finds any approved borrowing (regardless of type) and completes it.
     */
    public function issueBorrowOut(Request $request)
    {
        $request->validate([
            'barcode' => 'required|exists:book_copies,barcode',
        ]);

        $copy = BookCopy::where('barcode', $request->barcode)->firstOrFail();

        // Find the active borrowing request for this book
        $borrowing = Borrowing::where('book_id', $copy->book_id)
            ->whereNull('returned_at')
            ->where(function ($query) {
                // Borrow-In: allow pending or approved requests
                $query->where(function ($q) {
                    $q->where('type', 'borrowed_in')
                        ->whereIn('status', [
                            Borrowing::STATUS_PENDING,
                            Borrowing::STATUS_APPROVED,
                        ]);
                })

                // Borrow-Out: approved requests only
                ->orWhere(function ($q) {
                    $q->where('type', 'borrowed_out')
                        ->where('status', Borrowing::STATUS_APPROVED);
                });
            })
            ->orderBy('created_at', 'asc')
            ->first();

        if (!$borrowing) {
            return response()->json([
                'message' => 'No active borrowing request found for this book.'
            ], 404);
        }

        // Validate copy availability
        if ($copy->status !== 'available') {
            return response()->json([
                'message' => 'This copy is not available.'
            ], 400);
        }

        // Ensure the copy belongs to the correct book
        if ($copy->book_id !== $borrowing->book_id) {
            return response()->json([
                'message' => 'The scanned copy does not belong to the requested book.'
            ], 400);
        }

        try {
            DB::transaction(function () use ($borrowing, $copy) {

                // Mark copy as borrowed
                $copy->update([
                    'status' => 'borrowed'
                ]);

                // Update existing borrowing record
                $borrowing->copy_id = $copy->id;
                $borrowing->borrowed_by = auth()->id();

                // Complete the borrowing request
                $borrowing->markAsBorrowed();
                $borrowing->save();

                // Notify the borrower
                $loanTypeLabel = $borrowing->type === 'borrowed_out'
                    ? 'take-home'
                    : 'in-library';

                Notification::create([
                    'user_id' => $borrowing->borrower->user_id,
                    'type' => 'borrow_success',
                    'title' => 'Book Borrowed Successfully',
                    'message' => 'You have successfully borrowed "' .
                        $borrowing->book->title .
                        '" for ' . $loanTypeLabel .
                        ' use. Due date: ' .
                        $borrowing->due_date->format('M d, Y h:i A'),
                    'data' => [
                        'borrowing_id' => $borrowing->id
                    ],
                ]);

                Log::info('Book issued by staff', [
                    'borrowing_id' => $borrowing->id,
                    'copy_id' => $copy->id,
                    'type' => $borrowing->type,
                    'staff_id' => auth()->id()
                ]);
            });

            return response()->json([
                'message' => 'Book issued successfully to ' .
                    $borrowing->borrower->full_name,
                'borrower' => $borrowing->borrower->full_name,
                'book_title' => $borrowing->book->title,
                'due_date' => $borrowing->due_date->format('Y-m-d H:i:s'),
            ], 200);

        } catch (\Throwable $e) {
            Log::error('Issuance failed: ' . $e->getMessage());

            return response()->json([
                'message' => 'An error occurred while issuing the book.'
            ], 500);
        }
    }

    /**
     * Locate a book by its copy barcode on the floor map.
     */
    public function locateBook($barcode)
    {
        $copy = \App\Models\BookCopy::where('barcode', $barcode)->first();
        if (!$copy) {
            return response()->json(['message' => 'Barcode not found'], 404);
        }

        $book = $copy->book;
        if (!$book) {
            return response()->json(['message' => 'Book not found for this barcode'], 404);
        }

        if (!$book->shelf_section_row_id) {
            return response()->json(['message' => 'Location not set for this book'], 400);
        }

        $row = \App\Models\ShelfSectionRow::with([
            'section.shelf.floorLayout.objects',
            'section.shelf.floorLayout.shelves.sections.rows'
        ])->find($book->shelf_section_row_id);

        if (!$row || !$row->section || !$row->section->shelf || !$row->section->shelf->floorLayout) {
             return response()->json(['message' => 'Incomplete shelf configuration or layout missing'], 400);
        }

        $shelf = $row->section->shelf;
        $floorLayout = $shelf->floorLayout;

        // ✅ NEW: Get the active borrowing + borrower name
        $activeBorrowing = \App\Models\Borrowing::with('borrower')
            ->where('copy_id', $copy->id)
            ->whereNull('returned_at')
            ->first();

        return response()->json([
            'floor_layout' => $floorLayout,
            'shelf_id' => $shelf->id,
            'section_id' => $row->section->id,
            'row_id' => $row->id,
            'floor_name' => $floorLayout->name,
            'shelf_code' => $shelf->code,
            'shelf_name' => $shelf->name,
            'section_code' => $row->section->section_code,
            'row_code' => $row->row_code,
            'book_title'   => $book->title,
            'borrower_name' => $activeBorrowing?->borrower?->full_name,   // ✅ NEW
        ]);
    }
}