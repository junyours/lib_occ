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
    
    .pill-history  { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .pill-history::before  { background: #3b82f6; }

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
    .req-tab.active-history  { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    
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
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">
            @if($status === 'history')
                View past Borrowed-Out requests that have been returned.
            @else
                Manage Borrowed-Out requests from borrowers.
            @endif
        </p>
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
    
    <a href="{{ route('admin.borrow-requests.index', ['status' => 'history']) }}"
       class="req-tab {{ $status === 'history' ? 'active-history' : '' }}">
        <i class="fas fa-clock-rotate-left" style="font-size:.75rem;"></i>
        History
        <span class="tab-count">{{ $counts['history'] ?? 0 }}</span>
    </a>

    <a href="{{ route('admin.borrow-requests.index', ['status' => 'all']) }}"
       class="req-tab {{ $status === 'all' ? 'active-all' : '' }}">
        <i class="fas fa-list" style="font-size:.75rem;"></i>
        All
    </a>
</div>

<!-- ✅ UPDATED: Filter Form with True Weekly Picker (Bug Fix) -->
<div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:18px 20px; margin-bottom: 18px; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
    <form method="GET" action="{{ route('admin.borrow-requests.index') }}" style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;">
        {{-- ✅ Preserve the current tab (status) --}}
        <input type="hidden" name="status" value="{{ $status }}">

        <div>
            <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Day</label>
            <input type="date" name="day" value="{{ request('day') }}" style="
                border:1.5px solid var(--border); border-radius:10px;
                padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                background:var(--green-pale); font-family:'DM Sans', sans-serif;
                outline:none;
            " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
        </div>

        {{-- ✅ FIXED: True Weekly Filter with Dummy Input Workaround --}}
        <div style="position:relative;">
            <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Week</label>
            
            {{-- Visible dummy input --}}
            <input type="text" id="weekDisplayInput" readonly placeholder="Pick a week" style="
                border:1.5px solid var(--border); border-radius:10px;
                padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                background:var(--green-pale); font-family:'DM Sans', sans-serif;
                outline:none; cursor:pointer; min-width: 180px;
            " onclick="document.getElementById('hiddenWeekPicker').showPicker ? document.getElementById('hiddenWeekPicker').showPicker() : document.getElementById('hiddenWeekPicker').focus();"
               onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
               onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            
            {{-- Hidden native week picker (this does the actual picking) --}}
            <input type="week" id="hiddenWeekPicker" name="week" value="{{ request('week') }}" 
                   style="position:absolute; opacity:0; width:1px; height:1px; top:0; left:0; pointer-events:none;" 
                   onchange="syncWeekDisplay()">
        </div>

        <div>
            <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Month</label>
            <input type="month" name="month" value="{{ request('month') }}" style="
                border:1.5px solid var(--border); border-radius:10px;
                padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                background:var(--green-pale); font-family:'DM Sans', sans-serif;
                outline:none;
            " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
        </div>
        <div>
            <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Year</label>
            <select name="year" style="
                border:1.5px solid var(--border); border-radius:10px;
                padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal);
                background:var(--green-pale); font-family:'DM Sans', sans-serif;
                outline:none; appearance:none; cursor:pointer;
                background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                background-repeat:no-repeat; background-position:right 12px center;
            " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                <option value="">All Years</option>
                @for($i = date('Y'); $i >= 2000; $i--)
                    <option value="{{ $i }}" {{ request('year') == $i ? 'selected' : '' }}>{{ $i }}</option>
                @endfor
            </select>
        </div>
        <div style="display:flex; gap:10px; align-items:center;">
            <button type="submit" style="
                background:var(--green-mid); color:#fff; border:none;
                border-radius:10px; padding:9px 18px; font-size:.85rem; font-weight:700;
                cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:6px;
            " onmouseover="this.style.background='var(--green-deep)'" onmouseout="this.style.background='var(--green-mid)'">
                <i class="fas fa-filter" style="font-size:.75rem;"></i> Filter
            </button>
            <a href="{{ route('admin.borrow-requests.index', ['status' => $status]) }}" style="
                font-size:.83rem; font-weight:600; color:var(--muted); text-decoration:none;
                padding:9px 6px;
            " onmouseover="this.style.color='var(--green-deep)'" onmouseout="this.style.color='var(--muted)'">
                Reset
            </a>
        </div>
    </form>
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
                
                <td style="color:var(--muted);">
                    @if($req->returned_at)
                        <span style="display:block;">Returned</span>
                        <span style="font-size:.75rem;">{{ $req->returned_at->diffForHumans() }}</span>
                    @else
                        {{ $req->created_at->diffForHumans() }}
                    @endif
                </td>
                
                <td>
                    @if($req->status === 'pending')
                        <span class="pill pill-pending">Pending</span>
                    @elseif($req->status === 'returned')
                        <span class="pill pill-history">Returned</span>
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
            {{ $requests->appends([
                'status' => $status, 
                'day'    => request('day'), 
                'week'   => request('week'), 
                'month'  => request('month'), 
                'year'   => request('year')
            ])->links() }}
        </div>
    @endif
</div>

{{-- ✅ NEW: JavaScript Fix for the Week Picker Display Bug --}}
<script>
    function syncWeekDisplay() {
        const hiddenInput = document.getElementById('hiddenWeekPicker');
        const displayInput = document.getElementById('weekDisplayInput');
        
        if (!hiddenInput || !displayInput) return;
        
        if (hiddenInput.value) {
            const parts = hiddenInput.value.split('-W');
            if (parts.length === 2) {
                displayInput.value = `Week ${parts[1]}, ${parts[0]}`;
            }
        } else {
            displayInput.value = '';
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        // Initialize the display on page load (in case a week is already filtered)
        syncWeekDisplay();
        
        // Sync whenever the hidden week picker value changes
        const hiddenInput = document.getElementById('hiddenWeekPicker');
        if (hiddenInput) {
            hiddenInput.addEventListener('change', syncWeekDisplay);
            hiddenInput.addEventListener('input', syncWeekDisplay);
        }
    });
</script>

@endsection