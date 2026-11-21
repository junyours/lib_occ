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
    select.f-input {
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        padding-right: 34px;
        cursor: pointer;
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
    .action-btn.view  { color: var(--muted); }
    .action-btn.view:hover  { background: var(--green-light); color: var(--green-deep); }

    .count-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: var(--green-light);
        color: var(--green-deep);
        border: 1px solid var(--border);
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.78rem;
        font-weight: 700;
    }

    /* Stat cards */
    .stat-card {
        background: var(--cream);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 18px;
        position: relative;
        overflow: hidden;
        transition: box-shadow .2s;
    }
    .stat-card:hover { box-shadow: 0 6px 24px rgba(15,76,42,.10); }
    .stat-card::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 4px;
        border-radius: 4px 0 0 4px;
    }
    .stat-card.c-blue::before   { background: #3b82f6; }
    .stat-card.c-amber::before  { background: #f59e0b; }
    .stat-card.c-orange::before { background: #f97316; }
    .stat-card.c-red::before    { background: #ef4444; }
    .stat-card.c-green::before  { background: var(--green-mid); }
    .stat-label {
        font-size: .72rem; font-weight: 600; color: var(--muted);
        text-transform: uppercase; letter-spacing: .05em;
    }
    .stat-val {
        font-size: 1.9rem; font-weight: 800; color: var(--charcoal);
        line-height: 1.1; margin-top: 6px;
    }
</style>

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Transactions</h1>
            <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">Track borrowings, due dates, and returns.</p>
        </div>
    </div>

<!-- Statistics Cards -->
@php
    $soonDue = App\Models\Borrowing::whereNull('returned_at')
        ->whereNotNull('due_date')
        ->whereDate('due_date', '<=', now()->addDays(3))
        ->whereDate('due_date', '>', now())
        ->count();
@endphp
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:24px;">

    <div class="stat-card c-blue">
        <p class="stat-label">Total Transaction</p>
        <p class="stat-val">{{ $stats['total'] }}</p>
    </div>

    <div class="stat-card c-amber">
        <p class="stat-label">Active Transaction</p>
        <p class="stat-val">{{ $stats['active'] }}</p>
    </div>

    <div class="stat-card c-orange">
        <p class="stat-label">Soon Due (3 days)</p>
        <p class="stat-val" style="color:#f97316;">{{ $soonDue }}</p>
    </div>

    <div class="stat-card c-red">
        <p class="stat-label">Overdue</p>
        <p class="stat-val" style="color:#ef4444;">{{ $stats['overdue'] }}</p>
    </div>

    <div class="stat-card c-green">
        <p class="stat-label">Returned</p>
        <p class="stat-val">{{ $stats['returned'] }}</p>
    </div>

</div>

<!-- Search & Filter -->
<div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
    <form method="GET" action="{{ route('admin.loans.index') }}"
          style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
        <div style="flex:1;min-width:200px;">
            <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                Search
            </label>
            <div style="position:relative;">
                <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.78rem;pointer-events:none;"></i>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Borrower name…"
                       class="f-input" style="padding-left:34px;">
            </div>
        </div>

        {{-- ✅ Date Filter --}}
        <div style="min-width:180px;">
            <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                Transaction Date
            </label>
            <input type="date" name="borrowed_date" value="{{ request('borrowed_date') }}" class="f-input" style="cursor:pointer;">
        </div>

        <div style="display:flex;gap:10px;align-items:flex-end;">
            <button type="submit" class="btn-primary">
                <i class="fas fa-search" style="font-size:.76rem;"></i> Search
            </button>

            <a href="{{ route('admin.loans.index') }}" class="btn-ghost">
                <i class="fas fa-rotate-left"></i>
                Reset
            </a>
        </div>
    </form>
</div>

<!-- Borrowers Table -->
<div class="staff-card overflow-hidden">
    <table class="staff-table min-w-full">
        <thead>
            <tr>
                <th class="text-left" style="border-radius:18px 0 0 0;">Borrower</th>
                <th class="text-left">Currently Borrowed</th>
                {{-- ✅ Dynamic Header: Mag-ilis kung naay filter --}}
                <th class="text-left">
                    {{ request('borrowed_date') ? 'Transaction Date' : 'Latest Transaction Date' }}
                </th>
                <th class="text-left">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($borrowers as $borrower)
            <tr>
                <td>
                    <span style="font-weight:600;">{{ $borrower->full_name }}</span>
                </td>
                <td>
                    <span class="count-pill">
                        <i class="fas fa-book" style="font-size:.66rem;"></i> {{ $borrower->currently_borrowed ?? 0 }}
                    </span>
                </td>
                {{-- ✅ Date Display --}}
                <td style="color:var(--muted); font-size:0.85rem;">
                    @if($borrower->borrowings_max_created_at)
                        {{ \Carbon\Carbon::parse($borrower->borrowings_max_created_at)->format('M d, Y - h:i A') }}
                    @else
                        —
                    @endif
                </td>
                <td>
                    <a href="{{ route('admin.loans.borrower', $borrower) }}" class="action-btn view" title="View Loans">
                        <i class="fas fa-eye"></i>
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="4" style="text-align:center;padding:48px 20px;">
                    <div style="color:var(--muted);">
                        <i class="fas fa-exchange-alt" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                        <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No borrowers found</div>
                        <div style="font-size:0.82rem;">No borrowers with active loans found.</div>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($borrowers->hasPages())
    <div style="padding:16px 20px;border-top:1px solid var(--border);">
        {{-- ✅ FIX: Gigamit ang appends() para dili mawala ang date filter inig page 2 --}}
        {{ $borrowers->appends(request()->query())->links() }}
    </div>
    @endif
</div>

@endsection