@extends('layouts.admin')

@section('content')

<style>
    .f-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 2px 12px rgba(15,76,42,0.06);
        padding: 28px;
    }
    .f-label {
        display: block;
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 7px;
    }
    .f-input {
        width: 100%;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 10px 14px;
        font-size: 0.87rem;
        font-family: 'DM Sans', sans-serif;
        color: var(--charcoal);
        background: var(--green-pale);
        outline: none;
        transition: border-color .15s, box-shadow .15s, background .15s;
        box-sizing: border-box;
    }
    .f-input:focus {
        border-color: var(--green-mid);
        box-shadow: 0 0 0 3px rgba(26,122,66,0.10);
        background: #fff;
    }
    .f-select {
        width: 100%;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 10px 14px;
        font-size: 0.87rem;
        font-family: 'DM Sans', sans-serif;
        color: var(--charcoal);
        background: var(--green-pale);
        outline: none;
        transition: border-color .15s, box-shadow .15s;
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='%235a7265' d='M6 8L1 3h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
        padding-right: 36px;
    }
    .f-select:focus {
        border-color: var(--green-mid);
        box-shadow: 0 0 0 3px rgba(26,122,66,0.10);
        background-color: #fff;
    }
    .f-error {
        font-size: 0.75rem;
        color: #dc2626;
        margin-top: 5px;
        display: flex;
        align-items: center;
        gap: 4px;
    }
    .f-group { margin-bottom: 20px; }
    .f-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }
    .f-span-2 { grid-column: span 2; }

    .btn-primary {
        background: var(--green-deep); color: #fff; border: none;
        border-radius: 10px; padding: 11px 26px;
        font-size: 0.88rem; font-weight: 700;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer; transition: background .15s, box-shadow .15s;
        display: inline-flex; align-items: center; gap: 8px;
        text-decoration: none;
    }
    .btn-primary:hover { background: var(--green-mid); box-shadow: 0 4px 14px rgba(15,76,42,0.2); }

    .btn-ghost {
        background: #fff; color: var(--muted);
        border: 1px solid var(--border); border-radius: 10px;
        padding: 11px 20px; font-size: 0.88rem; font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer; transition: background .15s;
        display: inline-flex; align-items: center; gap: 7px;
        text-decoration: none;
    }
    .btn-ghost:hover { background: var(--green-pale); color: var(--green-deep); }

    .btn-icon {
        width: 42px; height: 42px; border-radius: 10px;
        display: inline-flex; align-items: center; justify-content: center;
        font-size: 0.85rem; cursor: pointer; transition: background .15s;
        border: 1px solid var(--border); text-decoration: none;
        flex-shrink: 0;
    }

    .section-divider {
        display: flex; align-items: center; gap: 12px;
        margin: 24px 0 20px;
    }
    .section-divider span {
        font-size: 0.68rem; font-weight: 800;
        letter-spacing: 0.08em; text-transform: uppercase;
        color: var(--muted); white-space: nowrap;
    }
    .section-divider::before, .section-divider::after {
        content: ''; flex: 1; height: 1px; background: var(--border);
    }

    /* modal */
    .modal-overlay {
        position: fixed; inset: 0; z-index: 50;
        display: flex; align-items: center; justify-content: center;
        background: rgba(0,0,0,0.4);
    }
    .modal-box {
        background: #fff; border-radius: 20px;
        box-shadow: 0 20px 60px rgba(15,76,42,0.18);
        width: 100%; max-width: 400px;
        overflow: hidden; position: relative; z-index: 60;
    }

    @media (max-width: 640px) {
        .f-grid-2 { grid-template-columns: 1fr; }
        .f-span-2 { grid-column: span 1; }
    }
</style>

