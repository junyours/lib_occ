@extends('layouts.admin')

@section('content')
<div class="container mx-auto">
    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-6">
        <form method="GET" action="{{ route('admin.reports.overdue') }}" class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Day</label>
                <input type="date" name="day" value="{{ request('day') }}" class="border border-gray-300 rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Month</label>
                <input type="month" name="month" value="{{ request('month') }}" class="border border-gray-300 rounded-lg px-3 py-2">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                <select name="year" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All Years</option>
                    @for($i = date('Y'); $i >= 2000; $i--)
                        <option value="{{ $i }}" {{ request('year') == $i ? 'selected' : '' }}>{{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div>
                <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-lg">Filter</button>
                <a href="{{ route('admin.reports.overdue') }}" class="ml-2 text-gray-600 underline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Export Buttons -->
    <div class="flex gap-3 mb-6">
        <a href="{{ route('admin.reports.overdue-loans.excel', request()->query()) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.overdue-loans.pdf', request()->query()) }}" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Overdue Loans Table -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrower</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Book Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrow Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Due Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Overdue</th>
                </tr>
            </thead>
            <tbody>
                @forelse($overdueLoans as $loan)
                <tr>
                    <td class="px-4 py-3 text-sm">{{ $loan->borrower->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $loan->book->title ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $loan->borrowed_at ? $loan->borrowed_at->format('M d, Y') : '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $loan->due_date ? $loan->due_date->format('M d, Y') : '—' }}</td>
                    <td class="px-4 py-3 text-sm text-red-600">
                        {{ $loan->due_date ? $loan->due_date->diffInDays(now()) : 0 }} days
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-4">No overdue loans found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">
            {{ $overdueLoans->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection