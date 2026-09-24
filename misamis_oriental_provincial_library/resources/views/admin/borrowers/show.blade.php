@extends('layouts.admin')

@section('content')
<div class="px-6 py-6">
    <!-- Back button & title -->
    <div class="flex items-center justify-between mb-6">
        <a href="{{ route('admin.borrowers.index') }}" class="text-gray-600 hover:text-gray-900">
            ← Back to Borrowers
        </a>
        <h2 class="text-xl font-bold text-gray-800">Borrower Details</h2>
        <div></div>
    </div>

    <!-- Header Card (Profile Summary) -->
    <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div class="flex items-start gap-6">
                @if($borrower->profile_image_url)
                    <img src="{{ asset('storage/' . $borrower->profile_image_url) }}" class="w-32 h-32 rounded-full object-cover border-2 border-gray-200">
                @else
                    <div class="w-32 h-32 bg-gray-100 rounded-full flex items-center justify-center text-gray-400">
                        <i class="fas fa-user text-5xl"></i>
                    </div>
                @endif
                <div>
                    <h1 class="text-2xl font-bold text-gray-800">{{ $borrower->last_name }}, {{ $borrower->first_name }} {{ $borrower->middle_name }}</h1>
                    <div class="mt-2">
                        @php
                            if ($borrower->verification_status === 'rejected') {
                                $badgeLabel = 'Rejected';
                                $badgeClass = 'bg-red-100 text-red-700';
                            } elseif ($borrower->verification_status === 'pending') {
                                $badgeLabel = 'Pending Verification';
                                $badgeClass = 'bg-yellow-100 text-yellow-700';
                            } elseif (!$borrower->is_active) {
                                $badgeLabel = 'Inactive';
                                $badgeClass = 'bg-orange-100 text-orange-700';
                            } else {
                                $badgeLabel = 'Active Member';
                                $badgeClass = 'bg-green-100 text-green-700';
                            }
                        @endphp
                        <span class="{{ $badgeClass }} text-xs px-3 py-1 rounded-full font-medium">
                            ● {{ $badgeLabel }}
                        </span>
                    </div>
                    <div class="text-gray-500 text-sm mt-2 space-y-1">
                        <div><i class="fas fa-envelope mr-2"></i>{{ $borrower->user->email ?? '—' }}</div>
                        <div><i class="fas fa-phone mr-2"></i>{{ $borrower->phone }}</div>
                        <div><i class="fas fa-calendar mr-2"></i>Member Since: {{ $borrower->created_at->format('F j, Y') }}</div>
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
                        <i class="fas fa-user w-4"></i>
                        <span>Borrower Profile</span>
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

            <!-- Borrower Profile Section -->
            <div x-show="activeSection === 'details'" x-cloak>
                <h2 class="text-lg font-medium text-gray-800 mb-4">Borrower Profile</h2>

                <!-- Row 1: Personal Information + Valid ID -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">

                    <!-- Personal Information -->
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <h3 class="text-sm font-medium text-blue-600 flex items-center gap-2 border-b pb-3 mb-4">
                            <i class="fas fa-user"></i> Personal Information
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="text-gray-400 text-xs">Full Name</p>
                                <p class="text-gray-800">{{ $borrower->last_name }}, {{ $borrower->first_name }} {{ $borrower->middle_name }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Date of Birth</p>
                                <p class="text-gray-800">{{ \Carbon\Carbon::parse($borrower->dob)->format('F j, Y') }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Phone</p>
                                <p class="text-gray-800">{{ $borrower->phone }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Email</p>
                                <p class="text-gray-800">{{ $borrower->user->email ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Gender</p>
                                <p class="text-gray-800">{{ ucfirst($borrower->gender ?? '—') }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Civil Status</p>
                                <p class="text-gray-800">{{ ucfirst($borrower->civil_status ?? '—') }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Valid ID -->
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <h3 class="text-sm font-medium text-blue-600 flex items-center gap-2 border-b pb-3 mb-4">
                            <i class="fas fa-id-card"></i> Valid ID
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="text-gray-400 text-xs">ID Type</p>
                                <p class="text-gray-800">{{ ucfirst(str_replace('_', ' ', $borrower->id_type ?? '—')) }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">ID Number</p>
                                <p class="text-gray-800">{{ $borrower->id_number ?? '—' }}</p>
                            </div>
                            @if($borrower->id_image_path)
                            <div class="mt-2">
                                <img src="{{ asset('storage/' . $borrower->id_image_path) }}" alt="Valid ID" class="w-full rounded-lg border object-contain max-h-32">
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Row 2: Address + Borrowing Summary -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <!-- Address -->
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <h3 class="text-sm font-medium text-blue-600 flex items-center gap-2 border-b pb-3 mb-4">
                            <i class="fas fa-map-marker-alt"></i> Address
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <p class="text-gray-400 text-xs">Address</p>
                                <p class="text-gray-800">{{ $borrower->street ?? '—' }}, {{ $borrower->barangay ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">City / Municipality</p>
                                <p class="text-gray-800">{{ $borrower->city ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Province</p>
                                <p class="text-gray-800">{{ $borrower->province ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">Country</p>
                                <p class="text-gray-800">{{ $borrower->country ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-gray-400 text-xs">ZIP Code</p>
                                <p class="text-gray-800">{{ $borrower->postal_code ?? '—' }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Borrowing Summary -->
                    <div class="bg-white rounded-2xl shadow-sm p-6">
                        <h3 class="text-sm font-medium text-blue-600 flex items-center gap-2 border-b pb-3 mb-4">
                            <i class="fas fa-book-reader"></i> Borrowing Summary
                        </h3>
                        <div class="space-y-3 text-sm">

                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-400 text-xs">Total Borrowings</p>
                                    <p class="text-gray-800 font-bold text-lg">{{ $borrowings->total() ?? 0 }}</p>
                                </div>
                                <div class="w-9 h-9 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-book text-blue-600 text-sm"></i>
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-400 text-xs">Currently Borrowed</p>
                                    <p class="text-gray-800 font-semibold">{{ $borrower->currently_borrowed ?? 0 }}</p>
                                </div>
                                <div class="w-9 h-9 bg-green-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-book-open text-green-600 text-sm"></i>
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-400 text-xs">Returned Books</p>
                                    <p class="text-gray-800 font-semibold">{{ $borrower->total_borrowed ?? 0 }}</p>
                                </div>
                                <div class="w-9 h-9 bg-emerald-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-check-circle text-emerald-600 text-sm"></i>
                                </div>
                            </div>

                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-gray-400 text-xs">Overdue Books</p>
                                    <p class="text-gray-800 font-semibold {{ \App\Models\Borrowing::where('borrower_id', $borrower->id)->whereNull('returned_at')->where('due_date', '<', now())->count() > 0 ? 'text-red-600' : '' }}">
                                        {{ \App\Models\Borrowing::where('borrower_id', $borrower->id)->whereNull('returned_at')->where('due_date', '<', now())->count() }}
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
                    <h3 class="text-lg font-medium text-gray-800 border-b pb-3 mb-4">Borrowing History</h3>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Book Title</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Copy Barcode</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Transaction Type</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Borrowed Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Due Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Returned Date</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Confirmed By</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Return By</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($borrowings as $loan)
                                <tr>
                                    <td class="px-4 py-3 text-sm text-gray-800">{{ $loan->book->title ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $loan->copy->barcode ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @if(($loan->type ?? '') === 'borrowed_in')
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded-full text-xs">In‑Library</span>
                                        @elseif(($loan->type ?? '') === 'borrowed_out')
                                            <span class="bg-purple-100 text-purple-800 px-2 py-1 rounded-full text-xs">Take Home</span>
                                        @else
                                            <span class="text-gray-500 text-xs">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ optional($loan->borrowed_at)->format('M d, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ optional($loan->due_date)->format('M d, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ optional($loan->returned_at)->format('M d, Y') ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $loan->processedBy?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600">{{ $loan->returnedBy?->name ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm">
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
                                            <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full text-xs font-medium">Returned</span>
                                        @elseif($status === 'overdue')
                                            <span class="bg-red-100 text-red-700 px-2 py-1 rounded-full text-xs font-medium">Overdue</span>
                                        @else
                                            <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded-full text-xs font-medium">Borrowed</span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-6 text-center text-gray-400 text-sm">No borrowing records found.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">
                        {{ $borrowings->links() }}
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection