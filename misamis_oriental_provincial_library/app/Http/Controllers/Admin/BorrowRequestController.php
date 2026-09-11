<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BorrowRequestController extends Controller
{
    /**
     * Display a listing of borrow-out requests with filtering by status.
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'pending');

        $allowed = ['pending', 'approved', 'rejected', 'all'];
        if (!in_array($status, $allowed)) {
            $status = 'pending';
        }

        $query = Borrowing::with(['book', 'borrower', 'createdBy'])
            ->where('type', 'borrowed_out')
            ->whereNull('returned_at');

        if ($status === 'pending') {
            $query->where('status', Borrowing::STATUS_PENDING);
        } elseif ($status === 'approved') {
            // ✅ Include borrowed (auto-issued manual requests)
            $query->whereIn('status', [
                Borrowing::STATUS_APPROVED,
                Borrowing::STATUS_LOCATED,
                Borrowing::STATUS_BORROWED,
            ]);
        } elseif ($status === 'rejected') {
            $query->where('status', Borrowing::STATUS_REJECTED);
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate(20);

        $counts = [
            'pending'  => Borrowing::where('type', 'borrowed_out')
                           ->where('status', Borrowing::STATUS_PENDING)
                           ->count(),
            'approved' => Borrowing::where('type', 'borrowed_out')
                           ->whereIn('status', [
                               Borrowing::STATUS_APPROVED,
                               Borrowing::STATUS_LOCATED,
                               Borrowing::STATUS_BORROWED,
                           ])
                           ->count(),
            'rejected' => Borrowing::where('type', 'borrowed_out')
                           ->where('status', Borrowing::STATUS_REJECTED)
                           ->count(),
        ];

        return view('admin.borrow-requests.index', compact('requests', 'status', 'counts'));
    }

    /**
     * Show details of a specific borrow request.
     */
    public function show(Borrowing $borrowing)
    {
        $borrowing->load(['book', 'borrower', 'createdBy']);
        $borrowerData = $borrowing->requested_data ?? [];

        // Determine if the request can be approved/rejected (only pending)
        $canApprove = $borrowing->status === Borrowing::STATUS_PENDING;

        return view('admin.borrow-requests.show', compact('borrowing', 'borrowerData', 'canApprove'));
    }

    /**
     * Approve a pending borrow request.
     * Enforces the rule: only one approved request per book at a time.
     * Auto-issues manual borrow-out requests created by staff.
     */
    public function approve(Borrowing $borrowing)
    {
        if ($borrowing->status !== Borrowing::STATUS_PENDING) {
            return back()->with('error', 'This request is not pending.');
        }

        // ─── AUTO-ISSUE: manual borrow-out requests created by staff ───
        if ($borrowing->created_by && $borrowing->type === 'borrowed_out') {
            // Find an available copy for this book
            $copy = BookCopy::where('book_id', $borrowing->book_id)
                ->where('status', 'available')
                ->first();

            if (!$copy) {
                return back()->with('error', 'No available copy for this book.');
            }

            try {
                DB::transaction(function () use ($borrowing, $copy) {
                    // Mark copy as borrowed
                    $copy->update(['status' => 'borrowed']);

                    // Update borrowing record
                    $borrowing->copy_id = $copy->id;
                    
                    // ✅ Explicitly set borrowed_at and due_date BEFORE marking as borrowed
                    $borrowing->borrowed_at = now('Asia/Manila');
                    $borrowing->due_date = now('Asia/Manila')->addDays(5)->setTime(16, 0, 0);
                    
                    // Mark as borrowed (sets status)
                    $borrowing->markAsBorrowed();
                    $borrowing->save();

                    // Notify the borrower (if they have a user account)
                    if ($borrowing->borrower && $borrowing->borrower->user_id) {
                        Notification::create([
                            'user_id' => $borrowing->borrower->user_id,
                            'type'    => 'borrow_success',
                            'title'   => 'Manual Borrow-Out Approved & Issued',
                            'message' => "Your manual borrow-out for '{$borrowing->book->title}' has been approved and issued.",
                            'data'    => ['borrowing_id' => $borrowing->id],
                        ]);
                    }

                    // Notify the staff who created the request
                    $staff = User::find($borrowing->created_by);
                    if ($staff) {
                        Notification::create([
                            'user_id' => $staff->id,
                            'type'    => 'manual_borrow_issued',
                            'title'   => 'Manual Borrow-Out Issued',
                            'message' => "Your manual borrow-out for {$borrowing->borrower->full_name} has been approved and issued.",
                            'data'    => ['borrowing_id' => $borrowing->id],
                        ]);
                    }

                    Log::info('Manual borrow-out auto-issued', [
                        'borrowing_id' => $borrowing->id,
                        'copy_id'      => $copy->id,
                        'admin_id'     => auth()->id(),
                    ]);
                });

                return redirect()->route('admin.borrow-requests.index')
                    ->with('success', 'Manual borrow-out approved and issued successfully.');
            } catch (\Throwable $e) {
                Log::error('Auto-issue failed: ' . $e->getMessage());
                return back()->with('error', 'An error occurred while issuing the manual request.');
            }
        }

        // ─── STANDARD APPROVAL (borrower-initiated requests) ───

        // Business rule: prevent approving if another approved request exists for the same book
        $existingApproved = Borrowing::where('book_id', $borrowing->book_id)
            ->where('type', 'borrowed_out')
            ->whereNull('returned_at')
            ->whereIn('status', [
                Borrowing::STATUS_APPROVED,
                Borrowing::STATUS_LOCATED,
                Borrowing::STATUS_BORROWED, // also check borrowed
            ])
            ->where('id', '!=', $borrowing->id)
            ->exists();

        if ($existingApproved) {
            return back()->with('error', 'This book already has an approved or borrowed request. Cannot approve another until the current one is completed or returned.');
        }

        try {
            DB::transaction(function () use ($borrowing) {
                $borrowing->markAsApproved();
                $borrowing->save();

                // Determine who to notify
                if ($borrowing->created_by) {
                    $staff = User::find($borrowing->created_by);
                    if ($staff) {
                        Notification::create([
                            'user_id' => $staff->id,
                            'type'    => 'manual_borrow_approved',
                            'title'   => 'Manual Transaction Approved',
                            'message' => "Your manual transaction for {$borrowing->borrower->full_name} has been approved.",
                            'data'    => ['borrowing_id' => $borrowing->id],
                        ]);
                    }
                } else {
                    if ($borrowing->borrower && $borrowing->borrower->user_id) {
                        $bookSection = $borrowing->book->section;
                        $locationStr = $bookSection
                            ? ($bookSection->shelf->floorLayout->name . ' › ' . $bookSection->shelf->code . ' › ' . $bookSection->section_code)
                            : 'the library';
                        Notification::create([
                            'user_id'  => $borrowing->borrower->user_id,
                            'type'     => 'borrow_approved',
                            'title'    => 'Borrow Request Approved',
                            'message'  => 'Your request to borrow "' . $borrowing->book->title . '" has been approved. Please locate the book on ' . $locationStr . '.',
                            'data'     => [
                                'borrowing_id' => $borrowing->id,
                                'book_id'      => $borrowing->book_id,
                                'location'     => $locationStr,
                            ],
                        ]);
                    }
                }

                Log::info('Borrow-out approved', ['borrowing_id' => $borrowing->id, 'admin_id' => auth()->id()]);
            });

            return redirect()->route('admin.borrow-requests.index')
                ->with('success', 'Request approved. ' . ($borrowing->created_by ? 'Staff notified.' : 'Borrower notified.'));
        } catch (\Throwable $e) {
            Log::error('Approval failed: ' . $e->getMessage());
            return back()->with('error', 'An error occurred while approving.');
        }
    }

    /**
     * Reject a pending borrow request with a reason.
     */
    public function reject(Request $request, Borrowing $borrowing)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        if ($borrowing->status !== Borrowing::STATUS_PENDING) {
            return back()->with('error', 'This request is not pending.');
        }

        try {
            DB::transaction(function () use ($request, $borrowing) {
                $borrowing->markAsRejected();
                $borrowing->rejection_reason = $request->reason;
                $borrowing->save();

                // Determine who to notify
                if ($borrowing->created_by) {
                    $staff = User::find($borrowing->created_by);
                    if ($staff) {
                        Notification::create([
                            'user_id' => $staff->id,
                            'type'    => 'manual_borrow_rejected',
                            'title'   => 'Manual Transaction Rejected',
                            'message' => "Your manual transaction for {$borrowing->borrower->full_name} was rejected. Reason: {$request->reason}",
                            'data'    => ['borrowing_id' => $borrowing->id],
                        ]);
                    }
                } else {
                    if ($borrowing->borrower && $borrowing->borrower->user_id) {
                        Notification::create([
                            'user_id'  => $borrowing->borrower->user_id,
                            'type'     => 'borrow_rejected',
                            'title'    => 'Borrow Request Rejected',
                            'message'  => 'Your request to borrow "' . $borrowing->book->title . '" was rejected. Reason: ' . $request->reason,
                        ]);
                    }
                }

                Log::info('Borrow-out rejected', ['borrowing_id' => $borrowing->id, 'admin_id' => auth()->id()]);
            });

            return redirect()->route('admin.borrow-requests.index')
                ->with('success', 'Request rejected. ' . ($borrowing->created_by ? 'Staff notified.' : 'Borrower notified.'));
        } catch (\Throwable $e) {
            Log::error('Rejection failed: ' . $e->getMessage());
            return back()->with('error', 'An error occurred while rejecting.');
        }
    }
}