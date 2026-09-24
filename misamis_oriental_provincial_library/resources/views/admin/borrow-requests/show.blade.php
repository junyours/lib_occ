@extends('layouts.admin')

@section('content')
<div class="px-6 py-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="{{ route('admin.borrow-requests.index') }}" class="text-gray-600 hover:text-gray-900">← Back to Requests</a>
        <h2 class="text-2xl font-bold text-gray-800">Request Details</h2>
    </div>

    {{-- Flash Messages --}}
    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-2">
            <i class="fas fa-check-circle"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-2">
            <i class="fas fa-exclamation-circle"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm p-6 max-w-4xl">

        {{-- Submitted By (handles both staff and borrower) --}}
        <div class="mb-6 pb-4 border-b border-gray-200">
            <div class="flex items-center gap-2 text-sm text-gray-600">
                <i class="fas fa-user-circle text-lg"></i>
                @if($borrowing->created_by)
                    <span class="font-semibold">Created by (Staff):</span>
                    <span>{{ $borrowing->createdBy?->name ?? 'Unknown Staff' }}</span>
                @else
                    <span class="font-semibold">Requested by (Borrower):</span>
                    <span>{{ $borrowing->borrower->full_name ?? 'N/A' }}</span>
                @endif
                <span class="text-xs text-gray-400 ml-2">
                    ({{ $borrowing->created_at->format('M d, Y h:i A') }})
                </span>
            </div>
        </div>

        @php
            // ✅ FIX: Pull the data directly from the requested_data JSON column on the $borrowing model
            $data = $borrowing->requested_data ?? [];

            // ── Patron's Profile (with backward compatibility) ──
            // Try new 'full_name' first; fall back to combining old parts.
            $combinedLegacyName = trim(
                ($data['first_name']  ?? '') . ' ' .
                ($data['middle_name'] ?? '') . ' ' .
                ($data['last_name']   ?? '')
            );
            $patronFullName = $data['full_name'] ?? ($combinedLegacyName ?: null);

            // Phone — new 'phone', old 'contact_no'
            $patronPhone = $data['phone'] ?? $data['contact_no'] ?? null;

            // Address — new combined 'address', or old fields joined.
            $combinedLegacyAddress = trim(implode(', ', array_filter([
                $data['street']      ?? null,
                $data['barangay']    ?? null,
                $data['city']        ?? null,
                $data['province']    ?? null,   // ✅ now includes province
                $data['postal_code'] ?? null,
            ])));
            $patronAddress = $data['address'] ?? ($combinedLegacyAddress ?: null);

            // Status
            $patronStatus = $data['status'] ?? null;

            // ── Voucher ──
            $voucherName   = $data['voucher_full_name'] ?? null;
            $voucherOffice = $data['office']            ?? null;
            $voucherPhone  = $data['voucher_phone']     ?? null;
            $voucherEmail  = $data['voucher_email']     ?? null;

            // Legacy-only ID fields (only shown if present)
            $legacyIdType   = $data['id_type']   ?? null;
            $legacyIdNumber = $data['id_number'] ?? null;
        @endphp

        {{-- Borrower & Book Summary --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h3 class="text-lg font-semibold border-b pb-2 mb-4">Book Information</h3>
                <p><strong>Title:</strong> {{ $borrowing->book->title ?? 'N/A' }}</p>
                <p><strong>Author:</strong> {{ $borrowing->book->author ?? 'N/A' }}</p>
                <p><strong>Location:</strong> {{ $borrowing->book->location ?? 'Main Floor' }}</p>
                @if($borrowing->copy && $borrowing->copy->barcode)
                    <p><strong>Copy Barcode:</strong> {{ $borrowing->copy->barcode }}</p>
                @endif
            </div>
            <div>
                <h3 class="text-lg font-semibold border-b pb-2 mb-4">Borrower Information</h3>
                <p><strong>Name:</strong> {{ $borrowing->borrower->full_name ?? 'N/A' }}</p>
                <p><strong>Email:</strong> {{ $borrowing->borrower->user->email ?? $borrowing->borrower->email ?? 'N/A' }}</p>
                <p><strong>Phone:</strong> {{ $borrowing->borrower->phone ?? 'N/A' }}</p>
            </div>
        </div>

        @if(!empty($data))
            {{-- ── Library Patron's Profile ── --}}
            @if($patronFullName || $patronPhone || $patronAddress || $patronStatus)
                <div class="mt-6">
                    <h3 class="text-lg font-semibold border-b pb-2 mb-4">Library Patron's Profile</h3>
                    <div class="bg-gray-50 rounded-lg p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <span class="text-xs font-bold text-gray-500 uppercase">Full Name</span>
                            <p class="text-sm">{{ $patronFullName ?: '—' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-gray-500 uppercase">Phone / Contact No.</span>
                            <p class="text-sm">{{ $patronPhone ?: '—' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-gray-500 uppercase">Status</span>
                            <p class="text-sm">{{ $patronStatus ?: '—' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <span class="text-xs font-bold text-gray-500 uppercase">Address</span>
                            <p class="text-sm">{{ $patronAddress ?: '—' }}</p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ── Voucher (only for take-home / borrowed-out requests) ── --}}
            @if($borrowing->type === 'borrowed_out' && ($voucherName || $voucherOffice || $voucherPhone || $voucherEmail))
                <div class="mt-6">
                    <h3 class="text-lg font-semibold border-b pb-2 mb-4">Voucher</h3>
                    <div class="bg-gray-50 rounded-lg p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <span class="text-xs font-bold text-gray-500 uppercase">Full Name</span>
                            <p class="text-sm">{{ $voucherName ?: '—' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <span class="text-xs font-bold text-gray-500 uppercase">Office / Department / School</span>
                            <p class="text-sm">{{ $voucherOffice ?: '—' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-gray-500 uppercase">Phone Number</span>
                            <p class="text-sm">{{ $voucherPhone ?: '—' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-gray-500 uppercase">Email Account</span>
                            <p class="text-sm">{{ $voucherEmail ?: '—' }}</p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- ── Legacy ID fields (show only if old data exists) ── --}}
            @if($legacyIdType || $legacyIdNumber)
                <div class="mt-6">
                    <h3 class="text-lg font-semibold border-b pb-2 mb-4">Identification (Legacy)</h3>
                    <div class="bg-gray-50 rounded-lg p-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                        @if($legacyIdType)
                            <div>
                                <span class="text-xs font-bold text-gray-500 uppercase">ID Type</span>
                                <p class="text-sm">{{ $legacyIdType }}</p>
                            </div>
                        @endif
                        @if($legacyIdNumber)
                            <div>
                                <span class="text-xs font-bold text-gray-500 uppercase">ID Number</span>
                                <p class="text-sm">{{ $legacyIdNumber }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- ── Notes ── --}}
            @if(!empty($data['notes']))
                <div class="mt-6">
                    <h3 class="text-lg font-semibold border-b pb-2 mb-4">Notes</h3>
                    <div class="bg-gray-50 rounded-lg p-4">
                        <p class="text-sm">{{ $data['notes'] }}</p>
                    </div>
                </div>
            @endif
        @endif

        {{-- ── Status & Actions ── --}}
        <div class="mt-6 flex flex-wrap items-center justify-between gap-4 border-t pt-4">
            <div>
                <span class="font-semibold text-gray-700 mr-2">Status:</span>
                @if(in_array($borrowing->status, ['approved', 'located']))
                    <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm font-medium">
                        <i class="fas fa-check-circle mr-1"></i> Approved
                    </span>
                @elseif($borrowing->status === 'rejected')
                    <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm font-medium">
                        <i class="fas fa-times-circle mr-1"></i> Rejected
                    </span>
                    @if($borrowing->rejection_reason)
                        <p class="text-sm text-red-600 mt-1"><strong>Reason:</strong> {{ $borrowing->rejection_reason }}</p>
                    @endif
                @else
                    <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm font-medium">
                        <i class="fas fa-clock mr-1"></i> Pending
                    </span>
                @endif
            </div>

            @if($borrowing->status === 'pending')
                <div class="flex flex-wrap gap-3">
                    <form action="{{ route('admin.borrow-requests.approve', $borrowing) }}" method="POST" class="inline-block">
                        @csrf
                        @method('PUT')
                        <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-check mr-1"></i> Approve
                        </button>
                    </form>
                    <button onclick="openRejectModal()" class="bg-red-600 text-white px-6 py-2 rounded-lg hover:bg-red-700 transition">
                        <i class="fas fa-times mr-1"></i> Reject
                    </button>
                </div>
            @else
                <span class="text-gray-500 text-sm">
                    <i class="fas fa-info-circle mr-1"></i>
                    This request has been {{ $borrowing->status === 'located' ? 'approved' : $borrowing->status }}.
                </span>
            @endif
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div id="rejectModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onclick="closeRejectModal()"></div>
        <div class="inline-block overflow-hidden text-left align-bottom transition-all transform bg-white rounded-lg shadow-xl sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <div class="px-4 pt-5 pb-4 bg-white sm:p-6 sm:pb-4">
                <div class="sm:flex sm:items-start">
                    <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                        <h3 class="text-lg font-medium leading-6 text-gray-900" id="modal-title">Reject Request</h3>
                        <p class="text-sm text-gray-500 mt-2">Please provide a reason for rejecting this borrow request.</p>
                        <form id="rejectForm" action="{{ route('admin.borrow-requests.reject', $borrowing) }}" method="POST" class="mt-4">
                            @csrf
                            @method('PUT')
                            <textarea name="reason" rows="4" class="w-full border border-gray-300 rounded-lg px-4 py-2" placeholder="Enter rejection reason..." required></textarea>
                            <div class="mt-4 flex justify-end gap-3">
                                <button type="button" onclick="closeRejectModal()" class="bg-gray-200 text-gray-800 px-4 py-2 rounded-lg hover:bg-gray-300">Cancel</button>
                                <button type="submit" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">Reject</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function openRejectModal() {
        document.getElementById('rejectModal').classList.remove('hidden');
    }
    function closeRejectModal() {
        document.getElementById('rejectModal').classList.add('hidden');
    }
</script>
@endsection