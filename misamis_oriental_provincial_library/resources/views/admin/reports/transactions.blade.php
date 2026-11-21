@extends('layouts.admin')

@section('content')
<div class="container mx-auto" style="font-family: 'DM Sans', sans-serif;">

    <!-- Page header -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 24px;">
        <div>
            <h1 style="font-family:'DM Serif Display',serif; font-size:1.6rem; font-weight:800; color: var(--green-deep); margin:0;">Transactions Report</h1>
            <p style="font-size:.85rem; color: var(--muted); margin-top:4px;">Complete list of all borrowing transactions</p>
        </div>
        <a href="{{ route('admin.reports.index') }}" style="
            display:inline-flex; align-items:center; gap:7px; font-size:.85rem; font-weight:600;
            color:var(--muted); text-decoration:none; padding:8px 14px; border-radius:10px;
            border:1.5px solid var(--border); background:#fff; transition: background .15s, border-color .15s;
        " onmouseover="this.style.background='var(--green-pale)';this.style.borderColor='var(--green-mid)'" onmouseout="this.style.background='#fff';this.style.borderColor='var(--border)'">
            <i class="fas fa-arrow-left"></i> Back to Reports
        </a>
    </div>

    <!-- Summary Cards -->
    <div style="display:flex; gap:16px; margin-bottom: 24px; flex-wrap:wrap;">
        <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
            <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Total Transactions</div>
            <div style="font-size:1.5rem; font-weight:800; color:var(--green-deep); margin-top:4px;">{{ $stats['total'] }}</div>
        </div>
        <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
            <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Borrowed</div>
            <div style="font-size:1.5rem; font-weight:800; color:#b45309; margin-top:4px;">{{ $stats['active'] }}</div>
        </div>
        <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
            <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Returned</div>
            <div style="font-size:1.5rem; font-weight:800; color:#166534; margin-top:4px;">{{ $stats['returned'] }}</div>
        </div>
    </div>

    <!-- Filter form -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:20px 24px; margin-bottom:20px; box-shadow:0 4px 20px rgba(15,76,42,.04);">
        <form method="GET" action="{{ route('admin.reports.transactions') }}" style="display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end;">

            <div style="flex:1; min-width:150px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Search Borrower</label>
                <input type="text" name="search_borrower" value="{{ request('search_borrower') }}" placeholder="Name..." style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); outline:none;">
            </div>

            <div style="flex:1; min-width:150px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Search Book</label>
                <input type="text" name="search_book" value="{{ request('search_book') }}" placeholder="Title..." style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); outline:none;">
            </div>

            <!-- ✅ Transaction Type Filter -->
            <div style="flex:1; min-width:130px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Transaction Type</label>
                <select name="type" style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); outline:none;">
                    <option value="">All Types</option>
                    <option value="borrowed_in" {{ request('type') == 'borrowed_in' ? 'selected' : '' }}>Borrowed-In</option>
                    <option value="borrowed_out" {{ request('type') == 'borrowed_out' ? 'selected' : '' }}>Borrowed-Out</option>
                </select>
            </div>

            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Day</label>
                <input type="date" name="day" value="{{ request('day') }}" style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); outline:none;">
            </div>

            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Week</label>
                <input type="week" name="week" value="{{ request('week') }}" style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); outline:none;">
            </div>

            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Status</label>
                <select name="status" style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); outline:none;">
                    <option value="">All</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Borrowed</option>
                    <option value="returned" {{ request('status') == 'returned' ? 'selected' : '' }}>Returned</option>
                </select>
            </div>

            <div style="display:flex; gap:10px; align-items:center; margin-top: 4px;">
                <button type="submit" style="background:var(--green-mid); color:#fff; border:none; border-radius:10px; padding:10px 20px; font-size:.85rem; font-weight:700; cursor:pointer;">
                    <i class="fas fa-filter"></i> Filter
                </button>
                <a href="{{ route('admin.reports.transactions') }}" style="font-size:.85rem; font-weight:600; color:var(--muted); text-decoration:none; padding:10px 8px;">Reset</a>
            </div>
        </form>
    </div>

    <!-- Export buttons -->
    <div style="display:flex; gap:10px; margin-bottom:20px;">
        <a href="{{ route('admin.reports.transactions.excel', request()->query()) }}" style="background:#166534; color:#fff; text-decoration:none; padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700; display:inline-flex; align-items:center; gap:7px;">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.transactions.pdf', request()->query()) }}" style="background:#dc2626; color:#fff; text-decoration:none; padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700; display:inline-flex; align-items:center; gap:7px;">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Table -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow:0 4px 24px rgba(15,76,42,.05);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--green-deep);">
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">ID</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrower</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Book Title</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Barcode</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Type</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Date</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Due</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Returned</th>
                    <th style="padding:14px 18px; text-align:center; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Status</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Confirmed By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transactions as $index => $t)
                    <tr style="background: {{ $index % 2 === 1 ? 'var(--green-pale)' : '#fff' }}; border-bottom:1px solid #e6f8ed;">
                        <td style="padding:14px 18px; font-size:.82rem; font-family:monospace; color:var(--muted);">{{ $t->id }}</td>
                        <td style="padding:14px 18px; font-size:.85rem; font-weight:700; color:var(--green-deep);">{{ $t->borrower->first_name ?? '' }} {{ $t->borrower->last_name ?? '' }}</td>
                        <td style="padding:14px 18px; font-size:.85rem; color:var(--charcoal);">{{ $t->book->title ?? '—' }}</td>
                        <td style="padding:14px 18px; font-size:.82rem; font-family:monospace; color:var(--muted);">{{ $t->copy->barcode ?? '—' }}</td>
                        
                        {{-- ✅ Transaction Type Cell --}}
                        <td style="padding:14px 18px;">
                            @if($t->type === 'borrowed_in')
                                <span style="display:inline-flex; align-items:center; gap:5px; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700;">
                                    <i class="fas fa-building-columns" style="font-size:.6rem;"></i> Borrowed-In
                                </span>
                            @elseif($t->type === 'borrowed_out')
                                <span style="display:inline-flex; align-items:center; gap:5px; background:#fffbeb; color:#92400e; border:1px solid #fde68a; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700;">
                                    <i class="fas fa-home" style="font-size:.6rem;"></i> Borrowed-Out
                                </span>
                            @else
                                <span style="color:var(--muted); font-size:.82rem;">—</span>
                            @endif
                        </td>

                        <td style="padding:14px 18px; font-size:.82rem; color:var(--charcoal);">{{ $t->created_at->format('M d, Y') }}</td>
                        <td style="padding:14px 18px; font-size:.82rem; color:var(--charcoal);">{{ $t->due_date ? $t->due_date->format('M d, Y') : '—' }}</td>
                        <td style="padding:14px 18px; font-size:.82rem; color:var(--charcoal);">{{ $t->returned_at ? $t->returned_at->format('M d, Y') : '—' }}</td>
                        <td style="padding:14px 18px; text-align:center;">
                            @if($t->returned_at)
                                <span style="background:#dcfce7; color:#166534; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700;">Returned</span>
                            @else
                                <span style="background:#fef3c7; color:#92400e; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700;">Borrowed</span>
                            @endif
                        </td>
                        <td style="padding:14px 18px; font-size:.82rem; color:var(--charcoal);">{{ $t->processedBy->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" style="text-align:center; padding:60px; color:var(--muted); font-style:italic;">No transactions found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="padding:16px 24px; border-top:1px solid var(--border); background:#fafdfb;">
            {{ $transactions->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection