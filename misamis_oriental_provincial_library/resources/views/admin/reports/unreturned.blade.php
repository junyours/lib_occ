@extends('layouts.admin')

@section('content')
<div class="container mx-auto" style="font-family: 'DM Sans', sans-serif;">

    @php
        $overdueCount = $activeLoans->filter(fn($loan) => $loan->due_date && $loan->due_date->isPast())->count();
        $onTimeCount  = $activeLoans->total() - $overdueCount;
    @endphp

    <!-- Page header -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 20px;">
        <div>
            <h1 style="font-size:1.35rem; font-weight:800; color: var(--green-deep); margin:0;">Active Transaction</h1>
            <p style="font-size:.85rem; color: var(--muted); margin-top:2px;">Books currently borrowed and not yet returned</p>
        </div>
    </div>

    <!-- Stat cards -->
    <div style="display:flex; gap:14px; margin-bottom: 20px;">
        <div style="flex:1; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px; display:flex; align-items:center; gap:12px;">
            <div style="width:38px; height:38px; border-radius:10px; background:var(--green-pale); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-book-open" style="color:var(--green-mid); font-size:.9rem;"></i>
            </div>
            <div>
                <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Total Active</div>
                <div style="font-size:1.15rem; font-weight:800; color:var(--green-deep);">{{ $activeLoans->total() }}</div>
            </div>
        </div>
        <div style="flex:1; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px; display:flex; align-items:center; gap:12px;">
            <div style="width:38px; height:38px; border-radius:10px; background:#fee2e2; display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-triangle-exclamation" style="color:#dc2626; font-size:.9rem;"></i>
            </div>
            <div>
                <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Overdue</div>
                <div style="font-size:1.15rem; font-weight:800; color:#dc2626;">{{ $overdueCount }}</div>
            </div>
        </div>
        <div style="flex:1; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px; display:flex; align-items:center; gap:12px;">
            <div style="width:38px; height:38px; border-radius:10px; background:var(--green-pale); display:flex; align-items:center; justify-content:center;">
                <i class="fas fa-clock" style="color:var(--green-mid); font-size:.9rem;"></i>
            </div>
            <div>
                <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">On Time</div>
                <div style="font-size:1.15rem; font-weight:800; color:var(--green-deep);">{{ $onTimeCount }}</div>
            </div>
        </div>
    </div>

    <!-- Filter form -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:18px 20px; margin-bottom: 18px; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
        <form method="GET" action="{{ route('admin.reports.unreturned') }}" style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;">
            
            <!-- ✅ Day Filter -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Day</label>
                <input type="date" name="day" value="{{ request('day') }}" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- ✅ Week Filter -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Week</label>
                <input type="week" name="week" value="{{ request('week') }}" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- ✅ Month Filter -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Month</label>
                <input type="month" name="month" value="{{ request('month') }}" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- ✅ Year Filter -->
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

            <!-- ✅ Transaction Type Filter -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Loan Type</label>
                <select name="type" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none; appearance:none; cursor:pointer;
                    background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="">All Types</option>
                    <option value="borrowed_in"  {{ request('type') == 'borrowed_in'  ? 'selected' : '' }}>Borrowed-In</option>
                    <option value="borrowed_out" {{ request('type') == 'borrowed_out' ? 'selected' : '' }}>Borrowed-Out</option>
                </select>
            </div>

            <!-- Buttons -->
            <div style="display:flex; gap:10px; align-items:center;">
                <button type="submit" style="
                    background:var(--green-mid); color:#fff; border:none;
                    border-radius:10px; padding:9px 18px; font-size:.85rem; font-weight:700;
                    cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:6px;
                " onmouseover="this.style.background='var(--green-deep)'" onmouseout="this.style.background='var(--green-mid)'">
                    <i class="fas fa-filter" style="font-size:.75rem;"></i> Filter
                </button>
                <a href="{{ route('admin.reports.unreturned') }}" style="
                    font-size:.83rem; font-weight:600; color:var(--muted); text-decoration:none;
                    padding:9px 6px;
                " onmouseover="this.style.color='var(--green-deep)'" onmouseout="this.style.color='var(--muted)'">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Export buttons -->
    <div style="display:flex; gap:10px; margin-bottom: 18px;">
        <a href="{{ route('admin.reports.active-loans.excel', request()->query()) }}" style="
            background:var(--green-mid); color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='var(--green-deep)'" onmouseout="this.style.background='var(--green-mid)'">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.active-loans.pdf', request()->query()) }}" style="
            background:#dc2626; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Active Loans table -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--green-deep);">
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrower Name</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Book Title</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrow Date</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Due Date</th>
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Days Overdue</th>
                </tr>
            </thead>
            <tbody>
            @forelse($activeLoans as $i => $loan)
                @php $isOverdue = $loan->due_date && $loan->due_date->isPast(); @endphp
                <tr style="background: {{ $i % 2 === 1 ? 'var(--green-pale)' : '#fff' }}; border-bottom:1px solid #e6f8ed;">
                    <td style="padding:10px 16px; font-size:.83rem; font-weight:700; color:var(--green-deep);">{{ $loan->borrower->full_name ?? '—' }}</td>
                    <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">{{ $loan->book->title ?? '—' }}</td>
                    <td style="padding:10px 16px; font-size:.83rem; color:var(--muted);">{{ $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y') : '—' }}</td>
                    <td style="padding:10px 16px; font-size:.83rem; color:var(--muted);">{{ $loan->due_date ? $loan->due_date->format('M d, Y') : '—' }}</td>
                    <td style="padding:10px 16px; text-align:center;">
                        @if($isOverdue)
                            <span style="
                                display:inline-block; background:#fee2e2; color:#b91c1c;
                                border-radius:99px; padding:2px 11px; font-size:.75rem; font-weight:700;
                            ">{{ $loan->due_date->diffInDays(now()) }} days</span>
                        @else
                            <span style="color:var(--muted); font-size:.83rem;">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center; padding:36px; color:var(--muted); font-style:italic; font-size:.85rem;">
                        No active loans found.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
        <div style="padding:16px 20px; border-top:1px solid var(--border);">
            {{ $activeLoans->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection