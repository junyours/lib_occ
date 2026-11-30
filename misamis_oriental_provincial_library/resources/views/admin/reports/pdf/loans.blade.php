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
    <title>Active Loans Report</title>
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

        /* ── Filter pills (Exact Design) ── */
        .filters-row {
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .filter-label {
            font-size: 9px;
            color: #5a7265;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 0;
            padding: 0;
            line-height: 1;
            display: flex;
            align-items: center;
        }
        .filter-pill {
            display: inline-flex;
            align-items: center;
            background-color: #ffffff;
            border: 1.5px solid #86efac;
            color: #166534;
            padding: 4px 12px;
            border-radius: 99px;
            font-size: 9.5px;
            font-weight: bold;
            line-height: 1;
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

        .overdue-text { color: #dc2626; font-weight: bold; }

        .empty-row td {
            text-align: center; padding: 24px; color: #5a7265; font-style: italic;
        }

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
        <h1>📖 Active Loans Report</h1>
        <span class="badge">OFFICIAL DOCUMENT</span>
    </div>

    {{-- ✅ KINI ANG MUGAWAS NGA FILTER TEXT --}}
    @if(isset($filterText) && $filterText !== 'All Active Loans')
    <div class="filters-row">
        <span class="filter-label">FILTERS:</span>
        <span class="filter-pill">{{ $filterText }}</span>
    </div>
    @endif

    {{-- ── Table ── --}}
    <table>
        <thead>
            <tr>
                <th style="width:25%;">Borrower Name</th>
                <th style="width:30%;">Book Title</th>
                <th style="width:15%;">Borrow Date</th>
                <th style="width:15%;">Due Date</th>
                <th style="width:15%; text-align:center;">Days Overdue</th>
            </tr>
        </thead>
        <tbody>
            @forelse($loans as $loan)
            <tr>
                <td>{{ $loan->borrower->full_name ?? '—' }}</td>
                <td>{{ $loan->book->title ?? '—' }}</td>
                <td>{{ $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y') : '—' }}</td>
                <td>{{ $loan->due_date ? $loan->due_date->format('M d, Y') : '—' }}</td>
                <td style="text-align:center;">
                    @if($loan->due_date && $loan->due_date->isPast())
                        <span class="overdue-text">{{ $loan->due_date->diffInDays(now()) }} days</span>
                    @else
                        —
                    @endif
                </td>
            </tr>
            @empty
            <tr class="empty-row">
                <td colspan="5">No active loans found for the selected filters.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ── Footer ── --}}
    <div class="footer">
        <div class="footer-left">
            <span class="footer-badge">CONFIDENTIAL</span>
            &nbsp; Misamis Oriental Provincial Library — Active Loans Report
        </div>
        <div class="footer-right">
            This document is system-generated and requires no signature.<br>
            {{ now()->format('F d, Y \a\t h:i A') }}
        </div>
    </div>

</body>
</html>