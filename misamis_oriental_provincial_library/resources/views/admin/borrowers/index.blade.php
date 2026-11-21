@extends('layouts.admin')

@section('content')

<style>
    /* ── All existing styles remain unchanged ── */
    .staff-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
    }
    .f-input {
        border: 1.5px solid var(--border);
        border-radius: 10px;
        padding: 9px 14px;
        font-size: .86rem;
        font-family: 'DM Sans', sans-serif;
        color: var(--charcoal);
        background: var(--green-pale);
        outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
        width: 100%;
        box-sizing: border-box;
    }
    .f-input:focus {
        border-color: var(--green-mid);
        box-shadow: 0 0 0 3px rgba(26,122,66,.10);
        background: #fff;
    }
    .btn-primary {
        background: var(--green-mid);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s, box-shadow .15s;
    }
    .btn-primary:hover {
        background: var(--green-deep);
        box-shadow: 0 4px 12px rgba(15,76,42,0.18);
    }
    .btn-ghost {
        background: #fff;
        color: var(--muted);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 9px 18px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s;
    }
    .btn-ghost:hover {
        background: var(--green-pale);
        color: var(--green-deep);
    }
    .reset-link {
        font-size: 0.82rem;
        color: var(--muted);
        text-decoration: none;
        transition: color .13s;
        margin-left: 4px;
    }
    .reset-link:hover {
        color: var(--green-deep);
        text-decoration: underline;
    }
    .staff-table thead th {
        padding: 11px 20px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        color: var(--muted);
        background: var(--green-pale);
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }
    .staff-table tbody tr {
        border-bottom: 1px solid var(--border);
        transition: background .12s;
    }
    .staff-table tbody tr:last-child { border-bottom: none; }
    .staff-table tbody tr:hover { background: var(--green-pale); }
    .staff-table tbody td {
        padding: 13px 20px;
        font-size: 0.855rem;
        color: var(--charcoal);
        vertical-align: middle;
    }
    .badge-active {
        background: var(--green-light);
        color: var(--green-deep);
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .badge-inactive {
        background: #fee2e2;
        color: #b91c1c;
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .badge-pending {
        background: #fffbeb;
        color: #92400e;
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .badge-rejected {
        background: #fee2e2;
        color: #b91c1c;
        border-radius: 99px;
        padding: 3px 11px;
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .action-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        border: none;
        cursor: pointer;
        font-size: 0.8rem;
        transition: background .13s, color .13s;
        text-decoration: none;
        background: transparent;
    }
    .action-btn.view  { color: var(--muted); }
    .action-btn.view:hover  { background: var(--green-light); color: var(--green-deep); }
    .action-btn.deactivate { color: #dc2626; }
    .action-btn.deactivate:hover { background: #fee2e2; color: #b91c1c; }
    .action-btn.activate { color: var(--green-mid); }
    .action-btn.activate:hover { background: var(--green-light); color: var(--green-deep); }
    .action-btn.reject { color: #dc2626; }
    .action-btn.reject:hover { background: #fee2e2; color: #b91c1c; }
    .action-btn.approve { color: var(--green-mid); }
    .action-btn.approve:hover { background: var(--green-light); color: var(--green-deep); }

    .modal-overlay {
        position: fixed; inset: 0;
        background: rgba(0,0,0,0.35);
        z-index: 40;
        display: flex; align-items: center; justify-content: center;
    }
    .modal-box {
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 20px 60px rgba(15,76,42,0.18);
        padding: 32px 28px;
        width: 100%;
        max-width: 400px;
        position: relative;
        z-index: 50;
        text-align: center;
    }
    .modal-icon {
        width: 52px; height: 52px;
        border-radius: 50%;
        background: #fee2e2;
        display: flex; align-items: center; justify-content: center;
        margin: 0 auto 16px;
        font-size: 1.2rem;
        color: #dc2626;
    }
    .modal-btn-cancel {
        background: var(--green-pale);
        color: var(--charcoal);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        transition: background .13s;
    }
    .modal-btn-cancel:hover { background: var(--green-light); }
    .modal-btn-danger {
        background: #dc2626;
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        transition: background .13s;
    }
    .modal-btn-danger:hover { background: #b91c1c; }

    .page-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 12px;
        border-radius: 99px;
        font-size: .72rem;
        font-weight: 700;
    }

    .reject-reason-text {
        font-size: 0.7rem;
        color: #b91c1c;
        background: #fee2e2;
        padding: 4px 8px;
        border-radius: 4px;
        margin-top: 4px;
        border: 1px solid #fecaca;
        display: inline-block;
        max-width: 250px;
    }
</style>

<div
    x-data="{
        showDeactivateModal: false,
        borrowerToDeactivate: null,
        showRejectModal: false,
        rejectBorrowerId: null,
        rejectionField: 'id_image',
        rejectionReason: '',
        fields: [
            { value: 'id_image', label: 'Valid ID Image' },
            { value: 'id_number', label: 'ID Number' },
            { value: 'id_type', label: 'ID Type' },
            { value: 'first_name', label: 'First Name' },
            { value: 'last_name', label: 'Last Name' },
            { value: 'email', label: 'Email Address' },
            { value: 'phone', label: 'Phone Number' },
            { value: 'address', label: 'Address Details' },
            { value: 'other', label: 'Other' },
        ],
        openRejectModal(id) {
            this.rejectBorrowerId = id;
            this.rejectionField = 'id_image';
            this.rejectionReason = '';
            this.showRejectModal = true;
        },
        submitReject() {
            if (!this.rejectionReason.trim()) {
                alert('Please provide a reason for rejection.');
                return;
            }
            const form = document.getElementById('reject-form-' + this.rejectBorrowerId);
            if (form) {
                document.getElementById('reject-field-' + this.rejectBorrowerId).value = this.rejectionField;
                document.getElementById('reject-reason-' + this.rejectBorrowerId).value = this.rejectionReason;
                form.submit();
            }
        }
    }"
>

    <!-- Page Header -->
    <div class="flex items-center justify-between mb-6">
        <div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">
                    @if(isset($type) && $type)
                        @switch($type)
                            @case('verified')   Verified Borrowers   @break
                            @case('pending')    Pending Accounts (Active Borrowings) @break
                            @case('rejected')   Rejected Accounts    @break
                            @default            Borrowers
                        @endswitch
                    @else
                        Borrowers
                    @endif
                </h1>
                @if(isset($type) && $type)
                    @switch($type)
                        @case('verified')
                            <span class="page-badge" style="background:var(--green-light);color:var(--green-mid);border:1px solid var(--border);">
                                <i class="fas fa-circle" style="font-size:.42rem;"></i> Verified
                            </span>
                            @break
                        @case('pending')
                            <span class="page-badge" style="background:#fffbeb;color:#92400e;border:1px solid #fde68a;">
                                <i class="fas fa-circle" style="font-size:.42rem;"></i> Pending
                            </span>
                            @break
                        @case('rejected')
                            <span class="page-badge" style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;">
                                <i class="fas fa-circle" style="font-size:.42rem;"></i> Rejected
                            </span>
                            @break
                    @endswitch
                @endif
                {{-- 🔥 NEW: Active Filter Badge for Type Filter --}}
                @if(request('type_filter') && !request()->has('type'))
                    <span class="page-badge" style="background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;">
                        <i class="fas fa-filter" style="font-size:.6rem;"></i> 
                        {{ ucfirst(request('type_filter')) }} Only
                    </span>
                @endif
            </div>
            {{-- ✅ DYNAMIC DESCRIPTION BASE SA TYPE --}}
            <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">
                @if(isset($type) && $type === 'pending')
                    Pending borrowers with active (unreturned) borrowings.
                @elseif(isset($type) && $type === 'verified')
                    Verified borrower accounts.
                @elseif(isset($type) && $type === 'rejected')
                    Rejected borrower accounts.
                @else
                    Manage borrower accounts and library access.
                @endif
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.borrowers.archive') }}" class="btn-ghost">
                <i class="fas fa-box-archive" style="font-size:0.8rem;"></i> Archive
            </a>
        </div>
    </div>

    <!-- Search Bar -->
    <div style="background:#fff;border:1px solid var(--border);border-radius:16px;padding:18px 20px;margin-bottom:18px;box-shadow:0 1px 6px rgba(15,76,42,.04);">
        <form method="GET" action="{{ route('admin.borrowers.index') }}"
            style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
            
            <!-- Search Input -->
            <div style="flex:1;min-width:200px;">
                <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                    Search
                </label>
                <div style="position:relative;">
                    <i class="fas fa-search" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:.78rem;pointer-events:none;"></i>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Name or email…"
                        class="f-input" style="padding-left:34px;">
                </div>
            </div>

            <!-- 🔥 TYPE FILTER (Verified / Manual) - Main Borrowers page only -->
            @if(!request()->has('type'))
            <div style="min-width:220px;">
                <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                    Type
                </label>
                <select name="type_filter" class="f-input" style="padding-left:12px; height: 40px;">
                    <option value="">All Borrowers</option>
                    <option value="verified" {{ request('type_filter') == 'verified' ? 'selected' : '' }}>Verified (Active Borrowing)</option>
                    <option value="manual" {{ request('type_filter') == 'manual' ? 'selected' : '' }}>Manual (Staff Walk-In)</option>
                </select>
            </div>
            @endif

            <!-- ✅ DYNAMIC DATE FILTER (Para sa Verified ug Rejected) -->
            @if(isset($type) && ($type === 'verified' || $type === 'rejected'))
                {{-- Filter Type Dropdown --}}
                <div style="min-width:140px;">
                    <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                        Filter Date
                    </label>
                    <select name="date_filter" id="dateFilterSelect" class="f-input" style="padding-left:12px; height: 40px;" onchange="toggleDateInput()">
                        <option value="" {{ request('date_filter') == '' || request('date_filter') == null ? 'selected' : '' }}>All Time</option>
                        <option value="daily" {{ request('date_filter') == 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="weekly" {{ request('date_filter') == 'weekly' ? 'selected' : '' }}>Weekly</option>
                        <option value="monthly" {{ request('date_filter') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="yearly" {{ request('date_filter') == 'yearly' ? 'selected' : '' }}>Yearly</option>
                    </select>
                </div>

                {{-- Dynamic Date Inputs --}}
                <div style="min-width:160px;" id="dateInputContainer" class="{{ (request('date_filter') == '' || request('date_filter') == null) ? 'd-none' : '' }}">
                    <label style="display:block;font-size:.7rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-bottom:6px;">
                        Select Date
                    </label>

                    {{-- Daily Input --}}
                    <input type="date" name="date_value" id="inputDaily" 
                        value="{{ request('date_value') }}" 
                        class="f-input date-input" 
                        style="cursor:pointer; height: 40px; display: {{ request('date_filter') == 'daily' ? 'block' : 'none' }};">

                    {{-- Weekly Input --}}
                    <input type="week" name="week_value" id="inputWeekly" 
                        value="{{ request('week_value') }}" 
                        class="f-input date-input" 
                        style="cursor:pointer; height: 40px; display: {{ request('date_filter') == 'weekly' ? 'block' : 'none' }};">

                    {{-- Monthly Input --}}
                    <input type="month" name="month_value" id="inputMonthly" 
                        value="{{ request('month_value') }}" 
                        class="f-input date-input" 
                        style="cursor:pointer; height: 40px; display: {{ request('date_filter') == 'monthly' ? 'block' : 'none' }};">

                    {{-- Yearly Input --}}
                    <select name="year_value" id="inputYearly" 
                            class="f-input date-input" 
                            style="cursor:pointer; height: 40px; display: {{ request('date_filter') == 'yearly' ? 'block' : 'none' }};">
                        @for($y = date('Y'); $y >= 2000; $y--)
                            <option value="{{ $y }}" {{ request('year_value') == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
            @endif

            <!-- Hidden type for specific tabs (Pending, Rejected, etc.) -->
            @if(request()->has('type'))
                <input type="hidden" name="type" value="{{ request('type') }}">
            @endif

            <!-- Buttons -->
            <div style="display:flex;gap:10px;align-items:flex-end;">
                <button type="submit" class="btn-primary">
                    <i class="fas fa-search" style="font-size:.76rem;"></i> Search
                </button>

                <a href="{{ request()->has('type') ? route('admin.borrowers.index', ['type' => request('type')]) : route('admin.borrowers.index') }}" class="btn-ghost">
                    <i class="fas fa-rotate-left"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Borrowers Table -->
    <div class="staff-card overflow-hidden">
        <table class="staff-table min-w-full">
            <thead>
                <tr>
                    <th class="text-left" style="border-radius:18px 0 0 0;">Borrower</th>
                    <th class="text-left">Email</th>
                    <th class="text-left">Verification</th>
                    <th class="text-left">Status</th>
                    {{-- Rejection Details column visible only when viewing Rejected Accounts --}}
                    @if(isset($type) && $type === 'rejected')
                        <th class="text-left" style="min-width:180px;">Rejection Details</th>
                    @endif
                    <th class="text-left">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($borrowers as $b)
                <tr>
                    <td>
                        <span style="font-weight:600;">
                            {{ $b->last_name }}, {{ $b->first_name }}
                            @if($b->middle_name)
                                {{ substr($b->middle_name, 0, 1) }}.
                            @endif
                        </span>
                    </td>
                    <td style="color:var(--muted);">{{ $b->email ?? 'N/A' }}</td>
                    <td>
                        @if($b->verification_status == 'verified')
                            <span class="badge-active"><i class="fas fa-check-circle"></i> Verified</span>
                        @elseif($b->verification_status == 'pending')
                            <span class="badge-pending"><i class="fas fa-clock"></i> Pending</span>
                        @elseif($b->verification_status == 'rejected')
                            <span class="badge-rejected"><i class="fas fa-times-circle"></i> Rejected</span>
                        @else
                            <span class="badge-inactive">Unknown</span>
                        @endif
                    </td>
                    <td>
                        @if($b->is_active)
                            <span class="badge-active"><i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Active</span>
                        @else
                            <span class="badge-inactive"><i class="fas fa-circle" style="font-size:0.45rem;vertical-align:middle;margin-right:4px;"></i>Inactive</span>
                        @endif
                    </td>
                    {{-- Show rejection details only if type is 'rejected' --}}
                    @if(isset($type) && $type === 'rejected')
                        <td>
                            @if($b->verification_status === 'rejected' && $b->rejection_reason)
                                <div style="font-size:0.75rem; color:#b91c1c; background:#fee2e2; padding:4px 8px; border-radius:4px; border:1px solid #fecaca;">
                                    <strong>Field:</strong> {{ $b->rejection_field ?? 'N/A' }}<br>
                                    <strong>Reason:</strong> {{ $b->rejection_reason }}
                                </div>
                            @else
                                <span style="color:var(--muted); font-size:0.75rem;">—</span>
                            @endif
                        </td>
                    @endif
                    <td>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.borrowers.show', $b) }}" class="action-btn view" title="View">
                                <i class="fas fa-eye"></i>
                            </a>

                            @if($b->verification_status == 'pending')
                                <form action="{{ route('admin.borrowers.approve', $b) }}" method="POST" class="inline-flex">
                                    @csrf
                                    <button type="submit" class="action-btn approve" title="Approve">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                                <button type="button" class="action-btn reject" title="Reject" @click="openRejectModal({{ $b->id }})">
                                    <i class="fas fa-times"></i>
                                </button>
                                <form id="reject-form-{{ $b->id }}" method="POST" action="{{ route('admin.borrowers.reject', $b) }}" style="display:none;">
                                    @csrf
                                    <input type="hidden" name="field" id="reject-field-{{ $b->id }}" value="">
                                    <input type="hidden" name="reason" id="reject-reason-{{ $b->id }}" value="">
                                </form>
                            @endif

                            @if($b->is_active)
                                <button type="button" class="action-btn deactivate" title="Deactivate"
                                        @click="borrowerToDeactivate = {{ $b->id }}; showDeactivateModal = true">
                                    <i class="fas fa-ban"></i>
                                </button>
                                <form id="deactivate-form-{{ $b->id }}"
                                      action="{{ route('admin.borrowers.destroy', $b) }}"
                                      method="POST" style="display:none;">
                                    @csrf @method('DELETE')
                                </form>
                            @else
                                <form action="{{ route('admin.borrowers.activate', $b) }}" method="POST" class="inline-flex">
                                    @csrf @method('PUT')
                                    <button type="submit" class="action-btn activate" title="Activate">
                                        <i class="fas fa-check-circle"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    @php $colspan = (isset($type) && $type === 'rejected') ? 6 : 5; @endphp
                    <td colspan="{{ $colspan }}" style="text-align:center;padding:48px 20px;">
                        <div style="color:var(--muted);">
                            <i class="fas fa-users" style="font-size:2rem;opacity:.3;display:block;margin-bottom:12px;"></i>
                            <div style="font-weight:600;margin-bottom:4px;color:var(--charcoal);">No borrowers found</div>
                            <div style="font-size:0.82rem;">Try adjusting your search or filter.</div>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        @if($borrowers->hasPages())
        <div style="padding:16px 20px;border-top:1px solid var(--border);">
            {{ $borrowers->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- Deactivate Modal -->
    <div x-show="showDeactivateModal" x-cloak class="modal-overlay" @click.self="showDeactivateModal = false">
        <div class="modal-box">
            <div class="modal-icon">
                <i class="fas fa-ban"></i>
            </div>
            <h3 style="font-weight:700;font-size:1rem;color:var(--charcoal);margin:0 0 8px;">Deactivate Borrower?</h3>
            <p style="font-size:0.84rem;color:var(--muted);margin:0 0 24px;line-height:1.6;">
                This borrower will no longer be able to borrow books. You can reactivate them at any time.
            </p>
            <div class="flex justify-center gap-3">
                <button type="button" class="modal-btn-cancel" @click="showDeactivateModal = false">Cancel</button>
                <button type="button" class="modal-btn-danger"
                        @click="document.getElementById('deactivate-form-' + borrowerToDeactivate).submit(); showDeactivateModal = false">
                    <i class="fas fa-ban mr-1" style="font-size:0.8rem;"></i> Deactivate
                </button>
            </div>
        </div>
    </div>

    <!-- Reject Modal -->
    <div
        x-show="showRejectModal"
        x-cloak
        style="position: fixed; inset: 0; z-index: 9999; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center;"
        @click.away="showRejectModal = false"
    >
        <div style="background: #fff; border-radius: 18px; max-width: 480px; width: 90%; padding: 24px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
            <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--charcoal); margin-bottom: 6px;">Reject Verification</h3>
            <p style="font-size: .85rem; color: var(--muted); margin-bottom: 16px;">Select the field that needs correction and provide a reason.</p>

            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: .8rem; font-weight: 700; color: var(--muted); margin-bottom: 4px;">Rejected Field</label>
                <select x-model="rejectionField" style="width: 100%; border: 1.5px solid var(--border); border-radius: 10px; padding: 10px 12px; font-size: .85rem; background: #fff;">
                    <template x-for="field in fields" :key="field.value">
                        <option :value="field.value" x-text="field.label"></option>
                    </template>
                </select>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: .8rem; font-weight: 700; color: var(--muted); margin-bottom: 4px;">Rejection Reason</label>
                <textarea x-model="rejectionReason" placeholder="Describe the issue with this field..." style="width: 100%; border: 1.5px solid var(--border); border-radius: 12px; padding: 12px; font-size: .85rem; min-height: 80px; resize: vertical; outline: none; font-family: 'DM Sans', sans-serif;" @focus="this.style.borderColor='var(--green-mid)'" @blur="this.style.borderColor='var(--border)'"></textarea>
            </div>

            <div style="display: flex; gap: 10px; margin-top: 16px; justify-content: flex-end;">
                <button type="button" @click="showRejectModal = false" style="padding: 9px 18px; border: 1.5px solid var(--border); border-radius: 10px; background: #fff; color: var(--muted); font-weight: 700; font-size: .85rem; cursor: pointer; transition: background .15s;" onmouseover="this.style.background='var(--green-pale)'" onmouseout="this.style.background='#fff'">
                    Cancel
                </button>
                <button type="button" @click="submitReject()" style="padding: 9px 18px; border: none; border-radius: 10px; background: #dc2626; color: #fff; font-weight: 700; font-size: .85rem; cursor: pointer; transition: background .15s;" onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
                    Confirm Rejection
                </button>
            </div>
        </div>
    </div>

</div>

<script>
    function toggleDateInput() {
        const filter = document.getElementById('dateFilterSelect').value;
        
        // Hide all inputs first
        document.querySelectorAll('.date-input').forEach(el => el.style.display = 'none');

        // Show the correct input
        if (filter === 'daily') {
            document.getElementById('inputDaily').style.display = 'block';
            document.getElementById('dateInputContainer').style.display = 'block';
        } else if (filter === 'weekly') {
            document.getElementById('inputWeekly').style.display = 'block';
            document.getElementById('dateInputContainer').style.display = 'block';
        } else if (filter === 'monthly') {
            document.getElementById('inputMonthly').style.display = 'block';
            document.getElementById('dateInputContainer').style.display = 'block';
        } else if (filter === 'yearly') {
            document.getElementById('inputYearly').style.display = 'block';
            document.getElementById('dateInputContainer').style.display = 'block';
        } else {
            // All Time - hide the date input container
            document.getElementById('dateInputContainer').style.display = 'none';
        }
    }

    // Run on page load
    document.addEventListener('DOMContentLoaded', toggleDateInput);
</script>

@endsection