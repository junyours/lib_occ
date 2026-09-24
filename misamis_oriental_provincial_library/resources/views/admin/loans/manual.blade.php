@extends('layouts.admin')

@section('content')

<style>
    /* ── Card & Table ── */
    .staff-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
        overflow: hidden; /* keeps the rounded corners */
    }
    .staff-table-scroll {
        /* The table can be wider than the card on smaller screens (11 columns
           of nowrap headers). Scroll horizontally here instead of letting
           the card clip it. */
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .staff-table { width: 100%; min-width: 980px; border-collapse: collapse; }
    .staff-table thead th {
        padding: 11px 20px;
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
        padding: 13px 20px;
        font-size: 0.855rem;
        color: var(--charcoal);
        vertical-align: middle;
        white-space: nowrap;
    }

    /* ── Search input ── */
    .f-input {
        border: 1.5px solid var(--border);
        border-radius: 10px;
        padding: 9px 14px;
        font-size: .86rem;
        font-family: 'DM Sans', sans-serif;
        color: var(--charcoal);
        background: var(--green-pale);
        outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
        width: 100%;
        box-sizing: border-box;
    }
    .f-input:focus {
        border-color: var(--green-mid);
        box-shadow: 0 0 0 3px rgba(26,122,66,.10);
        background: #fff;
    }

    /* ── Buttons ── */
    .btn-primary {
        background: var(--green-mid);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s, box-shadow .15s;
    }
    .btn-primary:hover {
        background: var(--green-deep);
        box-shadow: 0 4px 12px rgba(15,76,42,0.18);
    }
    .btn-ghost {
        background: #fff;
        color: var(--muted);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 9px 18px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s;
    }
    .btn-ghost:hover {
        background: var(--green-pale);
        color: var(--green-deep);
    }

    /* ── Action button ── */
    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-size: 0.8rem;
        transition: background .13s, color .13s;
        text-decoration: none;
        background: transparent;
    }
    .action-btn.view       { color: var(--muted); }
    .action-btn.view:hover { background: var(--green-light); color: var(--green-deep); }

    /* ── Pills ── */
    .pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border-radius: 99px;
        padding: 3px 10px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .pill::before {
        content: '';
        width: 5px; height: 5px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .pill-returned { background: #dcfce7; color: #1a7a42; border-color: #bbf7d0; }
    .pill-returned::before { background: #1a7a42; }
    .pill-overdue  { background: #fee2e2; color: #ef4444; border-color: #fecaca; }
    .pill-overdue::before  { background: #ef4444; }
    .pill-active   { background: #fef3c7; color: #92400e; border-color: #fde68a; }
    .pill-active::before   { background: #f59e0b; }
    .pill-in       { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .pill-in::before       { background: #3b82f6; }
    .pill-out      { background: #f5f3ff; color: #5b21b6; border-color: #ddd6fe; }
    .pill-out::before      { background: #8b5cf6; }

    /* ── Pagination (keep it on-brand instead of framework default styling) ── */
    .staff-pagination nav > div:first-child { display: none; } /* hide the "Showing X to Y of Z" text on small screens if it wraps oddly */
    .staff-pagination { font-family: 'DM Sans', sans-serif; font-size: 0.82rem; color: var(--muted); }
</style>

<!-- ── Page Header ── -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Manual Borrowings</h1>
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">All borrowings created by staff via the mobile application.</p>
    </div>
</div>

<!-- ── Search ── -->
<div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
    <form method="GET" action="{{ url()->current() }}"
          style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
        <div style="flex:1;min-width:200px;">
            <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">Search</label>
            <div style="position:relative;">
                <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.78rem;pointer-events:none;"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Borrower name or book title…"
                       class="f-input" style="padding-left:34px;">
            </div>
        </div>
        <div style="display:flex;gap:10px;align-items:flex-end;">
            <button type="submit" class="btn-primary">
                <i class="fas fa-search" style="font-size:.76rem;"></i> Search
            </button>
            <a href="{{ url()->current() }}" class="btn-ghost">
                <i class="fas fa-rotate-left"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- ── Table ── -->
<div class="staff-card">
    <div class="staff-table-scroll">
        <table class="staff-table">
            <thead>
                <tr>
                    <th>Borrower</th>
                    <th>Book Title</th>
                    <th>Copy Barcode</th>
                    <th>Loan Type</th>
                    <th>Borrowed Date</th>
                    <th>Due Date</th>
                    <th>Returned Date</th>
                    <th>Returned By</th>
                    <th>Processed By</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loans as $loan)
                @php
                    $status = 'active';
                    if ($loan->returned_at)                               $status = 'returned';
                    elseif ($loan->due_date && $loan->due_date->isPast()) $status = 'overdue';
                @endphp
                <tr>
                    <td>{{ $loan->borrower->full_name ?? '—' }}</td>

                    <td>{{ $loan->book->title ?? '—' }}</td>

                    <td>
                        <span style="font-family:monospace;font-size:0.82rem;background:var(--green-pale);border:1px solid var(--border);border-radius:6px;padding:2px 8px;">
                            {{ $loan->copy->barcode ?? '—' }}
                        </span>
                    </td>

                    <td>
                        @if(($loan->type ?? '') === 'borrowed_in')
                            <span class="pill pill-in">In‑Library</span>
                        @elseif(($loan->type ?? '') === 'borrowed_out')
                            <span class="pill pill-out">Take Home</span>
                        @else
                            <span style="color:var(--muted);">—</span>
                        @endif
                    </td>

                    <td>{{ $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y h:i A') : '—' }}</td>
                    <td>{{ $loan->due_date    ? $loan->due_date->format('M d, Y h:i A')    : '—' }}</td>
                    <td>{{ $loan->returned_at ? $loan->returned_at->format('M d, Y h:i A') : '—' }}</td>

                    {{-- Returned By --}}
                    <td>
                        @if($loan->returnedBy)
                            <div style="display:flex;align-items:center;gap:6px;">
                                <span style="width:24px;height:24px;border-radius:50%;background:var(--green-light);color:var(--green-deep);display:inline-flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;flex-shrink:0;">
                                    {{ strtoupper(substr($loan->returnedBy->name, 0, 1)) }}
                                </span>
                                <span style="font-weight:600;color:var(--green-deep);">
                                    {{ $loan->returnedBy->name }}
                                </span>
                            </div>
                        @else
                            <span style="color:var(--muted);">—</span>
                        @endif
                    </td>

                    {{-- Staff who created the manual borrowing --}}
                    <td>
                        @if($loan->createdBy)
                            <div style="display:flex;align-items:center;gap:8px;">
                                <span style="display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--green-light);color:var(--green-deep);font-size:.7rem;font-weight:800;flex-shrink:0;">
                                    {{ strtoupper(substr($loan->createdBy->name ?? '?', 0, 1)) }}
                                </span>
                                <span style="font-weight:500;">{{ $loan->createdBy->name }}</span>
                            </div>
                        @else
                            <span style="color:var(--muted);">—</span>
                        @endif
                    </td>

                    <td>
                        @if($status === 'returned')
                            <span class="pill pill-returned">Returned</span>
                        @elseif($status === 'overdue')
                            <span class="pill pill-overdue">Overdue</span>
                        @else
                            <span class="pill pill-active">Active</span>
                        @endif
                    </td>

                    <td>
                        <a href="{{ route('admin.loans.show', $loan) }}" class="action-btn view" title="View">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" style="text-align:center;padding:48px 20px;white-space:normal;">
                        <div style="color:var(--muted);">
                            <i class="fas fa-clipboard-list" style="font-size:2rem;opacity:.25;display:block;margin-bottom:12px;"></i>
                            <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No manual borrowings found</div>
                            <div style="font-size:0.82rem;">No borrowings have been created via the mobile app yet.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($loans->hasPages())
    <div class="staff-pagination" style="padding:16px 20px;border-top:1px solid var(--border);">
        {{ $loans->links() }}
    </div>
    @endif
</div>

@endsection