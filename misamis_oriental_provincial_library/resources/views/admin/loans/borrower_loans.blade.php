@extends('layouts.admin')

@section('content')

<style>
    .back-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 34px; height: 34px;
        border-radius: 9px;
        background: var(--green-pale);
        border: 1px solid var(--border);
        color: var(--green-deep);
        text-decoration: none;
        font-size: 0.85rem;
        transition: background .15s;
        flex-shrink: 0;
    }
    .back-link:hover { background: var(--green-light); }

    .staff-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .staff-table thead th {
        padding: 11px 18px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--muted);
        background: var(--green-pale);
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
        text-align: left;
    }
    .staff-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background .12s;
    }
    .staff-table tbody tr:last-child { border-bottom: none; }
    .staff-table tbody tr:hover { background: var(--green-pale); }
    .staff-table tbody td {
        padding: 12px 18px;
        font-size: 0.83rem;
        color: var(--charcoal);
        vertical-align: middle;
    }

    .badge {
        display: inline-flex; align-items: center; gap: 5px;
        border-radius: 99px; padding: 3px 11px;
        font-size: .7rem; font-weight: 700;
        white-space: nowrap;
    }
    .badge-blue   { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .badge-purple { background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }
    .badge-green  { background: var(--green-light); color: var(--green-deep); border: 1px solid var(--border); }
    .badge-red    { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .badge-amber  { background: #fef9c3; color: #854d0e; border: 1px solid #fde68a; }

    /* ✅ BAG-O NGA BUTTON PARA SA BORROWER PROFILE */
    .btn-outline {
        background: #fff;
        color: var(--green-deep);
        border: 1.5px solid var(--border);
        border-radius: 10px;
        padding: 8px 16px;
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s, border-color .15s;
    }
    .btn-outline:hover {
        background: var(--green-pale);
        border-color: var(--green-mid);
    }
</style>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div class="flex items-center gap-3">
        <a href="{{ route('admin.loans.index') }}" class="back-link">
            <i class="fas fa-arrow-left"></i>
        </a>
        <div>
            <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
                Transactions History of {{ $borrower->full_name }}
            </h1>
            <p style="color:var(--muted);font-size:0.82rem;margin-top:3px;">All borrowing records for this borrower.</p>
        </div>
    </div>

    <!-- ✅ BUTTON DERITSO SA BORROWER PROFILE -->
    <a href="{{ route('admin.borrowers.show', $borrower->id) }}" class="btn-outline">
        <i class="fas fa-user-circle"></i> View Borrower Profile
    </a>
</div>

<!-- Loans Table -->
<div class="staff-card overflow-hidden">
    <table class="staff-table min-w-full" style="width:100%;border-collapse:collapse;">
        <thead>
            <tr>
                <th style="border-radius:18px 0 0 0;">Book Title</th>
                <th>Copy Barcode</th>
                <th>Borrowed Date</th>
                <th>Due Date / Time</th>
                <th>Returned Date</th>
                <th>Transaction Type</th>
                <th>Confirmed By</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($loans as $loan)
            <tr>
                <td><span style="font-weight:600;">{{ $loan->book->title ?? '—' }}</span></td>
                <td style="color:var(--muted);font-family:monospace;font-size:.78rem;">{{ $loan->copy->barcode ?? '—' }}</td>
                <td style="color:var(--muted);">{{ optional($loan->borrowed_at)->format('M d, Y g:i A') ?? '—' }}</td>
                <td style="color:var(--muted);">
                    @if($loan->due_date)
                        {{ $loan->due_date->format('M d, Y g:i A') }}
                    @else
                        —
                    @endif
                </td>
                <td style="color:var(--muted);">{{ optional($loan->returned_at)->format('M d, Y g:i A') ?? '—' }}</td>
                <td>
                    @if($loan->type == 'borrowed_in')
                        <span class="badge badge-blue"><i class="fas fa-building" style="font-size:.6rem;"></i> In-Library</span>
                    @elseif($loan->type == 'borrowed_out')
                        <span class="badge badge-purple"><i class="fas fa-house" style="font-size:.6rem;"></i> Take Home</span>
                    @else
                        —
                    @endif
                </td>
                <td>{{ $loan->processedBy->name ?? '—' }}</td>
                <td>
                    {{-- ✅ Gikuha na ang 'rejected' condition dinhi --}}
                    @if($loan->status === 'pending')
                        <span class="badge badge-amber">
                            <i class="fas fa-circle" style="font-size: .4rem;"></i>
                            Pending
                        </span>

                    @elseif($loan->returned_at || $loan->status === 'returned')
                        <span class="badge badge-green">
                            <i class="fas fa-circle" style="font-size: .4rem;"></i>
                            Returned
                        </span>

                    @elseif($loan->due_date && \Carbon\Carbon::parse($loan->due_date)->isPast())
                        <span class="badge badge-red">
                            <i class="fas fa-circle" style="font-size: .4rem;"></i>
                            Overdue
                        </span>

                    @else
                        <span class="badge badge-amber">
                            <i class="fas fa-circle" style="font-size: .4rem;"></i>
                            Borrowed
                        </span>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center;padding:48px 20px;">
                    <div style="color:var(--muted);">
                        <i class="fas fa-clock-rotate-left" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                        <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No loans found</div>
                        <div style="font-size:0.82rem;">This borrower has no loan history yet.</div>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

@endsection