@extends('layouts.admin')

@section('content')
<div class="px-6 py-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="{{ route('admin.loans.index') }}" class="text-gray-600 hover:text-gray-900">← Back</a>
        <h2 class="text-2xl font-bold text-gray-800">Loan Details</h2>
    </div>

    <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
        <h3 class="text-lg font-semibold border-b pb-2 mb-4">Book Information</h3>
        <div class="space-y-2">
            <p><strong>Title:</strong> {{ $loan->book->title ?? 'N/A' }}</p>
            <p><strong>Author:</strong> {{ $loan->book->author ?? 'N/A' }}</p>
            <p><strong>Copy Barcode:</strong> {{ $loan->copy->barcode ?? '—' }}</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm p-6">
        <h3 class="text-lg font-semibold border-b pb-2 mb-4">Transaction Information</h3>
        <div class="space-y-2">
            <p><strong>Borrowed Date:</strong> {{ $loan->borrowed_at ? $loan->borrowed_at->format('F d, Y H:i') : '—' }}</p>
            <p><strong>Due Date:</strong>
                @if($loan->due_date)
                    {{ $loan->due_date->format('F d, Y H:i') }}
                @elseif(($loan->type ?? '') === 'borrowed_in')
                    <span class="text-gray-500">— (library use, no due date)</span>
                @else
                    <span class="text-gray-500">—</span>
                @endif
            </p>
            <p><strong>Returned Date:</strong> {{ $loan->returned_at ? $loan->returned_at->format('F d, Y H:i') : '—' }}</p>
            <p><strong> Transaction Type:</strong>
                @if(($loan->type ?? '') === 'borrowed_in')
                    <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">In‑Library</span>
                @elseif(($loan->type ?? '') === 'borrowed_out')
                    <span class="bg-purple-100 text-purple-800 px-2 py-1 rounded-full text-xs">Take Home</span>
                @else
                    —
                @endif
            </p>
            <p><strong>Status:</strong>
                @php
                    $status = 'active';
                    if ($loan->returned_at) {
                        $status = 'returned';
                    } elseif ($loan->type === 'borrowed_in') {
                        $status = 'active';
                    } elseif ($loan->due_date && $loan->due_date->isPast()) {
                        $status = 'overdue';
                    }
                @endphp
                @if($status === 'returned')
                    <span class="bg-green-100 text-green-800 px-2 py-1 rounded-full text-xs">Returned</span>
                @elseif($status === 'overdue')
                    <span class="bg-red-100 text-red-800 px-2 py-1 rounded-full text-xs">Overdue</span>
                @else
                    <span class="bg-yellow-100 text-yellow-800 px-2 py-1 rounded-full text-xs">Active</span>
                @endif
            </p>
        </div>
    </div>

    @if(!$loan->returned_at && $loan->type !== 'borrowed_in')
    <div class="mt-6 flex justify-end">
        <form action="{{ route('admin.loans.return', $loan) }}" method="POST">
            @csrf
            @method('PUT')
            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700">
                Mark as Returned
            </button>
        </form>
    </div>
    @endif
</div>
@endsection