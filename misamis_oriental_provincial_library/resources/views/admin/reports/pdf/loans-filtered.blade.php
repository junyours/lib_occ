<!DOCTYPE html>
<html>
<head>
    <title>{{ $period }} Loans Report</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .header { text-align: center; margin-bottom: 30px; }
        h1 { color: #1e3a8a; margin-bottom: 5px; }
        .date { color: #64748b; font-size: 14px; }
        .period-badge { 
            display: inline-block; 
            background: #e0e7ff; 
            padding: 4px 12px; 
            border-radius: 20px; 
            font-size: 12px;
            margin-top: 10px;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #4f46e5; color: white; }
        .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #94a3b8; }
        .summary { margin-top: 20px; padding: 15px; background: #f1f5f9; border-radius: 8px; }
        .summary h3 { margin: 0 0 10px 0; color: #1e293b; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Library Loan Report</h1>
        <div class="date">{{ $period }} Report: {{ $reportDate }}</div>
        <div class="period-badge">{{ $period }} Summary</div>
    </div>

    @php
        $totalBorrowers = $loans->unique('user_id')->count();
        $totalBooks = $loans->count();
        $totalOverdue = $loans->filter(function($loan) {
            return $loan->status === 'borrowed' && $loan->due_date < now();
        })->count();
    @endphp

    <div class="summary">
        <h3>Report Summary</h3>
        <p><strong>📚 Total Books Borrowed:</strong> {{ $totalBooks }}</p>
        <p><strong>👥 Unique Borrowers:</strong> {{ $totalBorrowers }}</p>
        <p><strong>⚠️ Overdue Books:</strong> {{ $totalOverdue }}</p>
        <p><strong>📅 Report Period:</strong> {{ $reportDate }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Borrower</th>
                <th>Book Title</th>
                <th>Borrowed Date</th>
                <th>Due Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($loans as $loan)
            <tr>
                <td>{{ $loan->id }}</td>
                <td>{{ $loan->borrower->name ?? 'N/A' }}</td>
                <td>{{ $loan->book->title ?? 'N/A' }}</td>
                <td>{{ $loan->borrowed_at->format('Y-m-d') }}</td>
                <td class="{{ $loan->isOverdue() ? 'overdue' : '' }}">{{ $loan->due_date->format('Y-m-d') }}</td>
                <td>
                    @if($loan->status == 'returned')
                        ✓ Returned
                    @elseif($loan->isOverdue())
                        ⚠ Overdue
                    @else
                        Active
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" style="text-align: center;">No loans found for this period</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Generated on {{ now()->format('F d, Y h:i A') }} | Library Management System</p>
    </div>
</body>
</html>