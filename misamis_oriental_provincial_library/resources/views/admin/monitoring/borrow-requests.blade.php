@extends('layouts.admin')

@section('content')

<style>
    .staff-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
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
    .badge-pending {
        background: #fffbeb;
        color: #92400e;
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
</style>

<!-- Page Header -->
<div class="flex items-center justify-between mb-6">
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Borrow Requests</h1>
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">Monitor pending Borrow-Out requests submitted through the borrower app.</p>
    </div>
</div>

<!-- Search Bar -->
<div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
    <form method="GET" action="{{ route('admin.monitoring.borrow-requests') }}"
          style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
        
        <div style="flex:1;min-width:200px;">
            <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                Search
            </label>
            <div style="position:relative;">
                <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.78rem;pointer-events:none;"></i>
                <input type="text" name="search" value="{{ $search }}"
                       placeholder="Search borrower, book, or guarantor..."
                       class="f-input" style="padding-left:34px;">
            </div>
        </div>

        <div style="display:flex;gap:10px;align-items:flex-end;">
            <button type="submit" class="btn-primary">
                <i class="fas fa-search" style="font-size:.76rem;"></i> Search
            </button>

            <a href="{{ route('admin.monitoring.borrow-requests') }}" class="btn-ghost">
                <i class="fas fa-rotate-left"></i> Reset
            </a>
        </div>
    </form>
</div>

<!-- Requests Table -->
<div class="staff-card overflow-hidden">
    
    <!-- Table Header Info -->
    <div class="flex items-center justify-between" style="padding: 16px 20px; border-bottom: 1px solid var(--border);">
        <span style="font-weight: 600; color: var(--charcoal);">Pending Borrow Requests Listing</span>
        <span class="badge-pending">
            <i class="fas fa-clock" style="margin-right: 4px;"></i> Total: {{ $borrowRequests->total() }} requests
        </span>
    </div>

    <table class="staff-table min-w-full">
        <thead>
            <tr>
                <th class="text-left" style="border-radius:18px 0 0 0;">Borrower Name</th>
                <th class="text-left">Book Title</th>
                <th class="text-left">Guarantor Name</th>
                <th class="text-left">Request Date</th>
            </tr>
        </thead>
        <tbody>
            @forelse($borrowRequests as $req)
            <tr>
                <td>
                    <span style="font-weight:600;">
                        {{ $req->requested_data['full_name'] ?? $req->borrower->full_name ?? 'N/A' }}
                    </span>
                </td>
                <td style="color:var(--muted);">
                    {{ $req->book->title ?? 'N/A' }}
                </td>
                <td style="color:var(--muted);">
                    {{ $req->requested_data['voucher_full_name'] ?? 'N/A' }}
                </td>
                <td style="color:var(--muted); font-size:0.8rem;">
                    {{ $req->created_at ? \Carbon\Carbon::parse($req->created_at)->timezone('Asia/Manila')->format('M d, Y h:i A') : 'N/A' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" style="text-align:center;padding:48px 20px;">
                    <div style="color:var(--muted);">
                        <i class="fas fa-file-alt" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                        <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No pending requests</div>
                        <div style="font-size:0.82rem;">There are currently no borrow requests to monitor.</div>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Pagination -->
    @if($borrowRequests->hasPages())
    <div style="padding:16px 20px;border-top:1px solid var(--border);">
        {{ $borrowRequests->appends(request()->query())->links() }}
    </div>
    @endif
</div>

@endsection