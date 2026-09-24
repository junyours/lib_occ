@extends('layouts.admin')

@section('content')
<div class="container mx-auto" style="font-family: 'DM Sans', sans-serif;">

    <!-- Page header -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 20px;">
        <div>
            <h1 style="font-size:1.35rem; font-weight:800; color: var(--green-deep); margin:0;">List of Borrowed Books</h1>
            <p style="font-size:.85rem; color: var(--muted); margin-top:2px;">Complete borrowing transaction history</p>
        </div>
    </div>

    <!-- Stat cards -->
    <div style="display:flex; gap:14px; margin-bottom: 20px; flex-wrap:wrap;">
        <div style="flex:1; min-width:140px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Total Records</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">{{ $borrowings->total() }}</div>
        </div>
        <div style="flex:1; min-width:140px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Active Borrows</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">
                {{ $borrowings->getCollection()->whereNull('returned_at')->count() }}
            </div>
        </div>
        <div style="flex:1; min-width:140px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Returned</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">
                {{ $borrowings->getCollection()->whereNotNull('returned_at')->count() }}
            </div>
        </div>
        <div style="flex:1; min-width:140px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">This Page</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">{{ $borrowings->count() }}</div>
        </div>
    </div>

    <!-- Filter form -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:18px 20px; margin-bottom:18px; box-shadow:0 4px 16px rgba(15,76,42,.05);">
        <form method="GET" action="{{ route('admin.reports.borrowed-list') }}" style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;">

            <!-- Day -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Day</label>
                <input type="date" name="day" value="{{ request('day') }}"
                    style="border:1.5px solid var(--border); border-radius:10px; padding:8px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- Month -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Month</label>
                <input type="month" name="month" value="{{ request('month') }}"
                    style="border:1.5px solid var(--border); border-radius:10px; padding:8px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- Year -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Year</label>
                <select name="year" style="border:1.5px solid var(--border); border-radius:10px; padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; appearance:none; cursor:pointer;
                    background-image:url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="">All Years</option>
                    @for($i = date('Y'); $i >= 2000; $i--)
                        <option value="{{ $i }}" {{ request('year') == $i ? 'selected' : '' }}>{{ $i }}</option>
                    @endfor
                </select>
            </div>

            <!-- Status -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Status</label>
                <select name="status" style="border:1.5px solid var(--border); border-radius:10px; padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; appearance:none; cursor:pointer;
                    background-image:url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="">All Status</option>
                    <option value="borrowed" {{ request('status') == 'borrowed' ? 'selected' : '' }}>Borrowed</option>
                    <option value="returned" {{ request('status') == 'returned' ? 'selected' : '' }}>Returned</option>
                </select>
            </div>

            <!-- Loan Type -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Transaction Type</label>
                <select name="type" style="border:1.5px solid var(--border); border-radius:10px; padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; appearance:none; cursor:pointer;
                    background-image:url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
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
                <a href="{{ route('admin.reports.borrowed-list') }}" style="
                    font-size:.83rem; font-weight:600; color:var(--muted); text-decoration:none; padding:9px 6px;
                " onmouseover="this.style.color='var(--green-deep)'" onmouseout="this.style.color='var(--muted)'">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Export buttons -->
    <div style="display:flex; gap:10px; margin-bottom:18px;">
        <a href="{{ route('admin.reports.borrowed-list.excel', request()->query()) }}" style="
            background:var(--green-mid); color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='var(--green-deep)'" onmouseout="this.style.background='var(--green-mid)'">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.borrowed-list.pdf', request()->query()) }}" style="
            background:#dc2626; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Table -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow:0 4px 16px rgba(15,76,42,.05);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--green-deep);">
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">#</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrower</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Book Title</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Loan Type</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrowed Date</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Due Date</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Returned Date</th>
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($borrowings as $index => $borrow)
                    @php
                        $rowNum    = $borrowings->firstItem() + $index;
                        $isEven    = $index % 2 === 1;
                        $returned  = !is_null($borrow->returned_at);
                        $isOverdue = !$returned && $borrow->due_date && \Carbon\Carbon::parse($borrow->due_date)->isPast();
                        $loanType  = $borrow->type ?? null;
                    @endphp
                    <tr style="background: {{ $isEven ? 'var(--green-pale)' : '#fff' }}; border-bottom:1px solid #e6f8ed; transition:background .1s;"
                        onmouseover="this.style.background='var(--green-light)'"
                        onmouseout="this.style.background='{{ $isEven ? 'var(--green-pale)' : '#fff' }}'">

                        <!-- Row number -->
                        <td style="padding:11px 16px; font-size:.78rem; color:var(--muted); font-weight:600;">{{ $rowNum }}</td>

                        <!-- Borrower -->
                        <td style="padding:11px 16px;">
                            <div style="font-size:.84rem; font-weight:700; color:var(--charcoal);">{{ $borrow->borrower_name }}</div>
                        </td>

                        <!-- Book title -->
                        <td style="padding:11px 16px; font-size:.84rem; font-weight:600; color:var(--green-deep); max-width:220px;">
                            <div style="white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $borrow->book->title ?? '—' }}</div>
                            @if($borrow->book->author ?? false)
                                <div style="font-size:.72rem; color:var(--muted); margin-top:1px;">{{ $borrow->book->author }}</div>
                            @endif
                        </td>

                        <!-- Loan type -->
                        <td style="padding:11px 16px;">
                            @if($loanType === 'borrowed_out')
                                <span style="display:inline-flex; align-items:center; gap:4px; background:#fffbeb; color:#92400e; border:1px solid #fde68a; border-radius:99px; padding:3px 10px; font-size:.7rem; font-weight:700;">
                                    <i class="fas fa-home" style="font-size:.6rem;"></i> Home Use
                                </span>
                            @elseif($loanType === 'borrowed_in')
                                <span style="display:inline-flex; align-items:center; gap:4px; background:var(--green-light); color:var(--green-mid); border:1px solid var(--border); border-radius:99px; padding:3px 10px; font-size:.7rem; font-weight:700;">
                                    <i class="fas fa-building-columns" style="font-size:.6rem;"></i> Library Use
                                </span>
                            @else
                                <span style="color:var(--muted); font-size:.78rem;">—</span>
                            @endif
                        </td>

                        <!-- Borrowed date -->
                        <td style="padding:11px 16px; font-size:.82rem; color:var(--charcoal);">
                            {{ $borrow->borrowed_at ? \Carbon\Carbon::parse($borrow->borrowed_at)->format('M d, Y') : '—' }}
                            @if($borrow->borrowed_at)
                                <div style="font-size:.7rem; color:var(--muted);">{{ \Carbon\Carbon::parse($borrow->borrowed_at)->format('h:i A') }}</div>
                            @endif
                        </td>

                        <!-- Due date -->
                        <td style="padding:11px 16px; font-size:.82rem;">
                            @if($borrow->due_date)
                                <span style="color: {{ $isOverdue ? '#dc2626' : 'var(--charcoal)' }}; font-weight: {{ $isOverdue ? '700' : '400' }};">
                                    {{ \Carbon\Carbon::parse($borrow->due_date)->format('M d, Y') }}
                                </span>
                                @if($isOverdue)
                                    <div style="font-size:.68rem; color:#dc2626; font-weight:700;">
                                        <i class="fas fa-exclamation-circle" style="margin-right:2px;"></i>
                                        {{ \Carbon\Carbon::parse($borrow->due_date)->diffForHumans() }}
                                    </div>
                                @endif
                            @else
                                <span style="color:var(--muted); font-size:.78rem;">—</span>
                            @endif
                        </td>

                        <!-- Returned date -->
                        <td style="padding:11px 16px; font-size:.82rem; color:var(--charcoal);">
                            @if($borrow->returned_at)
                                {{ \Carbon\Carbon::parse($borrow->returned_at)->format('M d, Y') }}
                                <div style="font-size:.7rem; color:var(--muted);">{{ \Carbon\Carbon::parse($borrow->returned_at)->format('h:i A') }}</div>
                            @else
                                <span style="color:var(--muted); font-size:.78rem;">—</span>
                            @endif
                        </td>

                        <!-- Status -->
                        <td style="padding:11px 16px; text-align:center;">
                            @if($returned)
                                <span style="display:inline-flex; align-items:center; gap:4px; background:var(--green-light); color:var(--green-mid); border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700; border:1px solid var(--border);">
                                    <i class="fas fa-check-circle" style="font-size:.65rem;"></i> Returned
                                </span>
                            @elseif($isOverdue)
                                <span style="display:inline-flex; align-items:center; gap:4px; background:#fee2e2; color:#dc2626; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700; border:1px solid #fecaca;">
                                    <i class="fas fa-clock" style="font-size:.65rem;"></i> Overdue
                                </span>
                            @else
                                <span style="display:inline-flex; align-items:center; gap:4px; background:#fef9c3; color:#854d0e; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700; border:1px solid #fde68a;">
                                    <i class="fas fa-book-open" style="font-size:.65rem;"></i> Borrowed
                                </span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:48px 20px;">
                            <div style="width:52px; height:52px; border-radius:14px; background:var(--green-pale); display:flex; align-items:center; justify-content:center; margin:0 auto 12px;">
                                <i class="fas fa-book-open" style="color:var(--border); font-size:1.3rem;"></i>
                            </div>
                            <p style="font-size:.88rem; font-weight:700; color:var(--charcoal);">No records found</p>
                            <p style="font-size:.76rem; color:var(--muted); margin-top:4px;">Try adjusting your filters</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Pagination -->
        <div style="padding:14px 20px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
            <p style="font-size:.78rem; color:var(--muted);">
                Showing <strong>{{ $borrowings->firstItem() ?? 0 }}</strong>–<strong>{{ $borrowings->lastItem() ?? 0 }}</strong>
                of <strong>{{ $borrowings->total() }}</strong> records
            </p>
            {{ $borrowings->appends(request()->query())->links() }}
        </div>
    </div>

</div>
@endsection