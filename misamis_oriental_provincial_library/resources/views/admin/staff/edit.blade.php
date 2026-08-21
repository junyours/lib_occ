@extends('layouts.admin')

@section('content')

<style>
    .f-card { background:#fff; border-radius:18px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(15,76,42,0.06); padding:28px; }
    .f-label { display:block; font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin-bottom:7px; }
    .f-input {
        width:100%; border:1.5px solid var(--border); border-radius:10px; padding:10px 14px;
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
    .btn-danger { background:#fff; color:#dc2626; border:1.5px solid #fca5a5; border-radius:10px; padding:11px 20px; font-size:.88rem; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s,color .15s; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
    .btn-danger:hover { background:#fef2f2; border-color:#f87171; }
    .alert-error {
        background:#fef2f2; border:1px solid #fecaca; color:#b91c1c;
        border-radius:12px; padding:14px 18px; margin-bottom:22px;
        font-size:.84rem; display:flex; gap:10px; align-items:flex-start;
    }
    .alert-error ul { margin:0; padding-left:18px; }
    .alert-error li { margin-bottom:2px; }
    .req { color:#dc2626; }
    .staff-badge { display:inline-flex; align-items:center; gap:6px; padding:4px 12px; border-radius:99px; font-size:.72rem; font-weight:700; }
    .badge-active   { background:var(--green-light); color:var(--green-mid); border:1px solid var(--border); }
    .badge-inactive { background:#fef2f2; color:#dc2626; border:1px solid #fecaca; }
    @media(max-width:640px){ .f-grid-2{grid-template-columns:1fr;} .f-span-2{grid-column:span 1;} }
</style>

{{-- ── Page header ── --}}
<div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
    <a href="{{ route('admin.staff.index') }}" class="btn-ghost" style="padding:9px 14px;">
        <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
    </a>
    <div style="flex:1;">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
                Edit Staff
            </h1>
            <span class="staff-badge {{ $staff->is_active ? 'badge-active' : 'badge-inactive' }}">
                <i class="fas fa-circle" style="font-size:.45rem;"></i>
                {{ $staff->is_active ? 'Active' : 'Inactive' }}
            </span>
        </div>
        <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">
            Editing account for <strong style="color:var(--green-deep);">{{ $staff->user->name }}</strong>
        </p>
    </div>
</div>

<div class="f-card" style="max-width:780px;">

    @if ($errors->any())
        <div class="alert-error">
            <i class="fas fa-circle-exclamation" style="margin-top:2px;flex-shrink:0;"></i>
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

    {{-- ── MAIN EDIT FORM ── --}}
    <form action="{{ route('admin.staff.update', $staff) }}" method="POST" id="edit-staff-form">
        @csrf
        @method('PUT')

        {{-- Account Details --}}
        <div class="section-divider"><span>Account Details</span></div>
        <div class="f-grid-2">

            <div class="f-group f-span-2">
                <label class="f-label">Full Name <span class="req">*</span></label>
                <input type="text" name="name"
                       value="{{ old('name', $staff->user->name) }}"
                       class="f-input" placeholder="e.g. Maria Santos" required>
                @error('name')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>

            <div class="f-group">
                <label class="f-label">Email <span class="req">*</span></label>
                <input type="email" name="email"
                       value="{{ old('email', $staff->user->email) }}"
                       class="f-input" placeholder="staff@library.gov" required>
                @error('email')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>

            <div class="f-group">
                <label class="f-label">Phone</label>
                <input type="text" name="phone"
                       value="{{ old('phone', $staff->phone) }}"
                       class="f-input" placeholder="e.g. 09XX-XXX-XXXX">
                @error('phone')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>

        </div>

        {{-- Staff Details --}}
        <div class="section-divider"><span>Staff Details</span></div>
        <div class="f-grid-2">

            <div class="f-group">
                <label class="f-label">ID Number <span class="req">*</span></label>
                <input type="text" name="id_number"
                       value="{{ old('id_number', $staff->id_number) }}"
                       class="f-input" placeholder="e.g. STF-2024-001" required>
                @error('id_number')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>

            <div class="f-group">
                <label class="f-label">Hire Date</label>
                <input type="date" name="hire_date"
                       value="{{ old('hire_date', $staff->hire_date) }}"
                       class="f-input">
                @error('hire_date')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>

        </div>

        {{-- Actions row --}}
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;
                    margin-top:10px;padding-top:20px;border-top:1px solid var(--border);">

            {{-- Deactivate placeholder (button submits the separate form below) --}}
            <div>
                @if($staff->is_active)
                    <button type="button" class="btn-danger" onclick="submitDeactivate()">
                        <i class="fas fa-ban" style="font-size:.82rem;"></i> Deactivate
                    </button>
                @else
                    <span style="font-size:.8rem;color:var(--muted);display:flex;align-items:center;gap:6px;">
                        <i class="fas fa-ban" style="color:#fca5a5;"></i> This account is inactive
                    </span>
                @endif
            </div>

            {{-- Cancel + Save --}}
            <div style="display:flex;gap:10px;">
                <a href="{{ route('admin.staff.index') }}" class="btn-ghost">Cancel</a>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-floppy-disk" style="font-size:.82rem;"></i> Save Changes
                </button>
            </div>

        </div>

    </form>
    {{-- END MAIN FORM --}}

</div>

{{-- ── DEACTIVATE FORM — outside the card and the edit form so it never interferes ── --}}
@if($staff->is_active)
<form id="deactivate-form"
      action="{{ route('admin.staff.destroy', $staff) }}"
      method="POST"
      style="display:none;">
    @csrf
    @method('DELETE')
</form>
@endif

<script>
function submitDeactivate() {
    if (confirm('Are you sure you want to deactivate {{ addslashes($staff->user->name) }}?')) {
        document.getElementById('deactivate-form').submit();
    }
}
</script>

@endsection