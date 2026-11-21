@extends('layouts.admin')

@section('content')
<div class="container mx-auto" style="font-family: 'DM Sans', sans-serif;">

    @php
        $totalTitles  = $books->total();
        $totalCopies  = $books->sum('total_copies');
        $available    = $books->sum('available_copies');
        $borrowed     = $books->sum('borrowed_copies');
        $lostDamaged  = $books->sum('lost_damaged_copies');

        // ✅ KINI ANG MU-GENERATE SA FILTER TEXT SA SCREEN
        $filterArray = [];
        if (request('category')) {
            $categoryName = $categories->firstWhere('id', request('category'))->name ?? 'Unknown';
            $filterArray[] = 'Category: ' . $categoryName;
        }
        if (request('report_date')) {
            $date = \Carbon\Carbon::parse(request('report_date'));
            $filterType = request('filter_type', 'day');
            
            if ($filterType === 'day') {
                $filterArray[] = 'Date: ' . $date->format('F d, Y');
            } elseif ($filterType === 'weekly') {
                $start = $date->copy()->startOfWeek();
                $end = $date->copy()->endOfWeek();
                $filterArray[] = 'Week of ' . $start->format('M d, Y') . ' to ' . $end->format('M d, Y');
            } elseif ($filterType === 'month') {
                $filterArray[] = 'Month of ' . $date->format('F Y');
            } elseif ($filterType === 'year') {
                $filterArray[] = 'Year: ' . $date->format('Y');
            }
        } elseif (request('year')) {
            $filterArray[] = 'Year: ' . request('year');
        }
        $activeFilterText = count($filterArray) > 0 ? implode(' | ', $filterArray) : null;
    @endphp

    <!-- Page header -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 20px;">
        <div>
            <h1 style="font-size:1.35rem; font-weight:800; color: var(--green-deep); margin:0;">Inventory</h1>
            <p style="font-size:.85rem; color: var(--muted); margin-top:2px;">Copy counts and stock status for every title</p>
        </div>
    </div>

    <!-- ✅ ACTIVE FILTERS BANNER -->
    @if($activeFilterText)
        <div style="background:var(--green-pale); border:1px solid var(--green-mid); border-radius:12px; padding:12px 18px; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
            <i class="fas fa-filter" style="color:var(--green-mid); font-size:1rem;"></i>
            <span style="font-size:.88rem; color:var(--green-deep); font-weight:600;">
                Showing results for: <strong>{{ $activeFilterText }}</strong>
            </span>
            <a href="{{ route('admin.reports.inventory') }}" style="margin-left:auto; font-size:.8rem; color:#dc2626; text-decoration:none; font-weight:600;">Clear Filters</a>
        </div>
    @endif

    <!-- Stat cards -->
    <div style="display:flex; gap:14px; margin-bottom: 20px; flex-wrap:wrap;">
        <div style="flex:1; min-width:130px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Total Titles</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">{{ $totalTitles }}</div>
        </div>
        <div style="flex:1; min-width:130px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Total Copies</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">{{ $totalCopies }}</div>
        </div>
        <div style="flex:1; min-width:130px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Available</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-mid); margin-top:3px;">{{ $available }}</div>
        </div>
        <div style="flex:1; min-width:130px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Borrowed</div>
            <div style="font-size:1.25rem; font-weight:800; color:#92400e; margin-top:3px;">{{ $borrowed }}</div>
        </div>
        <div style="flex:1; min-width:130px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Lost/Damaged</div>
            <div style="font-size:1.25rem; font-weight:800; color:#b91c1c; margin-top:3px;">{{ $lostDamaged }}</div>
        </div>
    </div>

    <!-- Filter form -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:18px 20px; margin-bottom: 18px; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
        <form method="GET" action="{{ route('admin.reports.inventory') }}" style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;">
            
            <!-- Category -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Category</label>
                <select name="category" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none; appearance:none; cursor:pointer; min-width:150px;
                    background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Type (Day/Week/Month/Year) -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Filter By Date</label>
                <select name="filter_type" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none; appearance:none; cursor:pointer; min-width:130px;
                    background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="day" {{ request('filter_type') == 'day' ? 'selected' : '' }}>Specific Day</option>
                    <option value="weekly" {{ request('filter_type') == 'weekly' ? 'selected' : '' }}>Weekly</option>
                    <option value="month" {{ request('filter_type') == 'month' ? 'selected' : '' }}>Monthly</option>
                    <option value="year" {{ request('filter_type') == 'year' ? 'selected' : '' }}>Yearly</option>
                </select>
            </div>

            <!-- Date Input -->
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Pick Date</label>
                <input type="date" name="report_date" value="{{ request('report_date') }}" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none; cursor:pointer;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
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
                <a href="{{ route('admin.reports.inventory') }}" style="
                    font-size:.83rem; font-weight:600; color:var(--muted); text-decoration:none;
                    padding:9px 6px;
                " onmouseover="this.style.color='var(--green-deep)'" onmouseout="this.style.color='var(--muted)'">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- ✅ EXPORT BUTTONS -->
    <div style="display:flex; gap:10px; margin-bottom: 18px;">
        <a href="{{ route('admin.reports.inventory.excel', request()->query()) }}" style="
            background:var(--green-mid); color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='var(--green-deep)'" onmouseout="this.style.background='var(--green-mid)'">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.inventory.pdf', request()->query()) }}" style="
            background:#dc2626; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Inventory table -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--green-deep);">
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Title</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Author</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">ISBN</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Category</th>
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Total Copies</th>
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Available</th>
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrowed</th>
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Lost/Damaged</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $i => $book)
                <tr style="background: {{ $i % 2 === 1 ? 'var(--green-pale)' : '#fff' }}; border-bottom:1px solid #e6f8ed;">
                    <td style="padding:10px 16px; font-size:.83rem; font-weight:700; color:var(--green-deep);">{{ $book->title }}</td>
                    <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">{{ $book->author }}</td>
                    <td style="padding:10px 16px; font-size:.78rem; font-family:'DM Mono','Courier New',monospace; color:var(--muted);">{{ $book->isbn ?? '—' }}</td>
                    <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">{{ $book->category->name ?? '—' }}</td>
                    <td style="padding:10px 16px; text-align:center;">
                        <span style="display:inline-block; background:var(--green-pale); color:var(--muted); border-radius:6px; padding:2px 9px; font-size:.78rem; font-weight:700;">{{ $book->total_copies }}</span>
                    </td>
                    <td style="padding:10px 16px; text-align:center;">
                        <span style="
                            display:inline-block; border-radius:6px; padding:2px 9px; font-size:.78rem; font-weight:700;
                            {{ $book->available_copies == 0 ? 'background:#fee2e2; color:#b91c1c;' : 'background:var(--green-light); color:var(--green-mid);' }}
                        ">{{ $book->available_copies }}</span>
                    </td>
                    <td style="padding:10px 16px; text-align:center;">
                        <span style="display:inline-block; background:#fef3c7; color:#92400e; border-radius:6px; padding:2px 9px; font-size:.78rem; font-weight:700;">{{ $book->borrowed_copies ?? 0 }}</span>
                    </td>
                    <td style="padding:10px 16px; text-align:center;">
                        <span style="display:inline-block; background:#fee2e2; color:#b91c1c; border-radius:6px; padding:2px 9px; font-size:.78rem; font-weight:700;">{{ $book->lost_damaged_copies ?? 0 }}</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding:36px; color:var(--muted); font-style:italic; font-size:.85rem;">
                        No books found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div style="padding:16px 20px; border-top:1px solid var(--border);">
            {{ $books->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection