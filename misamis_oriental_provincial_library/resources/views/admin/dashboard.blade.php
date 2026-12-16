@extends('layouts.admin')

@section('content')

<style>
    :root {
        --green-deep:   #0f4c2a;
        --green-mid:    #1a7a42;
        --green-bright: #22c55e;
        --green-light:  #dcfce7;
        --green-pale:   #f0fdf4;
        --cream:        #fffdf7;
        --charcoal:     #1c2b22;
        --muted:        #5a7265;
        --border:       #c6e8d4;
    }

    /* ───────── Grids (all responsive) ───────── */
    .stats-grid     { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:14px; margin-bottom:24px; }
    .attention-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px; margin-bottom:24px; }
    .analytics-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:16px; margin-bottom:24px; }
    .performers-grid{ display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:16px; margin-bottom:24px; }
    .qa-grid        { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; margin-bottom:24px; }

    /* ───────── Cards ───────── */
    .dash-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid var(--border);
        box-shadow: 0 2px 12px rgba(15,76,42,0.06);
        transition: box-shadow .2s ease;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    .dash-card:hover { box-shadow: 0 6px 20px rgba(15,76,42,0.10); }

    .dash-card-header {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 18px 20px 0;
        margin-bottom: 16px;
    }
    .card-icon {
        width: 38px; height: 38px;
        border-radius: 10px;
        display: flex; align-items: center; justify-content: center;
        flex-shrink: 0;
        font-size: 0.9rem;
    }
    .card-title {
        font-family: 'DM Sans', sans-serif;
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--charcoal);
    }

    /* Fixed-height chart area keeps all three analytics cards aligned */
    .chart-wrapper {
        padding: 0 14px 18px;
        position: relative;
        width: 100%;
        height: 280px;
    }
    .chart-wrapper canvas {
        width: 100% !important;
        height: 100% !important;
    }

    /* Recently added (inside analytics grid) */
    .recent-list { padding: 0 16px; max-height: 280px; overflow-y: auto; flex: 1; }
    .recent-item { padding: 9px 4px; border-bottom: 1px solid #f3f9f5; }
    .recent-item:last-child { border-bottom: none; }
    .recent-foot { padding: 10px 20px; background: #fafcf9; border-top: 1px solid var(--border); text-align: right; }
    .recent-foot a { font-size: .74rem; color: var(--green-mid); font-weight: 600; text-decoration: none; }
    .recent-foot a:hover { color: var(--green-deep); text-decoration: underline; }

    /* ───────── Stat cards ───────── */
    .stat-card {
        background: #fff;
        border-radius: 14px;
        border: 1px solid var(--border);
        padding: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        box-shadow: 0 2px 10px rgba(15,76,42,0.05);
        position: relative;
        overflow: hidden;
        transition: box-shadow .18s ease, transform .18s ease;
    }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(15,76,42,0.10); }
    .stat-card::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 4px;
        border-radius: 4px 0 0 4px;
    }
    .stat-card.blue::before   { background: #3b82f6; }
    .stat-card.green::before  { background: var(--green-mid); }
    .stat-card.purple::before { background: #8b5cf6; }
    .stat-card.amber::before  { background: #f59e0b; }
    .stat-card.red::before    { background: #ef4444; }
    .stat-card.teal::before   { background: #14b8a6; }
    .stat-label { font-size:.74rem; font-weight:600; color:var(--muted); text-transform:uppercase; letter-spacing:.05em; margin:0; }
    .stat-value { font-size:2.3rem; font-weight:800; color:var(--charcoal); line-height:1.1; margin:4px 0 0; font-variant-numeric:tabular-nums; }
    .stat-sub   { font-size:.76rem; color:var(--muted); margin:4px 0 0; }
    .stat-icon {
        width: 48px; height: 48px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    /* ───────── Leaderboards ───────── */
    .lb-row {
        display: flex; align-items: center; justify-content: space-between;
        gap: 12px;
        padding: 12px 20px;
        border-bottom: 1px solid #f3f9f5;
        transition: background .12s;
    }
    .lb-row:last-child { border-bottom: none; }
    .lb-row:hover { background: var(--green-pale); }
    .lb-info { display:flex; align-items:center; gap:10px; min-width:0; }
    .lb-text { min-width:0; }
    .lb-name { font-size:.86rem; font-weight:600; color:var(--charcoal); margin:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .lb-sub  { font-size:.75rem; color:var(--muted); margin:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .lb-badge {
        width: 30px; height: 30px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.78rem;
        font-weight: 700;
        flex-shrink: 0;
    }
    .lb-count { text-align:right; flex-shrink:0; }
    .lb-count strong { font-size:1.4rem; font-weight:800; font-variant-numeric:tabular-nums; }
    .lb-count small  { display:block; font-size:.72rem; color:var(--muted); margin-top:-2px; }

    /* ───────── Quick actions ───────── */
    .qa-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 18px 12px;
        text-align: center;
        text-decoration: none;
        display: block;
        transition: box-shadow .15s, transform .15s, border-color .15s;
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .qa-card:hover {
        box-shadow: 0 6px 20px rgba(15,76,42,0.10);
        transform: translateY(-2px);
        border-color: var(--green-mid);
    }
    .qa-icon {
        width: 46px; height: 46px;
        border-radius: 12px;
        margin: 0 auto 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem;
    }
    .qa-title { font-size:.85rem; font-weight:700; color:var(--charcoal); margin:0; }
    .qa-sub   { font-size:.72rem; color:var(--muted); margin:2px 0 0; }

    /* Section label */
    .section-label {
        display: flex;
        align-items: center;
        gap: 12px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 12px;
    }
    .section-label::after { content:''; flex:1; height:1px; background:linear-gradient(to right, var(--border), transparent); }

    /* ───────── Needs Attention ───────── */
    .attention-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        min-width: 0;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 16px;
        text-decoration: none;
        box-shadow: 0 2px 10px rgba(15,76,42,0.05);
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    .attention-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 16px rgba(15,76,42,0.10);
        border-color: var(--green-mid);
    }
    .attention-name { font-size:.86rem; font-weight:700; color:var(--charcoal); }
    .attention-priority {
        display: inline-block;
        margin-top: 6px;
        padding: 3px 9px;
        border-radius: 20px;
        font-size: .66rem;
        font-weight: 700;
    }
    .attention-view {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        margin-top: 10px;
        color: var(--green-mid);
        font-size: .75rem;
        font-weight: 700;
    }
    .attention-card:hover .attention-view { color: var(--green-deep); text-decoration: underline; }
    .attention-count {
        min-width: 42px;
        height: 42px;
        padding: 0 8px;
        border-radius: 12px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        font-weight: 800;
    }
    .priority-urgent  { background: #fee2e2; color: #b91c1c; }
    .priority-high    { background: #ffedd5; color: #c2410c; }
    .priority-medium  { background: #fef3c7; color: #a16207; }
    .priority-monitor { background: #dbeafe; color: #1d4ed8; }

    /* ───────── Responsive ───────── */
    @media (max-width: 1100px) {
        .analytics-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 900px) {
        .attention-grid  { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .performers-grid { grid-template-columns: 1fr; }
        .qa-grid         { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 768px) {
        .analytics-grid { grid-template-columns: 1fr; }
        .stat-card { padding: 16px; }
        .stat-value { font-size: 2rem; }
        .stat-icon { width: 40px; height: 40px; font-size: 1rem; }
        .qa-card { padding: 12px; }
        .chart-wrapper { height: 250px; }
    }
    @media (max-width: 600px) {
        .attention-grid { grid-template-columns: 1fr; }
    }

    .section-desc {
    font-size: .82rem;
    line-height: 1.7;
    color: #64748b;
    margin: 0 0 16px;
    padding: 14px 18px;
    background: color-mix(in srgb, var(--theme-primary) 6%, white);
    border: 1px solid color-mix(in srgb, var(--theme-primary) 18%, white);
    border-left: 4px solid var(--theme-primary);
    border-radius: 12px;
    }
    .section-desc strong { color: var(--theme-primary); font-weight: 700; }
</style>

<!-- Welcome -->
<div style="margin-bottom:24px;">
    <h2 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);line-height:1.2;margin:0;">
        Welcome back, {{ auth()->user()->name }}!
    </h2>
    <p style="color:var(--muted);font-size:0.85rem;margin-top:4px;">Here's your library at a glance — {{ now()->format('l, F j, Y') }}.</p>
</div>

<!-- MAIN STATS -->
<div class="stats-grid">
    <div class="stat-card blue">
        <div>
            <p class="stat-label">Today's Borrowings</p>
            <p class="stat-value">{{ $todayBorrowings ?? 0 }}</p>
            <p class="stat-sub">Books checked out today</p>
        </div>
        <div class="stat-icon" style="background:#eff6ff;">
            <i class="fas fa-book-reader" style="color:#3b82f6;"></i>
        </div>
    </div>

    <div class="stat-card green">
        <div>
            <p class="stat-label">Today's Returns</p>
            <p class="stat-value">{{ $todayReturns ?? 0 }}</p>
            <p class="stat-sub">Books returned today</p>
        </div>
        <div class="stat-icon" style="background:var(--green-pale);">
            <i class="fas fa-undo-alt" style="color:var(--green-mid);"></i>
        </div>
    </div>

    <div class="stat-card red">
        <div>
            <p class="stat-label">Overdue Books</p>
            <p class="stat-value">{{ $overdueLoans ?? 0 }}</p>
            <p class="stat-sub">Past due date</p>
        </div>
        <div class="stat-icon" style="background:#fee2e2;">
            <i class="fas fa-clock" style="color:#ef4444;"></i>
        </div>
    </div>

    <div class="stat-card amber">
        <div>
            <p class="stat-label">Pending Verifications</p>
            <p class="stat-value">{{ $pendingVerifications ?? 0 }}</p>
            <p class="stat-sub">Borrowers awaiting approval</p>
        </div>
        <div class="stat-icon" style="background:#fffbeb;">
            <i class="fas fa-user-clock" style="color:#f59e0b;"></i>
        </div>
    </div>
</div>

<!-- NEEDS ATTENTION -->
<div class="section-label">Needs Attention</div>
<p class="section-desc">
    This section displays important library records that require the administrator’s attention, monitoring, or follow-up. The nine categories represent different areas of library operations. The numbers show how many records are currently listed under each category. These records help administrators identify what needs to be reviewed and why it requires attention. Click **View Details** to see the specific records and take the necessary action.
</p>
<div class="attention-grid">
    @foreach($needsAttention as $item)
        @php
            $priorityClass = match($item['priority']) {
                'Urgent' => 'priority-urgent',
                'High' => 'priority-high',
                'Medium' => 'priority-medium',
                default => 'priority-monitor',
            };

            $attentionRoutes = [
                'Transactions' => 'admin.monitoring.transactions',
                'Borrow Requests' => 'admin.monitoring.borrow-requests',
                'Borrower Verification' => 'admin.monitoring.borrower-verification',
                'Book Damage Reports' => 'admin.monitoring.damage-reports',
                'Floor Layout' => 'admin.monitoring.floor-layout',
                'Collection Management' => 'admin.monitoring.collection-management',
                'Manual Transactions' => 'admin.monitoring.manual-transactions',
                'Returns Monitoring' => 'admin.monitoring.returned-monitoring',
                'Staff Monitoring' => 'admin.monitoring.staff-monitoring',
            ];

            $routeName = $attentionRoutes[$item['name']] ?? null;
        @endphp

        <a href="{{ $routeName ? route($routeName) : '#' }}" class="attention-card">
            <div>
                <div class="attention-name">{{ $item['name'] }}</div>
                <span class="attention-priority {{ $priorityClass }}">{{ $item['priority'] }}</span>
                <div class="attention-view">
                    View Details <i class="fas fa-arrow-right"></i>
                </div>
            </div>

            <div class="attention-count {{ $priorityClass }}">{{ $item['count'] }}</div>
        </a>
    @endforeach
</div>

<!-- ANALYTICS -->
<div class="section-label">Analytics</div>
<div class="analytics-grid">

    <!-- Doughnut: Books by Category -->
    <div class="dash-card">
        <div class="dash-card-header">
            <div class="card-icon" style="background:var(--green-pale);">
                <i class="fas fa-chart-pie" style="color:var(--green-mid);"></i>
            </div>
            <div>
                <div class="card-title">Books by Category</div>
                <div style="font-size:0.74rem;color:var(--muted);">{{ $categories->count() }} categories</div>
            </div>
        </div>
        <div class="chart-wrapper">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

    <!-- Line: Monthly Book Borrowing -->
    <div class="dash-card">
        <div class="dash-card-header">
            <div class="card-icon" style="background:var(--green-pale);">
                <i class="fas fa-chart-line" style="color:var(--green-mid);"></i>
            </div>
            <div>
                <div class="card-title">Monthly Book Borrowing</div>
                <div style="font-size:0.74rem;color:var(--muted);">{{ now()->year }} activity (Jan–Dec)</div>
            </div>
        </div>
        <div class="chart-wrapper">
            <canvas id="trendChart"></canvas>
        </div>
    </div>

    <!-- Recently Added Books -->
    <div class="dash-card">
        <div class="dash-card-header">
            <div class="card-icon" style="background:var(--green-pale);">
                <i class="fas fa-book" style="color:var(--green-mid);"></i>
            </div>
            <div>
                <div class="card-title">Recently Added Books</div>
                <div style="font-size:0.74rem;color:var(--muted);">Latest 8 books added to the collection</div>
            </div>
        </div>

        <div class="recent-list">
            @forelse($recentlyAddedBooks as $book)
                <div class="recent-item">
                    <p style="font-size:0.82rem;font-weight:600;color:var(--charcoal);margin:0;">
                        {{ $book->title ?? 'N/A' }}
                    </p>
                    <div style="display:flex;justify-content:space-between;gap:8px;margin-top:3px;">
                        <span style="font-size:0.7rem;color:var(--muted);">
                            {{ $book->category?->name ?? 'Uncategorized' }}
                        </span>
                        <span style="font-size:0.68rem;color:var(--muted);white-space:nowrap;">
                            {{ $book->created_at?->format('M d, Y') ?? 'N/A' }}
                        </span>
                    </div>
                </div>
            @empty
                <div style="padding:30px 10px;text-align:center;color:var(--muted);font-size:0.8rem;">
                    <i class="fas fa-info-circle" style="font-size:1rem;display:block;margin-bottom:6px;opacity:.4;"></i>
                    No books added yet.
                </div>
            @endforelse
        </div>

        @if($recentlyAddedBooks->isNotEmpty())
            <div class="recent-foot">
                <a href="{{ route('admin.books.index') }}">View all books &rarr;</a>
            </div>
        @endif
    </div>
</div>

<!-- TOP PERFORMERS -->
<div class="section-label">Top Performers (5+ loans)</div>
<div class="performers-grid">

    <!-- Most Borrowed Books -->
    <div class="dash-card">
        <div style="background:linear-gradient(90deg,#92400e,#d97706);padding:14px 20px;display:flex;align-items:center;gap:10px;">
            <i class="fas fa-trophy" style="color:#fde68a;"></i>
            <span style="font-size:0.9rem;font-weight:700;color:#fff;">Most Borrowed Books</span>
        </div>
        @forelse($mostBorrowed as $item)
        <div class="lb-row">
            <div class="lb-info">
                <div class="lb-badge" style="background:#fef3c7;color:#d97706;">{{ $loop->iteration }}</div>
                <div class="lb-text">
                    <p class="lb-name">{{ $item->book->title ?? 'N/A' }}</p>
                    <p class="lb-sub">{{ $item->book->author ?? 'N/A' }}</p>
                </div>
            </div>
            <div class="lb-count">
                <strong style="color:#d97706;">{{ $item->borrow_count }}</strong>
                <small>borrows</small>
            </div>
        </div>
        @empty
        <div style="padding:28px 24px;text-align:center;color:var(--muted);font-size:0.85rem;">
            <i class="fas fa-trophy" style="font-size:1.4rem;display:block;margin-bottom:8px;opacity:.3;"></i>
            No books with 5+ borrows yet
        </div>
        @endforelse
    </div>

    <!-- Most Active Borrowers -->
    <div class="dash-card">
        <div style="background:linear-gradient(90deg,var(--green-deep),var(--green-mid));padding:14px 20px;display:flex;align-items:center;gap:10px;">
            <i class="fas fa-star" style="color:#a7f3c8;"></i>
            <span style="font-size:0.9rem;font-weight:700;color:#fff;">Most Active Borrowers</span>
        </div>
        @forelse($mostActiveBorrowers as $item)
        <div class="lb-row">
            <div class="lb-info">
                <div class="lb-badge" style="background:var(--green-light);color:var(--green-mid);">{{ $loop->iteration }}</div>
                <div class="lb-text">
                    <p class="lb-name">{{ $item->borrower_name ?? 'N/A' }}</p>
                    <p class="lb-sub">{{ $item->borrower->user->email ?? 'N/A' }}</p>
                </div>
            </div>
            <div class="lb-count">
                <strong style="color:var(--green-mid);">{{ $item->borrow_count }}</strong>
                <small>books</small>
            </div>
        </div>
        @empty
        <div style="padding:28px 24px;text-align:center;color:var(--muted);font-size:0.85rem;">
            <i class="fas fa-user-friends" style="font-size:1.4rem;display:block;margin-bottom:8px;opacity:.3;"></i>
            No active borrowers with 5+ borrows yet
        </div>
        @endforelse
    </div>
</div>

<!-- QUICK ACTIONS -->
<div class="section-label">Quick Actions</div>
<div class="qa-grid">
    <a href="{{ route('admin.books.create') }}" class="qa-card">
        <div class="qa-icon" style="background:#eff6ff;">
            <i class="fas fa-plus-circle" style="color:#3b82f6;"></i>
        </div>
        <p class="qa-title">Add New Book</p>
        <p class="qa-sub">Expand collection</p>
    </a>

    <a href="{{ route('admin.staff.create') }}" class="qa-card">
        <div class="qa-icon" style="background:var(--green-pale);">
            <i class="fas fa-user-plus" style="color:var(--green-mid);"></i>
        </div>
        <p class="qa-title">Add Staff</p>
        <p class="qa-sub">Manage team</p>
    </a>

    <a href="{{ route('admin.borrowers.index') }}" class="qa-card">
        <div class="qa-icon" style="background:#f5f3ff;">
            <i class="fas fa-user-check" style="color:#8b5cf6;"></i>
        </div>
        <p class="qa-title">Manage Borrowers</p>
        <p class="qa-sub">View members</p>
    </a>

    <a href="{{ route('admin.loans.create') }}" class="qa-card">
        <div class="qa-icon" style="background:#fffbeb;">
            <i class="fas fa-hand-holding-heart" style="color:#f59e0b;"></i>
        </div>
        <p class="qa-title">New Loan</p>
        <p class="qa-sub">Borrow a book</p>
    </a>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    Chart.defaults.font.family = "'DM Sans', sans-serif";

    // Category Chart (doughnut)
    const ctx1 = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctx1, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($categories->pluck('name')) !!},
            datasets: [{
                data: {!! json_encode($categories->pluck('books_count')) !!},
                backgroundColor: ['#0f4c2a','#1a7a42','#22c55e','#4ade80','#86efac','#bbf7d0','#3b82f6','#f59e0b','#8b5cf6','#ec489a'],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { font: { size: 11 }, padding: 12, boxWidth: 12 }
                }
            }
        }
    });

    // Monthly Book Borrowing (full year, step size 10)
    const ctx2 = document.getElementById('trendChart').getContext('2d');
    new Chart(ctx2, {
        type: 'line',
        data: {
            labels: {!! json_encode(collect($monthlyBorrowings)->pluck('month')) !!},
            datasets: [{
                label: 'Book Borrowings',
                data: {!! json_encode(collect($monthlyBorrowings)->pluck('count')) !!},
                borderColor: '#1a7a42',
                backgroundColor: 'rgba(26,122,66,0.08)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#0f4c2a',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', labels: { font: { size: 11 } } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    min: 0,
                    grid: { color: '#e8f5ee' },
                    ticks: { stepSize: 10, font: { size: 11 } }
                },
                x: { grid: { display: false }, ticks: { font: { size: 11 } } }
            }
        }
    });
</script>

@endsection