@extends('layouts.admin')

@section('content')

<style>
    .f-card { background:#fff; border-radius:18px; border:1px solid var(--border); box-shadow:0 2px 12px rgba(15,76,42,0.06); padding:28px; }
    .section-divider { display:flex; align-items:center; gap:12px; margin:24px 0 18px; }
    .section-divider span { font-size:.68rem; font-weight:800; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); white-space:nowrap; }
    .section-divider::before,.section-divider::after { content:''; flex:1; height:1px; background:var(--border); }
    .btn-primary { background:var(--green-deep); color:#fff; border:none; border-radius:10px; padding:11px 26px; font-size:.88rem; font-weight:700; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s,box-shadow .15s; display:inline-flex; align-items:center; gap:8px; text-decoration:none; }
    .btn-primary:hover { background:var(--green-mid); box-shadow:0 4px 14px rgba(15,76,42,.2); }
    .btn-ghost { background:#fff; color:var(--muted); border:1px solid var(--border); border-radius:10px; padding:11px 20px; font-size:.88rem; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; gap:7px; text-decoration:none; }
    .btn-ghost:hover { background:var(--green-pale); color:var(--green-deep); }
    .btn-icon { width:36px; height:36px; border-radius:9px; display:inline-flex; align-items:center; justify-content:center; font-size:.82rem; cursor:pointer; transition:background .15s,color .15s; border:1px solid var(--border); text-decoration:none; flex-shrink:0; }

    /* Info grid */
    .info-grid { display:grid; grid-template-columns:1fr 1fr; gap:0; }
    .info-row { display:flex; flex-direction:column; padding:12px 0; border-bottom:1px solid var(--green-pale); }
    .info-row:nth-child(odd)  { padding-right:24px; }
    .info-row:nth-child(even) { padding-left:24px; border-left:1px solid var(--green-pale); }
    .info-label { font-size:.7rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); margin-bottom:4px; }
    .info-val   { font-size:.9rem; font-weight:600; color:var(--charcoal); }

    /* Availability pills */
    .pill { display:inline-flex; align-items:center; gap:5px; border-radius:999px; padding:4px 12px; font-size:.75rem; font-weight:700; }
    .pill-green { background:var(--green-light); color:var(--green-deep); }
    .pill-amber { background:#fef3c7; color:#92400e; }
    .pill-red   { background:#fee2e2; color:#991b1b; }

    /* Copies table */
    .copies-table { width:100%; border-collapse:collapse; }
    .copies-table thead th { font-size:.7rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--muted); padding:10px 14px; text-align:left; border-bottom:2px solid var(--border); background:var(--green-pale); }
    .copies-table thead th:first-child { border-radius:10px 0 0 0; }
    .copies-table thead th:last-child  { border-radius:0 10px 0 0; }
    .copies-table tbody td { padding:12px 14px; font-size:.86rem; color:var(--charcoal); border-bottom:1px solid var(--green-pale); vertical-align:middle; }
    .copies-table tbody tr:last-child td { border-bottom:none; }
    .copies-table tbody tr:hover td    { background:var(--green-pale); }
    .copies-table .mono { font-family:'DM Mono',monospace,sans-serif; font-size:.82rem; font-weight:600; letter-spacing:.04em; }

    /* History modal */
    .modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:50; display:none; align-items:center; justify-content:center; padding:20px; }
    .modal-overlay.open { display:flex; }
    .modal-box { background:#fff; border-radius:20px; width:100%; max-width:600px; max-height:85vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(15,76,42,.18); }
    .modal-head { display:flex; align-items:center; justify-content:space-between; padding:18px 22px; border-bottom:1px solid var(--border); }
    .modal-title { font-family:'DM Serif Display',serif; font-size:1.1rem; color:var(--green-deep); margin:0; }
    .modal-body  { overflow-y:auto; padding:20px 22px; flex:1; }
    .modal-foot  { padding:14px 22px; border-top:1px solid var(--border); display:flex; justify-content:flex-end; }

    /* ✅ BULK PRINT MODAL STYLES */
    .bulk-option {
        display:flex;
        align-items:center;
        gap:12px;
        width:100%;
        padding:14px;
        background:#fff;
        border:1.5px solid var(--border);
        border-radius:12px;
        margin-bottom:10px;
        cursor:pointer;
        transition:all .15s;
        text-align:left;
        font-family:'DM Sans',sans-serif;
    }
    .bulk-option:last-child { margin-bottom:0; }
    .bulk-option:hover {
        background:var(--green-pale);
        border-color:var(--green-mid);
        transform:translateY(-1px);
        box-shadow:0 4px 10px rgba(15,76,42,.08);
    }
    .bulk-icon {
        width:44px;
        height:44px;
        border-radius:12px;
        display:flex;
        align-items:center;
        justify-content:center;
        font-size:1.1rem;
        flex-shrink:0;
    }
    .bulk-text { flex:1; }
    .bulk-title { font-size:.88rem;font-weight:700;color:var(--charcoal);margin-bottom:2px; }
    .bulk-desc { font-size:.75rem;color:var(--muted); }


    /* ✅ BULK PRINT – PANELS */
    .bulk-back { background:none; border:none; color:var(--green-mid); font-weight:700; font-size:.8rem; cursor:pointer; display:inline-flex; align-items:center; gap:6px; padding:0; margin-bottom:14px; font-family:'DM Sans',sans-serif; }
    .bulk-back:hover { color:var(--green-deep); }
    .bulk-section-label { font-size:.72rem; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--green-deep); margin-bottom:4px; }
    .bulk-help { font-size:.8rem; color:var(--muted); margin-bottom:14px; }
    .check-list { max-height:260px; overflow-y:auto; display:flex; flex-direction:column; gap:8px; padding-right:2px; margin-bottom:12px; }
    .check-row { display:flex; align-items:center; gap:12px; padding:11px 14px; border:1.5px solid var(--border); border-radius:12px; cursor:pointer; font-size:.88rem; font-weight:600; color:var(--charcoal); transition:background .15s,border-color .15s; }
    .check-row:hover { background:var(--green-pale); }
    .check-row:has(input:checked) { background:var(--green-pale); border-color:var(--green-mid); }
    .check-row input, .copy-check, #selectAllCopies { accent-color:var(--green-mid); width:17px; height:17px; cursor:pointer; flex-shrink:0; }
    .bulk-count { font-size:.8rem; font-weight:700; color:var(--green-mid); margin-bottom:14px; }
    .bulk-submit { width:100%; justify-content:center; }
    .bulk-submit:disabled { opacity:.45; cursor:not-allowed; box-shadow:none; }

    .seg { display:grid; grid-template-columns:repeat(4,1fr); gap:4px; background:var(--green-pale); border:1px solid var(--border); padding:4px; border-radius:12px; margin:10px 0 16px; }
    .seg-btn { border:none; background:transparent; padding:9px 6px; border-radius:9px; font-size:.82rem; font-weight:700; color:var(--muted); cursor:pointer; font-family:'DM Sans',sans-serif; transition:background .15s,color .15s; }
    .seg-btn:hover { color:var(--green-deep); }
    .seg-btn.active { background:var(--green-mid); color:#fff; box-shadow:0 2px 8px rgba(15,76,42,.2); }
    .bulk-field-label { display:block; font-size:.8rem; font-weight:700; color:var(--charcoal); margin-bottom:6px; }
    .bulk-input { width:100%; padding:11px 14px; border:1.5px solid var(--border); border-radius:10px; font-size:.9rem; font-family:'DM Sans',sans-serif; color:var(--charcoal); margin-bottom:10px; background:#fff; }
    .bulk-input:focus { outline:none; border-color:var(--green-mid); box-shadow:0 0 0 3px rgba(26,122,66,.12); }
    .range-preview { display:flex; align-items:center; gap:8px; background:var(--green-pale); border:1px solid var(--border); border-radius:10px; padding:10px 14px; font-size:.82rem; font-weight:600; color:var(--green-deep); margin-bottom:14px; }
    .bulk-note { font-size:.74rem; color:var(--muted); margin-top:12px; text-align:center; }

    .copy-bar { display:flex; align-items:center; justify-content:space-between; margin:10px 0; }
    .copy-bar label { display:inline-flex; align-items:center; gap:8px; font-size:.84rem; font-weight:700; color:var(--charcoal); cursor:pointer; }
    .copy-bar .bulk-count { margin:0; }
    .copy-scroll { max-height:260px; overflow-y:auto; border:1px solid var(--border); border-radius:12px; margin-bottom:14px; }
    .copy-scroll thead th { position:sticky; top:0; z-index:1; }

    .all-box { text-align:center; padding:24px 16px; background:var(--green-pale); border:1px solid var(--border); border-radius:14px; margin:6px 0 16px; }
    .all-box .all-icon { width:52px; height:52px; border-radius:14px; background:#fff; color:var(--green-mid); display:inline-flex; align-items:center; justify-content:center; font-size:1.3rem; margin-bottom:10px; border:1px solid var(--border); }
    .all-box p { margin:0; font-size:.88rem; font-weight:600; color:var(--charcoal); }
    .all-box small { display:block; margin-top:4px; font-size:.76rem; color:var(--muted); }

    @media(max-width:640px) {
        .info-grid { grid-template-columns:1fr; }
        .info-row:nth-child(odd)  { padding-right:0; }
        .info-row:nth-child(even) { padding-left:0; border-left:none; }
    }
</style>

{{-- ── Page header ── --}}
<div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;">
    <a href="{{ $redirect ?? route('admin.books.index') }}" class="btn-ghost" style="padding:9px 14px;">
        <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
    </a>
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
            Book Details
        </h1>
        <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">{{ $book->title }}</p>
    </div>
</div>

<div class="f-card" style="max-width:760px;">

    {{-- ── Book Information ── --}}
    <div class="section-divider"><span>Book Information</span></div>

    <div style="display:grid;grid-template-columns:1fr 2fr;gap:28px;align-items:start;">

        {{-- Cover image --}}
        <div>
            @if($book->cover_image)
                <img src="{{ asset('storage/' . $book->cover_image) }}"
                     alt="Cover"
                     style="width:100%;border-radius:14px;border:1px solid var(--border);object-fit:cover;aspect-ratio:2/3;display:block;">
            @else
                <div style="width:100%;aspect-ratio:2/3;background:var(--green-pale);border-radius:14px;border:1px dashed var(--border);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;">
                    <i class="fas fa-book-open" style="font-size:2rem;color:var(--border);"></i>
                    <span style="font-size:.75rem;color:var(--muted);">No cover image</span>
                </div>
            @endif
        </div>

        {{-- Info grid --}}
        <div class="info-grid">
            <div class="info-row">
                <span class="info-label">Title</span>
                <span class="info-val">{{ $book->title }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Author</span>
                <span class="info-val">{{ $book->author }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">ISBN</span>
                <span class="info-val" style="font-family:monospace;">{{ $book->isbn }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Call Number</span>
                <span class="info-val">{{ $book->call_number ?? '—' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Category</span>
                <span class="info-val">{{ $book->category->name ?? '—' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Year</span>
                <span class="info-val">{{ $book->year ?? '—' }}</span>
            </div>
            @if($book->row)
            <div class="info-row">
                <span class="info-label">Location</span>
                <span class="info-val" style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
                    <span style="display:inline-block;width:9px;height:9px;border-radius:2px;background:{{ $book->row->section->color ?? '#3b82f6' }};flex-shrink:0;"></span>
                    {{ $book->row->section->shelf->floorLayout->name ?? '—' }}
                    <span style="color:var(--muted);">›</span>
                    {{ $book->row->section->shelf->code ?? '—' }}
                    <span style="color:var(--muted);">›</span>
                    {{ $book->row->section->section_code ?? '—' }}
                    <span style="color:var(--muted);">›</span>
                    {{ $book->row->row_code ?? '—' }}
                </span>
            </div>
            @endif
            <div class="info-row">
                <span class="info-label">Copies</span>
                <span class="info-val" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <span class="pill pill-green">
                        <i class="fas fa-check-circle" style="font-size:.65rem;"></i>
                        {{ $book->available_copies }} available
                    </span>
                    <span style="color:var(--muted);font-size:.8rem;">of {{ $book->total_copies }} total</span>
                </span>
            </div>
        </div>
    </div>

    {{-- ── Physical Location ── --}}
    @if($book->row)
    @php
        $row      = $book->row;
        $section  = $row->section;
        $shelf    = $section->shelf;
        $floor    = $shelf->floorLayout;
        $allShelves = $floor->shelves;

        $locationJson = [
            'floor_name'   => $floor->name,
            'floor_id'     => $floor->id,
            'bg_image'     => $floor->background_image ? asset('storage/' . $floor->background_image) : null,
            'active_shelf_id'   => $shelf->id,
            'active_section_id' => $section->id,
            'active_row_id'     => $row->id,
            'active_row_code'   => $row->row_code,
            'objects' => $floor->objects->map(function($o) {
                return [
                    'id' => $o->id, 'type' => $o->type, 'label' => $o->label,
                    'x_position' => $o->x_position, 'y_position' => $o->y_position,
                    'width' => $o->width, 'height' => $o->height, 'rotation' => $o->rotation,
                    'color' => $o->color
                ];
            }),
            'shelves' => $allShelves->map(function($s) {
                return [
                    'id'         => $s->id,
                    'code'       => $s->code,
                    'x_position' => $s->x_position,
                    'y_position' => $s->y_position,
                    'width'      => $s->width  ?? 140,
                    'height'     => $s->height ?? 70,
                    'rotation'   => $s->rotation ?? 0,
                    'sections'   => $s->sections->sortBy('sort_order')->values()->map(function($sec) {
                        return [
                            'id'    => $sec->id,
                            'code'  => $sec->section_code,
                            'color' => $sec->color ?? '#3b82f6',
                            'sort_order' => $sec->sort_order,
                            'rows' => $sec->rows->sortBy('sort_order')->values()->map(function($r) {
                                return [
                                    'id' => $r->id,
                                    'code' => $r->row_code,
                                    'sort_order' => $r->sort_order
                                ];
                            }),
                        ];
                    }),
                ];
            }),
        ];
    @endphp

    <div class="section-divider"><span>📍 Physical Location</span></div>

    <div style="background:#f8fafc;border:1px solid var(--border);border-radius:14px;overflow:hidden;margin-bottom:8px;">
        {{-- Location labels --}}
        <div style="display:flex;gap:0;border-bottom:1px solid var(--border);">
            <div style="flex:1;padding:12px 16px;border-right:1px solid var(--border);">
                <div class="info-label" style="margin-bottom:4px;">Floor</div>
                <div style="font-weight:700;color:var(--charcoal);font-size:.9rem;">{{ $floor->name }}</div>
            </div>
            <div style="flex:1;padding:12px 16px;border-right:1px solid var(--border);">
                <div class="info-label" style="margin-bottom:4px;">Shelf</div>
                <div style="font-weight:700;color:#1e3a5f;font-size:.9rem;">{{ $shelf->code }}@if($shelf->name) – {{ $shelf->name }}@endif</div>
            </div>
            <div style="flex:1;padding:12px 16px;border-right:1px solid var(--border);">
                <div class="info-label" style="margin-bottom:4px;">Section</div>
                <div style="display:flex;align-items:center;gap:6px;">
                    <span style="display:inline-block;width:10px;height:10px;border-radius:3px;background:{{ $section->color ?? '#3b82f6' }};"></span>
                    <span style="font-weight:700;color:var(--charcoal);font-size:.9rem;">{{ $section->section_code }}@if($section->label) – {{ $section->label }}@endif</span>
                </div>
            </div>
            <div style="flex:1;padding:12px 16px;">
                <div class="info-label" style="margin-bottom:4px;">Row</div>
                <div style="font-weight:700;color:var(--charcoal);font-size:.9rem;">{{ $row->row_code }}@if($row->label) – {{ $row->label }}@endif</div>
            </div>
        </div>

        {{-- Mini canvas map --}}
        <div style="padding:12px;">
            <p style="font-size:.7rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.06em;margin-bottom:6px;">Floor Map Preview</p>
            <div style="position:relative;">
                <div id="book-location-canvas" style="width:100%;height:420px;border-radius:10px;overflow:hidden;background:#e2e8f0;"></div>
                <div style="position:absolute;right:10px;bottom:10px;z-index:50;background:rgba(255,255,255,0.95);border-radius:12px;padding:5px;box-shadow:0 2px 8px rgba(0,0,0,.2);display:flex;flex-direction:column;gap:3px;pointer-events:auto;">
                    <button type="button" onclick="bookMapZoomIn()" title="Zoom in"
                        style="width:32px;height:32px;border:none;border-radius:8px;background:#f0fdf4;color:#0f4c2a;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.8rem;">
                        <i class="fas fa-plus"></i>
                    </button>
                    <button type="button" onclick="bookMapZoomReset()" title="Reset zoom"
                        style="width:32px;height:32px;border:none;border-radius:8px;background:#f0fdf4;color:#0f4c2a;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.72rem;">
                        <i class="fas fa-compress"></i>
                    </button>
                    <button type="button" onclick="bookMapZoomOut()" title="Zoom out"
                        style="width:32px;height:32px;border:none;border-radius:8px;background:#f0fdf4;color:#0f4c2a;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:.8rem;">
                        <i class="fas fa-minus"></i>
                    </button>
                </div>
            </div>
            <p style="font-size:.68rem;color:var(--muted);margin-top:5px;">
                🟢 Highlighted shelf &nbsp;·&nbsp; ✨ Highlighted section & row &nbsp;·&nbsp;
                <a href="{{ route('admin.floors.editor', $floor) }}" style="color:var(--green-mid);font-weight:600;text-decoration:none;">Open Editor →</a>
            </p>
        </div>
    </div>
    @else
    <div class="section-divider"><span>📍 Physical Location</span></div>
    <div style="background:#f8fafc;border:1px dashed var(--border);border-radius:14px;padding:20px;text-align:center;color:var(--muted);font-size:.85rem;margin-bottom:8px;">
        This book has not been assigned to a shelf section row yet.
    </div>
    @endif

    {{-- ── Book Copies ── --}}
    <div class="section-divider">
        <span>Book Copies &amp; Barcodes</span>
    </div>

    {{-- ✅ BULK PRINT BUTTON --}}
    <div style="display:flex;justify-content:flex-end;margin-bottom:12px;gap:8px;">
        <button onclick="openBulkPrintModal()" class="btn-primary" style="padding:9px 18px;font-size:.82rem;">
            <i class="fas fa-print"></i> Bulk Print Barcodes
        </button>
    </div>

    <div style="border-radius:12px;overflow:hidden;border:1px solid var(--border);">
        <table class="copies-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Barcode</th>
                    <th>Barcode Image</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($book->copies as $copy)
                <tr>
                    <td style="color:var(--muted);font-size:.78rem;width:36px;">{{ $loop->iteration }}</td>
                    <td class="mono">{{ $copy->barcode }}</td>
                    <td>
                        @if($copy->barcode_image)
                            <img src="{{ asset('storage/' . $copy->barcode_image) }}"
                                 style="height:36px;width:auto;border-radius:6px;border:1px solid var(--border);"
                                 alt="Barcode">
                        @else
                            <span style="color:var(--muted);font-size:.8rem;">—</span>
                        @endif
                    </td>
                    <td style="text-align:right;">
                        @if($copy->barcode_image)
                        <div style="display:inline-flex;gap:6px;">
                            {{-- Download --}}
                            <a href="{{ asset('storage/' . $copy->barcode_image) }}"
                               download="Misamis Oriental - {{ $book->category->name ?? 'Uncategorized' }} - {{ $book->title }} - {{ $copy->barcode }}.png"
                               class="btn-icon"
                               style="background:#eff6ff;color:#3b82f6;"
                               title="Download barcode">
                                <i class="fas fa-download"></i>
                            </a>

                            {{-- Print Specific Copy --}}
                            <button onclick="printBarcode(
                                '{{ asset('storage/' . $copy->barcode_image) }}',
                                '{{ $copy->barcode }}',
                                '{{ addslashes($book->title) }}',
                                '{{ addslashes($book->category->name ?? 'Uncategorized') }}'
                            )"
                                    class="btn-icon"
                                    style="background:var(--green-pale);color:var(--green-mid);"
                                    title="Print this barcode">
                                <i class="fas fa-print"></i>
                            </button>

                            {{-- History --}}
                            <button onclick="showCopyHistory({{ $copy->id }},'{{ $copy->barcode }}')"
                                    class="btn-icon"
                                    style="background:#f5f3ff;color:#7c3aed;"
                                    title="Borrowing history">
                                <i class="fas fa-history"></i>
                            </button>
                        </div>
                        @else
                            <span style="color:var(--muted);font-size:.8rem;">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="text-align:center;color:var(--muted);padding:28px;font-size:.85rem;">
                        <i class="fas fa-info-circle" style="display:block;font-size:1.4rem;margin-bottom:8px;opacity:.35;"></i>
                        No copies available for this book.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- ── Footer actions ── --}}
    <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:24px;padding-top:20px;border-top:1px solid var(--border);">
        <a href="{{ route('admin.books.index') }}" class="btn-ghost">Back to Books</a>
        <a href="{{ route('admin.books.edit', $book) }}" class="btn-primary">
            <i class="fas fa-pen" style="font-size:.78rem;"></i> Edit Book
        </a>
    </div>
</div>

{{-- ── Borrowing History Modal ── --}}
<div id="historyModal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-head">
            <h3 class="modal-title">
                Borrowing History
                <span style="font-family:'DM Sans',sans-serif;font-size:.85rem;color:var(--muted);font-weight:600;margin-left:6px;">
                    — Copy <span id="copyBarcodeLabel"></span>
                </span>
            </h3>
            <button onclick="closeHistoryModal()"
                    style="background:var(--green-pale);border:none;border-radius:8px;width:32px;height:32px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--muted);">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <table class="copies-table" id="historyTable">
                <thead>
                    <tr>
                        <th>Borrower</th>
                        <th>Borrowed Date</th>
                        <th>Returned Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="historyTableBody">
                    <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--muted);">Loading…</td></tr>
                </tbody>
            </table>
        </div>
        <div class="modal-foot">
            <button onclick="closeHistoryModal()" class="btn-ghost">Close</button>
        </div>
    </div>
</div>

{{-- ── Bulk Print Barcodes Modal ── --}}
@php
    // Better: pass $categories from the controller. This is a fallback.
    $bulkCategories = $categories ?? \App\Models\Category::orderBy('name')->get();
@endphp
<div id="bulkPrintModal" class="modal-overlay">
    <div class="modal-box" style="max-width:520px;">
        <div class="modal-head">
            <h3 class="modal-title" id="bulkModalTitle">Bulk Print Barcodes</h3>
            <button onclick="closeBulkPrintModal()"
                    style="background:var(--green-pale);border:none;border-radius:8px;width:32px;height:32px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--muted);">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="modal-body">

            {{-- ═════ MENU ═════ --}}
            <div id="bulkPanel-menu" class="bulk-panel">
                <p style="font-size:.85rem;color:var(--muted);margin-bottom:16px;">
                    Choose how you want to print barcodes:
                </p>

                <button type="button" onclick="showBulkPanel('category')" class="bulk-option">
                    <div class="bulk-icon" style="background:var(--green-pale);color:var(--green-mid);"><i class="fas fa-layer-group"></i></div>
                    <div class="bulk-text">
                        <div class="bulk-title">Print by Category</div>
                        <div class="bulk-desc">Choose one or more categories</div>
                    </div>
                </button>

                <button type="button" onclick="showBulkPanel('date')" class="bulk-option">
                    <div class="bulk-icon" style="background:#fef3c7;color:#92400e;"><i class="fas fa-calendar-alt"></i></div>
                    <div class="bulk-text">
                        <div class="bulk-title">Print by Date</div>
                        <div class="bulk-desc">Daily, weekly, monthly or yearly</div>
                    </div>
                </button>

                <button type="button" onclick="showBulkPanel('selected')" class="bulk-option">
                    <div class="bulk-icon" style="background:#f5f3ff;color:#7c3aed;"><i class="fas fa-check-square"></i></div>
                    <div class="bulk-text">
                        <div class="bulk-title">Print Selected Copies</div>
                        <div class="bulk-desc">Pick specific copies of this book</div>
                    </div>
                </button>

                <button type="button" onclick="showBulkPanel('all')" class="bulk-option">
                    <div class="bulk-icon" style="background:#eff6ff;color:#3b82f6;"><i class="fas fa-print"></i></div>
                    <div class="bulk-text">
                        <div class="bulk-title">Print All Copies</div>
                        <div class="bulk-desc">Every barcode in the library inventory</div>
                    </div>
                </button>
            </div>

            {{-- ═════ 1. PRINT BY CATEGORY ═════ --}}
            <div id="bulkPanel-category" class="bulk-panel" style="display:none;">
                <button type="button" class="bulk-back" onclick="showBulkPanel('menu')">
                    <i class="fas fa-arrow-left"></i> Back to options
                </button>
                <div class="bulk-section-label">Select Category</div>
                <p class="bulk-help">Select which category you want to print.</p>

                <div class="check-list">
                    @forelse($bulkCategories as $cat)
                        <label class="check-row">
                            <input type="checkbox" class="cat-check" value="{{ $cat->id }}" onchange="updateCategoryCount()">
                            <span>{{ $cat->name }}</span>
                        </label>
                    @empty
                        <div style="text-align:center;color:var(--muted);font-size:.85rem;padding:18px;">No categories found.</div>
                    @endforelse
                </div>

                <div id="categoryCount" class="bulk-count">0 categories selected</div>
                <button type="button" id="btnPrintCategory" class="btn-primary bulk-submit" onclick="printByCategory()" disabled>
                    <i class="fas fa-print"></i> Print Barcodes
                </button>
            </div>

            {{-- ═════ 2. PRINT BY DATE ═════ --}}
            <div id="bulkPanel-date" class="bulk-panel" style="display:none;">
                <button type="button" class="bulk-back" onclick="showBulkPanel('menu')">
                    <i class="fas fa-arrow-left"></i> Back to options
                </button>
                <div class="bulk-section-label">Select Date Filter</div>

                <div class="seg" id="periodSeg">
                    <button type="button" class="seg-btn" data-period="daily"   onclick="setPeriod('daily')">Daily</button>
                    <button type="button" class="seg-btn active" data-period="weekly"  onclick="setPeriod('weekly')">Weekly</button>
                    <button type="button" class="seg-btn" data-period="monthly" onclick="setPeriod('monthly')">Monthly</button>
                    <button type="button" class="seg-btn" data-period="yearly"  onclick="setPeriod('yearly')">Yearly</button>
                </div>

                <label class="bulk-field-label" id="dateLabel" for="bulkDate">Select date within the week</label>
                <input type="date" id="bulkDate" class="bulk-input" value="{{ date('Y-m-d') }}" onchange="updateDateRange()">

                <div class="range-preview">
                    <i class="far fa-calendar-check"></i>
                    <span id="dateRangePreview"></span>
                </div>

                <button type="button" class="btn-primary bulk-submit" onclick="printByDate()">
                    <i class="fas fa-print"></i> Print Barcodes
                </button>
                <p class="bulk-note">The system will automatically determine the corresponding day, week, month, or year.</p>
            </div>

            {{-- ═════ 3. PRINT SELECTED COPIES ═════ --}}
            <div id="bulkPanel-selected" class="bulk-panel" style="display:none;">
                <button type="button" class="bulk-back" onclick="showBulkPanel('menu')">
                    <i class="fas fa-arrow-left"></i> Back to options
                </button>
                <div class="bulk-section-label">Select Copies</div>
                <p class="bulk-help">Tick the copies of "{{ $book->title }}" you want to print.</p>

                @if($book->copies->count() > 0)
                    <div class="copy-bar">
                        <label>
                            <input type="checkbox" id="selectAllCopies" onchange="toggleAllCopies(this)"> Select All
                        </label>
                        <span id="selectedCount" class="bulk-count">0 selected</span>
                    </div>

                    <div class="copy-scroll">
                        <table class="copies-table">
                            <thead>
                                <tr>
                                    <th style="width:44px;"></th>
                                    <th>#</th>
                                    <th>Barcode</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($book->copies as $copy)
                                <tr>
                                    <td>
                                        <input type="checkbox" class="copy-check"
                                               data-image="{{ $copy->barcode_image ? asset('storage/' . $copy->barcode_image) : '' }}"
                                               data-barcode="{{ $copy->barcode }}"
                                               data-title="{{ $book->title }}"
                                               data-category="{{ $book->category->name ?? 'Uncategorized' }}"
                                               onchange="updateSelectedCount()"
                                               @if(!$copy->barcode_image) disabled title="No barcode image" @endif>
                                    </td>
                                    <td style="color:var(--muted);font-size:.78rem;">{{ $loop->iteration }}</td>
                                    <td class="mono">
                                        {{ $copy->barcode }}
                                        @if(!$copy->barcode_image)
                                            <span style="color:var(--muted);font-weight:500;font-size:.72rem;">(no image)</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <button type="button" id="btnPrintSelected" class="btn-primary bulk-submit" onclick="printSelectedCopies()" disabled>
                        <i class="fas fa-print"></i> Print Selected
                    </button>
                @else
                    <div style="text-align:center;color:var(--muted);font-size:.85rem;padding:24px;">
                        No copies available for this book.
                    </div>
                @endif
            </div>

            {{-- ═════ 4. PRINT ALL COPIES ═════ --}}
            <div id="bulkPanel-all" class="bulk-panel" style="display:none;">
                <button type="button" class="bulk-back" onclick="showBulkPanel('menu')">
                    <i class="fas fa-arrow-left"></i> Back to options
                </button>
                <div class="all-box">
                    <div class="all-icon"><i class="fas fa-print"></i></div>
                    <p>Print all available book-copy barcodes in the library inventory.</p>
                    <small>No need to select individual books or categories.</small>
                </div>
                <button type="button" class="btn-primary bulk-submit" onclick="printAllLibrary()">
                    <i class="fas fa-print"></i> Print All Barcodes
                </button>
            </div>

        </div>

        <div class="modal-foot">
            <button onclick="closeBulkPrintModal()" class="btn-ghost">Cancel</button>
        </div>
    </div>
</div>

<script>
    // ── 1. PRINT SPECIFIC BARCODE ──
    // ── 1. PRINT SPECIFIC BARCODE ──
    function printBarcode(imageUrl, barcodeText, bookTitle, categoryName) {
        if (!imageUrl) {
            alert('This copy has no barcode image to print.');
            return;
        }
        var w = window.open('', '_blank', 'width=600,height=500');
        if (!w) {
            alert('Popup blocked! Please allow popups for this site.');
            return;
        }
        w.document.write(`
            <html>
            <head>
                <title>Print Barcode – ${barcodeText}</title>
                <style>
                    body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
                    .sticker { text-align: center; border: 2px solid #0f4c2a; padding: 20px 30px; border-radius: 12px; max-width: 350px; }
                    .sticker .lib { font-size: 11px; color: #5a7265; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
                    .sticker h3 { margin: 0 0 4px; color: #0f4c2a; font-size: 14px; }
                    .sticker .cat { font-size: 10px; color: #1a7a42; font-weight: 700; background: #f0fdf4; display: inline-block; padding: 2px 8px; border-radius: 99px; margin-bottom: 12px; }
                    .sticker img { max-width: 100%; height: auto; max-height: 80px; display: block; margin: 0 auto; }
                    .sticker p { font-size: 16px; font-weight: bold; font-family: monospace; margin: 10px 0 4px; }
                    .sticker .title { font-size: 10px; color: #333; font-weight: 600; line-height: 1.3; }
                </style>
            </head>
            <body>
                <div class="sticker">
                    <div class="lib">Misamis Oriental Provincial Library</div>
                    <h3>${categoryName}</h3>
                    <img src="${imageUrl}" alt="Barcode">
                    <p>${barcodeText}</p>
                    <div class="title">${bookTitle}</div>
                </div>
                <script>window.onload = function() { setTimeout(function() { window.print(); }, 300); };<\/script>
            </body>
            </html>
        `);
        w.document.close();
    }

    // ── 2. BULK PRINT MODAL ──
    const BULK_PRINT_URL = "{{ url('/admin/books/print-barcodes') }}";

    const BULK_TITLES = {
        menu:     'Bulk Print Barcodes',
        category: 'Print by Category',
        date:     'Print by Date',
        selected: 'Print Selected Copies',
        all:      'Print All Copies'
    };

    function showBulkPanel(name) {
        document.querySelectorAll('#bulkPrintModal .bulk-panel').forEach(function(p) { p.style.display = 'none'; });
        document.getElementById('bulkPanel-' + name).style.display = 'block';
        document.getElementById('bulkModalTitle').innerText = BULK_TITLES[name] || BULK_TITLES.menu;
        if (name === 'date') updateDateRange();
    }

    function resetBulkForms() {
        // Nothing is pre-selected (the current book's category is NOT auto-selected)
        document.querySelectorAll('.cat-check, .copy-check').forEach(function(c) { c.checked = false; });
        const all = document.getElementById('selectAllCopies');
        if (all) all.checked = false;
        updateCategoryCount();
        updateSelectedCount();
        setPeriod('weekly');
        document.getElementById('bulkDate').value = "{{ date('Y-m-d') }}";
        updateDateRange();
    }

    function openBulkPrintModal() {
        resetBulkForms();
        showBulkPanel('menu');
        document.getElementById('bulkPrintModal').classList.add('open');
    }
    function closeBulkPrintModal() {
        document.getElementById('bulkPrintModal').classList.remove('open');
    }

    // ── 3. PRINT BY CATEGORY (multi-select, all categories listed) ──
    function updateCategoryCount() {
        const n = document.querySelectorAll('.cat-check:checked').length;
        document.getElementById('categoryCount').innerText = n + (n === 1 ? ' category' : ' categories') + ' selected';
        document.getElementById('btnPrintCategory').disabled = (n === 0);
    }

    function printByCategory() {
        const ids = Array.from(document.querySelectorAll('.cat-check:checked')).map(function(c) { return c.value; });
        if (ids.length === 0) {
            alert('Please select at least one category.');
            return;
        }
        const params = new URLSearchParams();
        ids.forEach(function(id) { params.append('category_ids[]', id); });
        window.open(BULK_PRINT_URL + '?' + params.toString(), '_blank');
        closeBulkPrintModal();
    }

    // ── 4. PRINT BY DATE (Daily / Weekly / Monthly / Yearly) ──
    let currentPeriod = 'weekly';
    const PERIOD_WORD = { daily: 'day', weekly: 'week', monthly: 'month', yearly: 'year' };

    function setPeriod(period) {
        currentPeriod = period;
        document.querySelectorAll('#periodSeg .seg-btn').forEach(function(b) {
            b.classList.toggle('active', b.dataset.period === period);
        });
        document.getElementById('dateLabel').innerText = 'Select date within the ' + PERIOD_WORD[period];
        updateDateRange();
    }

    function fmtDate(d) {
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    // Preview of the range the server will use (weeks run Monday – Sunday)
    function updateDateRange() {
        const val = document.getElementById('bulkDate').value;
        const out = document.getElementById('dateRangePreview');
        if (!val) { out.innerText = 'Pick a date to see the range.'; return; }

        // Parse the date manually aron malikayan ang timezone issues
        const parts = val.split('-').map(Number);
        const y = parts[0], m = parts[1] - 1, d = parts[2];
        
        // Base date (Local Time)
        const baseDate = new Date(y, m, d);
        let from, to;

        if (currentPeriod === 'daily') {
            from = new Date(y, m, d);
            to = new Date(y, m, d);
        } else if (currentPeriod === 'weekly') {
            // Kuhaon ang Day of the Week (0 = Sunday, 1 = Monday, ...)
            const dayOfWeek = baseDate.getDay();
            
            // Kalkulahon ang offset padulong Lunes
            // Kung Domingo (0), kinahanglan mobalik og 6 ka adlaw para Lunes
            // Kung Lunes (1), 0 ka adlaw
            const offsetToMonday = (dayOfWeek === 0) ? 6 : dayOfWeek - 1;

            from = new Date(y, m, d - offsetToMonday); // Lunes
            to   = new Date(y, m, d - offsetToMonday + 6); // Domingo
        } else if (currentPeriod === 'monthly') {
            from = new Date(y, m, 1);
            to   = new Date(y, m + 1, 0); // Katapusan sa bulan
        } else {
            from = new Date(y, 0, 1);
            to   = new Date(y, 11, 31);
        }

        out.innerText = (currentPeriod === 'daily')
            ? fmtDate(from)
            : fmtDate(from) + '  –  ' + fmtDate(to);
    }

    function printByDate() {
        const date = document.getElementById('bulkDate').value;
        if (!date) {
            alert('Please select a date.');
            return;
        }
        const params = new URLSearchParams({ period: currentPeriod, date: date });
        window.open(BULK_PRINT_URL + '?' + params.toString(), '_blank');
        closeBulkPrintModal();
    }

    // ── 5. PRINT SELECTED COPIES (checkboxes) ──
    function updateSelectedCount() {
        const enabled = document.querySelectorAll('.copy-check:not(:disabled)');
        const checked = document.querySelectorAll('.copy-check:checked');
        const countEl = document.getElementById('selectedCount');
        const btn     = document.getElementById('btnPrintSelected');
        const all     = document.getElementById('selectAllCopies');

        if (countEl) countEl.innerText = checked.length + ' selected';
        if (btn) btn.disabled = (checked.length === 0);
        if (all) all.checked = (enabled.length > 0 && checked.length === enabled.length);
    }

    function toggleAllCopies(master) {
        document.querySelectorAll('.copy-check:not(:disabled)').forEach(function(c) { c.checked = master.checked; });
        updateSelectedCount();
    }

    function printSelectedCopies() {
        const copies = Array.from(document.querySelectorAll('.copy-check:checked')).map(function(c) {
            const row = c.closest('tr');
            return { 
                image: c.dataset.image, 
                text: c.dataset.barcode,
                title: c.dataset.title,
                category: c.dataset.category
            };
        });
        if (copies.length === 0) {
            alert('Please select at least one copy.');
            return;
        }
        closeBulkPrintModal();
        printMultiple(copies);
    }

    // ── 6. PRINT ALL COPIES (entire library inventory) ──
    function printAllLibrary() {
        if (!confirm('This will open the barcodes of ALL copies in the library inventory. Continue?')) return;
        window.open(BULK_PRINT_URL + '?scope=all', '_blank');
        closeBulkPrintModal();
    }

    // ── 7. HELPER: PRINT MULTIPLE BARCODES ──
    function printMultiple(copies) {
        const w = window.open('', '_blank');
        if (!w) {
            alert('Popup blocked! Please allow popups for this site.');
            return;
        }
        w.document.write(`
            <html>
            <head>
                <title>Print Barcodes</title>
                <style>
                    body { font-family: sans-serif; padding: 20px; display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px; }
                    .barcode-box { text-align: center; border: 1px solid #ddd; padding: 10px; border-radius: 8px; page-break-inside: avoid; }
                    .barcode-box .lib { font-size: 9px; color: #5a7265; font-weight: 700; }
                    .barcode-box img { max-width: 100%; height: 40px; object-fit: contain; margin: 4px auto; }
                    .barcode-box p { margin: 4px 0; font-size: 12px; color: #333; font-weight: bold; font-family: monospace; }
                    .barcode-box .cat { font-size: 9px; color: #1a7a42; font-weight: 700; }
                    .barcode-box .title { font-size: 9px; color: #666; line-height: 1.2; }
                </style>
            </head>
            <body>
                ${copies.map(c => `
                    <div class="barcode-box">
                        <div class="lib">Misamis Oriental</div>
                        <img src="${c.image}" alt="Barcode">
                        <p>${c.text}</p>
                        <div class="cat">${c.category || ''}</div>
                        <div class="title">${c.title || ''}</div>
                    </div>
                `).join('')}
                <script>window.onload = function() { setTimeout(function() { window.print(); }, 500); };<\/script>
            </body>
            </html>
        `);
        w.document.close();
    }

    // ── 8. SHOW COPY HISTORY ──
    function showCopyHistory(copyId, barcode) {
        document.getElementById('copyBarcodeLabel').innerText = barcode;
        document.getElementById('historyTableBody').innerHTML =
            '<tr><td colspan="4" style="text-align:center;padding:24px;color:#5a7265;">Loading…</td></tr>';
        document.getElementById('historyModal').classList.add('open');

        fetch(`/admin/copy/${copyId}/history`)
            .then(r => {
                if (!r.ok) throw new Error(`HTTP Error ${r.status}`);
                return r.json();
            })
            .then(data => {
                const tbody = document.getElementById('historyTableBody');

                if (!data || data.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:24px;color:#5a7265;">No borrowing records found.</td></tr>';
                    return;
                }

                // Format dates (if valid)
                const formatDate = (d) => {
                    if (!d) return '—';
                    try {
                        return new Date(d).toLocaleDateString('en-US', {
                            month: 'short', day: 'numeric', year: 'numeric'
                        });
                    } catch (e) {
                        return d;
                    }
                };

                tbody.innerHTML = data.map(loan => {
                    const returned = loan.status === 'returned';
                    const pill = returned
                        ? 'background:#dcfce7;color:#0f4c2a;'
                        : 'background:#fef3c7;color:#92400e;';
                    return `<tr>
                        <td style="font-weight:600;">${loan.borrower_name ?? '—'}</td>
                        <td>${formatDate(loan.borrowed_at)}</td>
                        <td>${formatDate(loan.returned_at)}</td>
                        <td><span style="display:inline-flex;align-items:center;gap:4px;border-radius:999px;padding:3px 10px;font-size:.72rem;font-weight:700;${pill}">
                            ${returned ? '✓ Returned' : '⏳ Borrowed'}
                        </span></td>
                    </tr>`;
                }).join('');
            })
            .catch((err) => {
                console.error('History fetch error:', err);
                document.getElementById('historyTableBody').innerHTML =
                    `<tr><td colspan="4" style="text-align:center;padding:24px;color:#dc2626;">
                        <i class="fas fa-exclamation-circle" style="display:block;font-size:1.2rem;margin-bottom:6px;"></i>
                        Error loading history. <br>
                        <small style="font-size:.75rem;">${err.message}</small>
                    </td></tr>`;
            });
    }

    // ── 9. CLOSE HISTORY MODAL ──
    function closeHistoryModal() {
        document.getElementById('historyModal').classList.remove('open');
    }

    // ── 10. CLOSE MODALS ON OVERLAY CLICK ──
    document.addEventListener('DOMContentLoaded', function() {
        const bulkModal = document.getElementById('bulkPrintModal');
        if (bulkModal) {
            bulkModal.addEventListener('click', function(e) {
                if (e.target === this) closeBulkPrintModal();
            });
        }
        const historyModal = document.getElementById('historyModal');
        if (historyModal) {
            historyModal.addEventListener('click', function(e) {
                if (e.target === this) closeHistoryModal();
            });
        }
    });
</script>

@if($book->row)
<script>
(function() {
    const data = {!! json_encode($locationJson) !!};

    const EDITOR_W = 1000;
    const EDITOR_H = 650;
    const ZOOM_STEP = 0.3;
    const MAX_SCALE = 3;
    const MIN_SCALE_FACTOR = 0.5; // won't zoom out past half of the "fit" scale

    let layer, fitScale, currentScale;

    function applyZoom(newScale) {
        if (!layer) return;
        const container = document.getElementById('book-location-canvas');
        const CW = container.offsetWidth;
        const CH = container.offsetHeight;
        currentScale = newScale;
        const offsetX = (CW - EDITOR_W * currentScale) / 2;
        const offsetY = (CH - EDITOR_H * currentScale) / 2;
        layer.scale({ x: currentScale, y: currentScale });
        layer.position({ x: offsetX, y: offsetY });
        layer.batchDraw();
    }

    window.bookMapZoomIn = function() { applyZoom(Math.min(currentScale + ZOOM_STEP, MAX_SCALE)); };
    window.bookMapZoomOut = function() { applyZoom(Math.max(currentScale - ZOOM_STEP, fitScale * MIN_SCALE_FACTOR)); };
    window.bookMapZoomReset = function() { applyZoom(fitScale); };

    document.addEventListener('DOMContentLoaded', function() {
        const container = document.getElementById('book-location-canvas');
        if (!container || typeof Konva === 'undefined') return;

        const CW = container.offsetWidth;
        const CH = container.offsetHeight;

        // Fit the entire floor map into the canvas
        fitScale = Math.min(CW / EDITOR_W, CH / EDITOR_H);
        currentScale = fitScale;
        // Center the scaled map
        const offsetX = (CW - EDITOR_W * fitScale) / 2;
        const offsetY = (CH - EDITOR_H * fitScale) / 2;

        const stage = new Konva.Stage({ container: 'book-location-canvas', width: CW, height: CH });
        layer = new Konva.Layer({ scaleX: fitScale, scaleY: fitScale, x: offsetX, y: offsetY });
        stage.add(layer);

        // Background image
        if (data.bg_image) {
            const img = new Image();
            img.onload = function() {
                layer.add(new Konva.Image({ x: 0, y: 0, image: img, width: EDITOR_W, height: EDITOR_H, opacity: 0.3 }));
                layer.draw();
            };
            img.src = data.bg_image;
        }

        // Draw all shelves
        data.shelves.forEach(function(shelf) {
            const isActiveShelf = shelf.id === data.active_shelf_id;
            const W = shelf.width;
            const H = shelf.height;

            const group = new Konva.Group({
                x: shelf.x_position,
                y: shelf.y_position,
                rotation: shelf.rotation,
            });

            // Shelf background — green border if this is the book's shelf
            group.add(new Konva.Rect({
                width: W, height: H,
                fill: isActiveShelf ? '#1e3055' : '#2a3f6b',
                stroke: isActiveShelf ? '#22c55e' : '#0f2040',
                strokeWidth: isActiveShelf ? 3 : 1.5,
                cornerRadius: 4,
                opacity: isActiveShelf ? 1 : 0.55,
                shadowColor: isActiveShelf ? '#22c55e' : 'transparent',
                shadowBlur: isActiveShelf ? 12 : 0,
                shadowOpacity: 0.7,
            }));

            // Sections
            if (shelf.sections.length > 0) {
                const stripH = (H - 18) / shelf.sections.length;
                shelf.sections.forEach(function(sec, i) {
                    const isActiveSection = sec.id === data.active_section_id;
                    group.add(new Konva.Rect({
                        x: 2, y: 18 + i * stripH,
                        width: W - 4, height: Math.max(1, stripH - 1),
                        fill: isActiveSection ? (sec.rows && sec.rows.length > 0 ? '#fbbf24' : '#22c55e') : sec.color,
                        cornerRadius: 2,
                        opacity: isActiveSection ? 1 : (isActiveShelf ? 0.85 : 0.5),
                        strokeWidth: isActiveSection ? 1.5 : 0,
                        stroke: isActiveSection ? '#fff' : 'transparent',
                    }));

                    if (sec.rows && sec.rows.length > 0) {
                        const rowW = (W - 4) / sec.rows.length;
                        sec.rows.forEach(function(row, j) {
                            const isActiveRow = String(row.id) === String(data.active_row_id);
                            if (isActiveRow) {
                                group.add(new Konva.Rect({
                                    x: 2 + j * rowW, y: 18 + i * stripH,
                                    width: rowW, height: Math.max(1, stripH - 1),
                                    fill: '#22c55e',
                                    cornerRadius: 2,
                                    strokeWidth: 1.5,
                                    stroke: '#fff'
                                }));

                                const rowText = data.active_row_code ? ' (Row ' + data.active_row_code + ')' : '';
                                group.add(new Konva.Text({
                                    x: 4, y: 18 + i * stripH + 2,
                                    text: '📌 ' + sec.code + rowText,
                                    fontSize: 9, fill: '#000', fontStyle: 'bold',
                                    width: W - 8, ellipsis: true,
                                }));
                            } else {
                                // dividers
                                if (j > 0) {
                                    group.add(new Konva.Line({
                                        points: [2 + j * rowW, 18 + i * stripH, 2 + j * rowW, 18 + i * stripH + stripH - 1],
                                        stroke: 'rgba(255,255,255,0.4)',
                                        strokeWidth: 1
                                    }));
                                }
                            }
                        });
                    } else if (isActiveSection) {
                        group.add(new Konva.Text({
                            x: 4, y: 18 + i * stripH + 2,
                            text: '📌 ' + sec.code,
                            fontSize: 9, fill: '#000', fontStyle: 'bold',
                            width: W - 8, ellipsis: true,
                        }));
                    }
                });
            }

            // Shelf code label
            group.add(new Konva.Text({
                text: shelf.code,
                fontSize: isActiveShelf ? 12 : 9,
                fontStyle: 'bold',
                fill: isActiveShelf ? '#dcfce7' : '#aab',
                width: W, padding: 4, align: 'center',
            }));

            layer.add(group);
        });

        // Draw Objects
        if (data.objects) {
            data.objects.forEach(function(obj) {
                const group = new Konva.Group({
                    x: obj.x_position,
                    y: obj.y_position,
                    rotation: obj.rotation || 0,
                });

                const clr = obj.color || '#94a3b8';
                if (obj.type === 'chair') {
                    group.add(new Konva.Circle({ radius: obj.width / 2, fill: clr, stroke: '#fff', strokeWidth: 2 }));
                } else {
                    group.add(new Konva.Rect({ width: obj.width, height: obj.height, fill: clr, cornerRadius: 4, stroke: '#fff', strokeWidth: 1.5 }));
                }

                if (obj.label && obj.type !== 'chair') {
                    group.add(new Konva.Text({
                        text: obj.label,
                        fontSize: 10, fontStyle: 'bold', fill: '#fff',
                        width: obj.width, align: 'center', verticalAlign: 'middle', height: obj.height
                    }));
                }

                layer.add(group);
            });
        }

        layer.draw();
    });
})();
</script>
@endif

@endsection