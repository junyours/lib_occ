<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Borrower;
use App\Models\Borrowing;
use App\Models\Notification;
use Illuminate\Http\Request;

class BorrowerController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type'); // null, 'verified', 'pending', 'rejected'
        $query = Borrower::with('user');

        // Apply type-based filters using constants
        if ($type === Borrower::VERIFICATION_VERIFIED) {
            $query->where('verification_status', Borrower::VERIFICATION_VERIFIED)
                  ->where('is_active', true);
        } elseif ($type === Borrower::VERIFICATION_PENDING) {
            $query->where('verification_status', Borrower::VERIFICATION_PENDING);
        } elseif ($type === Borrower::VERIFICATION_REJECTED) {
            $query->where('verification_status', Borrower::VERIFICATION_REJECTED);
        } else {
            // DEFAULT: verified, active, and have at least one active borrowing (not returned)
            $query->where('verification_status', Borrower::VERIFICATION_VERIFIED)
                  ->where('is_active', true)
                  ->whereHas('borrowings', function ($q) {
                      $q->whereNull('returned_at');
                  });
        }

        // Search by name, email, or phone
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($u) use ($search) {
                      $u->where('email', 'like', "%{$search}%");
                  });
            });
        }

        // Additional verification status filter
        if ($request->filled('verification_status')) {
            $query->where('verification_status', $request->verification_status);
        }

        // Filter by active status
        if ($request->filled('status')) {
            $query->where('is_active', $request->status == 'active');
        }

        $borrowers = $query->orderBy('created_at', 'desc')->paginate(15);

        // Calculate borrowing stats
        foreach ($borrowers as $borrower) {
            $borrower->total_borrowed = Borrowing::where('borrower_id', $borrower->id)
                ->whereNotNull('returned_at')
                ->count();
            $borrower->currently_borrowed = Borrowing::where('borrower_id', $borrower->id)
                ->whereNull('returned_at')
                ->count();
        }

        return view('admin.borrowers.index', compact('borrowers', 'type'));
    }

    public function archive(Request $request)
    {
        $query = Borrower::with('user')->where('is_active', false);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($u) use ($search) {
                      $u->where('email', 'like', "%{$search}%");
                  });
            });
        }

        $borrowers = $query->orderBy('created_at', 'desc')->paginate(15);
        return view('admin.borrowers.archive', compact('borrowers'));
    }

    public function show(Borrower $borrower)
    {
        $borrower->load('user');
        $borrower->total_borrowed = Borrowing::where('borrower_id', $borrower->id)
            ->whereNotNull('returned_at')
            ->count();
        $borrower->currently_borrowed = Borrowing::where('borrower_id', $borrower->id)
            ->whereNull('returned_at')
            ->count();

        $borrowings = Borrowing::where('borrower_id', $borrower->id)
            ->with(['book', 'copy', 'processedBy', 'returnedBy']) // ✅ added processedBy & returnedBy)
            ->orderBy('borrowed_at', 'desc')
            ->paginate(10);

        return view('admin.borrowers.show', compact('borrower', 'borrowings'));
    }

    public function edit(Borrower $borrower)
    {
        return view('admin.borrowers.edit', compact('borrower'));
    }

    public function update(Request $request, Borrower $borrower)
    {
        $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'phone' => 'required|string|max:20',
            'id_number' => 'required|string',
            'city' => 'required|string',
            'barangay' => 'required|string',
            'street' => 'required|string',
            'postal_code' => 'required|string',
            'verification_status' => 'required|in:' . implode(',', [
                Borrower::VERIFICATION_PENDING,
                Borrower::VERIFICATION_VERIFIED,
                Borrower::VERIFICATION_REJECTED
            ]),
            'is_active' => 'required|boolean',
        ]);

        $oldStatus = $borrower->verification_status;
        $newStatus = $request->verification_status;

        $borrower->update($request->only([
            'first_name', 'last_name', 'middle_name', 'phone', 'id_number',
            'city', 'barangay', 'street', 'postal_code', 'verification_status', 'is_active'
        ]));

        if ($request->has('email')) {
            $borrower->user->update(['email' => $request->email]);
        }

        if ($oldStatus !== Borrower::VERIFICATION_VERIFIED && $newStatus === Borrower::VERIFICATION_VERIFIED) {
            $this->sendVerificationNotification($borrower->user_id, true);
        } elseif ($oldStatus !== Borrower::VERIFICATION_REJECTED && $newStatus === Borrower::VERIFICATION_REJECTED) {
            $this->sendVerificationNotification($borrower->user_id, false);
        }

        return redirect()->route('admin.borrowers.index')
            ->with('success', 'Borrower updated successfully.');
    }

    public function destroy(Borrower $borrower)
    {
        $borrower->update(['is_active' => false]);
        return redirect()->route('admin.borrowers.index')
            ->with('success', 'Borrower deactivated.');
    }

    public function activate(Borrower $borrower)
    {
        $borrower->update(['is_active' => true]);
        return redirect()->route('admin.borrowers.index')
            ->with('success', 'Borrower activated.');
    }

    public function verify(Borrower $borrower)
    {
        $borrower->update(['verification_status' => Borrower::VERIFICATION_VERIFIED]);
        $this->sendVerificationNotification($borrower->user_id, true);
        return redirect()->route('admin.borrowers.index')
            ->with('success', 'Borrower verified successfully.');
    }

    public function reject(Borrower $borrower)
    {
        $borrower->update(['verification_status' => Borrower::VERIFICATION_REJECTED]);
        $this->sendVerificationNotification($borrower->user_id, false);
        return redirect()->route('admin.borrowers.index')
            ->with('success', 'Borrower rejected.');
    }

    protected function sendVerificationNotification($userId, $approved)
    {
        if ($approved) {
            $title = 'Account Approved';
            $message = 'Your library account has been approved. You can now borrow books.';
        } else {
            $title = 'Account Rejected';
            $message = 'Your library account application has been rejected. Please contact the library for more information.';
        }

        Notification::create([
            'type'    => 'verification',
            'title'   => $title,
            'message' => $message,
            'user_id' => $userId,
            'is_read' => false,
        ]);
    }
}