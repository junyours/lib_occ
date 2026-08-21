<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Inventory Report</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1c2b22;
            background: #fff;
            padding: 28px 32px;
        }

        /* ── Header ── */
        .header {
            margin-bottom: 20px;
        }

        .header-top {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 14px;
            border-bottom: 2.5px solid #0f4c2a;
            margin-bottom: 14px;
        }

        .logo {
            height: 52px;
            width: 52px;
            border-radius: 8px;
        }

        .lib-info .lib-name {
            font-family: 'DejaVu Serif', serif;
            font-size: 15px;
            font-weight: bold;
            color: #0f4c2a;
            line-height: 1.2;
        }

        .lib-info .lib-sub {
            font-size: 9px;
            color: #5a7265;
            margin-top: 3px;
        }

        .report-meta {
            margin-left: auto;
            text-align: right;
        }

        .report-meta .report-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #5a7265;
            font-weight: bold;
        }

        .report-meta .report-date {
            font-size: 9px;
            color: #1c2b22;
            margin-top: 2px;
        }

        /* ── Title strip ── */
        .title-strip {
            background: #0f4c2a;
            color: #fff;
            padding: 10px 16px;
            border-radius: 7px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .title-strip h1 {
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 0.03em;
        }

        .title-strip .badge {
            font-size: 8px;
            background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 99px;
            padding: 3px 10px;
            font-weight: bold;
            color: #a7f3c8;
        }

        /* ── Filter pills ── */
        .filters {
            margin-bottom: 14px;
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .filter-pill {
            background: #f0fdf4;
            border: 1px solid #c6e8d4;
            border-radius: 99px;
            padding: 3px 10px;
            font-size: 8.5px;
            color: #1a7a42;
            font-weight: bold;
        }

        .filter-pill span {
            color: #5a7265;
            font-weight: normal;
        }

        /* ── Table ── */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5px;
        }

        thead tr {
            background: #0f4c2a;
        }

        thead th {
            padding: 8px 10px;
            color: #dcfce7;
            font-weight: bold;
            text-align: left;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            border: none;
        }

        thead th.text-center { text-align: center; }

        tbody tr:nth-child(even) {
            background: #f0fdf4;
        }

        tbody tr:nth-child(odd) {
            background: #fff;
        }

        tbody td {
            padding: 7px 10px;
            color: #1c2b22;
            border-bottom: 1px solid #e6f8ed;
            vertical-align: middle;
        }

        td.text-center { text-align: center; }

        td.book-title {
            font-weight: bold;
            color: #0f4c2a;
        }

        td.mono {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 8.5px;
            color: #5a7265;
        }

        .count-badge {
            display: inline-block;
            border-radius: 4px;
            padding: 2px 7px;
            font-weight: bold;
            font-size: 8.5px;
        }

        .count-badge.available {
            background: #dcfce7;
            color: #1a7a42;
        }

        .count-badge.available.low {
            background: #fee2e2;
            color: #b91c1c;
        }

        .count-badge.borrowed {
            background: #fef3c7;
            color: #92400e;
        }

        .count-badge.lost {
            background: #fee2e2;
            color: #b91c1c;
        }

        .count-badge.neutral {
            background: #f0fdf4;
            color: #5a7265;
        }

        /* ── Empty state ── */
        .empty-row td {
            text-align: center;
            padding: 24px;
            color: #5a7265;
            font-style: italic;
        }

        /* ── Summary bar ── */
        .summary-bar {
            display: flex;
            gap: 0;
            margin-top: 14px;
            border: 1px solid #c6e8d4;
            border-radius: 8px;
            overflow: hidden;
        }

        .summary-item {
            flex: 1;
            padding: 8px 12px;
            border-right: 1px solid #c6e8d4;
            background: #f0fdf4;
        }

        .summary-item:last-child {
            border-right: none;
        }

        .summary-item .s-label {
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #5a7265;
            font-weight: bold;
        }

        .summary-item .s-val {
            font-size: 13px;
            font-weight: bold;
            color: #0f4c2a;
            margin-top: 2px;
        }

        /* ── Footer ── */
        .footer {
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px solid #c6e8d4;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .footer-left {
            font-size: 8.5px;
            color: #5a7265;
        }

        .footer-right {
            font-size: 8px;
            color: #5a7265;
            text-align: right;
        }

        .footer-badge {
            display: inline-block;
            background: #0f4c2a;
            color: #dcfce7;
            border-radius: 4px;
            padding: 2px 7px;
            font-size: 7.5px;
            font-weight: bold;
        }
    </style>
</head>
<body>

    {{-- ── Header ── --}}
    <div class="header">
        <div class="header-top">
            <img src="{{ public_path('storage/images/lib.png') }}" class="logo" alt="Library Logo">
            <div class="lib-info">
                <div class="lib-name">Misamis Oriental Provincial Library</div>
                <div class="lib-sub">Cagayan de Oro City, Misamis Oriental</div>
            </div>
            <div class="report-meta">
                <div class="report-label">Report Generated</div>
                <div class="report-date">{{ now()->format('F d, Y') }} &nbsp;·&nbsp; {{ now()->format('h:i A') }}</div>
            </div>
        </div>
    </div>

    {{-- ── Title strip ── --}}
    <div class="title-strip">
        <h1>📦 Inventory Report</h1>
        <span class="badge">OFFICIAL DOCUMENT</span>
    </div>

    {{-- ── Active filters ── --}}
    @php
        $categoryName = request('category') ? (\App\Models\Category::find(request('category'))->name ?? 'N/A') : null;
    @endphp
    @if($categoryName || request('year'))
    <div class="filters">
        <span style="font-size:8.5px;color:#5a7265;line-height:22px;font-weight:bold;">FILTERS:</span>
        @if($categoryName)
            <span class="filter-pill">Category: <span>{{ $categoryName }}</span></span>
        @endif
        @if(request('year'))
            <span class="filter-pill">Year: <span>{{ request('year') }}</span></span>
        @endif
    </div>
    @endif

    {{-- ── Table ── --}}
    <table>
        <thead>
            <tr>
                <th style="width:22%;">Title</th>
                <th style="width:16%;">Author</th>
                <th style="width:14%;">ISBN</th>
                <th style="width:14%;">Category</th>
                <th class="text-center" style="width:8.5%;">Total</th>
                <th class="text-center" style="width:9%;">Available</th>
                <th class="text-center" style="width:9%;">Borrowed</th>
                <th class="text-center" style="width:9%;">Lost/Damaged</th>
            </tr>
        </thead>
        <tbody>
            @forelse($books as $book)
            <tr>
                <td class="book-title">{{ $book->title }}</td>
                <td>{{ $book->author }}</td>
                <td class="mono">{{ $book->isbn ?? '—' }}</td>
                <td>{{ $book->category->name ?? '—' }}</td>
                <td class="text-center">
                    <span class="count-badge neutral">{{ $book->total_copies }}</span>
                </td>
                <td class="text-center">
                    <span class="count-badge available {{ $book->available_copies == 0 ? 'low' : '' }}">{{ $book->available_copies }}</span>
                </td>
                <td class="text-center">
                    <span class="count-badge borrowed">{{ $book->borrowed_copies ?? 0 }}</span>
                </td>
                <td class="text-center">
                    <span class="count-badge lost">{{ $book->lost_damaged_copies ?? 0 }}</span>
                </td>
            </tr>
            @empty
            <tr class="empty-row">
                <td colspan="8">No books found for the selected filters.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ── Summary bar ── --}}
    @if($books->count() > 0)
    <div class="summary-bar">
        <div class="summary-item">
            <div class="s-label">Total Titles</div>
            <div class="s-val">{{ $books->count() }}</div>
        </div>
        <div class="summary-item">
            <div class="s-label">Total Copies</div>
            <div class="s-val">{{ $books->sum('total_copies') }}</div>
        </div>
        <div class="summary-item">
            <div class="s-label">Available</div>
            <div class="s-val">{{ $books->sum('available_copies') }}</div>
        </div>
        <div class="summary-item">
            <div class="s-label">Borrowed</div>
            <div class="s-val">{{ $books->sum('borrowed_copies') }}</div>
        </div>
        <div class="summary-item">
            <div class="s-label">Lost/Damaged</div>
            <div class="s-val">{{ $books->sum('lost_damaged_copies') }}</div>
        </div>
    </div>
    @endif

    {{-- ── Footer ── --}}
    <div class="footer">
        <div class="footer-left">
            <span class="footer-badge">CONFIDENTIAL</span>
            &nbsp; Misamis Oriental Provincial Library — Inventory Report
        </div>
        <div class="footer-right">
            This document is system-generated and requires no signature.<br>
            {{ now()->format('F d, Y \a\t h:i A') }}
        </div>
    </div>

</body>
</html>