@extends('layouts.admin')

@section('content')

<style>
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
    .f-input.has-error {
        border-color: #fca5a5;
        background: #fef2f2;
    }
    .btn-primary {
        background: var(--green-mid);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 22px;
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
    .field-label {
        display: block;
        font-size: .7rem;
        font-weight: 800;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: var(--green-deep);
        margin-bottom: 6px;
    }
    .field-error {
        font-size: .76rem;
        color: #dc2626;
        margin-top: 6px;
    }
    .card-icon {
        width: 38px; height: 38px;
        border-radius: 10px;
        background: var(--green-light);
        border: 1px solid var(--border);
        display: flex; align-items: center; justify-content: center;
        font-size: .9rem;
        color: var(--green-deep);
        flex-shrink: 0;
    }
</style>

<!-- Page Header -->
<div class="flex items-center gap-3 mb-6">
    <a href="{{ route('admin.categories.index') }}" class="btn-ghost">
        <i class="fas fa-arrow-left" style="font-size:0.8rem;"></i> Back
    </a>
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;">Edit Category</h1>
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px;">Update the name of this book category.</p>
    </div>
</div>

<!-- Form Card -->
<div class="staff-card" style="max-width:480px;overflow:hidden;">
    <div style="padding:18px 22px;border-bottom:1px solid var(--border);background:var(--green-pale);display:flex;align-items:center;gap:10px;">
        <div class="card-icon"><i class="fas fa-tag"></i></div>
        <div>
            <div style="font-family:'DM Serif Display',serif;font-size:.95rem;color:var(--green-deep);">{{ $category->name }}</div>
            <div style="font-size:.72rem;color:var(--muted);">{{ $category->books_count ?? 0 }} book(s) in this category</div>
        </div>
    </div>

    <form action="{{ route('admin.categories.update', $category) }}" method="POST" style="padding:22px;">
        @csrf
        @method('PUT')

        <div style="margin-bottom:22px;">
            <label class="field-label">Category Name</label>
            <input type="text" name="name" value="{{ old('name', $category->name) }}"
                   class="f-input @error('name') has-error @enderror" required>
            @error('name')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.categories.index') }}" class="btn-ghost">Cancel</a>
            <button type="submit" class="btn-primary">
                <i class="fas fa-check" style="font-size:.78rem;"></i> Update Category
            </button>
        </div>
    </form>
</div>

@endsection