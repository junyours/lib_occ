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

        // ✅ 1. Add 'history' to allowed statuses
        $allowed = ['pending', 'approved', 'rejected', 'history', 'all'];
        if (!in_array($status, $allowed)) {
            $status = 'pending';
        }

        // ✅ 2. Base query (removed the hardcoded whereNull for returned_at)
        $query = Borrowing::with(['book', 'borrower', 'createdBy', 'returnedBy'])
            ->where('type', 'borrowed_out');

        // ✅ NEW: Apply Date Filters
        // ✅ FIXED: Apply Date Filters with Priority (Day > Week > Month > Year)
        if ($request->filled('day')) {
            $query->whereDate('created_at', $request->day);
        } elseif ($request->filled('week')) {
            try {
                // Format is "YYYY-Www" (e.g., "2026-W39")
                list($year, $week) = explode('-W', $request->week);
                $startOfWeek = \Carbon\Carbon::now()->setISODate($year, $week)->startOfWeek();
                $endOfWeek   = \Carbon\Carbon::now()->setISODate($year, $week)->endOfWeek();
                
                $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
            } catch (\Exception $e) {
                // Ignore invalid week format
            }
        } elseif ($request->filled('month')) {
            $date = \Carbon\Carbon::parse($request->month);
            $query->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year);
        } elseif ($request->filled('year')) {
            $query->whereYear('created_at', $request->year);
        }

        // ✅ 3. Handle History tab vs. other tabs
        if ($status === 'history') {
            // History = already returned
            $query->whereNotNull('returned_at');
        } else {
            // Non-history tabs exclude returned records
            $query->whereNull('returned_at');

            if ($status === 'pending') {
                $query->where('status', Borrowing::STATUS_PENDING);
            } elseif ($status === 'approved') {
                $query->whereIn('status', [
                    Borrowing::STATUS_APPROVED,
                    Borrowing::STATUS_LOCATED,
                    Borrowing::STATUS_BORROWED,
                ]);
            } elseif ($status === 'rejected') {
                $query->where('status', Borrowing::STATUS_REJECTED);
            }
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate(20);

        // ✅ 4. Update counts array
        $counts = [
            'pending'  => Borrowing::where('type', 'borrowed_out')
                        ->whereNull('returned_at')
                        ->where('status', Borrowing::STATUS_PENDING)
                        ->count(),
            'approved' => Borrowing::where('type', 'borrowed_out')
                        ->whereNull('returned_at')
                        ->whereIn('status', [
                            Borrowing::STATUS_APPROVED,
                            Borrowing::STATUS_LOCATED,
                            Borrowing::STATUS_BORROWED,
                        ])
                        ->count(),
            'rejected' => Borrowing::where('type', 'borrowed_out')
                        ->whereNull('returned_at')
                        ->where('status', Borrowing::STATUS_REJECTED)
                        ->count(),
            // ✅ NEW: History count
            'history'  => Borrowing::where('type', 'borrowed_out')
                        ->whereNotNull('returned_at')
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