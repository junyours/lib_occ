@extends('layouts.admin')

@section('content')

<style>
    .stat-card {
        background: var(--cream);
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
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
    .stat-card.c-green::before  { background: var(--green-mid); }
    .stat-card.c-amber::before  { background: #f59e0b; }
    .stat-card.c-red::before    { background: #ef4444; }
    .stat-card.c-purple::before { background: #8b5cf6; }
    .stat-card.c-orange::before { background: #f97316; }
    .stat-card.c-gray::before   { background: #6b7280; }
    .stat-card.c-teal::before   { background: #14b8a6; }

    .stat-content {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        width: 100%;
        gap: 10px;
    }

    .stat-icon {
        width: 46px; height: 46px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem; flex-shrink: 0;
        border: 1px solid var(--border);
    }

    .section-label {
        font-size: 0.7rem; font-weight: 700;
        letter-spacing: 0.08em; text-transform: uppercase;
        color: var(--muted); margin-bottom: 12px;
    }

    .card-wrap {
        background: var(--cream);
        border: 1px solid var(--border);
        border-radius: 16px;
        overflow: hidden;
    }
    .card-head {
        background: var(--green-pale);
        border-bottom: 1px solid var(--border);
        padding: 14px 20px;
        display: flex; align-items: center; gap: 10px;
    }
    .card-head-icon {
        width: 34px; height: 34px; border-radius: 9px;
        background: var(--green-light); border: 1px solid var(--border);
        display: flex; align-items: center; justify-content: center;
        font-size: .85rem; color: var(--green-deep); flex-shrink: 0;
    }
    .card-head-title {
        font-family: 'DM Serif Display', serif;
        font-size: .95rem; color: var(--green-deep);
    }
    .card-head-sub { font-size: .72rem; color: var(--muted); margin-top: 1px; }

    .period-btn {
        background: var(--cream);
        border: 1.5px solid var(--border);
        border-radius: 14px;
        padding: 18px 12px;
        text-align: center;
        text-decoration: none;
        display: block;
        transition: background .15s, box-shadow .2s, transform .15s;
    }
    .period-btn:hover {
        background: var(--green-pale);
        box-shadow: 0 6px 20px rgba(15,76,42,.10);
        transform: translateY(-2px);
        border-color: var(--green-mid);
    }
    .period-icon {
        width: 44px; height: 44px; border-radius: 11px;
        background: var(--green-light); border: 1px solid var(--border);
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 10px; font-size: 1rem; color: var(--green-deep);
    }
    .period-label { font-size: .85rem; font-weight: 700; color: var(--charcoal); }
    .period-sub { font-size: .7rem; color: var(--muted); margin-top: 2px; }

    .exp-btn {
        display: flex; align-items: center; justify-content: center; gap: 7px;
        padding: 9px 14px; border-radius: 10px;
        font-size: .78rem; font-weight: 600;
        text-decoration: none;
        border: 1.5px solid var(--border);
        transition: background .15s, border-color .15s;
    }
    .exp-btn.excel {
        background: #f0fdf4; color: #166534;
        border-color: #bbf7d0;
    }
    .exp-btn.excel:hover { background: #dcfce7; border-color: #86efac; }
    .exp-btn.pdf {
        background: #fff1f2; color: #9f1239;
        border-color: #fecdd3;
    }
    .exp-btn.pdf:hover { background: #ffe4e6; border-color: #fda4af; }

    .ql-item {
        display: flex; align-items: center; gap: 12px;
        padding: 11px 20px;
        border-bottom: 1px solid var(--green-pale);
        text-decoration: none;
        transition: background .12s;
    }
    .ql-item:last-child { border-bottom: none; }
    .ql-item:hover { background: var(--green-pale); }
    .ql-icon {
        width: 32px; height: 32px; border-radius: 8px;
        background: var(--green-light); border: 1px solid var(--border);
        display: flex; align-items: center; justify-content: center;
        font-size: .78rem; color: var(--green-mid); flex-shrink: 0;
    }
    .ql-label { font-size: .84rem; font-weight: 600; color: var(--charcoal); }
    .ql-sub { font-size: .72rem; color: var(--muted); margin-top: 1px; }
    .ql-arrow { margin-left: auto; font-size: .7rem; color: var(--muted); }

    .date-input {
        width: 100%; padding: 9px 13px;
        border: 1.5px solid var(--border);
        border-radius: 9px;
        background: var(--green-pale);
        font-family: 'DM Sans', sans-serif;
        font-size: .84rem; color: var(--charcoal);
        outline: none;
        transition: border-color .2s, box-shadow .2s;
    }
    .date-input:focus {
        border-color: var(--green-mid);
        background: #fff;
        box-shadow: 0 0 0 3px rgba(26,122,66,.12);
    }
    .date-label {
        font-size: .7rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: .05em;
        color: var(--green-deep); margin-bottom: 5px; display: block;
    }
    .gen-btn {
        padding: 10px 20px; border-radius: 10px;
        background: var(--green-deep); color: #fff;
        font-family: 'DM Sans', sans-serif;
        font-size: .84rem; font-weight: 700;
        border: none; cursor: pointer;
        transition: background .2s, transform .15s;
        display: flex; align-items: center; gap: 7px;
        white-space: nowrap;
    }
    .gen-btn:hover { background: #0a3520; transform: translateY(-1px); }

    .rep-table { width: 100%; border-collapse: collapse; font-size: .82rem; }
    .rep-table th {
        padding: 9px 16px; text-align: left;
        font-size: .68rem; font-weight: 700;
        text-transform: uppercase; letter-spacing: .05em;
        color: var(--muted);
        border-bottom: 1px solid var(--border);
        background: var(--green-pale);
    }
    .rep-table td {
        padding: 10px 16px; color: var(--charcoal);
        border-bottom: 1px solid #f0fdf4;
    }
    .rep-table tr:last-child td { border-bottom: none; }
    .rep-table tr:hover td { background: var(--green-pale); }

    .badge {
        display: inline-block; padding: 3px 9px;
        border-radius: 99px; font-size: .68rem; font-weight: 700;
    }
    .badge-green  { background: var(--green-light); color: #166534; }
    .badge-red    { background: #fee2e2; color: #991b1b; }
    .badge-amber  { background: #fef9c3; color: #854d0e; }
    .badge-gray   { background: #f3f4f6; color: #374151; }
    .badge-purple { background: #f5f3ff; color: #5b21b6; }

    .toggle-head {
        cursor: pointer; user-select: none;
    }
    .toggle-head:hover .card-head { background: #e6f8ed; }
</style>

<!-- Page heading -->
<div style="margin-bottom:24px;">
    <h2 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);">Reports & Analytics</h2>
    <p style="color:var(--muted);font-size:0.85rem;margin-top:4px;">Library performance metrics, exports, and report generation — {{ now()->format('l, F j, Y') }}.</p>
</div>

<!-- ── KEY METRICS ── -->
<div class="section-label">Key Metrics</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:24px; align-items: stretch;">

    <a href="{{ route('admin.reports.books.list') }}" style="text-decoration:none; display:flex;">
        <div class="stat-card c-blue" style="width:100%;">
            <div class="stat-content">
                <div>
                    <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Total Books</p>
                    <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $totalBooks }}</p>
                </div>
                <div class="stat-icon" style="background:#eff6ff;">
                    <i class="fas fa-book" style="color:#3b82f6;"></i>
                </div>
            </div>
            <p style="font-size:.74rem;color:var(--muted);margin-top:8px;">In the collection</p>
        </div>
    </a>

    {{-- ✅ TOTAL BORROWERS CLICKABLE --}}
    <a href="{{ route('admin.reports.borrowers') }}" style="text-decoration:none; display:flex;">
        <div class="stat-card c-green" style="width:100%;">
            <div class="stat-content">
                <div>
                    <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Total Borrowers</p>
                    <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $totalBorrowers }}</p>
                </div>
                <div class="stat-icon" style="background:var(--green-pale);">
                    <i class="fas fa-users" style="color:var(--green-mid);"></i>
                </div>
            </div>
            <p style="font-size:.74rem;color:var(--muted);margin-top:8px;">Registered members</p>
        </div>
    </a>

    {{-- ✅ TOTAL TRANSACTIONS CLICKABLE --}}
    <a href="{{ route('admin.reports.transactions') }}" style="text-decoration:none; display:flex;">
        <div class="stat-card c-amber" style="width:100%;">
            <div class="stat-content">
                <div>
                    <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Total Transactions</p>
                    <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $activeLoans }}</p>
                </div>
                <div class="stat-icon" style="background:#fffbeb;">
                    <i class="fas fa-book-open" style="color:#f59e0b;"></i>
                </div>
            </div>
            <p style="font-size:.74rem;color:var(--muted);margin-top:8px;">All recorded Transactions</p>
        </div>
    </a>

    {{-- ✅ OVERDUE CARD CLICKABLE --}}
    <a href="{{ route('admin.reports.overdue') }}" style="text-decoration:none; display:flex;">
        <div class="stat-card c-red" style="width:100%;">
            <div class="stat-content">
                <div>
                    <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Total Overdue</p>
                    <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $overdueLoans }}</p>
                </div>
                <div class="stat-icon" style="background:#fee2e2;">
                    <i class="fas fa-exclamation-triangle" style="color:#ef4444;"></i>
                </div>
            </div>
            <p style="font-size:.74rem;color:var(--muted);margin-top:8px;">Past due date and not yet returned</p>
        </div>
    </a>

    {{-- ✅ CATEGORIES CARD CLICKABLE --}}
    <a href="{{ route('admin.categories.index') }}" style="text-decoration:none; display:flex;">
        <div class="stat-card c-purple" style="width:100%;">
            <div class="stat-content">
                <div>
                    <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Total Categories</p>
                    <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $totalCategories ?? 0 }}</p>
                </div>
                <div class="stat-icon" style="background:#f5f3ff;">
                    <i class="fas fa-tags" style="color:#8b5cf6;"></i>
                </div>
            </div>
            <p style="font-size:.74rem;color:var(--muted);margin-top:8px;">Book categories</p>
        </div>
    </a>

    {{-- ✅ DAMAGE REPORTS CLICKABLE --}}
    <a href="{{ route('admin.reports.lost-damaged') }}" style="text-decoration:none; display:flex;">
        <div class="stat-card c-orange" style="width:100%;">
            <div class="stat-content">
                <div>
                    <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Damage Reports</p>
                    <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $totalDamageReports ?? 0 }}</p>
                </div>
                <div class="stat-icon" style="background:#fff7ed;">
                    <i class="fas fa-book-dead" style="color:#f97316;"></i>
                </div>
            </div>
            <p style="font-size:.74rem;color:var(--muted);margin-top:8px;">Pending review</p>
        </div>
    </a>

    {{-- ✅ LOST REPORTS CLICKABLE --}}
    <a href="{{ route('admin.reports.lost-damaged') }}" style="text-decoration:none; display:flex;">
        <div class="stat-card c-gray" style="width:100%;">
            <div class="stat-content">
                <div>
                    <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Lost Reports</p>
                    <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $totalLostReports ?? 0 }}</p>
                </div>
                <div class="stat-icon" style="background:#f9fafb;">
                    <i class="fas fa-question-circle" style="color:#6b7280;"></i>
                </div>
            </div>
            <p style="font-size:.74rem;color:var(--muted);margin-top:8px;">Under investigation</p>
        </div>
    </a>

    <div class="stat-card c-teal">
        <div class="stat-content">
            <div>
                <p style="font-size:.72rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Return Rate</p>
                <p style="font-size:2.2rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $returnRate ?? 0 }}%</p>
            </div>
            <div class="stat-icon" style="background:#f0fdfa;">
                <i class="fas fa-percent" style="color:#14b8a6;"></i>
            </div>
        </div>
        <p style="font-size:.74rem;color:var(--muted);margin-top:8px;">Books returned on time</p>
    </div>

</div>

<!-- ── TWO COLUMN: GENERATE + QUICK LINKS ── -->
<div style="display:grid;grid-template-columns:1fr 320px;gap:16px;margin-bottom:24px;align-items:start;">

    <!-- Generate Periodic Reports -->
    <div class="card-wrap">
        <div class="card-head">
            <div class="card-head-icon"><i class="fas fa-calendar-alt"></i></div>
            <div>
                <div class="card-head-title">Generate Periodic Reports</div>
                <div class="card-head-sub">Download circulation reports for specific time periods</div>
            </div>
        </div>
        <div style="padding:20px;">
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:24px;">

                <a href="{{ route('admin.reports.loans.daily.pdf') }}" class="period-btn">
                    <div class="period-icon"><i class="fas fa-calendar-day"></i></div>
                    <div class="period-label">Daily</div>
                    <div class="period-sub">Today's circulation</div>
                </a>

                <a href="{{ route('admin.reports.loans.weekly.pdf') }}" class="period-btn">
                    <div class="period-icon"><i class="fas fa-calendar-week"></i></div>
                    <div class="period-label">Weekly</div>
                    <div class="period-sub">This week</div>
                </a>

                <a href="{{ route('admin.reports.loans.monthly.pdf') }}" class="period-btn">
                    <div class="period-icon"><i class="fas fa-calendar-alt"></i></div>
                    <div class="period-label">Monthly</div>
                    <div class="period-sub">This month</div>
                </a>

                <a href="{{ route('admin.reports.loans.yearly.pdf') }}" class="period-btn">
                    <div class="period-icon"><i class="fas fa-calendar"></i></div>
                    <div class="period-label">Yearly</div>
                    <div class="period-sub">Full year overview</div>
                </a>

            </div>

            <!-- Custom date range -->
            <div style="border-top:1px solid var(--border);padding-top:18px;">
                <div style="display:flex;align-items:center;gap:8px;margin-bottom:14px;">
                    <div style="width:26px;height:26px;border-radius:7px;background:var(--green-light);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;">
                        <i class="fas fa-sliders-h" style="font-size:.72rem;color:var(--green-mid);"></i>
                    </div>
                    <span style="font-size:.82rem;font-weight:700;color:var(--charcoal);">Custom Date Range</span>
                </div>
                <form action="{{ route('admin.reports.loans.custom.pdf') }}" method="GET"
                      style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px;">
                    <div style="flex:1;min-width:140px;">
                        <label class="date-label">Start Date</label>
                        <input type="date" name="start_date" class="date-input" required>
                    </div>
                    <div style="flex:1;min-width:140px;">
                        <label class="date-label">End Date</label>
                        <input type="date" name="end_date" class="date-input" required>
                    </div>
                    <button type="submit" class="gen-btn">
                        <i class="fas fa-file-pdf"></i> Generate PDF
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Quick Report Links -->
    <div class="card-wrap">
        <div class="card-head">
            <div class="card-head-icon"><i class="fas fa-link"></i></div>
            <div>
                <div class="card-head-title">Quick Report Links</div>
                <div class="card-head-sub">Jump to a specific report</div>
            </div>
        </div>
        <a href="{{ route('admin.reports.unreturned') }}" class="ql-item">
            <div class="ql-icon"><i class="fas fa-book"></i></div>
            <div>
                <div class="ql-label">Unreturned Books</div>
                <div class="ql-sub">Currently out, not returned</div>
            </div>
            <i class="fas fa-chevron-right ql-arrow"></i>
        </a>
        <a href="{{ route('admin.reports.overdue') }}" class="ql-item">
            <div class="ql-icon" style="background:#fee2e2;border-color:#fecaca;color:#ef4444;"><i class="fas fa-clock"></i></div>
            <div>
                <div class="ql-label">Overdue Books</div>
                <div class="ql-sub">Past due date</div>
            </div>
            <i class="fas fa-chevron-right ql-arrow"></i>
        </a>
        <a href="{{ route('admin.reports.inventory') }}" class="ql-item">
            <div class="ql-icon"><i class="fas fa-layer-group"></i></div>
            <div>
                <div class="ql-label">Inventory Report</div>
                <div class="ql-sub">Stock and availability</div>
            </div>
            <i class="fas fa-chevron-right ql-arrow"></i>
        </a>
        <a href="{{ route('admin.reports.most-borrowed') }}" class="ql-item">
            <div class="ql-icon" style="background:#fef9c3;border-color:#fde68a;color:#d97706;"><i class="fas fa-trophy"></i></div>
            <div>
                <div class="ql-label">Most Borrowed Books</div>
                <div class="ql-sub">Top titles by borrow count</div>
            </div>
            <i class="fas fa-chevron-right ql-arrow"></i>
        </a>
        <a href="{{ route('admin.reports.borrowed-list') }}" class="ql-item">
            <div class="ql-icon"><i class="fas fa-list-ul"></i></div>
            <div>
                <div class="ql-label">Borrowed List</div>
                <div class="ql-sub">All active borrow records</div>
            </div>
            <i class="fas fa-chevron-right ql-arrow"></i>
        </a>
        <a href="{{ route('admin.reports.lost-damaged') }}" class="ql-item">
            <div class="ql-icon" style="background:#fff7ed;border-color:#fed7aa;color:#f97316;"><i class="fas fa-exclamation-circle"></i></div>
            <div>
                <div class="ql-label">Lost & Damaged</div>
                <div class="ql-sub">Books under investigation</div>
            </div>
            <i class="fas fa-chevron-right ql-arrow"></i>
        </a>
    </div>

</div>

<!-- ── SUMMARY TABLE ── -->
<div class="section-label">Circulation Summary by Category</div>
<div class="card-wrap" style="margin-bottom:24px;">
    <div class="card-head">
        <div class="card-head-icon"><i class="fas fa-table"></i></div>
        <div>
            <div class="card-head-title">Category Breakdown</div>
            <div class="card-head-sub">Books, active loans, and overdue counts per category</div>
        </div>
    </div>
    <div style="overflow-x:auto;">
        <table class="rep-table">
            <thead>
                <tr>
                    <th>Category</th>
                    <th>Total Books</th>
                    <th>Available</th>
                    <th>Active Loans</th>
                    <th>Overdue</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories ?? [] as $cat)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <div style="width:26px;height:26px;border-radius:7px;background:var(--green-light);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;">
                                <i class="fas fa-tag" style="font-size:.65rem;color:var(--green-mid);"></i>
                            </div>
                            <span style="font-weight:600;">{{ $cat->name }}</span>
                        </div>
                    </td>
                    <td style="font-weight:700;color:var(--charcoal);">{{ $cat->books_count ?? 0 }}</td>
                    <td style="color:var(--green-mid);font-weight:600;">{{ $cat->available_count ?? ($cat->books_count ?? 0) }}</td>
                    <td style="color:#f59e0b;font-weight:600;">{{ $cat->active_loans_count ?? 0 }}</td>
                    <td style="color:#ef4444;font-weight:600;">{{ $cat->overdue_count ?? 0 }}</td>
                    <td>
                        @if(($cat->overdue_count ?? 0) > 0)
                            <span class="badge badge-red">Has Overdue</span>
                        @elseif(($cat->active_loans_count ?? 0) > 0)
                            <span class="badge badge-amber">Active</span>
                        @else
                            <span class="badge badge-green">All Clear</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center;padding:28px;color:var(--muted);">
                        <i class="fas fa-info-circle" style="font-size:1.2rem;display:block;margin-bottom:6px;opacity:.4;"></i>
                        No category data available
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- ── DATA EXPORT ── -->
<div class="section-label">Data Export</div>
<div class="card-wrap" style="margin-bottom:0;">
    <div class="card-head toggle-head" onclick="toggleExport()">
        <div class="card-head-icon"><i class="fas fa-download"></i></div>
        <div style="flex:1;">
            <div class="card-head-title">Export Library Data</div>
            <div class="card-head-sub">Download reports as Excel or PDF files</div>
        </div>
        <i class="fas fa-chevron-down" id="exportIcon"
           style="font-size:.75rem;color:var(--muted);transition:transform .2s;margin-left:auto;"></i>
    </div>

    <div id="exportSection" style="display:none;padding:20px;">

        <!-- Books -->
        <div style="margin-bottom:18px;">
            <p style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:9px;">Books</p>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <a href="{{ route('admin.reports.books.excel') }}" class="exp-btn excel">
                    <i class="fas fa-file-excel"></i> Books List — Excel
                </a>
                <a href="{{ route('admin.reports.books.pdf') }}" class="exp-btn pdf">
                    <i class="fas fa-file-pdf"></i> Books List — PDF
                </a>
                <a href="{{ route('admin.reports.inventory.excel') }}" class="exp-btn excel">
                    <i class="fas fa-file-excel"></i> Inventory — Excel
                </a>
                <a href="{{ route('admin.reports.inventory.pdf') }}" class="exp-btn pdf">
                    <i class="fas fa-file-pdf"></i> Inventory — PDF
                </a>
            </div>
        </div>

        <!-- Loans -->
        <div style="margin-bottom:18px;">
            <p style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:9px;">Loans & Circulation</p>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <a href="{{ route('admin.reports.active-loans.excel') }}" class="exp-btn excel">
                    <i class="fas fa-file-excel"></i> Active Loans — Excel
                </a>
                <a href="{{ route('admin.reports.active-loans.pdf') }}" class="exp-btn pdf">
                    <i class="fas fa-file-pdf"></i> Active Loans — PDF
                </a>
                <a href="{{ route('admin.reports.overdue-loans.excel') }}" class="exp-btn excel">
                    <i class="fas fa-file-excel"></i> Overdue Loans — Excel
                </a>
                <a href="{{ route('admin.reports.overdue-loans.pdf') }}" class="exp-btn pdf">
                    <i class="fas fa-file-pdf"></i> Overdue Loans — PDF
                </a>
            </div>
        </div>

        <!-- Lost & Damaged -->
        <div>
            <p style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);margin-bottom:9px;">Lost & Damaged</p>
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
                <a href="{{ route('admin.reports.lost-damaged') }}" class="exp-btn excel">
                    <i class="fas fa-file-excel"></i> Lost & Damaged — Excel
                </a>
                <a href="{{ route('admin.reports.lost-damaged') }}" class="exp-btn pdf">
                    <i class="fas fa-file-pdf"></i> Lost & Damaged — PDF
                </a>
            </div>
        </div>

    </div>
</div>

<script>
    function toggleExport() {
        const sec  = document.getElementById('exportSection');
        const icon = document.getElementById('exportIcon');
        const open = sec.style.display === 'block';
        sec.style.display  = open ? 'none' : 'block';
        icon.style.transform = open ? 'rotate(0deg)' : 'rotate(180deg)';
    }
</script>

@endsection