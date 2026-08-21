<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Unreturn Report</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 25px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0;
            color: #1a7a42;
        }
        .header p {
            color: #666;
            margin: 5px 0 0;
            font-size: 11px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th {
            background: #f3f4f6;
            font-weight: bold;
            padding: 8px 10px;
            border: 1px solid #ddd;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
        }
        td {
            padding: 7px 10px;
            border: 1px solid #ddd;
            font-size: 11px;
        }
        .overdue {
            color: #dc2626;
            font-weight: bold;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #ddd;
            padding-top: 10px;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>Active Loans Report</h1>
        <p>Generated: {{ now()->format('F d, Y h:i A') }}</p>
        @if(request('day'))
            <p>Day: <strong>{{ request('day') }}</strong></p>
        @endif
        @if(request('month'))
            <p>Month: <strong>{{ request('month') }}</strong></p>
        @endif
        @if(request('year'))
            <p>Year: <strong>{{ request('year') }}</strong></p>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Borrower Name</th>
                <th>Book Title</th>
                <th>Borrow Date</th>
                <th>Due Date</th>
                <th>Days Overdue</th>
            </tr>
        </thead>
        <tbody>
            @forelse($loans as $loan)
            <tr>
                <td>{{ $loan->borrower->full_name ?? '—' }}</td>
                <td>{{ $loan->book->title ?? '—' }}</td>
                <td>{{ $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y') : '—' }}</td>
                <td>{{ $loan->due_date ? $loan->due_date->format('M d, Y') : '—' }}</td>
                <td class="overdue">
                    @if($loan->due_date && $loan->due_date->isPast())
                        {{ $loan->due_date->diffInDays(now()) }} days
                    @else
                        —
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" style="text-align:center; padding:20px;">No active loans found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Misamis Oriental Provincial Library — Active Loans Report</p>
    </div>

</body>
</html>