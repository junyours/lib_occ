@extends('layouts.admin')

@section('content')
<div class="px-6 py-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800">Overdue Books</h2>
        <a href="{{ route('admin.loans.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">← Back to Loans</a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <!-- ID column removed -->
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrower</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Book</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrowed Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Due Date</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Days Overdue</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($overdueLoans as $loan)
                <tr>
                    <td class="px-4 py-3 text-sm">{{ $loan->borrower_full_name }}</td>
                    <td class="px-4 py-3 text-sm">{{ $loan->book->title ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm">{{ optional($loan->borrowed_at)->format('M d, Y') ?? '—' }}</td>
                    <td class="px-4 py-3 text-sm text-red-600 font-bold">
                        {{ optional($loan->due_date)->format('M d, Y') ?? '—' }}
                        <span class="ml-1 bg-red-100 text-red-800 text-xs px-1 rounded">Overdue</span>
                    </td>
                    <td class="px-4 py-3 text-sm">{{ $loan->due_date ? now()->diffInDays($loan->due_date) : '—' }} days</td>
                    <td class="px-4 py-3 text-sm whitespace-nowrap">
                        <a href="{{ route('admin.loans.show', $loan) }}" class="text-blue-600 hover:text-blue-900 mr-2">View</a>
                        <form action="{{ route('admin.loans.return', $loan) }}" method="POST" class="inline-block">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="text-green-600 hover:text-green-900">Return</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4">No overdue books. Great job!</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="px-6 py-4">{{ $overdueLoans->links() }}</div>
    </div>
</div>
@endsection