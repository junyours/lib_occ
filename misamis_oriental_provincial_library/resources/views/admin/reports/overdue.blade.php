@extends('layouts.admin')

@section('content')

<style>
    .f-input {
        border: 1.5px solid var(--border); border-radius: 10px;
        padding: 9px 14px; font-size: .86rem;
        font-family: 'DM Sans', sans-serif; color: var(--charcoal);
        background: var(--green-pale); outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
        box-sizing: border-box;
    }
    .f-input:focus { border-color: var(--green-mid); box-shadow: 0 0 0 3px rgba(26,122,66,.10); background: #fff; }
    select.f-input {
        appearance: none; cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 12px center; padding-right: 32px;
    }
    .f-label { display: block; font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--muted); margin-bottom: 6px; }
    .btn-primary { background: var(--green-deep); color: #fff; border: none; border-radius: 10px; padding: 9px 20px; font-size: .86rem; font-weight: 700; font-family: 'DM Sans', sans-serif; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; transition: background .15s, box-shadow .15s; white-space: nowrap; }
    .btn-primary:hover { background: var(--green-mid); box-shadow: 0 4px 12px rgba(15,76,42,.18); }
    .btn-excel { background: #166534; color: #fff; border: none; border-radius: 10px; padding: 9px 20px; font-size: .86rem; font-weight: 700; font-family: 'DM Sans', sans-serif; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; transition: background .15s; }
    .btn-excel:hover { background: #14532d; }
    .btn-pdf { background: #dc2626; color: #fff; border: none; border-radius: 10px; padding: 9px 20px; font-size: .86rem; font-weight: 700; font-family: 'DM Sans', sans-serif; cursor: pointer; display: inline-flex; align-items: center; gap: 7px; text-decoration: none; transition: background .15s; }
    .btn-pdf:hover { background: #b91c1c; }
    .reset-link { font-size: .84rem; color: var(--muted); text-decoration: none; transition: color .13s; display: inline-flex; align-items: center; gap: 5px; }
    .reset-link:hover { color: var(--green-deep); text-decoration: underline; }
    .b-table { width: 100%; border-collapse: collapse; }
    .b-table thead th { padding: 12px 16px; font-size: .7rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; color: rgba(255,255,255,.75); background: var(--green-deep); white-space: nowrap; }
    .b-table tbody tr { border-bottom: 1px solid var(--green-pale); transition: background .12s; }
    .b-table tbody tr:last-child { border-bottom: none; }
    .b-table tbody tr:hover { background: var(--green-pale); }
    .b-table tbody td { padding: 13px 16px; font-size: .855rem; color: var(--charcoal); vertical-align: middle; }
    .days-badge { display: inline-flex; align-items: center; gap: 5px; border-radius: 99px; padding: 4px 12px; font-size: .72rem; font-weight: 700; white-space: nowrap; }
</style>

{{-- ── Page header ── --}}
<div style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:22px;">
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;line-height:1.2;">
            Overdue Transaction Report
        </h1>
        <p style="color:var(--muted);font-size:.83rem;margin-top:4px;">
            Books that have passed their due date and not yet returned.
        </p>
    </div>
    <div style="display:flex;gap:8px;">
        <a href="{{ route('admin.reports.overdue-loans.excel', request()->query()) }}" class="btn-excel">
            <i class="fas fa-file-excel" style="font-size:.82rem;"></i> Export Excel
        </a>
        <a href="{{ route('admin.reports.overdue-loans.pdf', request()->query()) }}" class="btn-pdf">
            <i class="fas fa-file-pdf" style="font-size:.82rem;"></i> Export PDF
        </a>
    </div>
</div>

{{-- ── Summary stat ── --}}
@php 
    $count = $overdueLoans->total(); 
    // Kalkulahon ang breakdown base sa tibuok filtered result (dili lang sa page 1)
    $totalIn = $overdueLoans->where('type', 'borrowed_in')->count();
    $totalOut = $overdueLoans->where('type', 'borrowed_out')->count();
@endphp

<div style="display:flex; gap:16px; margin-bottom: 20px; flex-wrap:wrap;">
    <!-- Total Overdue Card -->
    <div style="flex:2; min-width:250px; background: linear-gradient(135deg, #7f1d1d, #dc2626); border-radius: 16px; padding: 18px 24px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 4px 20px rgba(220,38,38,.2);">
        <div>
            <p style="font-size:.72rem;font-weight:700;letter-spacing:.07em;text-transform:uppercase;color:rgba(255,255,255,.6);margin:0 0 4px;">Total Overdue</p>
            <p style="font-size:2rem;font-weight:800;color:#fff;margin:0;line-height:1.1;">{{ $count }}</p>
            <p style="font-size:.78rem;color:rgba(255,255,255,.55);margin:4px 0 0;">
                transaction{{ $count !== 1 ? 's' : '' }} past due date
            </p>
        </div>
        <div style="width:52px;height:52px;border-radius:14px;background:rgba(255,255,255,.12);display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-alarm-exclamation" style="color:rgba(255,255,255,.75);font-size:1.3rem;"></i>
        </div>
    </div>

    <!-- Borrowed-In Card -->
    <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
        <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Borrowed-In</div>
        <div style="font-size:1.5rem; font-weight:800; color:#1d4ed8; margin-top:4px;">{{ $totalIn }}</div>
    </div>

    <!-- Borrowed-Out Card -->
    <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
        <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Borrowed-Out</div>
        <div style="font-size:1.5rem; font-weight:800; color:#92400e; margin-top:4px;">{{ $totalOut }}</div>
    </div>
</div>

{{-- ── Filter card ── --}}
<div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
    <form method="GET" action="{{ route('admin.reports.overdue') }}"
          style="display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end;">

        <!-- ✅ Day Filter -->
        <div style="flex:1;min-width:140px;">
            <label class="f-label">Day</label>
            <input type="date" name="day" value="{{ request('day') }}" class="f-input" style="width:100%;">
        </div>

        <!-- ✅ Week Filter -->
        <div style="flex:1;min-width:140px;">
            <label class="f-label">Week</label>
            <input type="week" name="week" value="{{ request('week') }}" class="f-input" style="width:100%;">
        </div>

        <!-- ✅ Month Filter -->
        <div style="flex:1;min-width:140px;">
            <label class="f-label">Month</label>
            <input type="month" name="month" value="{{ request('month') }}" class="f-input" style="width:100%;">
        </div>

        <!-- ✅ Year Filter -->
        <div style="flex:1;min-width:120px;">
            <label class="f-label">Year</label>
            <select name="year" class="f-input" style="width:100%;">
                <option value="">All Years</option>
                @for($i = date('Y'); $i >= 2000; $i--)
                    <option value="{{ $i }}" {{ request('year') == $i ? 'selected' : '' }}>{{ $i }}</option>
                @endfor
            </select>
        </div>

        <!-- ✅ Transaction Type Filter -->
        <div style="flex:1;min-width:140px;">
            <label class="f-label">Transaction Type</label>
            <select name="type" class="f-input" style="width:100%;">
                <option value="">All Types</option>
                <option value="borrowed_in"  {{ request('type') == 'borrowed_in'  ? 'selected' : '' }}>Borrowed-In</option>
                <option value="borrowed_out" {{ request('type') == 'borrowed_out' ? 'selected' : '' }}>Borrowed-Out</option>
            </select>
        </div>

        <!-- Buttons -->
        <div style="display:flex;gap:8px;align-items:flex-end;">
            <button type="submit" class="btn-primary">
                <i class="fas fa-search" style="font-size:.76rem;"></i> Filter
            </button>
            <a href="{{ route('admin.reports.overdue') }}" class="reset-link">
                <i class="fas fa-rotate-left" style="font-size:.76rem;"></i> Reset
            </a>
        </div>
    </form>
</div>

{{-- ── Table ── --}}
<div style="background:#fff;border:1px solid var(--border);border-radius:18px;overflow:hidden;box-shadow:0 2px 12px rgba(15,76,42,.06);">
    <div style="overflow-x:auto;">
        <table class="b-table">
            <thead>
                <tr>
                    <th style="text-align:left;">Borrower</th>
                    <th style="text-align:left;">Book Title</th>
                    <th style="text-align:left;">Borrow Date</th>
                    <th style="text-align:left;">Due Date</th>
                    <th style="text-align:left;">Type</th>
                    <th style="text-align:left;">Days Overdue</th>
                </tr>
            </thead>
            <tbody>
                @forelse($overdueLoans as $loan)
                @php
                    $days = $loan->due_date ? $loan->due_date->diffInDays(now()) : 0;
                    $severity = $days <= 7 ? ['bg'=>'#fef3c7','color'=>'#d97706']
                              : ($days <= 30 ? ['bg'=>'#fee2e2','color'=>'#dc2626']
                              :               ['bg'=>'#7f1d1d','color'=>'#fff']);
                @endphp
                <tr>
                    {{-- Borrower --}}
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <div style="width:32px;height:32px;border-radius:50%;background:var(--green-deep);
                                        display:flex;align-items:center;justify-content:center;
                                        flex-shrink:0;font-size:.72rem;font-weight:800;color:#fff;">
                                {{ strtoupper(substr($loan->borrower->full_name ?? 'B', 0, 1)) }}
                            </div>
                            <span style="font-weight:600;">{{ $loan->borrower->full_name ?? '—' }}</span>
                        </div>
                    </td>

                    {{-- Book --}}
                    <td style="max-width:220px;">
                        <span style="font-weight:600;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                            {{ $loan->book->title ?? '—' }}
                        </span>
                    </td>

                    {{-- Borrow date --}}
                    <td style="color:var(--charcoal);white-space:nowrap; font-weight:600;">
                        {{ $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y') : '—' }}
                    </td>

                    {{-- Due date --}}
                    <td style="white-space:nowrap;">
                        <span style="color:#dc2626;font-weight:600;">
                            {{ $loan->due_date ? $loan->due_date->format('M d, Y') : '—' }}
                        </span>
                    </td>

                    {{-- ✅ Type Cell --}}
                    <td style="white-space:nowrap;">
                        @if($loan->type === 'borrowed_in')
                            <span style="display:inline-flex; align-items:center; gap:5px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700;">
                                <i class="fas fa-building-columns" style="font-size:.6rem;"></i> Borrowed-In
                            </span>
                        @elseif($loan->type === 'borrowed_out')
                            <span style="display:inline-flex; align-items:center; gap:5px; background:#fffbeb; color:#92400e; border:1px solid #fde68a; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700;">
                                <i class="fas fa-home" style="font-size:.6rem;"></i> Borrowed-Out
                            </span>
                        @else
                            <span style="color:var(--muted); font-size:.82rem;">—</span>
                        @endif
                    </td>

                    {{-- Days overdue --}}
                    <td>
                        <span class="days-badge" style="background:{{ $severity['bg'] }};color:{{ $severity['color'] }};">
                            <i class="fas fa-clock" style="font-size:.6rem;"></i>
                            {{ $days }} day{{ $days !== 1 ? 's' : '' }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="padding:52px 20px;text-align:center;">
                        <div style="display:inline-flex;flex-direction:column;align-items:center;gap:10px;">
                            <div style="width:54px;height:54px;border-radius:50%;background:var(--green-pale);
                                        display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-check-circle" style="color:var(--green-mid);font-size:1.3rem;"></i>
                            </div>
                            <p style="font-weight:700;color:var(--charcoal);margin:0;">No overdue loans found</p>
                            <p style="font-size:.8rem;color:var(--muted);margin:0;">All books are within their due dates.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($overdueLoans->hasPages())
    <div style="padding:14px 20px;background:var(--green-pale);border-top:1px solid var(--border);
                display:flex;align-items:center;justify-content:space-between;">
        <span style="font-size:.78rem;color:var(--muted);">
            Showing {{ $overdueLoans->firstItem() }}–{{ $overdueLoans->lastItem() }}
            of {{ $overdueLoans->total() }}
        </span>
        {{ $overdueLoans->appends(request()->query())->links() }}
    </div>
    @endif
</div>

@endsection