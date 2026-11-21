@extends('layouts.admin')

@section('content')
<div class="container mx-auto" style="font-family: 'DM Sans', sans-serif;">

    <!-- Page header -->
    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom: 24px;">
        <div>
            <h1 style="font-family:'DM Serif Display',serif; font-size:1.6rem; font-weight:800; color: var(--green-deep); margin:0;">Borrowers Report</h1>
            <p style="font-size:.85rem; color: var(--muted); margin-top:4px;">Complete list of registered borrowers</p>
        </div>
        <a href="{{ route('admin.reports.index') }}" style="
            display:inline-flex; align-items:center; gap:7px; font-size:.85rem; font-weight:600;
            color:var(--muted); text-decoration:none; padding:8px 14px; border-radius:10px;
            border:1.5px solid var(--border); background:#fff; transition: background .15s, border-color .15s;
        " onmouseover="this.style.background='var(--green-pale)';this.style.borderColor='var(--green-mid)'" onmouseout="this.style.background='#fff';this.style.borderColor='var(--border)'">
            <i class="fas fa-arrow-left"></i> Back to Reports
        </a>
    </div>

    <!-- Summary Cards -->
    <div style="display:flex; gap:16px; margin-bottom: 24px; flex-wrap:wrap;">
        <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
            <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Total Borrowers</div>
            <div style="font-size:1.5rem; font-weight:800; color:var(--green-deep); margin-top:4px;">{{ $stats['total'] }}</div>
        </div>
        <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
            <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Verified</div>
            <div style="font-size:1.5rem; font-weight:800; color:#166534; margin-top:4px;">{{ $stats['verified'] }}</div>
        </div>
        <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
            <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Pending</div>
            <div style="font-size:1.5rem; font-weight:800; color:#b45309; margin-top:4px;">{{ $stats['pending'] }}</div>
        </div>
        <div style="flex:1; min-width:160px; background:#fff; border:1px solid var(--border); border-radius:16px; padding:16px 20px; box-shadow: 0 2px 10px rgba(15,76,42,.03);">
            <div style="font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--muted);">Rejected</div>
            <div style="font-size:1.5rem; font-weight:800; color:#dc2626; margin-top:4px;">{{ $stats['rejected'] }}</div>
        </div>
    </div>

    <!-- Filter form -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; padding:20px 24px; margin-bottom:20px; box-shadow:0 4px 20px rgba(15,76,42,.04);">
        <form method="GET" action="{{ route('admin.reports.borrowers') }}" style="display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end;">

            <!-- Day -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Day</label>
                <input type="date" name="day" value="{{ request('day') }}"
                    style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; transition: border .15s, background .15s;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- Week -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Week</label>
                <input type="week" name="week" value="{{ request('week') }}"
                    style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; transition: border .15s, background .15s;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- Month -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Month</label>
                <input type="month" name="month" value="{{ request('month') }}"
                    style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; transition: border .15s, background .15s;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
            </div>

            <!-- Year -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Year</label>
                <select name="year" style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 30px 9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; appearance:none; cursor:pointer; transition: border .15s, background .15s;
                    background-image:url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="">All Years</option>
                    @for($i = date('Y'); $i >= 2000; $i--)
                        <option value="{{ $i }}" {{ request('year') == $i ? 'selected' : '' }}>{{ $i }}</option>
                    @endfor
                </select>
            </div>

            <!-- Status -->
            <div style="flex:1; min-width:120px;">
                <label style="display:block; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--green-deep); margin-bottom:6px;">Status</label>
                <select name="status" style="width:100%; border:1.5px solid var(--border); border-radius:10px; padding:9px 30px 9px 12px; font-size:.85rem; color:var(--charcoal); background:var(--green-pale); font-family:'DM Sans',sans-serif; outline:none; appearance:none; cursor:pointer; transition: border .15s, background .15s;
                    background-image:url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235a7265' stroke-width='1.6' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E&quot;);
                    background-repeat:no-repeat; background-position:right 12px center;"
                    onfocus="this.style.borderColor='var(--green-mid)';this.style.background='#fff'"
                    onblur="this.style.borderColor='var(--border)';this.style.background='var(--green-pale)'">
                    <option value="">All Status</option>
                    <option value="verified" {{ request('status') == 'verified' ? 'selected' : '' }}>Verified</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>

            <!-- Buttons -->
            <div style="display:flex; gap:10px; align-items:center; margin-top: 4px;">
                <button type="submit" style="
                    background:var(--green-mid); color:#fff; border:none;
                    border-radius:10px; padding:10px 20px; font-size:.85rem; font-weight:700;
                    cursor:pointer; transition:background .15s, box-shadow .15s; display:inline-flex; align-items:center; gap:6px;
                " onmouseover="this.style.background='var(--green-deep)';this.style.boxShadow='0 4px 12px rgba(15,76,42,.2)'" onmouseout="this.style.background='var(--green-mid)';this.style.boxShadow='none'">
                    <i class="fas fa-filter" style="font-size:.75rem;"></i> Filter
                </button>
                <a href="{{ route('admin.reports.borrowers') }}" style="
                    font-size:.85rem; font-weight:600; color:var(--muted); text-decoration:none; padding:10px 8px; transition: color .15s;
                " onmouseover="this.style.color='var(--green-deep)'" onmouseout="this.style.color='var(--muted)'">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Export buttons -->
    <div style="display:flex; gap:10px; margin-bottom:20px;">
        <a href="{{ route('admin.reports.borrowers.excel', request()->query()) }}" style="
            background:#166534; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#14532d'" onmouseout="this.style.background='#166534'">
            <i class="fas fa-file-excel"></i> Export to Excel
        </a>
        <a href="{{ route('admin.reports.borrowers.pdf', request()->query()) }}" style="
            background:#dc2626; color:#fff; text-decoration:none;
            padding:9px 18px; border-radius:10px; font-size:.85rem; font-weight:700;
            display:inline-flex; align-items:center; gap:7px; transition:background .15s;
        " onmouseover="this.style.background='#b91c1c'" onmouseout="this.style.background='#dc2626'">
            <i class="fas fa-file-pdf"></i> Export to PDF
        </a>
    </div>

    <!-- Table -->
    <div style="background:#fff; border:1px solid var(--border); border-radius:18px; overflow:hidden; box-shadow:0 4px 24px rgba(15,76,42,.05);">
        <table style="width:100%; border-collapse:collapse;">
            <thead>
                <tr style="background:var(--green-deep);">
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">#</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrower ID</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Full Name</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Email & Phone</th>
                    <th style="padding:14px 18px; text-align:left; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Address</th>
                    <th style="padding:14px 18px; text-align:center; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Registered</th>
                    <th style="padding:14px 18px; text-align:center; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Borrow Stats</th>
                    <th style="padding:14px 18px; text-align:center; font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.06em; color:var(--green-light);">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($borrowers as $index => $borrower)
                    @php
                        $rowNum = $borrowers->firstItem() + $index;
                        $isEven = $index % 2 === 1;
                    @endphp
                    <tr style="background: {{ $isEven ? 'var(--green-pale)' : '#fff' }}; border-bottom:1px solid #e6f8ed; transition:background .15s;"
                        onmouseover="this.style.background='rgba(220,252,231,0.6)'"
                        onmouseout="this.style.background='{{ $isEven ? 'var(--green-pale)' : '#fff' }}'">
                        
                        <td style="padding:14px 18px; font-size:.82rem; color:var(--muted); font-weight:600;">{{ $rowNum }}</td>
                        <td style="padding:14px 18px; font-size:.82rem; font-family:monospace; color:var(--muted);">{{ $borrower->id }}</td>
                        
                        <td style="padding:14px 18px; font-size:.85rem; font-weight:700; color:var(--green-deep);">
                            {{ $borrower->last_name }}, {{ $borrower->first_name }} {{ $borrower->middle_name }}
                        </td>
                        
                        <td style="padding:14px 18px; font-size:.83rem; color:var(--charcoal);">
                            <div>{{ $borrower->user->email ?? '—' }}</div>
                            <div style="font-size:.72rem; color:var(--muted); margin-top:2px;">{{ $borrower->phone ?? '—' }}</div>
                        </td>
                        
                        <td style="padding:14px 18px; font-size:.83rem; color:var(--charcoal);">
                            {{ $borrower->street ? $borrower->street . ', ' : '' }}{{ $borrower->barangay ?? '' }} {{ $borrower->city ? ' ' . $borrower->city : '' }}
                        </td>
                        
                        <td style="padding:14px 18px; text-align:center; font-size:.83rem; color:var(--muted);">
                            {{ $borrower->created_at->format('M d, Y') }}
                        </td>
                        
                        {{-- ✅ KINI ANG NA-UPDATE NGA BORROW STATS --}}
                        <td style="padding:14px 18px; text-align:center;">
                            <div style="font-size:.72rem; color:var(--charcoal); margin-bottom:3px;">
                                <span style="font-weight:700;">{{ $borrower->total_borrowed ?? 0 }}</span> Total Borrowed
                            </div>
                            <div style="font-size:.72rem; color:#b45309; margin-bottom:3px;">
                                <span style="font-weight:700;">{{ $borrower->active_loans ?? 0 }}</span> Currently Borrowed
                            </div>
                            <div style="font-size:.72rem; color:var(--green-mid);">
                                <span style="font-weight:700;">{{ $borrower->returned_books ?? 0 }}</span> Returned
                            </div>
                        </td>
                        
                        <td style="padding:14px 18px; text-align:center;">
                            @if($borrower->verification_status === 'verified')
                                <span style="display:inline-flex; align-items:center; gap:5px; background:#dcfce7; color:#166534; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700; border:1px solid #bbf7d0;">
                                    <span style="width:5px;height:5px;border-radius:50%;background:#166534;display:inline-block;"></span> Verified
                                </span>
                            @elseif($borrower->verification_status === 'pending')
                                <span style="display:inline-flex; align-items:center; gap:5px; background:#fef3c7; color:#92400e; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700; border:1px solid #fde68a;">
                                    <span style="width:5px;height:5px;border-radius:50%;background:#92400e;display:inline-block;"></span> Pending
                                </span>
                            @elseif($borrower->verification_status === 'rejected')
                                <span style="display:inline-flex; align-items:center; gap:5px; background:#fee2e2; color:#b91c1c; border-radius:99px; padding:4px 12px; font-size:.72rem; font-weight:700; border:1px solid #fecaca;">
                                    <span style="width:5px;height:5px;border-radius:50%;background:#b91c1c;display:inline-block;"></span> Rejected
                                </span>
                            @else
                                <span style="color:var(--muted); font-size:.82rem;">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:60px 20px;">
                            <div style="width:64px; height:64px; border-radius:50%; background:var(--green-pale); display:flex; align-items:center; justify-content:center; margin:0 auto 16px;">
                                <i class="fas fa-users" style="color:var(--green-mid); font-size:1.5rem;"></i>
                            </div>
                            <h3 style="font-size:1rem; font-weight:700; color:var(--charcoal); margin:0 0 4px;">No borrowers found</h3>
                            <p style="font-size:.85rem; color:var(--muted); margin:0;">Try adjusting your filters to see more results.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Pagination -->
        <div style="padding:16px 24px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; background:#fafdfb;">
            <p style="font-size:.8rem; color:var(--muted); margin:0;">
                Showing <strong>{{ $borrowers->firstItem() ?? 0 }}</strong>–<strong>{{ $borrowers->lastItem() ?? 0 }}</strong>
                of <strong>{{ $borrowers->total() }}</strong> borrowers
            </p>
            {{ $borrowers->appends(request()->query())->links() }}
        </div>
    </div>

</div>
@endsection