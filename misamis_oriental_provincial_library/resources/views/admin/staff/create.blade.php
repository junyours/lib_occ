@extends('layouts.admin')

@section('content')

<style>
    .f-card { background:#fff; border-radius:18px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(15,76,42,0.06); padding:28px; }
    .f-label { display:block; font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin-bottom:7px; }
    .f-input {
        width:100%; border:1px solid var(--border); border-radius:10px; padding:10px 14px;
        font-size:.87rem; font-family:'DM Sans',sans-serif; color:var(--charcoal);
        background:var(--green-pale); outline:none; box-sizing:border-box;
        transition:border-color .15s, box-shadow .15s, background .15s;
    }
    .f-input:focus { border-color:var(--green-mid); box-shadow:0 0 0 3px rgba(26,122,66,.10); background:#fff; }
    .f-error { font-size:.75rem; color:#dc2626; margin-top:5px; display:flex; align-items:center; gap:4px; }
    .f-group { margin-bottom:18px; }
    .f-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .f-span-2 { grid-column:span 2; }
    .section-divider { display:flex; align-items:center; gap:12px; margin:24px 0 18px; }
    .section-divider span { font-size:.68rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); white-space:nowrap; }
    .section-divider::before, .section-divider::after { content:''; flex:1; height:1px; background:var(--border); }
    .btn-primary { background:var(--green-deep); color:#fff; border:none; border-radius:10px; padding:11px 26px; font-size:.88rem; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s,box-shadow .15s; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
    .btn-primary:hover { background:var(--green-mid); box-shadow:0 4px 14px rgba(15,76,42,.2); }
    .btn-ghost { background:#fff; color:var(--muted); border:1px solid var(--border); border-radius:10px; padding:11px 20px; font-size:.88rem; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:7px; text-decoration:none; }
    .btn-ghost:hover { background:var(--green-pale); color:var(--green-deep); }
    .alert-error {
        background:#fef2f2; border:1px solid #fecaca; color:#b91c1c;
        border-radius:12px; padding:14px 18px; margin-bottom:22px;
        font-size:.84rem; display:flex; gap:10px; align-items:flex-start;
    }
    .alert-error ul { margin:0; padding-left:18px; }
    .alert-error li { margin-bottom:2px; }
    .req { color:#dc2626; }
    @media(max-width:640px){ .f-grid-2{grid-template-columns:1fr;} .f-span-2{grid-column:span 1;} }
</style>

{{-- ── Page header ── --}}
<div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
    <a href="{{ route('admin.staff.index') }}" class="btn-ghost" style="padding:9px 14px;">
        <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
    </a>
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
            Add New Staff
        </h1>
        <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">
            Create a new staff account for the library system
        </p>
    </div>
</div>

<div class="f-card" style="max-width:780px;">

    @if ($errors->any())
        <div class="alert-error">
            <i class="fas fa-circle-exclamation" style="margin-top:2px;"></i>
            <div>
                <strong style="display:block;margin-bottom:4px;">Please fix the following:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form action="{{ route('admin.staff.store') }}" method="POST">
        @csrf

        {{-- ── Staff Information ── --}}
        <div class="section-divider"><span>Staff Information</span></div>
        <div class="f-grid-2">

            <div class="f-grid-2" style="grid-column:span 2;gap:16px;">
    <div class="f-group">
        <label class="f-label">First Name <span class="req">*</span></label>
        <input type="text" name="first_name" value="{{ old('first_name') }}" class="f-input" required>
        @error('first_name')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
    </div>

    <div class="f-group">
        <label class="f-label">Last Name <span class="req">*</span></label>
        <input type="text" name="last_name" value="{{ old('last_name') }}" class="f-input" required>
        @error('last_name')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
    </div>
    </div>

    <div class="f-group f-span-2">
        <label class="f-label">Middle Name</label>
        <input type="text" name="middle_name" value="{{ old('middle_name') }}" class="f-input">
        @error('middle_name')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
    </div>

            <div class="f-group">
                <label class="f-label">Email <span class="req">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" class="f-input" required>
                @error('email')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>

            <div class="f-group">
                <label class="f-label">Phone</label>
                <input
                    type="text"
                    name="phone"
                    value="{{ old('phone') }}"
                    class="f-input"
                    inputmode="numeric"
                    pattern="[0-9]{11}"
                    maxlength="11"
                    minlength="11"
                    title="Please enter exactly 11 digits (e.g., 09123456789)"
                    placeholder="e.g. 09123456789"
                    oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);"
                >
                @error('phone')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
                <p style="font-size:.7rem;color:var(--muted);margin-top:4px;">Exactly 11 digits, numbers only.</p>
            </div>

            <div class="f-group">
                <label class="f-label">ID Number <span class="req">*</span></label>
                <input type="text" name="id_number" value="{{ old('id_number') }}" class="f-input" required>
                @error('id_number')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>

            <div class="f-group">
                <label class="f-label">Hire Date</label>
                <input type="date" name="hire_date" value="{{ old('hire_date') }}" class="f-input">
                @error('hire_date')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>

        </div>

        {{-- ── Actions ── --}}
        <div style="display:flex;justify-content:flex-end;gap:10px;
                    margin-top:10px;padding-top:20px;border-top:1px solid var(--border);">
            <a href="{{ route('admin.staff.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">
                <i class="fas fa-user-plus" style="font-size:.82rem;"></i> Create Staff
            </button>
        </div>

    </form>
</div>

@endsection