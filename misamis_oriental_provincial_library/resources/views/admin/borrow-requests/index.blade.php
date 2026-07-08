@extends('layouts.admin')

@section('content')

<style>
    .staff-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .staff-table { width: 100%; border-collapse: collapse; }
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
    }
    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px; height: 32px;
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
    .pill-pending  { background: #fef3c7; color: #92400e; border-color: #fde68a; }
    .pill-pending::before  { background: #f59e0b; }
    .pill-approved { background: #dcfce7; color: #1a7a42; border-color: #bbf7d0; }
    .pill-approved::before { background: #1a7a42; }
    .pill-rejected { background: #fee2e2; color: #ef4444; border-color: #fecaca; }
    .pill-rejected::before { background: #ef4444; }
    .pill-other    { background: #f1f5f9; color: #475569; border-color: #e2e8f0; }
    .pill-other::before    { background: #94a3b8; }

    /* Tabs */
    .req-tabs { display: flex; gap: 6px; margin-bottom: 18px; flex-wrap: wrap; }
    .req-tab {
        display: inline-flex; align-items: center; gap: 7px;
        padding: 8px 16px;
        border-radius: 10px;
        border: 1px solid var(--border);
        font-size: 0.83rem; font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        text-decoration: none;
        transition: background .15s, border-color .15s, color .15s;
        color: var(--muted);
        background: #fff;
    }
    .req-tab:hover { background: var(--green-pale); color: var(--green-deep); }
    .req-tab.active-pending  { background: #fef3c7; color: #92400e; border-color: #fde68a; }
    .req-tab.active-approved { background: #dcfce7; color: #1a7a42; border-color: #bbf7d0; }
    .req-tab.active-rejected { background: #fee2e2; color: #ef4444; border-color: #fecaca; }
    .req-tab.active-all      { background: var(--green-pale); color: var(--green-deep); border-color: var(--border); }
    .tab-count {
        display: inline-flex; align-items: center; justify-content: center;
        min-width: 20px; height: 20px;
        border-radius: 99px;
        padding: 0 6px;
        font-size: 0.7rem; font-weight: 700;
        background: rgba(0,0,0,0.07);
    }
</style>

<!-- ── Page Header ── -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Borrow-Out Requests</h1>
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">Manage take‑home requests from borrowers.</p>
    </div>
    <a href="{{ route('admin.borrow-requests.index', ['status' => 'all']) }}"
       style="font-size:0.83rem;color:var(--green-mid);font-weight:600;text-decoration:none;">
        View all
    </a>
</div>

<!-- ── Flash messages ── -->
@if(session('success'))
    <div style="background:#dcfce7;border:1px solid #bbf7d0;color:#1a7a42;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-size:0.875rem;font-weight:500;">
        <i class="fas fa-check-circle" style="margin-right:6px;"></i>{{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div style="background:#fee2e2;border:1px solid #fecaca;color:#ef4444;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-size:0.875rem;font-weight:500;">
        <i class="fas fa-exclamation-circle" style="margin-right:6px;"></i>{{ session('error') }}
    </div>
@endif

<!-- ── Tabs ── -->
<div class="req-tabs">
    <a href="{{ route('admin.borrow-requests.index', ['status' => 'pending']) }}"
       class="req-tab {{ $status === 'pending' ? 'active-pending' : '' }}">
        <i class="fas fa-clock" style="font-size:.75rem;"></i>
        Pending
        <span class="tab-count">{{ $counts['pending'] ?? 0 }}</span>
    </a>
    <a href="{{ route('admin.borrow-requests.index', ['status' => 'approved']) }}"
       class="req-tab {{ $status === 'approved' ? 'active-approved' : '' }}">
        <i class="fas fa-check" style="font-size:.75rem;"></i>
        Approved
        <span class="tab-count">{{ $counts['approved'] ?? 0 }}</span>
    </a>
    <a href="{{ route('admin.borrow-requests.index', ['status' => 'rejected']) }}"
       class="req-tab {{ $status === 'rejected' ? 'active-rejected' : '' }}">
        <i class="fas fa-times" style="font-size:.75rem;"></i>
        Rejected
        <span class="tab-count">{{ $counts['rejected'] ?? 0 }}</span>
    </a>
    <a href="{{ route('admin.borrow-requests.index', ['status' => 'all']) }}"
       class="req-tab {{ $status === 'all' ? 'active-all' : '' }}">
        <i class="fas fa-list" style="font-size:.75rem;"></i>
        All
    </a>
</div>

<!-- ── Table ── -->
<div class="staff-card overflow-hidden">
    <table class="staff-table">
        <thead>
            <tr>
                <th>Borrower</th>
                <th>Book</th>
                <th>Requested</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($requests as $req)
            <tr>
                <td>
                    <span style="font-weight:600;">{{ $req->borrower->full_name ?? 'N/A' }}</span>
                </td>
                <td>{{ $req->book->title ?? 'N/A' }}</td>
                <td style="color:var(--muted);">{{ $req->created_at->diffForHumans() }}</td>
                <td>
                    @if($req->status === 'pending')
                        <span class="pill pill-pending">Pending</span>
                    @elseif(in_array($req->status, ['approved', 'located']))
                        <span class="pill pill-approved">Approved</span>
                    @elseif($req->status === 'rejected')
                        <span class="pill pill-rejected">Rejected</span>
                    @else
                        <span class="pill pill-other">{{ ucfirst($req->status) }}</span>
                    @endif
                </td>
                <td>
                    <a href="{{ route('admin.borrow-requests.show', $req) }}" class="action-btn view" title="View Details">
                        <i class="fas fa-eye"></i>
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align:center;padding:48px 20px;">
                    <div style="color:var(--muted);">
                        <i class="fas fa-inbox" style="font-size:2rem;opacity:.25;display:block;margin-bottom:12px;"></i>
                        <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No {{ $status }} requests found</div>
                        <div style="font-size:0.82rem;">There are no borrow requests with this status right now.</div>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($requests->hasPages())
    <div style="padding:16px 20px;border-top:1px solid var(--border);">
        {{ $requests->appends(['status' => $status])->links() }}
    </div>
    @endif
</div>

@endsection