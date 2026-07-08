@extends('layouts.admin')

@section('content')
<div class="container mx-auto">
    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-6">
        <form method="GET" action="{{ route('admin.reports.inventory') }}" class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Category</label>
                <select name="category" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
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
                <a href="{{ route('admin.reports.inventory') }}" class="ml-2 text-gray-600 underline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Export Buttons -->
    <div class="flex gap-3 mb-6">
        <a href="{{ route('admin.reports.inventory.excel', request()->query()) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.inventory.pdf', request()->query()) }}" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Inventory Table -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Author</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ISBN</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Category</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total Copies</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Available</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrowed</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Lost/Damaged</th>
                </tr>
            </thead>
            <tbody>
                @forelse($books as $book)
                <tr>
                    <td class="px-4 py-3 text-sm">{{ $book->title }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->author }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->isbn }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->category->name ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->total_copies }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->available_copies }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->borrowed_copies ?? 0 }}</td>
                    <td class="px-4 py-3 text-sm">{{ $book->lost_damaged_copies ?? 0 }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-4">No books found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">
            {{ $books->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection