@extends('layouts.admin')

@section('content')

<style>
    .f-card { background:#fff; border-radius:18px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(15,76,42,0.06); padding:28px; }
    .btn-primary { background:var(--green-deep); color:#fff; border:none; border-radius:10px; padding:11px 22px; font-size:.88rem; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
    .btn-primary:hover { background:var(--green-mid); box-shadow:0 4px 14px rgba(15,76,42,.2); }
    .btn-ghost { background:#fff; color:var(--muted); border:1px solid var(--border); border-radius:10px; padding:11px 20px; font-size:.88rem; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:7px; text-decoration:none; }
    .btn-ghost:hover { background:var(--green-pale); color:var(--green-deep); }
    .section-divider { display:flex; align-items:center; gap:12px; margin:24px 0 18px; }
    .section-divider span { font-size:.68rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); white-space:nowrap; }
    .section-divider::before, .section-divider::after { content:''; flex:1; height:1px; background:var(--border); }
    .info-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
    .info-item { background:var(--green-pale); border:1px solid var(--border); border-radius:12px; padding:14px 16px; }
    .info-item-label { font-size:.68rem; font-weight:800; letter-spacing:.07em; text-transform:uppercase; color:var(--muted); margin-bottom:5px; display:flex; align-items:center; gap:6px; }
    .info-item-label i { font-size:.7rem; color:var(--green-mid); }
    .info-item-value { font-size:.92rem; font-weight:600; color:var(--charcoal); }
    .badge-active   { display:inline-flex;align-items:center;gap:5px;background:var(--green-light);color:var(--green-mid);border:1px solid var(--border);border-radius:99px;padding:4px 12px;font-size:.75rem;font-weight:700; }
    .badge-inactive { display:inline-flex;align-items:center;gap:5px;background:#fef2f2;color:#dc2626;border:1px solid #fecaca;border-radius:99px;padding:4px 12px;font-size:.75rem;font-weight:700; }
    @media(max-width:580px){ .info-grid{grid-template-columns:1fr;} }
</style>

@php
    // Split the existing full name into first / middle / last
    $nameParts  = preg_split('/\s+/', trim($staff->user->name));
    $lastName   = count($nameParts) > 1 ? array_pop($nameParts) : '';
    $firstName  = array_shift($nameParts) ?? '';
    $middleName = implode(' ', $nameParts);
@endphp

{{-- ── Page header ── --}}
<div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
    <a href="{{ route('admin.staff.index') }}" class="btn-ghost" style="padding:9px 14px;">
        <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
    </a>
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
            Staff Details
        </h1>
        <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">
            Viewing profile of <strong style="color:var(--green-deep);">{{ $staff->user->name }}</strong>
        </p>
    </div>
</div>

<div class="f-card" style="max-width:780px;">

    {{-- ── Avatar + name banner ── --}}
    <div style="display:flex;align-items:center;gap:18px;padding:18px 20px;
                background:var(--green-deep);border-radius:14px;margin-bottom:4px;">
        <div style="width:56px;height:56px;border-radius:14px;background:var(--green-light);
                    display:flex;align-items:center;justify-content:center;flex-shrink:0;
                    border:2px solid rgba(255,255,255,.2);">
            <span style="font-family:'DM Serif Display',serif;font-size:1.4rem;color:var(--green-deep);font-weight:700;line-height:1;">
                {{ strtoupper(substr($staff->user->name, 0, 1)) }}
            </span>
        </div>
        <div style="flex:1;min-width:0;">
            <p style="font-size:1.1rem;font-weight:800;color:#fff;margin:0;line-height:1.2;">
                {{ $staff->user->name }}
            </p>
            <p style="font-size:.8rem;color:rgba(255,255,255,.6);margin-top:3px;">
                {{ $staff->user->email }}
            </p>
        </div>
        <div>
            @if($staff->is_active)
                <span class="badge-active"><i class="fas fa-circle" style="font-size:.45rem;"></i> Active</span>
            @else
                <span class="badge-inactive"><i class="fas fa-circle" style="font-size:.45rem;"></i> Inactive</span>
            @endif
        </div>
    </div>

    {{-- ── Personal Information ── --}}
    <div class="section-divider"><span>Personal Information</span></div>
    <div class="info-grid">

        <div class="info-item">
            <div class="info-item-label"><i class="fas fa-user"></i> First Name</div>
            <div class="info-item-value">{{ $firstName ?: '—' }}</div>
        </div>

        <div class="info-item">
            <div class="info-item-label"><i class="fas fa-user"></i> Last Name</div>
            <div class="info-item-value">{{ $lastName ?: '—' }}</div>
        </div>

        <div class="info-item" style="grid-column:span 2;">
            <div class="info-item-label"><i class="fas fa-user"></i> Middle Name</div>
            <div class="info-item-value">{{ $middleName ?: '—' }}</div>
        </div>

        <div class="info-item">
            <div class="info-item-label"><i class="fas fa-envelope"></i> Email Address</div>
            <div class="info-item-value" style="word-break:break-all;">{{ $staff->user->email }}</div>
        </div>

        <div class="info-item">
            <div class="info-item-label"><i class="fas fa-phone"></i> Phone Number</div>
            <div class="info-item-value">{{ $staff->phone ?? '—' }}</div>
        </div>

        <div class="info-item">
            <div class="info-item-label"><i class="fas fa-calendar"></i> Hire Date</div>
            <div class="info-item-value">
                {{ $staff->hire_date ? \Carbon\Carbon::parse($staff->hire_date)->format('F d, Y') : '—' }}
            </div>
        </div>

        <div class="info-item">
            <div class="info-item-label"><i class="fas fa-id-badge"></i> ID Number</div>
            <div class="info-item-value" style="font-family:monospace;letter-spacing:.04em;">
                {{ $staff->id_number ?? '—' }}
            </div>
        </div>

        <div class="info-item" style="grid-column:span 2;">
            <div class="info-item-label"><i class="fas fa-key"></i> Reference Code</div>
            <div class="info-item-value" style="font-family:monospace;letter-spacing:.04em;">
                {{ $staff->reference_code ?? '—' }}
            </div>
        </div>

    </div>

    {{-- ── Actions ── --}}
    <div style="display:flex;justify-content:flex-end;gap:10px;
                margin-top:24px;padding-top:20px;border-top:1px solid var(--border);">
        <a href="{{ route('admin.staff.index') }}" class="btn-ghost">
            <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back to Staff
        </a>
        <a href="{{ route('admin.staff.edit', $staff) }}" class="btn-primary">
            <i class="fas fa-pen" style="font-size:.78rem;"></i> Edit Staff
        </a>
    </div>

</div>

@endsection