<!DOCTYPE html>
<html>
<head>
    @php
    $adminSetting = \App\Models\AdminSetting::getGlobalSettings();

    $logoPath = $adminSetting->logo_path
        ? storage_path('app/public/' . $adminSetting->logo_path)
        : public_path('storage/images/adaptive-icon.png');
    @endphp
    <meta charset="utf-8">
    <title>Transactions Report</title>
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
        .header { margin-bottom: 20px; }
        .header-top {
            display: flex; align-items: center; gap: 14px;
            padding-bottom: 14px; border-bottom: 2.5px solid #0f4c2a; margin-bottom: 14px;
        }
        .logo { height: 52px; width: 52px; border-radius: 8px; }
        .lib-info .lib-name {
            font-family: 'DejaVu Serif', serif; font-size: 15px;
            font-weight: bold; color: #0f4c2a; line-height: 1.2;
        }
        .lib-info .lib-sub { font-size: 9px; color: #5a7265; margin-top: 3px; }
        .report-meta { margin-left: auto; text-align: right; }
        .report-meta .report-label {
            font-size: 8px; text-transform: uppercase; letter-spacing: 0.06em;
            color: #5a7265; font-weight: bold;
        }
        .report-meta .report-date { font-size: 9px; color: #1c2b22; margin-top: 2px; }

        /* ── Title strip ── */
        .title-strip {
            background: #0f4c2a; color: #fff; padding: 10px 16px; border-radius: 7px;
            display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;
        }
        .title-strip h1 { font-size: 13px; font-weight: bold; letter-spacing: 0.03em; }
        .title-strip .badge {
            font-size: 8px; background: rgba(255,255,255,0.18); border: 1px solid rgba(255,255,255,0.3);
            border-radius: 99px; padding: 3px 10px; font-weight: bold; color: #a7f3c8;
        }

        /* ── Filter pills ── */
        .filters-row {
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .filter-label {
            font-size: 9px; color: #5a7265; font-weight: bold;
            text-transform: uppercase; letter-spacing: 0.05em;
        }
        .filter-pill {
            display: inline-flex; align-items: center;
            background-color: #ffffff; border: 1.5px solid #86efac; color: #166534;
            padding: 4px 12px; border-radius: 99px; font-size: 9.5px; font-weight: bold; line-height: 1;
        }

        /* ── Table ── */
        table { width: 100%; border-collapse: collapse; font-size: 9.5px; }
        thead tr { background: #0f4c2a; }
        thead th {
            padding: 8px 10px; color: #dcfce7; font-weight: bold; text-align: left;
            font-size: 8px; text-transform: uppercase; letter-spacing: 0.07em; border: none;
        }
        tbody tr:nth-child(even) { background: #f0fdf4; }
        tbody tr:nth-child(odd) { background: #fff; }
        tbody td {
            padding: 7px 10px; color: #1c2b22; border-bottom: 1px solid #e6f8ed; vertical-align: middle;
        }
        
        .empty-row td {
            text-align: center; padding: 24px; color: #5a7265; font-style: italic;
        }

        /* ── Summary bar ── */
        .summary-bar {
            display: flex; gap: 0; margin-top: 14px; border: 1px solid #c6e8d4;
            border-radius: 8px; overflow: hidden;
        }
        .summary-item { flex: 1; padding: 8px 12px; background: #f0fdf4; border-right: 1px solid #c6e8d4; }
        .summary-item:last-child { border-right: none; }
        .summary-item .s-label { font-size: 7.5px; text-transform: uppercase; letter-spacing: 0.06em; color: #5a7265; font-weight: bold; }
        .summary-item .s-val { font-size: 13px; font-weight: bold; color: #0f4c2a; margin-top: 2px; }

        /* ── Footer ── */
        .footer {
            margin-top: 22px; padding-top: 10px; border-top: 1px solid #c6e8d4;
            display: flex; align-items: center; justify-content: space-between;
        }
        .footer-left { font-size: 8.5px; color: #5a7265; }
        .footer-right { font-size: 8px; color: #5a7265; text-align: right; }
        .footer-badge { display: inline-block; background: #0f4c2a; color: #dcfce7; border-radius: 4px; padding: 2px 7px; font-size: 7.5px; font-weight: bold; }
    </style>
</head>
<body>

    {{-- ── Header ── --}}
    <div class="header">
        <div class="header-top">
            <img src="{{ $logoPath }}" class="logo" alt="Library Logo">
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
        <h1>📖 Transactions Report</h1>
        <span class="badge">OFFICIAL DOCUMENT</span>
    </div>

    {{-- ── Filter Text ── --}}
    @if(isset($filterText) && $filterText !== 'All Transactions')
    <div class="filters-row">
        <span class="filter-label">FILTERS:</span>
        <span class="filter-pill">{{ $filterText }}</span>
    </div>
    @endif

    {{-- ── Table ── --}}
    <table>
        <thead>
            <tr>
                <th style="width:18%;">Borrower</th>
                <th style="width:18%;">Book Title</th>
                <th style="width:10%;">Barcode</th>
                <th style="width:12%;">Type</th> {{-- ✅ NEW COLUMN --}}
                <th style="width:10%;">Date</th>
                <th style="width:10%;">Due</th>
                <th style="width:10%;">Returned</th>
                <th style="width:6%; text-align:center;">Status</th>
                <th style="width:6%;">Confirmed</th>
            </tr>
        </thead>
        <tbody>
            @forelse($transactions as $t)
            <tr>
                <td style="font-weight:bold;">{{ $t->borrower->first_name ?? '' }} {{ $t->borrower->last_name ?? '' }}</td>
                <td>{{ $t->book->title ?? '—' }}</td>
                <td style="font-family:monospace; font-size:8.5px;">{{ $t->copy->barcode ?? '—' }}</td>
                <td>{{ $t->type === 'borrowed_out' ? 'Borrowed-Out' : 'Borrowed-In' }}</td> {{-- ✅ TYPE CELL --}}
                <td>{{ $t->created_at->format('M d, Y') }}</td>
                <td>{{ $t->due_date ? $t->due_date->format('M d, Y') : '—' }}</td>
                <td>{{ $t->returned_at ? $t->returned_at->format('M d, Y') : '—' }}</td>
                <td style="text-align:center;">{{ $t->returned_at ? 'Returned' : 'Borrowed' }}</td>
                <td>{{ $t->processedBy->name ?? '—' }}</td>
            </tr>
            @empty
            <tr class="empty-row">
                <td colspan="9">No transactions found for the selected filters.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ── Summary bar ── --}}
    @if(isset($totalTransactions) && $totalTransactions > 0)
    <div class="summary-bar">
        <div class="summary-item">
            <div class="s-label">Total Transactions</div>
            <div class="s-val">{{ $totalTransactions }}</div>
        </div>
        <div class="summary-item">
            <div class="s-label">Borrowed-In</div>
            <div class="s-val">{{ $totalBorrowedIn ?? 0 }}</div>
        </div>
        <div class="summary-item">
            <div class="s-label">Borrowed-Out</div>
            <div class="s-val">{{ $totalBorrowedOut ?? 0 }}</div>
        </div>
    </div>
    @endif

    {{-- ── Footer ── --}}
    <div class="footer">
        <div class="footer-left">
            <span class="footer-badge">CONFIDENTIAL</span>
            &nbsp; Misamis Oriental Provincial Library — Transactions Report
        </div>
        <div class="footer-right">
            This document is system-generated and requires no signature.<br>
            {{ now()->format('F d, Y \a\t h:i A') }}
        </div>
    </div>

</body>
</html>