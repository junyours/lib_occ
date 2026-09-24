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
    <div class="section-divider"><span>Book Copies &amp; Barcodes</span></div>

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
                            <a href="{{ asset('storage/' . $copy->barcode_image) }}"
                               download="{{ $copy->barcode }}.png"
                               class="btn-icon"
                               style="background:#eff6ff;color:#3b82f6;"
                               title="Download barcode"
                               onmouseover="this.style.background='#dbeafe'"
                               onmouseout="this.style.background='#eff6ff'">
                                <i class="fas fa-download"></i>
                            </a>
                            <button onclick="printBarcode('{{ asset('storage/' . $copy->barcode_image) }}','{{ $copy->barcode }}')"
                                    class="btn-icon"
                                    style="background:var(--green-pale);color:var(--green-mid);"
                                    title="Print barcode"
                                    onmouseover="this.style.background=getComputedStyle(document.documentElement).getPropertyValue('--green-light')"
                                    onmouseout="this.style.background=getComputedStyle(document.documentElement).getPropertyValue('--green-pale')">
                                <i class="fas fa-print"></i>
                            </button>
                            <button onclick="showCopyHistory({{ $copy->id }},'{{ $copy->barcode }}')"
                                    class="btn-icon"
                                    style="background:#f5f3ff;color:#7c3aed;"
                                    title="Borrowing history"
                                    onmouseover="this.style.background='#ede9fe'"
                                    onmouseout="this.style.background='#f5f3ff'">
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

<script>
    function printBarcode(imageUrl, barcodeText) {
        var w = window.open('', '_blank');
        w.document.write(`
            <html><head><title>Print Barcode – ${barcodeText}</title>
            <style>body{text-align:center;margin-top:60px;font-family:sans-serif;}
            img{max-width:280px;border:1px solid #ddd;padding:12px;border-radius:8px;}
            p{margin-top:14px;font-size:13px;color:#555;}</style></head>
            <body><img src="${imageUrl}" alt="Barcode"><p>${barcodeText}</p></body></html>
        `);
        w.document.close();
        w.print();
    }

    function showCopyHistory(copyId, barcode) {
        document.getElementById('copyBarcodeLabel').innerText = barcode;
        document.getElementById('historyTableBody').innerHTML =
            '<tr><td colspan="4" style="text-align:center;padding:24px;color:#5a7265;">Loading…</td></tr>';
        document.getElementById('historyModal').classList.add('open');

        fetch(`/admin/copy/${copyId}/history`)
            .then(r => r.json())
            .then(data => {
                const tbody = document.getElementById('historyTableBody');
                if (!data.length) {
                    tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:24px;color:#5a7265;">No borrowing records found.</td></tr>';
                    return;
                }
                tbody.innerHTML = data.map(loan => {
                    const returned = loan.status === 'returned';
                    const pill = returned
                        ? 'background:#dcfce7;color:#0f4c2a;'
                        : 'background:#fef3c7;color:#92400e;';
                    return `<tr>
                        <td>${loan.borrower_name}</td>
                        <td>${loan.borrowed_at}</td>
                        <td>${loan.returned_at ?? '—'}</td>
                        <td><span style="display:inline-flex;align-items:center;gap:4px;border-radius:999px;padding:3px 10px;font-size:.72rem;font-weight:700;${pill}">
                            ${returned ? 'Returned' : 'Borrowed'}
                        </span></td>
                    </tr>`;
                }).join('');
            })
            .catch(() => {
                document.getElementById('historyTableBody').innerHTML =
                    '<tr><td colspan="4" style="text-align:center;padding:24px;color:#dc2626;">Error loading history.</td></tr>';
            });
    }

    function closeHistoryModal() {
        document.getElementById('historyModal').classList.remove('open');
    }

    // Close on overlay click
    document.getElementById('historyModal').addEventListener('click', function(e) {
        if (e.target === this) closeHistoryModal();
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
        if(data.objects) {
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