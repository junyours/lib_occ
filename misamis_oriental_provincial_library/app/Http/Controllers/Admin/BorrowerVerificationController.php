<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Models\AdminNotification;
use App\Models\Notification;
use App\Models\Borrowing; // ✅ import for borrow-out methods
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BorrowerVerificationController extends Controller
{
    // ==================== EXISTING: Borrower account approval/rejection ====================

    public function approve(Borrower $borrower)
    {
        $borrower->update([
            'verification_status' => 'verified',
            'is_active' => true,
        ]);

        AdminNotification::where('notifiable_type', 'App\\Models\\Borrower')
            ->where('notifiable_id', $borrower->id)
            ->where('type', 'borrower_registration')
            ->update(['is_read' => true, 'read_at' => now()]);

        Notification::create([
            'type'    => 'verification',
            'title'   => 'Account Approved',
            'message' => 'Your library account has been approved. You can now borrow books.',
            'user_id' => $borrower->user_id,
            'is_read' => false,
        ]);

        return redirect()->route('admin.borrowers.index')
            ->with('success', 'Borrower approved successfully.');
    }

    /**
 * Reject a borrower verification with a specific field and reason.
 */
    public function reject(Request $request, Borrower $borrower)
    {
        $request->validate([
            'field'  => 'required|string|max:255',
            'reason' => 'required|string|max:500',
        ]);

        $borrower->update([
            'verification_status' => 'rejected',
            'is_active'           => true,
            'rejection_field'     => $request->field,
            'rejection_reason'    => $request->reason,
            'rejected_at'         => now(),
        ]);

        // Mark admin notifications as read
        AdminNotification::where('notifiable_type', 'App\\Models\\Borrower')
            ->where('notifiable_id', $borrower->id)
            ->where('type', 'borrower_registration')
            ->update(['is_read' => true, 'read_at' => now()]);

        // Notify borrower with field and reason
        Notification::create([
            'type'    => 'verification',
            'title'   => 'Account Rejected',
            'message' => "Your {$request->field} was rejected. Reason: {$request->reason}",
            'user_id' => $borrower->user_id,
            'is_read' => false,
            'data'    => [
                'rejection_field'  => $request->field,
                'rejection_reason' => $request->reason,
            ],
        ]);

        return redirect()->route('admin.borrowers.index')
            ->with('success', "Borrower rejected. Field: {$request->field} – Reason: {$request->reason}");
    }

    // ==================== NEW: Borrow-out request approval/rejection ====================

    /**
     * Approve a borrow-out request.
     */
    public function approveBorrowOut(Borrowing $borrowing)
    {
        if ($borrowing->status !== Borrowing::STATUS_PENDING) {
            return back()->with('error', 'This request is not pending.');
        }

        try {
            DB::transaction(function () use ($borrowing) {
                $borrowing->load('book.section.shelf.floorLayout');
                $borrowing->markAsApproved();
                $borrowing->save();

                $section  = $borrowing->book->section;
                $location = $section
                    ? ($section->shelf->floorLayout->name . ' › ' . $section->shelf->code . ' › ' . $section->section_code)
                    : 'the library';

                Notification::create([
                    'user_id'  => $borrowing->borrower->user_id,
                    'type'     => 'borrow_approved',
                    'title'    => 'Borrow Request Approved',
                    'message'  => 'Your request to borrow "' . $borrowing->book->title . '" has been approved. Please locate the book on ' . $location . '.',
                    'data'     => [
                        'borrowing_id' => $borrowing->id,
                        'book_id'      => $borrowing->book_id,
                        'location'     => $location,
                    ],
                ]);

                Log::info('Borrow-out approved', ['borrowing_id' => $borrowing->id, 'admin_id' => auth()->id()]);
            });

            return back()->with('success', 'Request approved.');

        } catch (\Throwable $e) {
            Log::error('Approval failed: ' . $e->getMessage());
            return back()->with('error', 'An error occurred while approving.');
        }
    }

    /**
     * Reject a borrow-out request.
     */
    public function rejectBorrowOut(Borrowing $borrowing)
    {
        if ($borrowing->status !== Borrowing::STATUS_PENDING) {
            return back()->with('error', 'This request is not pending.');
        }

        try {
            DB::transaction(function () use ($borrowing) {
                $borrowing->markAsRejected();
                $borrowing->save();

                Notification::create([
                    'user_id'  => $borrowing->borrower->user_id,
                    'type'     => 'borrow_rejected',
                    'title'    => 'Borrow Request Rejected',
                    'message'  => 'Your request to borrow "' . $borrowing->book->title . '" was rejected. Please contact library staff.',
                ]);

                Log::info('Borrow-out rejected', ['borrowing_id' => $borrowing->id, 'admin_id' => auth()->id()]);
            });

            return back()->with('success', 'Request rejected.');

        } catch (\Throwable $e) {
            Log::error('Rejection failed: ' . $e->getMessage());
            return back()->with('error', 'An error occurred while rejecting.');
        }
    }
}