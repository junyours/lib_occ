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
        $typeFilter = $request->get('type_filter'); // 'verified', 'manual', or null

        $query = Borrower::with('user');

        // ─────────────────────────────────────────────────────────────
        // Apply type-based filters
        // ─────────────────────────────────────────────────────────────
        if ($type === Borrower::VERIFICATION_VERIFIED) {
            $query->whereNotNull('user_id')
                ->where('verification_status', Borrower::VERIFICATION_VERIFIED)
                ->where('is_active', true);

            // ✅ DYNAMIC DATE FILTER PARA SA VERIFIED BORROWERS
            if ($request->filled('date_filter')) {
                $filter = $request->date_filter;

                switch ($filter) {
                    case 'daily':
                        if ($request->filled('date_value')) {
                            $date = \Carbon\Carbon::parse($request->date_value);
                            $query->whereDate('created_at', $date);
                        }
                        break;
                    case 'weekly':
                        if ($request->filled('week_value')) {
                            $weekParts = explode('-W', $request->week_value);
                            if (count($weekParts) === 2) {
                                $startOfWeek = \Carbon\Carbon::now()->setISODate($weekParts[0], $weekParts[1])->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
                                $endOfWeek = \Carbon\Carbon::now()->setISODate($weekParts[0], $weekParts[1])->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay();
                                $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
                            }
                        }
                        break;
                    case 'monthly':
                        if ($request->filled('month_value')) {
                            $date = \Carbon\Carbon::parse($request->month_value . '-01');
                            $query->whereMonth('created_at', $date->month)
                                ->whereYear('created_at', $date->year);
                        }
                        break;
                    case 'yearly':
                        if ($request->filled('year_value')) {
                            $query->whereYear('created_at', $request->year_value);
                        }
                        break;
                }
            }
        } elseif ($type === Borrower::VERIFICATION_PENDING) {
            $query->whereNotNull('user_id')
                ->where('verification_status', Borrower::VERIFICATION_PENDING)
                ->where('is_active', true)
                ->whereDoesntHave('borrowings', function ($q) {
                    $q->where('is_manual', true);
                });
        } elseif ($type === Borrower::VERIFICATION_REJECTED) {
            $query->where('verification_status', Borrower::VERIFICATION_REJECTED);

            // ✅ DYNAMIC DATE FILTER PARA SA REJECTED BORROWERS
            if ($request->filled('date_filter')) {
                $filter = $request->date_filter;

                switch ($filter) {
                    case 'daily':
                        if ($request->filled('date_value')) {
                            $date = \Carbon\Carbon::parse($request->date_value);
                            $query->whereDate('created_at', $date);
                        }
                        break;
                    case 'weekly':
                        if ($request->filled('week_value')) {
                            $weekParts = explode('-W', $request->week_value);
                            if (count($weekParts) === 2) {
                                $startOfWeek = \Carbon\Carbon::now()->setISODate($weekParts[0], $weekParts[1])->startOfWeek(\Carbon\Carbon::MONDAY)->startOfDay();
                                $endOfWeek = \Carbon\Carbon::now()->setISODate($weekParts[0], $weekParts[1])->endOfWeek(\Carbon\Carbon::SUNDAY)->endOfDay();
                                $query->whereBetween('created_at', [$startOfWeek, $endOfWeek]);
                            }
                        }
                        break;
                    case 'monthly':
                        if ($request->filled('month_value')) {
                            $date = \Carbon\Carbon::parse($request->month_value . '-01');
                            $query->whereMonth('created_at', $date->month)
                                ->whereYear('created_at', $date->year);
                        }
                        break;
                    case 'yearly':
                        if ($request->filled('year_value')) {
                            $query->whereYear('created_at', $request->year_value);
                        }
                        break;
                }
            }
        } else {
            // MAIN BORROWERS PAGE:
            // Registered verified/pending borrowers AND active manual walk-ins.
            if (!$typeFilter) {
                $query->where('is_active', true)
                    ->whereHas('borrowings', function ($q) {
                        $q->whereNull('returned_at');
                    })
                    ->where(function ($q) {
                        // Registered borrowers
                        $q->where(function ($registered) {
                            $registered->whereNotNull('user_id')
                                ->whereIn('verification_status', [
                                    Borrower::VERIFICATION_VERIFIED,
                                    Borrower::VERIFICATION_PENDING,
                                ]);
                        })

                        // Manual walk-in borrowers
                        ->orWhere(function ($walkIn) {
                            $walkIn->whereNull('user_id')
                                ->whereHas('borrowings', function ($borrowing) {
                                    $borrowing->whereNull('returned_at')
                                        ->where('is_manual', true);
                                });
                        });
                    });
            }
        }

        // ─────────────────────────────────────────────────────────────
        // 🔥 TYPE FILTER (Verified / Manual)
        // ─────────────────────────────────────────────────────────────
        if ($typeFilter && !$type) {
            if ($typeFilter === 'verified') {
                $query->whereNotNull('user_id')
                    ->where('verification_status', Borrower::VERIFICATION_VERIFIED)
                    ->where('is_active', true)
                    ->whereHas('borrowings', function ($q) {
                        $q->whereNull('returned_at');
                    });
            } elseif ($typeFilter === 'manual') {
                $query->whereHas('borrowings', function ($q) {
                    $q->whereNull('returned_at')
                    ->where('is_manual', true);
                });
            }
        }

        // ─────────────────────────────────────────────────────────────
        // Search by name, email, or phone
        // ─────────────────────────────────────────────────────────────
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
        $borrowers->appends($request->query());

        // Calculate borrowing stats
        foreach ($borrowers as $borrower) {
            $borrower->total_borrowed = Borrowing::where('borrower_id', $borrower->id)
                ->whereNotNull('returned_at')
                ->count();
            $borrower->currently_borrowed = Borrowing::where('borrower_id', $borrower->id)
                ->whereNull('returned_at')
                ->count();
        }

        return view('admin.borrowers.index', compact('borrowers', 'type', 'typeFilter'));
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