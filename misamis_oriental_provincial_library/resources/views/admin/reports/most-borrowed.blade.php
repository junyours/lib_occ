@extends('layouts.admin')

@section('content')
<div class="container mx-auto">
    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-6">
        <form method="GET" action="{{ route('admin.reports.most-borrowed') }}" class="flex flex-wrap gap-4 items-end">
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
                <label class="block text-sm font-medium text-gray-700 mb-1">Limit</label>
                <select name="limit" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="10" {{ request('limit') == 10 ? 'selected' : '' }}>Top 10</option>
                    <option value="20" {{ request('limit') == 20 ? 'selected' : '' }}>Top 20</option>
                    <option value="50" {{ request('limit') == 50 ? 'selected' : '' }}>Top 50</option>
                </select>
            </div>
            <div>
                <button type="submit" class="bg-gray-800 text-white px-4 py-2 rounded-lg">Filter</button>
                <a href="{{ route('admin.reports.most-borrowed') }}" class="ml-2 text-gray-600 underline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Export Buttons -->
    <div class="flex gap-3 mb-6">
        <a href="{{ route('admin.reports.most-borrowed.excel', request()->query()) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.most-borrowed.pdf', request()->query()) }}" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Most Borrowed Table -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Rank</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Author</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Times Borrowed</th>
                </tr>
            </thead>
            <tbody>
                @forelse($mostBorrowedPaginated as $index => $book)
                <tr>
                    <td class="px-4 py-3 text-sm">{{ $mostBorrowedPaginated->firstItem() + $index }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->book->title ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->book->author ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->book->category->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->borrow_count }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-4">No data found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">
            {{ $mostBorrowedPaginated->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection