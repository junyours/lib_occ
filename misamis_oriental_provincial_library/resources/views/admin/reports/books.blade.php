@extends('layouts.admin')

@section('content')
<div class="container mx-auto" style="font-family: 'DM Sans', sans-serif;">

    <!-- Page header -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 24px;">
        <div>
            <h1 style="font-family:'DM Serif Display',serif; font-size:1.6rem; font-weight:800; color: var(--green-deep); margin:0;">Book List Report</h1>
            <p style="font-size:.85rem; color: var(--muted); margin-top:4px;">Complete list of books added to the library</p>
        </div>
        <a href="{{ route('admin.reports.index') }}" style="
            display:inline-flex; align-items:center; gap:7px; font-size:.85rem; font-weight:600;
            color:var(--muted); text-decoration:none; padding:8px 14px; border-radius:10px;
            border:1.5px solid var(--border); background:#fff; transition: background .15s, border-color .15s;
        " onmouseover="this.style.background='var(--green-pale)';this.style.borderColor='var(--green-mid)'" onmouseout="this.style.background='#fff';this.style.borderColor='var(--border)'">
            <i class="fas fa-arrow-left"></i> Back to Reports
        </a>
    </div>

    <!-- Filter form -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:20px 24px; margin-bottom:20px; box-shadow:0 4px 20px rgba(15,76,42,.04);">
        <form method="GET" action="{{ route('admin.reports.books.list') }}" style="display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end;">

            <!-- Day -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Day</label>
                <input type="date" name="day" value="{{ request('day') }}"
                    style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; transition: border .15s, background .15s;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- ✅ Week Filter -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Week</label>
                <input type="week" name="week" value="{{ request('week') }}"
                    style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; transition: border .15s, background .15s;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- Month -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Month</label>
                <input type="month" name="month" value="{{ request('month') }}"
                    style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; transition: border .15s, background .15s;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- Year -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Year</label>
                <select name="year" style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 30px 9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; appearance:none; cursor:pointer; transition: border .15s, background .15s;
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

            <!-- Buttons -->
            <div style="display:flex; gap:10px; align-items:center; margin-top: 4px;">
                <button type="submit" style="
                    background:var(--green-mid); color:#fff; border:none;
                    border-radius:10px; padding:10px 20px; font-size:.85rem; font-weight:700;
                    cursor:pointer; transition:background .15s, box-shadow .15s; display:inline-flex; align-items:center; gap:6px;
                " onmouseover="this.style.background='var(--green-deep)';this.style.boxShadow='0 4px 12px rgba(15,76,42,.2)'" onmouseout="this.style.background='var(--green-mid)';this.style.boxShadow='none'">
                    <i class="fas fa-filter" style="font-size:.75rem;"></i> Filter
                </button>
                <a href="{{ route('admin.reports.books.list') }}" style="
                    font-size:.85rem; font-weight:600; color:var(--muted); text-decoration:none; padding:10px 8px; transition: color .15s;
                " onmouseover="this.style.color='var(--green-deep)'" onmouseout="this.style.color='var(--muted)'">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Export buttons -->
    <div style="display:flex; gap:10px; margin-bottom:20px;">
        <a href="{{ route('admin.reports.books.list.excel', request()->query()) }}" style="
            background:#166534; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#14532d'" onmouseout="this.style.background='#166534'">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.books.list.pdf', request()->query()) }}" style="
            background:#dc2626; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Table -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow:0 4px 24px rgba(15,76,42,.05);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--green-deep);">
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Title</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Author</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">ISBN</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Category</th>
                    <th style="padding:14px 18px; text-align:center; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Copies</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Added Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $index => $book)
                    <tr style="background: {{ $index % 2 === 1 ? 'var(--green-pale)' : '#fff' }}; border-bottom:1px solid #e6f8ed; transition:background .15s;"
                        onmouseover="this.style.background='rgba(220,252,231,0.6)'"
                        onmouseout="this.style.background='{{ $index % 2 === 1 ? 'var(--green-pale)' : '#fff' }}'">
                        
                        <td style="padding:14px 18px; font-size:.85rem; font-weight:700; color:var(--green-deep);">{{ $book->title }}</td>
                        <td style="padding:14px 18px; font-size:.85rem; color:var(--charcoal);">{{ $book->author }}</td>
                        <td style="padding:14px 18px; font-size:.82rem; color:var(--muted); font-family:monospace;">{{ $book->isbn ?? '—' }}</td>
                        <td style="padding:14px 18px; font-size:.85rem; color:var(--charcoal);">{{ $book->category->name ?? '—' }}</td>
                        <td style="padding:14px 18px; text-align:center;">
                            <span style="display:inline-block; background:var(--green-light); color:var(--green-mid); border-radius:6px; padding:2px 10px; font-size:.8rem; font-weight:700;">
                                {{ $book->available_copies }} / {{ $book->total_copies }}
                            </span>
                        </td>
                        <td style="padding:14px 18px; font-size:.83rem; color:var(--muted);">{{ $book->created_at ? $book->created_at->format('M d, Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:60px 20px;">
                            <div style="width:64px; height:64px; border-radius:50%; background:var(--green-pale); display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
                                <i class="fas fa-book" style="color:var(--green-mid); font-size:1.5rem;"></i>
                            </div>
                            <h3 style="font-size:1rem; font-weight:700; color:var(--charcoal); margin:0 0 4px;">No books found</h3>
                            <p style="font-size:.85rem; color:var(--muted); margin:0;">Try adjusting your filters to see more results.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Pagination -->
        <div style="padding:16px 24px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; background:#fafdfb;">
            <p style="font-size:.8rem; color:var(--muted); margin:0;">
                Showing <strong>{{ $books->firstItem() ?? 0 }}</strong>–<strong>{{ $books->lastItem() ?? 0 }}</strong>
                of <strong>{{ $books->total() }}</strong> books
            </p>
            {{ $books->appends(request()->query())->links() }}
        </div>
    </div>

</div>
@endsection