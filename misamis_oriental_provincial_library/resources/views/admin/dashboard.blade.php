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

    .dash-card {
        background: #fff;
        border-radius: 16px;
        border: 1px solid var(--border);
        box-shadow: 0 2px 12px rgba(15,76,42,0.06);
        transition: all 0.2s ease;
        overflow: hidden;
    }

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

    /* Chart wrapper – prevents overflow */
    .chart-wrapper {
        padding: 0 12px 20px;
        position: relative;
        width: 100%;
        overflow: hidden;
    }
    .chart-wrapper canvas {
        width: 100% !important;
        height: auto !important;
        max-height: 220px;
    }

    /* stat cards */
    .stat-card {
        background: #fff;
        border-radius: 14px;
        border: 1px solid var(--border);
        padding: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 2px 10px rgba(15,76,42,0.05);
        position: relative;
        overflow: hidden;
    }
    .stat-card::before {
        content: '';
        position: absolute;
        left: 0; top: 0; bottom: 0;
        width: 4px;
        border-radius: 4px 0 0 4px;
    }
    .stat-card.blue::before  { background: #3b82f6; }
    .stat-card.green::before { background: var(--green-mid); }
    .stat-card.purple::before{ background: #8b5cf6; }
    .stat-card.amber::before { background: #f59e0b; }
    .stat-card.red::before   { background: #ef4444; }
    .stat-card.teal::before  { background: #14b8a6; }

    .stat-icon {
        width: 48px; height: 48px;
        border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    /* leaderboard rows */
    .lb-row {
        display: flex; align-items: center; justify-content: space-between;
        padding: 12px 20px;
        border-bottom: 1px solid #f3f9f5;
        transition: background .12s;
    }
    .lb-row:last-child { border-bottom: none; }
    .lb-row:hover { background: var(--green-pale); }
    .lb-badge {
        width: 30px; height: 30px;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 0.78rem;
        font-weight: 700;
        flex-shrink: 0;
    }

    /* quick action cards */
    .qa-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 14px;
        padding: 18px 12px;
        text-align: center;
        text-decoration: none;
        display: block;
        transition: box-shadow .15s, transform .15s;
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .qa-card:hover {
        box-shadow: 0 6px 20px rgba(15,76,42,0.10);
        transform: translateY(-2px);
    }
    .qa-icon {
        width: 46px; height: 46px;
        border-radius: 12px;
        margin: 0 auto 10px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.1rem;
    }

    /* recent books rows */
    .book-row {
        display: flex; align-items: center; gap: 12px;
        padding: 12px 20px;
        border-bottom: 1px solid #f3f9f5;
        transition: background .12s;
    }
    .book-row:last-child { border-bottom: none; }
    .book-row:hover { background: var(--green-pale); }

    /* footer stats */
    .footer-stat {
        text-align: center;
        padding: 12px;
    }

    /* section label */
    .section-label {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 12px;
    }

    /* responsive fixes */
    @media (max-width: 1100px) {
        .analytics-grid { grid-template-columns: repeat(2, 1fr) !important; }
    }
    @media (max-width: 768px) {
        .analytics-grid { grid-template-columns: 1fr !important; }
        .stat-card { padding: 16px; }
        .stat-icon { width: 40px; height: 40px; font-size: 1rem; }
        .qa-card { padding: 12px; }
        .footer-stat { padding: 8px; }
    }
</style>

<!-- Welcome -->
<div style="margin-bottom:24px;">
    <h2 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);line-height:1.2;">
        Welcome back, {{ auth()->user()->name }}!
    </h2>
    <p style="color:var(--muted);font-size:0.85rem;margin-top:4px;">Here's your library at a glance — {{ now()->format('l, F j, Y') }}.</p>
</div>

<!-- MAIN STATS ROW (expanded) -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-bottom:24px;">
    <div class="stat-card blue">
        <div>
            <p style="font-size:0.74rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Today's Borrowings</p>
            <p style="font-size:2.4rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $todayBorrowings ?? 0 }}</p>
            <p style="font-size:0.76rem;color:var(--muted);margin-top:4px;">Books checked out today</p>
        </div>
        <div class="stat-icon" style="background:#eff6ff;">
            <i class="fas fa-book-reader" style="color:#3b82f6;"></i>
        </div>
    </div>

    <div class="stat-card green">
        <div>
            <p style="font-size:0.74rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Today's Returns</p>
            <p style="font-size:2.4rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $todayReturns ?? 0 }}</p>
            <p style="font-size:0.76rem;color:var(--muted);margin-top:4px;">Books returned today</p>
        </div>
        <div class="stat-icon" style="background:var(--green-pale);">
            <i class="fas fa-undo-alt" style="color:var(--green-mid);"></i>
        </div>
    </div>

    <div class="stat-card red">
        <div>
            <p style="font-size:0.74rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Overdue Books</p>
            <p style="font-size:2.4rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $overdueLoans ?? 0 }}</p>
            <p style="font-size:0.76rem;color:var(--muted);margin-top:4px;">Past due date</p>
        </div>
        <div class="stat-icon" style="background:#fee2e2;">
            <i class="fas fa-clock" style="color:#ef4444;"></i>
        </div>
    </div>

    <div class="stat-card amber">
        <div>
            <p style="font-size:0.74rem;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.05em;">Pending Verifications</p>
            <p style="font-size:2.4rem;font-weight:800;color:var(--charcoal);line-height:1.1;margin-top:4px;">{{ $pendingVerifications ?? 0 }}</p>
            <p style="font-size:0.76rem;color:var(--muted);margin-top:4px;">Borrowers awaiting approval</p>
        </div>
        <div class="stat-icon" style="background:#fffbeb;">
            <i class="fas fa-user-clock" style="color:#f59e0b;"></i>
        </div>
    </div>
</div>

<!-- CHARTS -->
<div class="section-label">Analytics</div>
<div class="analytics-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px;">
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
            <canvas id="categoryChart" height="220"></canvas>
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
            <canvas id="trendChart" height="220"></canvas>
        </div>
    </div>

    <!-- Line: User Registration Statistics (FIXED) -->
    <div class="dash-card">
        <div class="dash-card-header">
            <div class="card-icon" style="background:var(--green-pale);">
                <i class="fas fa-chart-line" style="color:var(--green-mid);"></i>
            </div>
            <div>
                <div class="card-title">User Registration Statistics</div>
                <div style="font-size:0.74rem;color:var(--muted);">Weekly borrower account registrations (last 8 weeks)</div>
            </div>
        </div>
        <div class="chart-wrapper">
            <canvas id="registrationChart" height="220"></canvas>
        </div>
    </div>
</div>

<!-- TOP PERFORMERS -->
<div class="section-label">Top Performers (5+ loans)</div>
<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:16px;margin-bottom:24px;">

    <!-- Most Borrowed Books -->
    <div class="dash-card" style="overflow:hidden;">
        <div style="background:linear-gradient(90deg,#92400e,#d97706);padding:14px 20px;display:flex;align-items:center;gap:10px;">
            <i class="fas fa-trophy" style="color:#fde68a;"></i>
            <span style="font-size:0.9rem;font-weight:700;color:#fff;">Most Borrowed Books</span>
        </div>
        @forelse($mostBorrowed as $item)
        <div class="lb-row">
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="lb-badge" style="background:#fef3c7;color:#d97706;">{{ $loop->iteration }}</div>
                <div>
                    <p style="font-size:0.86rem;font-weight:600;color:var(--charcoal);">{{ $item->book->title ?? 'N/A' }}</p>
                    <p style="font-size:0.75rem;color:var(--muted);">{{ $item->book->author ?? 'N/A' }}</p>
                </div>
            </div>
            <div style="text-align:right;">
                <span style="font-size:1.4rem;font-weight:800;color:#d97706;">{{ $item->borrow_count }}</span>
                <span style="font-size:0.72rem;color:var(--muted);display:block;margin-top:-2px;">borrows</span>
            </div>
        </div>
        @empty
        <div style="padding:24px;text-align:center;color:var(--muted);font-size:0.85rem;">
            No books with 5+ borrows yet
        </div>
        @endforelse
    </div>

    <!-- Most Active Borrowers -->
    <div class="dash-card" style="overflow:hidden;">
        <div style="background:linear-gradient(90deg,var(--green-deep),var(--green-mid));padding:14px 20px;display:flex;align-items:center;gap:10px;">
            <i class="fas fa-star" style="color:#a7f3c8;"></i>
            <span style="font-size:0.9rem;font-weight:700;color:#fff;">Most Active Borrowers</span>
        </div>
        @forelse($mostActiveBorrowers as $item)
        <div class="lb-row">
            <div style="display:flex;align-items:center;gap:10px;">
                <div class="lb-badge" style="background:var(--green-light);color:var(--green-mid);">{{ $loop->iteration }}</div>
                <div>
                    <p style="font-size:0.86rem;font-weight:600;color:var(--charcoal);">{{ $item->borrower_name ?? 'N/A' }}</p>
                    <p style="font-size:0.75rem;color:var(--muted);">{{ $item->borrower->user->email ?? 'N/A' }}</p>
                </div>
            </div>
            <div style="text-align:right;">
                <span style="font-size:1.4rem;font-weight:800;color:var(--green-mid);">{{ $item->borrow_count }}</span>
                <span style="font-size:0.72rem;color:var(--muted);display:block;margin-top:-2px;">books</span>
            </div>
        </div>
        @empty
        <div style="padding:24px;text-align:center;color:var(--muted);font-size:0.85rem;">
            No active borrowers with 5+ borrows yet
        </div>
        @endforelse
    </div>
</div>

<!-- QUICK ACTIONS -->
<div class="section-label">Quick Actions</div>
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:24px;">
    <a href="{{ route('admin.books.create') }}" class="qa-card">
        <div class="qa-icon" style="background:#eff6ff;">
            <i class="fas fa-plus-circle" style="color:#3b82f6;"></i>
        </div>
        <p style="font-size:0.85rem;font-weight:700;color:var(--charcoal);">Add New Book</p>
        <p style="font-size:0.72rem;color:var(--muted);margin-top:2px;">Expand collection</p>
    </a>

    <a href="{{ route('admin.staff.create') }}" class="qa-card">
        <div class="qa-icon" style="background:var(--green-pale);">
            <i class="fas fa-user-plus" style="color:var(--green-mid);"></i>
        </div>
        <p style="font-size:0.85rem;font-weight:700;color:var(--charcoal);">Add Staff</p>
        <p style="font-size:0.72rem;color:var(--muted);margin-top:2px;">Manage team</p>
    </a>

    <a href="{{ route('admin.borrowers.index') }}" class="qa-card">
        <div class="qa-icon" style="background:#f5f3ff;">
            <i class="fas fa-user-check" style="color:#8b5cf6;"></i>
        </div>
        <p style="font-size:0.85rem;font-weight:700;color:var(--charcoal);">Manage Borrowers</p>
        <p style="font-size:0.72rem;color:var(--muted);margin-top:2px;">View members</p>
    </a>

    <a href="{{ route('admin.loans.create') }}" class="qa-card">
        <div class="qa-icon" style="background:#fffbeb;">
            <i class="fas fa-hand-holding-heart" style="color:#f59e0b;"></i>
        </div>
        <p style="font-size:0.85rem;font-weight:700;color:var(--charcoal);">New Loan</p>
        <p style="font-size:0.72rem;color:var(--muted);margin-top:2px;">Borrow a book</p>
    </a>
</div>

<!-- RECENTLY ADDED BOOKS (compact) -->
<div class="dash-card" style="overflow:hidden;margin-bottom:24px;">
    <div style="background:#f0fdf4;padding:12px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px;">
        <i class="fas fa-book" style="color:var(--green-mid);font-size:0.9rem;"></i>
        <span style="font-size:0.8rem;font-weight:600;color:var(--green-deep);">Recently Added Books</span>
    </div>
    @forelse($recentBooks as $book)
    <div class="book-row" style="padding:10px 20px;">
        <div style="width:28px;height:28px;background:var(--green-pale);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <i class="fas fa-book" style="color:var(--green-mid);font-size:0.7rem;"></i>
        </div>
        <div style="flex:1;min-width:0;">
            <p style="font-size:0.8rem;font-weight:500;color:var(--charcoal);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $book->title ?? 'N/A' }}</p>
            <p style="font-size:0.7rem;color:var(--muted);">{{ $book->author ?? 'N/A' }} • {{ $book->category->name ?? 'Uncategorized' }}</p>
        </div>
        <span style="font-size:0.65rem;color:var(--muted);white-space:nowrap;flex-shrink:0;">{{ $book->created_at->diffForHumans() ?? 'Recently' }}</span>
    </div>
    @empty
    <div style="padding:20px;text-align:center;color:var(--muted);font-size:0.8rem;">
        <i class="fas fa-info-circle" style="font-size:1rem;display:block;margin-bottom:6px;opacity:.4;"></i>
        No books added yet
    </div>
    @endforelse
    @if($recentBooks->count() > 0)
    <div style="padding:8px 20px;background:#fafcf9;border-top:1px solid var(--border);text-align:right;">
        <a href="{{ route('admin.books.index') }}"
           style="font-size:0.7rem;color:var(--green-mid);font-weight:500;text-decoration:none;">
            View all books &rarr;
        </a>
    </div>
    @endif
</div>



<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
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
            maintainAspectRatio: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { font: { size: 11, family: 'DM Sans' }, padding: 12, boxWidth: 12 }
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
                pointRadius: 5,
                pointHoverRadius: 7
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true,
            plugins: {
                legend: { position: 'top', labels: { font: { size: 11, family: 'DM Sans' } } }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    min: 0,
                    grid: { color: '#e8f5ee' },
                    ticks: {
                        stepSize: 10,
                        font: { size: 11 }
                    }
                },
                x: { grid: { display: false }, ticks: { font: { size: 11 } } }
            }
        }
    });

    // User Registration Statistics – FIXED (weekly, last 8 weeks)
    // Rotated x‑axis labels to prevent overlap
    const ctx3 = document.getElementById('registrationChart').getContext('2d');
    new Chart(ctx3, {
        type: 'line',
        data: {
            labels: {!! json_encode(collect($weeklyRegistrations)->pluck('week')) !!},
            datasets: [{
                label: 'New Registrations',
                data: {!! json_encode(collect($weeklyRegistrations)->pluck('count')) !!},
                borderColor: '#22c55e',
                backgroundColor: 'rgba(34,197,94,0.10)',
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
            maintainAspectRatio: true,
            plugins: {
                legend: { position: 'top', labels: { font: { size: 10, family: 'DM Sans' } } },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' ' + context.parsed.y + ' new borrower' + (context.parsed.y === 1 ? '' : 's');
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100,
                    min: 0,
                    grid: { color: '#e8f5ee' },
                    ticks: {
                        stepSize: 10,
                        font: { size: 10 }
                    }
                },
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { size: 9 },
                        maxRotation: 45,
                        minRotation: 30,
                        autoSkip: true,
                        maxTicksLimit: 10
                    }
                }
            }
        }
    });
</script>

@endsection