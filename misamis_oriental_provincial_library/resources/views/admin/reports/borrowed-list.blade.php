@extends('layouts.admin')

@section('content')
<div class="container mx-auto">
    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-6">
        <form method="GET" action="{{ route('admin.reports.borrowed-list') }}" class="flex flex-wrap gap-4 items-end">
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
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="status" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All</option>
                    <option value="borrowed" {{ request('status') == 'borrowed' ? 'selected' : '' }}>Borrowed</option>
                    <option value="returned" {{ request('status') == 'returned' ? 'selected' : '' }}>Returned</option>
                </select>
            </div>
            <div>
                <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-lg">Filter</button>
                <a href="{{ route('admin.reports.borrowed-list') }}" class="ml-2 text-gray-600 underline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Export Buttons -->
    <div class="flex gap-3 mb-6">
        <a href="{{ route('admin.reports.borrowed-list.excel', request()->query()) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.borrowed-list.pdf', request()->query()) }}" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Borrowed Books Table -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrower</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Book Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrowed Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Returned Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($borrowings as $borrow)
                <tr>
                    <td class="px-4 py-3 text-sm">{{ $borrow->borrower_name }}</td>
                    <td class="px-4 py-3 text-sm">{{ $borrow->book->title ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $borrow->borrowed_at ? $borrow->borrowed_at->format('M d, Y') : '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $borrow->returned_at ? $borrow->returned_at->format('M d, Y') : '—' }}</td>
                    <td class="px-4 py-3 text-sm">
                        @if($borrow->returned_at)
                            <span class="bg-green-100 text-green-800 px-2 py-1 rounded">Returned</span>
                        @else
                            <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded">Borrowed</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-4">No borrowings found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">
            {{ $borrowings->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection