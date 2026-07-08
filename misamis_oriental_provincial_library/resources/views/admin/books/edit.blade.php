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
    .f-select {
        width:100%; border:1px solid var(--border); border-radius:10px; padding:10px 36px 10px 14px;
        font-size:.87rem; font-family:'DM Sans',sans-serif; color:var(--charcoal);
        background:var(--green-pale); outline:none; cursor:pointer; appearance:none;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%235a7265' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat:no-repeat; background-position:right 14px center;
        transition:border-color .15s,box-shadow .15s;
    }
    .f-select:focus { border-color:var(--green-mid); box-shadow:0 0 0 3px rgba(26,122,66,.10); background-color:#fff; }
    .f-error { font-size:.75rem; color:#dc2626; margin-top:5px; display:flex; align-items:center; gap:4px; }
    .f-group { margin-bottom:18px; }
    .f-grid-2 { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    .f-span-2 { grid-column:span 2; }
    .section-divider { display:flex; align-items:center; gap:12px; margin:24px 0 18px; }
    .section-divider span { font-size:.68rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); white-space:nowrap; }
    .section-divider::before,.section-divider::after { content:''; flex:1; height:1px; background:var(--border); }
    .btn-primary { background:var(--green-deep); color:#fff; border:none; border-radius:10px; padding:11px 26px; font-size:.88rem; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s,box-shadow .15s; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
    .btn-primary:hover { background:var(--green-mid); box-shadow:0 4px 14px rgba(15,76,42,.2); }
    .btn-ghost { background:#fff; color:var(--muted); border:1px solid var(--border); border-radius:10px; padding:11px 20px; font-size:.88rem; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:7px; text-decoration:none; }
    .btn-ghost:hover { background:var(--green-pale); color:var(--green-deep); }
    .btn-icon { width:42px; height:42px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; font-size:.85rem; cursor:pointer; transition:background .15s; border:1px solid var(--border); text-decoration:none; flex-shrink:0; }
    @media(max-width:640px){ .f-grid-2{grid-template-columns:1fr;} .f-span-2{grid-column:span 1;} }
</style>

{{-- ── Page header ── --}}
<div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
    {{-- Back button uses the redirect parameter, or falls back to index if missing --}}
    <a href="{{ request('redirect', route('admin.books.index')) }}" class="btn-ghost" style="padding:9px 14px;">
        <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
    </a>
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
            Edit Book
        </h1>
        <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">
            {{ $book->title }}
        </p>
    </div>
</div>

{{-- ── Flash Messages ── --}}
@if(session('success'))
    <div style="background:var(--green-light);border:1px solid var(--green-mid);border-radius:12px;padding:14px 20px;margin-bottom:16px;color:var(--green-deep);font-weight:600;display:flex;align-items:center;gap:10px;">
        <i class="fas fa-check-circle" style="font-size:1.1rem;"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('error'))
    <div style="background:#fee2e2;border:1px solid #dc2626;border-radius:12px;padding:14px 20px;margin-bottom:16px;color:#b91c1c;font-weight:600;display:flex;align-items:center;gap:10px;">
        <i class="fas fa-exclamation-circle" style="font-size:1.1rem;"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

<div class="f-card" style="max-width:760px;">
    <form action="{{ route('admin.books.update', $book) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        {{-- Hidden redirect field – preserves the return URL --}}
        <input type="hidden" name="redirect" value="{{ request('redirect', route('admin.books.index')) }}">

        {{-- ── Book Info ── --}}
        <div class="section-divider"><span>Book Information</span></div>
        <div class="f-grid-2">
            <div class="f-group">
                <label class="f-label">Title <span style="color:#dc2626;">*</span></label>
                <input type="text" name="title" value="{{ old('title', $book->title) }}" class="f-input" required>
                @error('title')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Author <span style="color:#dc2626;">*</span></label>
                <input type="text" name="author" value="{{ old('author', $book->author) }}" class="f-input" required>
                @error('author')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">ISBN <span style="color:#dc2626;">*</span></label>
                <input type="text" name="isbn" value="{{ old('isbn', $book->isbn) }}" class="f-input" required>
                @error('isbn')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Call Number</label>
                <input type="text" name="call_number" value="{{ old('call_number', $book->call_number) }}"
                       placeholder="e.g. 813.54 C6231 2018" class="f-input">
                @error('call_number')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Category</label>
                <select name="category_id" id="categorySelect" class="f-select">
                    <option value="">— Select Category —</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}"
                            {{ old('category_id', $book->category_id) == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group">
                <label class="f-label">Year</label>
                <input type="number" name="year" value="{{ old('year', $book->year) }}"
                       class="f-input" placeholder="e.g. 2024" min="1800" max="{{ date('Y') }}">
                @error('year')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
            <div class="f-group f-span-2">
                <label class="f-label">Location</label>
                <input type="text" name="location" value="{{ old('location', $book->location) }}"
                       placeholder="e.g. Shelf A3" class="f-input">
                @error('location')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- ── Floor Map ── --}}
        <div class="section-divider"><span>Floor Map</span></div>
        <div class="f-group">
            <label class="f-label">Floor Layout</label>
            <div style="display:flex;gap:10px;align-items:flex-start;">
                <div style="flex:1;">
                    <select name="floor_layout_id" id="floor_select" class="f-select">
                        <option value="">— Select Floor —</option>
                        @foreach(\App\Models\FloorLayout::all() as $floor)
                            <option value="{{ $floor->id }}"
                                {{ (old('floor_layout_id') ?? $book->floor_layout_id ?? '') == $floor->id ? 'selected' : '' }}>
                                {{ $floor->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <a href="#" id="editFloorBtn"
                   class="btn-icon"
                   style="background:#eff6ff;color:#3b82f6;pointer-events:none;opacity:.4;"
                   title="Edit floor layout"
                   onmouseover="this.style.background='#dbeafe'"
                   onmouseout="this.style.background='#eff6ff'">
                    <i class="fas fa-pen"></i>
                </a>
            </div>
            @error('floor_layout_id')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
        </div>
        <div style="margin-bottom:8px;">
            @include('components.floor-map-editor', ['book' => $book ?? null])
        </div>

        {{-- ── Cover Image ── --}}
        <div class="section-divider"><span>Cover Image</span></div>
        <div class="f-group">
            @if($book->cover_image)
                <div style="margin-bottom:12px;display:flex;align-items:center;gap:14px;">
                    <img src="{{ asset('storage/' . $book->cover_image) }}"
                         style="height:72px;width:auto;border-radius:10px;
                                border:1px solid var(--border);object-fit:cover;">
                    <div>
                        <p style="font-size:.78rem;font-weight:600;color:var(--charcoal);margin:0;">Current cover</p>
                        <p style="font-size:.72rem;color:var(--muted);margin:3px 0 0;">Upload a new file to replace it</p>
                    </div>
                </div>
            @endif
            <input type="file" name="cover_image" accept="image/*"
                   class="f-input" style="padding:8px 14px;cursor:pointer;">
            @error('cover_image')<p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>@enderror
        </div>

        {{-- ── Actions ── --}}
        <div style="display:flex;justify-content:flex-end;gap:10px;
                    margin-top:10px;padding-top:20px;border-top:1px solid var(--border);">
            {{-- Cancel also uses the redirect URL --}}
            <a href="{{ request('redirect', route('admin.books.index')) }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">
                <i class="fas fa-floppy-disk" style="font-size:.82rem;"></i> Update Book
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const sel = document.getElementById('floor_select');
    const btn = document.getElementById('editFloorBtn');
    if (!sel || !btn) return;
    function sync() {
        if (sel.value) {
            btn.href = "{{ url('/admin/floors') }}/" + sel.value + "/edit";
            btn.style.pointerEvents = '';
            btn.style.opacity = '1';
        } else {
            btn.href = '#';
            btn.style.pointerEvents = 'none';
            btn.style.opacity = '.4';
        }
    }
    sel.addEventListener('change', sync);
    sync();
});
</script>

@endsection