@extends('layouts.admin')

@section('content')
<div class="px-6 py-6">
    <!-- Back button & title -->
    <div class="flex items-center justify-between mb-6">
        <a href="{{ url()->previous() }}" class="text-gray-600 hover:text-gray-900">
            ← Back to Manual Borrowings
        </a>
        <h2 class="text-xl font-bold text-gray-800">Loan Details</h2>
        <div></div>
    </div>

    <!-- Header Card (Profile Summary) -->
    <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div class="flex items-start gap-6">
                {{-- Profile image / Avatar --}}
                @if($loan->borrower && $loan->borrower->profile_image_url)
                    <img src="{{ asset('storage/' . $loan->borrower->profile_image_url) }}" class="w-32 h-32 rounded-full object-cover border-2 border-gray-200">
                @else
                    <div class="w-32 h-32 bg-gray-100 rounded-full flex items-center justify-center text-gray-400">
                        <i class="fas fa-user text-5xl"></i>
                    </div>
                @endif

                <div>
                    <h1 class="text-2xl font-bold text-gray-800">
                        {{ $loan->borrower->last_name ?? '—' }},
                        {{ $loan->borrower->first_name ?? '—' }}
                        {{ $loan->borrower->middle_name ?? '' }}
                    </h1>
                    <div class="mt-2">
                        @php
                            if ($loan->type === 'borrowed_in') {
                                $badgeLabel = 'Borrow-In (In-Library)';
                                $badgeClass = 'bg-blue-100 text-blue-700';
                            } else {
                                $badgeLabel = 'Borrow-Out (Take Home)';
                                $badgeClass = 'bg-purple-100 text-purple-700';
                            }
                        @endphp
                        <span class="{{ $badgeClass }} text-xs px-3 py-1 rounded-full font-medium">
                            ● {{ $badgeLabel }}
                        </span>
                    </div>
                    <div class="text-gray-500 text-sm mt-2 space-y-1">
                        <div><i class="fas fa-envelope mr-2"></i>{{ $loan->borrower->email ?? ($loan->borrower->user->email ?? '—') }}</div>
                        <div><i class="fas fa-phone mr-2"></i>{{ $loan->borrower->phone ?? '—' }}</div>
                        <div><i class="fas fa-book mr-2"></i>Loan ID: #{{ $loan->id }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Two-column layout with Alpine toggling -->
    <div class="flex flex-col md:flex-row gap-6" x-data="{ activeSection: 'details' }">

        <!-- Left Sidebar Menu -->
        <div class="md:w-48 flex-shrink-0">
            <div class="bg-white rounded-2xl shadow-sm p-4 sticky top-6">
                <h3 class="font-semibold text-gray-400 text-xs uppercase tracking-wider mb-3">MENU</h3>
                <nav class="space-y-1">
                    <a href="#" @click.prevent="activeSection = 'details'"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg transition text-sm"
                        :class="activeSection === 'details' ? 'bg-blue-50 text-blue-700 font-medium' : 'text-gray-600 hover:bg-gray-100'">
                        <i class="fas fa-file-invoice w-4"></i>
                        <span>Loan Details</span>
                    </a>
                    <a href="#" @click.prevent="activeSection = 'history'"
                        class="flex items-center gap-3 px-3 py-2 rounded-lg transition text-sm"
                        :class="activeSection === 'history' ? 'bg-blue-50 text-blue-700 font-medium' : 'text-gray-600 hover:bg-gray-100'">
                        <i class="fas fa-history w-4"></i>
                        <span>Borrowing History</span>
                    </a>
                </nav>
            </div>
        </div>

        <!-- Right Content Area -->
        <div class="flex-1">

            <!-- Loan Details Section -->
            <div x-show="activeSection === 'details'" x-cloak>
                <h2 class="text-lg font-medium text-gray-800 mb-4">Loan Information</h2>

                <!-- Row 1: Book Info + Transaction Info -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">

                    <!-- Book Information -->
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <h3 class="text-sm font-medium text-blue-600 flex items-center gap-2 border-b pb-3 mb-4">
                            <i class="fas fa-book"></i> Book Information
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="text-gray-400 text-xs">Title</p>
                                <p class="text-gray-800 font-semibold">{{ $loan->book->title ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Author</p>
                                <p class="text-gray-800">{{ $loan->book->author ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Category</p>
                                <p class="text-gray-800">{{ $loan->book->category->name ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Copy Barcode</p>
                                <p class="text-gray-800 font-mono bg-gray-50 px-2 py-1 rounded inline-block">{{ $loan->copy->barcode ?? '—' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Transaction Information -->
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <h3 class="text-sm font-medium text-blue-600 flex items-center gap-2 border-b pb-3 mb-4">
                            <i class="fas fa-file-invoice"></i> Transaction Information
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="text-gray-400 text-xs">Borrowed At</p>
                                <p class="text-gray-800">{{ $loan->borrowed_at ? $loan->borrowed_at->format('F j, Y h:i A') : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Due Date</p>
                                <p class="text-gray-800">{{ $loan->due_date ? $loan->due_date->format('F j, Y h:i A') : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Returned At</p>
                                <p class="text-gray-800">{{ $loan->returned_at ? $loan->returned_at->format('F j, Y h:i A') : '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Status</p>
                                @php
                                    $status = 'active';
                                    if ($loan->returned_at) $status = 'returned';
                                    elseif ($loan->due_date && $loan->due_date->isPast()) $status = 'overdue';
                                @endphp
                                @if($status === 'returned')
                                    <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs font-medium">Returned</span>
                                @elseif($status === 'overdue')
                                    <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs font-medium">Overdue</span>
                                @else
                                    <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full text-xs font-medium">Active</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: Staff Info + Borrower Stats -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <!-- Staff Information -->
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <h3 class="text-sm font-medium text-blue-600 flex items-center gap-2 border-b pb-3 mb-4">
                            <i class="fas fa-user-tie"></i> Staff Information
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="text-gray-400 text-xs">Processed By</p>
                                <p class="text-gray-800">{{ $loan->processedBy->name ?? $loan->createdBy->name ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Created By</p>
                                <p class="text-gray-800">{{ $loan->createdBy->name ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Returned By</p>
                                <p class="text-gray-800">{{ $loan->returnedBy->name ?? '—' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Borrower Stats -->
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <h3 class="text-sm font-medium text-blue-600 flex items-center gap-2 border-b pb-3 mb-4">
                            <i class="fas fa-book-reader"></i> Borrower Stats
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-400 text-xs">Total Borrowings</p>
                                    <p class="text-gray-800 font-bold text-lg">{{ $borrowerStats['total'] }}</p>
                                </div>
                                <div class="w-9 h-9 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-book text-blue-600 text-sm"></i>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-400 text-xs">Currently Borrowed</p>
                                    <p class="text-gray-800 font-semibold">{{ $borrowerStats['active'] }}</p>
                                </div>
                                <div class="w-9 h-9 bg-green-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-book-open text-green-600 text-sm"></i>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-400 text-xs">Returned Books</p>
                                    <p class="text-gray-800 font-semibold">{{ $borrowerStats['returned'] }}</p>
                                </div>
                                <div class="w-9 h-9 bg-emerald-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-check-circle text-emerald-600 text-sm"></i>
                                </div>
                            </div>
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-400 text-xs">Overdue Books</p>
                                    <p class="text-gray-800 font-semibold {{ $borrowerStats['overdue'] > 0 ? 'text-red-600' : '' }}">
                                        {{ $borrowerStats['overdue'] }}
                                    </p>
                                </div>
                                <div class="w-9 h-9 bg-red-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-exclamation-circle text-red-600 text-sm"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Borrowing History Section -->
            <div x-show="activeSection === 'history'" x-cloak>
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h3 class="text-lg font-medium text-gray-800 border-b pb-3 mb-4">Borrowing History (All Transactions)</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Book Title</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Copy Barcode</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrowed Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Due Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Returned Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($loan->borrower->borrowings()->latest()->get() as $history)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-800">{{ $history->book->title ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $history->copy->barcode ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @if(($history->type ?? '') === 'borrowed_in')
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">In‑Library</span>
                                        @else
                                            <span class="bg-purple-100 text-purple-800 px-2 py-1 rounded-full text-xs">Take Home</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ optional($history->borrowed_at)->format('M d, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ optional($history->due_date)->format('M d, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ optional($history->returned_at)->format('M d, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @if($history->returned_at)
                                            <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs font-medium">Returned</span>
                                        @elseif($history->due_date && $history->due_date->isPast())
                                            <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs font-medium">Overdue</span>
                                        @else
                                            <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full text-xs font-medium">Active</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-gray-400 text-sm">No borrowing history found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection