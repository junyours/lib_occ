@extends('layouts.admin')

@section('content')

<style>
    .staff-card { background:#fff; border-radius:18px; border:1px solid var(--border); box-shadow:0 1px 6px rgba(15,76,42,0.05); }
    .f-input { border:1.5px solid var(--border); border-radius:10px; padding:9px 14px; font-size:.86rem; font-family:'DM Sans',sans-serif; color:var(--charcoal); background:var(--green-pale); outline:none; transition:border-color .15s, box-shadow .15s, background .15s; width:100%; box-sizing:border-box; }
    .f-input:focus { border-color:var(--green-mid); box-shadow:0 0 0 3px rgba(26,122,66,.10); background:#fff; }
    .btn-primary { background:var(--green-mid); color:#fff; border:none; border-radius:10px; padding:9px 20px; font-size:0.85rem; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:7px; transition:background .15s, box-shadow .15s; }
    .btn-primary:hover { background:var(--green-deep); box-shadow:0 4px 12px rgba(15,76,42,0.18); }
    .btn-ghost { background:#fff; color:var(--muted); border:1px solid var(--border); border-radius:10px; padding:9px 18px; font-size:0.85rem; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:7px; transition:background .15s; }
    .btn-ghost:hover { background:var(--green-pale); color:var(--green-deep); }
    .staff-table thead th { padding:11px 20px; font-size:0.7rem; font-weight:700; letter-spacing:0.07em; text-transform:uppercase; color:var(--muted); background:var(--green-pale); border-bottom:1px solid var(--border); white-space:nowrap; text-align:left; }
    .staff-table tbody tr { border-bottom:1px solid var(--border); transition:background .12s; }
    .staff-table tbody tr:last-child { border-bottom:none; }
    .staff-table tbody tr:hover { background:var(--green-pale); }
    .staff-table tbody td { padding:13px 20px; font-size:0.855rem; color:var(--charcoal); vertical-align:middle; }
    
    /* ✅ GIDUGANGAN OG white-space: nowrap ARON DILI MO-WRAP ANG TEXT */
    .badge-in { 
        background:#eff6ff; color:#1d4ed8; border-radius:99px; padding:3px 11px; font-size:0.72rem; font-weight:700; 
        white-space: nowrap; /* <--- Kini ang nag-fix */
        display: inline-block;
    }
    .badge-out { 
        background:#f5f3ff; color:#5b21b6; border-radius:99px; padding:3px 11px; font-size:0.72rem; font-weight:700; 
        white-space: nowrap; /* <--- Kini ang nag-fix */
        display: inline-block;
    }
    .badge-active { background:#dcfce7; color:#1a7a42; border-radius:99px; padding:3px 11px; font-size:0.72rem; font-weight:700; white-space: nowrap; display: inline-block; }
    .badge-overdue { background:#fee2e2; color:#b91c1c; border-radius:99px; padding:3px 11px; font-size:0.72rem; font-weight:700; white-space: nowrap; display: inline-block; }
    .badge-returned { background:#dbeafe; color:#1e40af; border-radius:99px; padding:3px 11px; font-size:0.72rem; font-weight:700; white-space: nowrap; display: inline-block; }
    
    .action-btn { display:inline-flex; align-items:center; justify-content:center; width:32px; height:32px; border-radius:8px; border:none; cursor:pointer; font-size:0.8rem; transition:background .13s, color .13s; text-decoration:none; background:transparent; }
    .action-btn.view { color:var(--muted); }
    .action-btn.view:hover { background:var(--green-light); color:var(--green-deep); }
</style>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Manual Borrowings</h1>
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">All walk-in borrow-in and borrow-out transactions processed by staff.</p>
    </div>
</div>

<!-- Search & Filter -->
<div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
    <form method="GET" action="{{ route('admin.manual-borrowings.index') }}" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
        <div style="flex:1;min-width:200px;">
            <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">Search</label>
            <div style="position:relative;">
                <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.78rem;pointer-events:none;"></i>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Borrower name or book title…" class="f-input" style="padding-left:34px;">
            </div>
        </div>
        <div style="min-width:150px;">
            <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">Type</label>
            <select name="type" class="f-input" style="cursor:pointer;">
                <option value="">All Types</option>
                <option value="borrowed_in" {{ request('type') == 'borrowed_in' ? 'selected' : '' }}>Borrow-In</option>
                <option value="borrowed_out" {{ request('type') == 'borrowed_out' ? 'selected' : '' }}>Borrow-Out</option>
            </select>
        </div>
        <div style="display:flex;gap:10px;align-items:flex-end;">
            <button type="submit" class="btn-primary"><i class="fas fa-search" style="font-size:.76rem;"></i> Search</button>
            <a href="{{ route('admin.manual-borrowings.index') }}" class="btn-ghost"><i class="fas fa-rotate-left"></i> Reset</a>
        </div>
    </form>
</div>

<!-- Table -->
<div class="staff-card overflow-hidden">
    <table class="staff-table min-w-full">
        <thead>
            <tr>
                <th style="border-radius:18px 0 0 0;">Borrower</th>
                <th>Book</th>
                <th>Type</th>
                <th>Borrowed At</th>
                <th>Due Date</th>
                <th>Processed By</th>
                <th>Status</th>
                <th style="border-radius:0 18px 0 0;text-align:center;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($loans as $loan)
            @php
                $status = 'active';
                if ($loan->returned_at) $status = 'returned';
                elseif ($loan->due_date && $loan->due_date->isPast()) $status = 'overdue';
            @endphp
            <tr>
                <td><span style="font-weight:600;">{{ $loan->borrower->full_name ?? '—' }}</span></td>
                <td>{{ $loan->book->title ?? '—' }}</td>
                <td>
                    @if($loan->type === 'borrowed_in')
                        <span class="badge-in">Borrow-In</span>
                    @else
                        <span class="badge-out">Borrow-Out</span>
                    @endif
                </td>
                <td>{{ $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y h:i A') : '—' }}</td>
                <td>{{ $loan->due_date ? $loan->due_date->format('M d, Y h:i A') : '—' }}</td>
                <td>{{ $loan->processedBy->name ?? $loan->createdBy->name ?? '—' }}</td>
                <td>
                    @if($status === 'returned')
                        <span class="badge-returned">Returned</span>
                    @elseif($status === 'overdue')
                        <span class="badge-overdue">Overdue</span>
                    @else
                        <span class="badge-active">Active</span>
                    @endif
                </td>
                <td style="text-align:center;">
                    <a href="{{ route('admin.loans.show', $loan) }}" class="action-btn view" title="View Details"><i class="fas fa-eye"></i></a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center;padding:48px 20px;">
                    <div style="color:var(--muted);">
                        <i class="fas fa-clipboard-list" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                        <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No manual borrowings found</div>
                        <div style="font-size:0.82rem;">Try adjusting your search or filter.</div>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @if($loans->hasPages())
    <div style="padding:16px 20px;border-top:1px solid var(--border);">
        {{ $loans->appends(request()->query())->links() }}
    </div>
    @endif
</div>

@endsection