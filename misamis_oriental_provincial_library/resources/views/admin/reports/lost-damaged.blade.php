@extends('layouts.admin')

@section('content')
<div class="container mx-auto">
    <!-- Filter Form -->
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-6">
        <form method="GET" action="{{ route('admin.reports.lost-damaged') }}" class="flex flex-wrap gap-4 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                <select name="type" class="border border-gray-300 rounded-lg px-3 py-2">
                    <option value="">All</option>
                    <option value="lost" {{ request('type') == 'lost' ? 'selected' : '' }}>Lost</option>
                    <option value="damaged" {{ request('type') == 'damaged' ? 'selected' : '' }}>Damaged</option>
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
                <a href="{{ route('admin.reports.lost-damaged') }}" class="ml-2 text-gray-600 underline">Reset</a>
            </div>
        </form>
    </div>

    <!-- Export Buttons (optional – you may need to create these routes) -->
    <div class="flex gap-3 mb-6">
        <a href="{{ route('admin.reports.lost-damaged.excel', request()->query()) }}" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.lost-damaged.pdf', request()->query()) }}" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Lost/Damaged Table -->
    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Book Title</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ISBN</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reason</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Reported Date</th>
                </tr>
            </thead>
            <tbody>
                @forelse($lostDamagedBooks as $item)
                <tr>
                    <td class="px-4 py-3 text-sm">{{ $item->book->title ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $item->book->isbn ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">
                        <span class="px-2 py-1 rounded {{ $item->status == 'lost' ? 'bg-red-100 text-red-800' : 'bg-orange-100 text-orange-800' }}">
                            {{ ucfirst($item->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-sm">{{ $item->reason ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ $item->created_at ? $item->created_at->format('M d, Y') : '—' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-4">No lost/damaged records found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">
            {{ $lostDamagedBooks->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection