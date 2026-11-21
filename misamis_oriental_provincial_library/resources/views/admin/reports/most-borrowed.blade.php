@extends('layouts.admin')

@section('content')
<div class="container mx-auto" style="font-family: 'DM Sans', sans-serif;">

    <!-- Page header -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 20px;">
        <div>
            <h1 style="font-size:1.35rem; font-weight:800; color: var(--green-deep); margin:0;">Most Borrowed Books</h1>
            <p style="font-size:.85rem; color: var(--muted); margin-top:2px;">Ranked by total times borrowed</p>
        </div>
    </div>

    <!-- Stat cards -->
    <div style="display:flex; gap:14px; margin-bottom: 20px; flex-wrap:wrap;">
        <div style="flex:1; min-width:150px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Titles Shown</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">{{ $mostBorrowedPaginated->total() }}</div>
        </div>
        <div style="flex:1; min-width:150px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Borrows on This Page</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">{{ $mostBorrowedPaginated->sum('borrow_count') }}</div>
        </div>
        @if($mostBorrowedPaginated->currentPage() === 1 && $mostBorrowedPaginated->isNotEmpty())
        <div style="flex:2; min-width:220px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">🏆 Top Title</div>
            <div style="font-size:1rem; font-weight:800; color:var(--green-deep); margin-top:3px; line-height:1.3;">{{ $mostBorrowedPaginated->first()->book->title ?? '—' }}</div>
        </div>
        @endif
    </div>
    <p style="font-size:.72rem; color:var(--muted); margin:-12px 0 18px;">
        <i class="fas fa-circle-info" style="margin-right:4px;"></i>
        "Borrows on This Page" reflects only the rows currently shown — switch to a higher Limit below to see more per page.
    </p>

    <!-- Filter form -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:18px 20px; margin-bottom: 18px; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
        <form method="GET" action="{{ route('admin.reports.most-borrowed') }}" style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;">
            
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

            <!-- ✅ Week Filter (GIDUGANG NA!) -->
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

            <!-- ✅ Limit Filter -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Limit</label>
                <select name="limit" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none; appearance:none; cursor:pointer;
                    background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="10" {{ request('limit') == 10 ? 'selected' : '' }}>Top 10</option>
                    <option value="20" {{ request('limit') == 20 ? 'selected' : '' }}>Top 20</option>
                    <option value="50" {{ request('limit') == 50 ? 'selected' : '' }}>Top 50</option>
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
                <a href="{{ route('admin.reports.most-borrowed') }}" style="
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
        <a href="{{ route('admin.reports.most-borrowed.excel', request()->query()) }}" style="
            background:var(--green-mid); color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='var(--green-deep)'" onmouseout="this.style.background='var(--green-mid)'">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.most-borrowed.pdf', request()->query()) }}" style="
            background:#dc2626; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Most Borrowed table -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--green-deep);">
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light); width:8%;">Rank</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Title</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Author</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Category</th>
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Times Borrowed</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mostBorrowedPaginated as $index => $book)
                    @php $rank = $mostBorrowedPaginated->firstItem() + $index; @endphp
                    <tr style="background: {{ $index % 2 === 1 ? 'var(--green-pale)' : '#fff' }}; border-bottom:1px solid #e6f8ed;">
                        <td style="padding:10px 16px; text-align:center;">
                            <span style="
                                display:inline-flex; align-items:center; justify-content:center;
                                width:24px; height:24px; border-radius:50%; font-weight:800; font-size:.78rem;
                                {{ $rank === 1
                                    ? 'background:#fde68a; color:#92400e;'
                                    : ($rank === 2
                                        ? 'background:#e5e7eb; color:#4b5563;'
                                        : ($rank === 3
                                            ? 'background:#fdba8c; color:#9a3412;'
                                            : 'background:var(--green-light); color:var(--green-mid);')) }}
                            ">{{ $rank }}</span>
                        </td>
                        <td style="padding:10px 16px; font-size:.83rem; font-weight:700; color:var(--green-deep);">{{ $book->book->title ?? '—' }}</td>
                        <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">{{ $book->book->author ?? '—' }}</td>
                        <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">{{ $book->book->category->name ?? '—' }}</td>
                        <td style="padding:10px 16px; text-align:center;">
                            <span style="display:inline-block; background:var(--green-light); color:var(--green-mid); border-radius:6px; padding:2px 10px; font-size:.8rem; font-weight:700;">{{ $book->borrow_count }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align:center; padding:36px; color:var(--muted); font-style:italic; font-size:.85rem;">
                            No data found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="padding:16px 20px; border-top:1px solid var(--border);">
            {{ $mostBorrowedPaginated->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection