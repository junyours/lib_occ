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
    .f-select {
        width:100%; border:1px solid var(--border); border-radius:10px; padding:10px 36px 10px 14px;
        font-size:.87rem; font-family:'DM Sans',sans-serif; color:var(--charcoal);
        background:var(--green-pale); outline:none; cursor:pointer;
        appearance:none;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%235a7265' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat:no-repeat; background-position:right 14px center;
        transition:border-color .15s, box-shadow .15s;
    }
    .f-select:focus { border-color:var(--green-mid); box-shadow:0 0 0 3px rgba(26,122,66,.10); background-color:#fff; }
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
    .btn-danger { background:#dc2626; color:#fff; border:none; border-radius:10px; padding:11px 20px; font-size:.88rem; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:7px; }
    .btn-danger:hover { background:#b91c1c; }
    @media(max-width:640px){ .f-grid-2{grid-template-columns:1fr;} .f-span-2{grid-column:span 1;} }
</style>

{{-- ── Page header ── --}}
<div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
    <a href="{{ route('admin.borrowers.index') }}" class="btn-ghost" style="padding:9px 14px;">
        <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
    </a>
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
            Edit Borrower
        </h1>
        <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">
            {{ $borrower->first_name }} {{ $borrower->last_name }}
        </p>
    </div>
</div>

<div class="f-card" style="max-width:780px;">
    <form action="{{ route('admin.borrowers.update', $borrower) }}" method="POST">
        @csrf
        @method('PUT')

        {{-- ── Personal Info ── --}}
        <div class="section-divider"><span>Personal Information</span></div>
        <div class="f-grid-2">
            <div class="f-group">
                <label class="f-label">First Name <span style="color:#dc2626;">*</span></label>
                <input type="text" name="first_name" value="{{ old('first_name', $borrower->first_name) }}" class="f-input" required>
                @error('first_name')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Last Name <span style="color:#dc2626;">*</span></label>
                <input type="text" name="last_name" value="{{ old('last_name', $borrower->last_name) }}" class="f-input" required>
                @error('last_name')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Middle Name</label>
                <input type="text" name="middle_name" value="{{ old('middle_name', $borrower->middle_name) }}" class="f-input">
                @error('middle_name')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Phone <span style="color:#dc2626;">*</span></label>
                <input type="text" name="phone" value="{{ old('phone', $borrower->phone) }}" class="f-input" required>
                @error('phone')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- ── Account ── --}}
        <div class="section-divider"><span>Account</span></div>
        <div class="f-grid-2">
            <div class="f-group">
                <label class="f-label">Email <span style="color:#dc2626;">*</span></label>
                <input type="email" name="email" value="{{ old('email', $borrower->user->email) }}" class="f-input" required>
                @error('email')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">ID Number <span style="color:#dc2626;">*</span></label>
                <input type="text" name="id_number" value="{{ old('id_number', $borrower->id_number) }}" class="f-input" required>
                @error('id_number')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Verification Status</label>
                <select name="verification_status" class="f-select">
                    @foreach(['pending'=>'Pending','verified'=>'Verified','rejected'=>'Rejected'] as $val=>$lbl)
                        <option value="{{ $val }}" {{ old('verification_status',$borrower->verification_status)==$val?'selected':'' }}>{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div class="f-group">
                <label class="f-label">Account Status</label>
                <select name="is_active" class="f-select">
                    <option value="1" {{ old('is_active', $borrower->is_active) ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ !old('is_active', $borrower->is_active) ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
        </div>

        {{-- ── Address ── --}}
        <div class="section-divider"><span>Address</span></div>
        <div class="f-grid-2">
            <div class="f-group">
                <label class="f-label">City <span style="color:#dc2626;">*</span></label>
                <input type="text" name="city" value="{{ old('city', $borrower->city) }}" class="f-input" required>
                @error('city')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Barangay <span style="color:#dc2626;">*</span></label>
                <input type="text" name="barangay" value="{{ old('barangay', $borrower->barangay) }}" class="f-input" required>
                @error('barangay')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Street <span style="color:#dc2626;">*</span></label>
                <input type="text" name="street" value="{{ old('street', $borrower->street) }}" class="f-input" required>
                @error('street')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Postal Code <span style="color:#dc2626;">*</span></label>
                <input type="text" name="postal_code" value="{{ old('postal_code', $borrower->postal_code) }}" class="f-input" required>
                @error('postal_code')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- ── Actions ── --}}
        <div style="display:flex;justify-content:space-between;align-items:center;
                    margin-top:10px;padding-top:20px;border-top:1px solid var(--border);">
            <div>
                @if($borrower->is_active)
                    <form action="{{ route('admin.borrowers.destroy', $borrower) }}" method="POST" style="display:inline;"
                          onsubmit="return confirm('Deactivate this borrower? They will no longer be able to borrow books.')">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn-danger">
                            <i class="fas fa-ban" style="font-size:.8rem;"></i> Deactivate
                        </button>
                    </form>
                @endif
            </div>
            <div style="display:flex;gap:10px;">
                <a href="{{ route('admin.borrowers.index') }}" class="btn-ghost">Cancel</a>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-floppy-disk" style="font-size:.82rem;"></i> Update Borrower
                </button>
            </div>
        </div>
    </form>
</div>

@endsection