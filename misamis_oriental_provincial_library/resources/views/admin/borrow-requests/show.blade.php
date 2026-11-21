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
                        <div class="rj-reason">
                            <div class="rj-reason-label"><i class="fas fa-comment-alt"></i> Reason for rejection</div>
                            <p>{{ $borrowing->rejection_reason }}</p>
                        </div>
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

@php
    $rejectReasons = [
        'Incomplete or invalid information',
        'Borrower is not eligible to borrow',
        'Voucher could not be verified',
    ];
@endphp

<style>
    .rj-overlay { position:fixed; inset:0; z-index:50; display:none; align-items:center; justify-content:center; padding:20px; background:rgba(15,23,42,.55); backdrop-filter:blur(3px); -webkit-backdrop-filter:blur(3px); }
    .rj-overlay.is-open { display:flex; animation:rjFade .18s ease; }
    .rj-box { background:#fff; width:100%; max-width:520px; max-height:92vh; overflow-y:auto; border-radius:20px; box-shadow:0 24px 60px rgba(15,23,42,.28); animation:rjPop .2s ease; }
    @keyframes rjFade { from { opacity:0 } to { opacity:1 } }
    @keyframes rjPop  { from { opacity:0; transform:translateY(10px) scale(.97) } to { opacity:1; transform:none } }

    .rj-head { display:flex; align-items:flex-start; gap:14px; padding:22px 24px 0; }
    .rj-icon { flex:none; width:46px; height:46px; border-radius:50%; background:#fee2e2; color:#dc2626; display:grid; place-items:center; font-size:1.15rem; }
    .rj-title { margin:0; font-size:1.15rem; font-weight:800; color:#111827; line-height:1.3; }
    .rj-sub { margin:3px 0 0; font-size:.84rem; color:#6b7280; }
    .rj-x { margin-left:auto; flex:none; width:32px; height:32px; border:none; border-radius:8px; background:#f3f4f6; color:#6b7280; cursor:pointer; transition:background .15s,color .15s; }
    .rj-x:hover { background:#fee2e2; color:#b91c1c; }

    .rj-body { padding:18px 24px 6px; }
    .rj-ctx { display:flex; align-items:center; gap:12px; background:#f9fafb; border:1px solid #e5e7eb; border-radius:12px; padding:12px 14px; margin-bottom:18px; }
    .rj-ctx i { color:#9ca3af; font-size:1.1rem; }
    .rj-ctx b { display:block; font-size:.9rem; color:#111827; }
    .rj-ctx span { font-size:.8rem; color:#6b7280; }

    .rj-label { display:block; font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#6b7280; margin-bottom:8px; }
    .rj-chips { display:flex; flex-wrap:wrap; gap:7px; margin-bottom:14px; }
    .rj-chip { border:1px solid #e5e7eb; background:#fff; color:#4b5563; border-radius:99px; padding:6px 13px; font-size:.78rem; font-weight:600; cursor:pointer; transition:background .15s,border-color .15s,color .15s; }
    .rj-chip:hover { border-color:#fca5a5; background:#fef2f2; color:#b91c1c; }
    .rj-chip.is-active { background:#fee2e2; border-color:#f87171; color:#b91c1c; }

    .rj-text { width:100%; min-height:110px; resize:vertical; border:1.5px solid #d1d5db; border-radius:12px; padding:12px 14px; font-size:.9rem; font-family:inherit; color:#111827; outline:none; transition:border-color .15s,box-shadow .15s; }
    .rj-text:focus { border-color:#ef4444; box-shadow:0 0 0 3px rgba(239,68,68,.12); }
    .rj-meta { display:flex; justify-content:space-between; gap:10px; margin-top:6px; font-size:.76rem; color:#9ca3af; }
    .rj-error { color:#dc2626; font-weight:600; }

    .rj-note { display:flex; gap:9px; align-items:flex-start; margin-top:14px; background:#fffbeb; border:1px solid #fde68a; color:#92400e; border-radius:10px; padding:10px 12px; font-size:.8rem; }

    .rj-foot { display:flex; justify-content:flex-end; gap:10px; padding:18px 24px 22px; }
    .rj-btn { border:none; border-radius:10px; padding:10px 20px; font-size:.88rem; font-weight:700; font-family:inherit; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:background .15s,opacity .15s,transform .1s; }
    .rj-btn:active { transform:scale(.98); }
    .rj-cancel { background:#f3f4f6; color:#374151; }
    .rj-cancel:hover { background:#e5e7eb; }
    .rj-danger { background:#dc2626; color:#fff; }
    .rj-danger:hover { background:#b91c1c; }
    .rj-danger:disabled { opacity:.45; cursor:not-allowed; }

    /* Used by the optional PART 2 (rejected request details) */
    .rj-reason { margin-top:10px; background:#fef2f2; border:1px solid #fecaca; border-left:4px solid #dc2626; border-radius:10px; padding:10px 14px; max-width:460px; }
    .rj-reason-label { font-size:.7rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:#b91c1c; margin-bottom:3px; }
    .rj-reason p { margin:0; font-size:.88rem; color:#7f1d1d; }

    @media (max-width:520px) {
        .rj-foot { flex-direction:column-reverse; }
        .rj-btn { justify-content:center; width:100%; }
    }
</style>

<!-- Rejection Modal -->
<div id="rejectModal" class="rj-overlay" role="dialog" aria-modal="true" aria-labelledby="rejectTitle">
    <div class="rj-box">
        <form id="rejectForm" action="{{ route('admin.borrow-requests.reject', $borrowing) }}" method="POST" novalidate>
            @csrf
            @method('PUT')

            <div class="rj-head">
                <div class="rj-icon"><i class="fas fa-ban"></i></div>
                <div>
                    <h3 class="rj-title" id="rejectTitle">Decline Request</h3>
                    <p class="rj-sub">Tell the borrower why this request can’t be approved.</p>
                </div>
                <button type="button" class="rj-x" onclick="closeRejectModal()" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="rj-body">
                {{-- Which request is being declined --}}
                <div class="rj-ctx">
                    <i class="fas fa-book"></i>
                    <div>
                        <b>{{ $borrowing->book->title ?? 'Book' }}</b>
                        <span>Requested by {{ $borrowing->borrower->full_name ?? $patronFullName ?? 'N/A' }}</span>
                    </div>
                </div>

                {{-- Quick reasons --}}
                <span class="rj-label">Quick reasons</span>
                <div class="rj-chips">
                    @foreach($rejectReasons as $r)
                        <button type="button" class="rj-chip" data-reason="{{ $r }}">{{ $r }}</button>
                    @endforeach
                </div>

                {{-- Reason --}}
                <label class="rj-label" for="rejectReason">Reason for rejection</label>
                <textarea id="rejectReason" name="reason" class="rj-text" maxlength="255"
                    placeholder="Pick a quick reason above or write your own…" required></textarea>
                <div class="rj-meta">
                    <span class="rj-error" id="rejectError"></span>
                    <span id="rejectCount">0 / 255</span>
                </div>

                <div class="rj-note">
                    <i class="fas fa-info-circle" style="margin-top:2px;"></i>
                    <span>This reason is saved with the request and will show on its details page.</span>
                </div>
            </div>

            <div class="rj-foot">
                <button type="button" class="rj-btn rj-cancel" onclick="closeRejectModal()">Cancel</button>
                <button type="submit" class="rj-btn rj-danger" id="rejectSubmit" disabled>
                    <i class="fas fa-times-circle"></i> Decline Request
                </button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var modal  = document.getElementById('rejectModal');
    var form   = document.getElementById('rejectForm');
    var ta     = document.getElementById('rejectReason');
    var count  = document.getElementById('rejectCount');
    var submit = document.getElementById('rejectSubmit');
    var error  = document.getElementById('rejectError');
    var chips  = modal.querySelectorAll('.rj-chip');
    var MIN = 5, MAX = 255, sending = false;

    function refresh() {
        var len = ta.value.trim().length;
        count.textContent = ta.value.length + ' / ' + MAX;
        submit.disabled = sending || len < MIN;
        if (len >= MIN) error.textContent = '';
        chips.forEach(function (c) {
            c.classList.toggle('is-active', ta.value.trim() === c.dataset.reason);
        });
    }

    window.openRejectModal = function () {
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        setTimeout(function () { ta.focus(); }, 50);
        refresh();
    };

    window.closeRejectModal = function () {
        if (sending) return;
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    };

    // Quick reasons fill the textarea (click again to clear)
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            ta.value = (ta.value.trim() === chip.dataset.reason) ? '' : chip.dataset.reason;
            refresh();
            ta.focus();
        });
    });

    ta.addEventListener('input', refresh);

    // Click on the dark backdrop or press Esc to close
    modal.addEventListener('click', function (e) { if (e.target === modal) closeRejectModal(); });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) closeRejectModal();
    });

    // Validate + prevent double submit
    form.addEventListener('submit', function (e) {
        if (ta.value.trim().length < MIN) {
            e.preventDefault();
            error.textContent = 'Please enter at least ' + MIN + ' characters.';
            ta.focus();
            return;
        }
        sending = true;
        setTimeout(function () {
            submit.disabled = true;
            submit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Declining…';
        }, 0);
    });
})();
</script>
@endsection