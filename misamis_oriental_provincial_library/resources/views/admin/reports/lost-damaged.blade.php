@extends('layouts.admin')

@section('content')
<div class="container mx-auto" style="font-family: 'DM Sans', sans-serif;">

    <!-- Page header -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 20px;">
        <div>
            <h1 style="font-size:1.35rem; font-weight:800; color: var(--green-deep); margin:0;">Lost &amp; Damaged Books</h1>
            <p style="font-size:.85rem; color: var(--muted); margin-top:2px;">Books reported lost or damaged across the library</p>
        </div>
    </div>

    <!-- Stat cards -->
    <div style="display:flex; gap:14px; margin-bottom: 20px; flex-wrap:wrap;">
        <div style="flex:1; min-width:150px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Records Shown</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">{{ $lostDamagedBooks->total() }}</div>
        </div>
        <div style="flex:1; min-width:150px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">On This Page</div>
            <div style="font-size:1.25rem; font-weight:800; color:var(--green-deep); margin-top:3px;">{{ $lostDamagedBooks->count() }}</div>
        </div>
        @if($lostDamagedBooks->currentPage() === 1 && $lostDamagedBooks->isNotEmpty())
        <div style="flex:2; min-width:220px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 18px;">
            <div style="font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">⚠️ Latest Report</div>
            <div style="font-size:1rem; font-weight:800; color:var(--green-deep); margin-top:3px; line-height:1.3;">{{ $lostDamagedBooks->first()->book->title ?? '—' }}</div>
        </div>
        @endif
    </div>
    <p style="font-size:.72rem; color:var(--muted); margin:-12px 0 18px;">
        <i class="fas fa-circle-info" style="margin-right:4px;"></i>
        "On This Page" reflects only the rows currently shown for the selected filters.
    </p>

    <!-- Filter form -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:18px 20px; margin-bottom: 18px; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
        <form method="GET" action="{{ route('admin.reports.lost-damaged') }}" style="display:flex; flex-wrap:wrap; gap:16px; align-items:flex-end;">
            
            {{-- Type filter (Damaged / Lost) --}}
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Type</label>
                <select name="type" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 30px 8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none; appearance:none; cursor:pointer;
                    background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="">All Types</option>
                    <option value="damaged" {{ request('type') == 'damaged' ? 'selected' : '' }}>Damaged</option>
                    <option value="lost" {{ request('type') == 'lost' ? 'selected' : '' }}>Lost</option>
                </select>
            </div>

            {{-- Day Filter --}}
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Day</label>
                <input type="date" name="day" value="{{ request('day') }}" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            {{-- ✅ Week Filter --}}
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Week</label>
                <input type="week" name="week" value="{{ request('week') }}" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            {{-- Month Filter --}}
            <div>
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Month</label>
                <input type="month" name="month" value="{{ request('month') }}" style="
                    border:1.5px solid var(--border); border-radius:10px;
                    padding:8px 12px; font-size:.85rem; color:var(--charcoal);
                    background:var(--green-pale); font-family:'DM Sans', sans-serif;
                    outline:none;
                " onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'" onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            {{-- Year Filter --}}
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

            {{-- Buttons --}}
            <div style="display:flex; gap:10px; align-items:center;">
                <button type="submit" style="
                    background:var(--green-mid); color:#fff; border:none;
                    border-radius:10px; padding:9px 18px; font-size:.85rem; font-weight:700;
                    cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:6px;
                " onmouseover="this.style.background='var(--green-deep)'" onmouseout="this.style.background='var(--green-mid)'">
                    <i class="fas fa-filter" style="font-size:.75rem;"></i> Filter
                </button>
                <a href="{{ route('admin.reports.lost-damaged') }}" style="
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
        <a href="{{ route('admin.reports.lost-damaged.excel', request()->query()) }}" style="
            background:var(--green-mid); color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='var(--green-deep)'" onmouseout="this.style.background='var(--green-mid)'">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.lost-damaged.pdf', request()->query()) }}" style="
            background:#dc2626; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Lost/Damaged table -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow: 0 4px 16px rgba(15,76,42,.05);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--green-deep);">
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Book Title</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">ISBN</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrower</th>
                    {{-- ✅ Guarantor column --}}
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Guarantor</th>
                    <th style="padding:11px 16px; text-align:center; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Status</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Reason</th>
                    <th style="padding:11px 16px; text-align:left; font-size:.68rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Reported Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lostDamagedBooks as $index => $item)
                    <tr style="background: {{ $index % 2 === 1 ? 'var(--green-pale)' : '#fff' }}; border-bottom:1px solid #e6f8ed;">
                        <td style="padding:10px 16px; font-size:.83rem; font-weight:700; color:var(--green-deep);">{{ $item->book->title ?? '—' }}</td>
                        <td style="padding:10px 16px; font-size:.82rem; color:var(--muted); font-family:monospace;">{{ $item->book->isbn ?? '—' }}</td>
                        <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">
                            @if($item->borrower_name)
                                <span style="display:inline-flex; align-items:center; gap:6px;">
                                    <span style="width:22px;height:22px;border-radius:50%;background:#dcfce7;color:#0f4c2a;display:inline-flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;flex-shrink:0;">
                                        {{ strtoupper(substr($item->borrower_name, 0, 1)) }}
                                    </span>
                                    <span style="font-weight:600;">{{ $item->borrower_name }}</span>
                                </span>
                            @else
                                <span style="color:var(--muted);">—</span>
                            @endif
                        </td>
                        {{-- ✅ Guarantor cell --}}
                        <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">
                            @if($item->guarantor_name)
                                <span style="display:inline-flex; align-items:center; gap:6px;">
                                    <span style="width:22px;height:22px;border-radius:50%;background:#dbeafe;color:#2563eb;display:inline-flex;align-items:center;justify-content:center;font-size:.7rem;font-weight:700;flex-shrink:0;">
                                        {{ strtoupper(substr($item->guarantor_name, 0, 1)) }}
                                    </span>
                                    <span style="font-weight:600;">{{ $item->guarantor_name }}</span>
                                </span>
                            @else
                                <span style="color:var(--muted);">—</span>
                            @endif
                        </td>
                        <td style="padding:10px 16px; text-align:center;">
                            <span style="
                                display:inline-block; border-radius:6px; padding:2px 12px;
                                font-size:.8rem; font-weight:700;
                                {{ ($item->report_type ?? '') === 'lost'
                                    ? 'background:#fee2e2; color:#ef4444;'
                                    : 'background:#fef3c7; color:#92400e;' }}
                            ">{{ ucfirst($item->report_type ?? 'damaged') }}</span>
                        </td>
                        <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">{{ $item->reason ?? '—' }}</td>
                        <td style="padding:10px 16px; font-size:.83rem; color:var(--charcoal);">{{ $item->created_at ? $item->created_at->format('M d, Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center; padding:36px; color:var(--muted); font-style:italic; font-size:.85rem;">
                            No lost or damaged records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div style="padding:16px 20px; border-top:1px solid var(--border);">
            {{ $lostDamagedBooks->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection