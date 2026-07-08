<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
            $query->whereIn('status', ['approved', 'located']);
        } elseif ($status === 'rejected') {
            $query->where('status', Borrowing::STATUS_REJECTED);
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate(20);

        $counts = [
            'pending'  => Borrowing::where('type', 'borrowed_out')
                           ->where('status', Borrowing::STATUS_PENDING)
                           ->count(),
            'approved' => Borrowing::where('type', 'borrowed_out')
                           ->whereIn('status', ['approved', 'located'])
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

        return view('admin.borrow-requests.show', compact('borrowing', 'borrowerData'));
    }

    /**
     * Approve a pending borrow request.
     */
    public function approve(Borrowing $borrowing)
    {
        if ($borrowing->status !== Borrowing::STATUS_PENDING) {
            return back()->with('error', 'This request is not pending.');
        }

        try {
            DB::transaction(function () use ($borrowing) {
                $borrowing->markAsApproved();
                $borrowing->save();

                // Determine who to notify
                if ($borrowing->created_by) {
                    // Staff-created manual request → notify the staff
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
                    // Borrower-created request → notify the borrower
                    if ($borrowing->borrower && $borrowing->borrower->user_id) {
                        Notification::create([
                            'user_id'  => $borrowing->borrower->user_id,
                            'type'     => 'borrow_approved',
                            'title'    => 'Borrow Request Approved',
                            'message'  => 'Your request to borrow "' . $borrowing->book->title . '" has been approved. Please locate the book on the floor.',
                            'data'     => [
                                'borrowing_id' => $borrowing->id,
                                'book_id'      => $borrowing->book_id,
                                'location'     => $borrowing->book->location ?? 'Main Floor',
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

                // ✅ Store the rejection reason
                $borrowing->rejection_reason = $request->reason;

                $borrowing->save();

                // Determine who to notify
                if ($borrowing->created_by) {
                    // Staff-created manual request → notify the staff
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
                    // Borrower-created request → notify the borrower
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