<div x-data="categoryModal()" x-init="init()">

    {{-- ── Page header ── --}}
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
        <a href="{{ route('admin.books.index') }}" class="btn-ghost" style="padding:9px 14px;">
            <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
        </a>
        <div>
            <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;
                       color:var(--green-deep);margin:0;line-height:1.2;">Add New Book</h1>
            <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">
                Fill in the details below to add a new book to the collection.
            </p>
        </div>
    </div>

    <div class="f-card" style="max-width:760px;">
        <form action="{{ route('admin.books.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            {{-- ── Basic info ── --}}
            <div class="section-divider"><span>Book Information</span></div>

            <div class="f-grid-2">
                {{-- Title --}}
                <div class="f-group">
                    <label class="f-label">Title <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="title" value="{{ old('title') }}"
                           class="f-input" placeholder="e.g. To Kill a Mockingbird" required>
                    @error('title')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>

                {{-- Author --}}
                <div class="f-group">
                    <label class="f-label">Author <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="author" value="{{ old('author') }}"
                           class="f-input" placeholder="e.g. Harper Lee" required>
                    @error('author')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>

                {{-- ISBN --}}
                <div class="f-group">
                    <label class="f-label">ISBN <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="isbn" value="{{ old('isbn') }}"
                           class="f-input" placeholder="e.g. 978-3-16-148410-0" required>
                    @error('isbn')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>

                {{-- Call Number --}}
                <div class="f-group">
                    <label class="f-label">Call Number <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="call_number" value="{{ old('call_number') }}"
                           class="f-input" placeholder="e.g. 813.54 C6231 2018" required>
                    @error('call_number')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>

                {{-- Category --}}
                <div class="f-group f-span-2">
                    <label class="f-label">Category <span style="color:#dc2626;">*</span></label>
                    <div style="display:flex;gap:10px;align-items:flex-start;">
                        <div style="flex:1;position:relative;">
                            <select name="category_id" id="categorySelect" class="f-select" required>
                                <option value="" disabled selected>— Select Category —</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}"
                                        {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button"
                                @click="showModal = true"
                                class="btn-icon"
                                style="background:var(--green-pale);color:var(--green-mid);"
                                title="Add new category"
                                onmouseover="this.style.background='var(--green-light)'"
                                onmouseout="this.style.background='var(--green-pale)'">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                    @error('category_id')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>

                {{-- Location --}}
                <div class="f-group">
                    <label class="f-label">Location <span style="color:#dc2626;">*</span></label>
                    <input type="text" name="location" value="{{ old('location') }}"
                           class="f-input" placeholder="e.g. Shelf A3" required>
                    @error('location')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>

                {{-- Year --}}
                <div class="f-group">
                    <label class="f-label">Year <span style="color:#dc2626;">*</span></label>
                    <input type="number" name="year" value="{{ old('year') }}"
                           class="f-input" placeholder="e.g. 2024"
                           min="1800" max="{{ date('Y') }}" required>
                    @error('year')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- ── Floor map ── --}}
            <div class="section-divider"><span>Floor Map</span></div>

            <div class="f-group">
                <label class="f-label">Floor Layout</label>
                <div style="display:flex;gap:10px;align-items:flex-start;">
                    <div style="flex:1;position:relative;">
                        <select name="floor_layout_id" id="floor_select" class="f-select">
                            <option value="">— Select Floor —</option>
                            @foreach(\App\Models\FloorLayout::all() as $floor)
                                <option value="{{ $floor->id }}"
                                    {{ old('floor_layout_id') == $floor->id ? 'selected' : '' }}>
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
                @error('floor_layout_id')
                    <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                @enderror
            </div>

            {{-- Map editor --}}
            <div style="margin-top:4px;margin-bottom:8px;">
                @include('components.floor-map-editor', ['book' => null])
            </div>

            {{-- ── Copies & Cover ── --}}
            <div class="section-divider"><span>Inventory & Media</span></div>

            <div class="f-grid-2">
                <div class="f-group">
                    <label class="f-label">Available Copies <span style="color:#dc2626;">*</span></label>
                    <input type="number" name="available_copies"
                           value="{{ old('available_copies', 1) }}"
                           class="f-input" min="0" required>
                    @error('available_copies')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>

                <div class="f-group">
                    <label class="f-label">Cover Image <span style="color:#dc2626;">*</span></label>
                    <input type="file" name="cover_image" accept="image/*"
                           class="f-input"
                           style="padding:8px 14px;cursor:pointer;" required>
                    @error('cover_image')
                        <p class="f-error"><i class="fas fa-exclamation-circle"></i>{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- ── Submit ── --}}
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;
                        padding-top:20px;border-top:1px solid var(--border);">
                <a href="{{ route('admin.books.index') }}" class="btn-ghost">
                    Cancel
                </a>
                <button type="submit" class="btn-primary">
                    <i class="fas fa-floppy-disk" style="font-size:.82rem;"></i> Save Book
                </button>
            </div>
        </form>
    </div>

    {{-- ── Add Category Modal ── --}}
    <div x-show="showModal" x-cloak class="modal-overlay" @click.self="showModal = false">
        <div class="modal-box">
            <div style="background:linear-gradient(135deg,var(--green-deep),var(--green-mid));
                        padding:16px 22px;display:flex;align-items:center;gap:12px;">
                <div style="width:34px;height:34px;border-radius:9px;
                            background:rgba(255,255,255,.15);
                            display:flex;align-items:center;justify-content:center;">
                    <i class="fas fa-tag" style="color:#a7f3c8;font-size:.85rem;"></i>
                </div>
                <span style="font-size:.95rem;font-weight:700;color:#fff;">Add New Category</span>
            </div>
            <div style="padding:22px 24px;">
                <label class="f-label">Category Name</label>
                <input type="text"
                       x-model="newCategoryName"
                       placeholder="e.g. Science Fiction"
                       class="f-input"
                       @keydown.enter="submitCategory()"
                       x-ref="catInput">
                <div x-show="errorMessage"
                     style="color:#dc2626;font-size:.76rem;margin-top:6px;
                            display:flex;align-items:center;gap:5px;">
                    <i class="fas fa-exclamation-circle" style="font-size:.72rem;"></i>
                    <span x-text="errorMessage"></span>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:20px;">
                    <button type="button"
                            @click="showModal = false; newCategoryName = ''; errorMessage = '';"
                            style="background:#f1f5f9;color:var(--charcoal);
                                   border:1px solid var(--border);border-radius:10px;
                                   padding:9px 18px;font-size:.84rem;font-weight:700;
                                   font-family:'DM Sans',sans-serif;cursor:pointer;">
                        Cancel
                    </button>
                    <button type="button"
                            @click="submitCategory()"
                            :disabled="!newCategoryName.trim()"
                            style="background:var(--green-deep);color:#fff;border:none;
                                   border-radius:10px;padding:9px 20px;
                                   font-size:.84rem;font-weight:700;
                                   font-family:'DM Sans',sans-serif;cursor:pointer;
                                   display:inline-flex;align-items:center;gap:6px;"
                            :style="!newCategoryName.trim() ? 'opacity:.45;cursor:not-allowed;' : ''">
                        <i class="fas fa-plus" style="font-size:.75rem;"></i> Add Category
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function categoryModal() {
    return {
        showModal: false,
        newCategoryName: '',
        errorMessage: '',
        async submitCategory() {
            const name = this.newCategoryName.trim();
            if (!name) return;
            this.errorMessage = '';
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            try {
                const res = await fetch('{{ route("admin.categories.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token,
                    },
                    body: JSON.stringify({ name }),
                });
                if (!res.ok) {
                    let msg = `HTTP ${res.status}`;
                    try {
                        const d = await res.json();
                        msg = d.errors?.name?.[0] ?? d.message ?? msg;
                    } catch {}
                    this.errorMessage = msg;
                    return;
                }
                const data = await res.json();
                const select = document.getElementById('categorySelect');
                const opt = document.createElement('option');
                opt.value = data.id;
                opt.text  = data.name;
                opt.selected = true;
                select.appendChild(opt);
                this.showModal = false;
                this.newCategoryName = '';
                this.errorMessage = '';
            } catch (err) {
                this.errorMessage = err.message;
            }
        },
        init() {
            this.$watch('showModal', v => {
                if (v) this.$nextTick(() => this.$refs.catInput?.focus());
            });
        }
    };
}

// Edit floor button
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