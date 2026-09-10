@extends('layouts.admin')

@section('content')

<style>
    .f-card { background:#fff; border-radius:18px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(15,76,42,0.06); padding:28px; }
    .f-label { display:block; font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin-bottom:7px; }
    .f-input {
        width:100%; border:1px solid var(--border); border-radius:10px; padding:10px 14px;
        font-size:.87rem; font-family:'DM Sans',sans-serif; color:var(--charcoal);
        background:var(--green-pale); outline:none; box-sizing:border-box;
        transition:border-color .15s,box-shadow .15s,background .15s;
    }
    .f-input:focus { border-color:var(--green-mid); box-shadow:0 0 0 3px rgba(26,122,66,.10); background:#fff; }
    .f-error { font-size:.75rem; color:#dc2626; margin-top:5px; display:flex; align-items:center; gap:4px; }
    .f-group { margin-bottom:18px; }
    .f-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .section-divider { display:flex; align-items:center; gap:12px; margin:24px 0 18px; }
    .section-divider span { font-size:.68rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); white-space:nowrap; }
    .section-divider::before,.section-divider::after { content:''; flex:1; height:1px; background:var(--border); }
    .btn-primary { background:var(--green-deep); color:#fff; border:none; border-radius:10px; padding:11px 26px; font-size:.88rem; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s,box-shadow .15s; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
    .btn-primary:hover { background:var(--green-mid); box-shadow:0 4px 14px rgba(15,76,42,.2); }
    .btn-ghost { background:#fff; color:var(--muted); border:1px solid var(--border); border-radius:10px; padding:11px 20px; font-size:.88rem; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:7px; text-decoration:none; }
    .btn-ghost:hover { background:var(--green-pale); color:var(--green-deep); }
    @media(max-width:640px){ .f-grid-2{grid-template-columns:1fr;} }

    /* Preview area */
    .img-preview {
        width:100%; height:180px; border-radius:12px; overflow:hidden;
        border:1px solid var(--border); background:var(--green-pale);
        display:flex; align-items:center; justify-content:center;
        position:relative; margin-top:10px;
    }
    .img-preview img { width:100%; height:100%; object-fit:cover; }
    .img-preview-placeholder {
        display:flex; flex-direction:column; align-items:center; gap:6px;
        color:var(--muted);
    }
    .remove-btn {
        position:absolute; top:8px; right:8px;
        background:rgba(220,38,38,.8); color:#fff; border:none;
        border-radius:8px; padding:4px 10px; font-size:.72rem; font-weight:700;
        cursor:pointer; display:none;
    }
</style>

{{-- Header --}}
<div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
    <a href="{{ route('admin.floors.index') }}" class="btn-ghost" style="padding:9px 14px;">
        <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
    </a>
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
            Edit Floor Layout
        </h1>
        <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">{{ $floor->name }}</p>
    </div>
</div>

@if(session('success'))
    <div style="background:var(--green-light);border:1px solid var(--green-mid);border-radius:12px;padding:14px 20px;margin-bottom:16px;color:var(--green-deep);font-weight:600;display:flex;align-items:center;gap:10px;">
        <i class="fas fa-check-circle"></i> {{ session('success') }}
    </div>
@endif

<div class="f-card" style="max-width:680px;">
    <form action="{{ route('admin.floors.update', $floor) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        {{-- Basic Info --}}
        <div class="section-divider"><span>Basic Information</span></div>

        <div class="f-group">
            <label class="f-label">Floor Name <span style="color:#dc2626;">*</span></label>
            <input type="text" name="name" value="{{ old('name', $floor->name) }}"
                   class="f-input" placeholder="e.g. Ground Floor" required>
            @error('name')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
        </div>

        <div class="f-group">
            <label class="f-label">Slug</label>
            <input type="text" value="{{ $floor->slug }}" class="f-input"
                   style="background:#f1f5f4;color:var(--muted);cursor:not-allowed;" readonly
                   title="Slug cannot be changed after creation.">
            <p style="font-size:.72rem;color:var(--muted);margin-top:5px;">
                <i class="fas fa-lock" style="font-size:.65rem;"></i> Slug is locked after creation.
            </p>
        </div>

        {{-- Entrance Coordinates --}}
        <div class="section-divider"><span>Entrance Position</span></div>
        <p style="font-size:.78rem;color:var(--muted);margin:-10px 0 14px;">
            Sets the starting point for pathfinding on the floor map canvas (1000 × 650 grid).
        </p>

        <div class="f-grid-2">
            <div class="f-group">
                <label class="f-label">Entrance X <span style="color:#dc2626;">*</span></label>
                <input type="number" name="entrance_x" value="{{ old('entrance_x', $floor->entrance_x) }}"
                       class="f-input" min="0" max="1000" required>
                @error('entrance_x')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Entrance Y <span style="color:#dc2626;">*</span></label>
                <input type="number" name="entrance_y" value="{{ old('entrance_y', $floor->entrance_y) }}"
                       class="f-input" min="0" max="650" required>
                @error('entrance_y')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Background Image --}}
        <div class="section-divider"><span>Background Image</span></div>

        {{-- Current image preview --}}
        <div class="img-preview" id="previewBox">
            @if($floor->background_image)
                <img id="previewImg" src="{{ asset('storage/' . $floor->background_image) }}" alt="Background">
                <button type="button" class="remove-btn" id="removeBtn" style="display:block;"
                        onclick="clearImage()">
                    <i class="fas fa-times"></i> Remove
                </button>
            @else
                <div class="img-preview-placeholder" id="placeholder">
                    <i class="fas fa-image" style="font-size:2rem;opacity:.3;"></i>
                    <span style="font-size:.78rem;">No background image</span>
                </div>
                <img id="previewImg" src="" alt="" style="display:none;">
                <button type="button" class="remove-btn" id="removeBtn" onclick="clearImage()"></button>
            @endif
        </div>

        <div class="f-group" style="margin-top:12px;">
            <label class="f-label">Upload New Image</label>
            <input type="file" name="background_image" id="imageInput" accept="image/jpeg,image/png,image/jpg"
                   class="f-input" style="padding:8px 14px;cursor:pointer;">
            <p style="font-size:.72rem;color:var(--muted);margin-top:5px;">
                JPEG or PNG, max 2 MB. Recommended: 1000 × 650 px.
            </p>
            @error('background_image')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
        </div>

        {{-- Hidden field to signal removal --}}
        <input type="hidden" name="remove_background" id="removeBg" value="0">

        {{-- Actions --}}
        <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;padding-top:20px;border-top:1px solid var(--border);">
            <a href="{{ route('admin.floors.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">
                <i class="fas fa-floppy-disk" style="font-size:.82rem;"></i> Save Changes
            </button>
        </div>
    </form>
</div>

<script>
// Live preview when a new file is chosen
document.getElementById('imageInput').addEventListener('change', function () {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const img = document.getElementById('previewImg');
        const placeholder = document.getElementById('placeholder');
        const btn = document.getElementById('removeBtn');
        img.src = e.target.result;
        img.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
        btn.style.display = 'block';
        document.getElementById('removeBg').value = '0';
    };
    reader.readAsDataURL(file);
});

function clearImage() {
    const img = document.getElementById('previewImg');
    const placeholder = document.getElementById('placeholder');
    const btn = document.getElementById('removeBtn');
    const input = document.getElementById('imageInput');

    img.src = '';
    img.style.display = 'none';
    if (placeholder) placeholder.style.display = 'flex';
    btn.style.display = 'none';
    input.value = '';
    document.getElementById('removeBg').value = '1';
}
</script>

@endsection