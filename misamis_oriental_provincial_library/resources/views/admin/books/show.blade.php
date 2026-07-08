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
    <a href="{{ route('admin.books.index') }}" class="btn-ghost" style="padding:9px 14px;">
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
            <div class="info-row">
                <span class="info-label">Location</span>
                <span class="info-val">{{ $book->location ?? '—' }}</span>
            </div>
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

@endsection