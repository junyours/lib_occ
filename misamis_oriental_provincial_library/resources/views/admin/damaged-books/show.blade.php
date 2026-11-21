@extends('layouts.admin')

@section('content')

{{-- Monospace font for codes (ISBN, barcode, call number) --}}
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

<div class="page-wrap">

    <!-- Page Header -->
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ route('admin.damaged-books.index') }}" class="btn-ghost" style="padding:9px 14px;">
            <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
        </a>
        <div style="width:46px;height:46px;border-radius:13px;background:var(--green-pale);color:var(--green-deep);display:inline-flex;align-items:center;justify-content:center;font-size:1.15rem;flex-shrink:0;">
            <i class="fas fa-book-medical"></i>
        </div>
        <div>
            {{-- ✅ Print-only: Library name --}}
            <div class="print-only">Misamis Oriental Provincial Library</div>

            <h1 style="font-family:'DM Serif Display',serif;font-size:1.6rem;color:var(--green-deep);margin:0;line-height:1.2;">
                Damaged Book Details
            </h1>
            <p style="color:var(--muted);font-size:.85rem;margin-top:3px;">
                Report #{{ $damageReport->id }}
            </p>
        </div>
    </div>

    <!-- Flash Messages -->
    @if(session('success'))
        <div style="background:#dcfce7;border:1px solid #bbf7d0;color:#1a7a42;padding:12px 16px;border-radius:10px;font-size:0.875rem;font-weight:500;display:flex;align-items:center;margin-bottom:18px;">
            <i class="fas fa-check-circle" style="margin-right:8px;"></i>{{ session('success') }}
        </div>
    @endif

    <!-- Detail Card -->
    <div class="detail-card">

        {{-- ── BOOK INFORMATION ── --}}
        <div class="section-title">
            <span><i class="fas fa-book"></i> Book Information</span>
        </div>
        <div class="detail-list">
            <div class="detail-row">
                <div class="detail-label">Book Title</div>
                <div class="detail-value title-value {{ $damageReport->book->title ?? false ? '' : 'empty' }}">
                    {{ $damageReport->book->title ?? 'Not available' }}
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Author</div>
                <div class="detail-value {{ $damageReport->book->author ?? false ? '' : 'empty' }}">
                    {{ $damageReport->book->author ?? 'Not available' }}
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">ISBN</div>
                <div class="detail-value">
                    @if($damageReport->book->isbn ?? false)
                        <span class="code">{{ $damageReport->book->isbn }}</span>
                    @else
                        <span class="muted-dash">—</span>
                    @endif
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Barcode</div>
                <div class="detail-value">
                    @if($damageReport->copy->barcode ?? false)
                        <span class="code">{{ $damageReport->copy->barcode }}</span>
                    @else
                        <span class="muted-dash">—</span>
                    @endif
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Category</div>
                <div class="detail-value">{{ $damageReport->book->category->name ?? '—' }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Call Number</div>
                <div class="detail-value">
                    @if($damageReport->book->call_number ?? false)
                        <span class="code">{{ $damageReport->book->call_number }}</span>
                    @else
                        <span class="muted-dash">—</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ── DAMAGE INFORMATION ── --}}
        <div class="section-title">
            <span><i class="fas fa-tools"></i> Damage Information</span>
        </div>
        <div class="detail-list">
            <div class="detail-row">
                <div class="detail-label">Borrower</div>
                <div class="detail-value">
                    @if($damageReport->borrower_name)
                        <span class="chip chip-green">
                            <span class="chip-avatar" style="background:var(--green-mid);">{{ strtoupper(substr($damageReport->borrower_name, 0, 1)) }}</span>
                            <span style="font-weight:600;color:var(--green-deep);">{{ $damageReport->borrower_name }}</span>
                        </span>
                    @else
                        <span class="empty-text">No borrower on record</span>
                    @endif
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Guarantor</div>
                <div class="detail-value">
                    @if($damageReport->guarantor_name)
                        <span class="chip chip-blue">
                            <span class="chip-avatar" style="background:#2563eb;">{{ strtoupper(substr($damageReport->guarantor_name, 0, 1)) }}</span>
                            <span style="font-weight:600;color:#1d4ed8;">{{ $damageReport->guarantor_name }}</span>
                        </span>
                    @else
                        <span class="empty-text">No guarantor on record</span>
                    @endif
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Description</div>
                <div class="detail-value">{{ $damageReport->description ?? '—' }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Date Reported</div>
                <div class="detail-value">
                    <i class="far fa-calendar" style="color:var(--green-mid);font-size:.82rem;margin-right:8px;"></i>
                    {{ $damageReport->created_at ? $damageReport->created_at->format('F d, Y - h:i A') : '—' }}
                </div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Reported By</div>
                <div class="detail-value">{{ $damageReport->reporter->name ?? '—' }}</div>
            </div>

            <div class="detail-row">
                <div class="detail-label">Status</div>
                <div class="detail-value">
                    @if($damageReport->status === 'pending')
                        <span class="pill pill-active">Damaged</span>
                    @elseif($damageReport->status === 'repaired')
                        <span class="pill pill-returned">Repaired</span>
                    @else
                        <span class="pill" style="background:#f1f5f9;color:#475569;">{{ ucfirst($damageReport->status) }}</span>
                    @endif
                </div>
            </div>
        </div>

                {{-- ── DAMAGE PHOTOS ── --}}
        <div class="section-title">
            <span><i class="fas fa-camera"></i> Damage Photos</span>
        </div>
        <div class="photo-section" style="margin-bottom:28px;">
            @if($damageReport->image_path)
                @php
                    // I-split ang string ngadto sa array gamit ang comma
                    $images = explode(',', $damageReport->image_path);
                @endphp

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px;">
                    @foreach($images as $image)
                        <div class="photo-box" style="border:1px solid var(--border);background:#fff;padding:12px;border-radius:16px;box-shadow:0 2px 8px rgba(15,76,42,0.05);">
                            <img src="{{ asset('storage/' . $image) }}"
                                 alt="Damage Photo"
                                 class="damage-photo"
                                 onclick="window.open(this.src, '_blank')"
                                 style="width:100%;height:180px;object-fit:cover;border-radius:12px;border:1px solid var(--border);display:block;margin:0 auto;cursor:zoom-in;">
                            <div class="photo-actions" style="margin-top:12px;text-align:center;">
                                <a href="{{ asset('storage/' . $image) }}" target="_blank" class="btn-ghost" style="font-size:.78rem;padding:6px 14px;">
                                    <i class="fas fa-external-link-alt"></i> Open
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="border:1.5px dashed var(--border);border-radius:16px;padding:24px;text-align:center;background:var(--green-pale);color:var(--muted);font-size:.85rem;">
                    <i class="fas fa-camera-slash" style="font-size:1.8rem;opacity:.5;display:block;margin-bottom:10px;"></i>
                    <div style="font-weight:600;">No damage photo uploaded.</div>
                    <div style="font-size:.78rem;margin-top:4px;">Walay litrato nga gi-attach sa pag-report.</div>
                </div>
            @endif
        </div>

        {{-- ── ACTIONS ── --}}
        <div class="detail-actions">
            <a href="{{ route('admin.damaged-books.index') }}" class="btn-ghost">Close</a>
            <button type="button" class="btn-primary" onclick="window.print()">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>
    </div>
</div>

<style>
    /* ── Print-only helper (hidden on screen) ── */
    .print-only {
        display: none;
    }

    /* ── Layout: centered, comfortable width ── */
    .page-wrap {
        max-width: 960px;
        margin: 0 auto;
    }
    .detail-card {
        padding: 32px 36px;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 20px;
        box-shadow: 0 1px 2px rgba(15,76,42,0.04), 0 8px 24px rgba(15,76,42,0.06);
    }

    /* ── Section titles ── */
    .section-title {
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--green-deep);
        padding-bottom: 12px;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        position: relative;
    }
    .section-title::after {
        content: '';
        position: absolute;
        left: 0; right: 0; bottom: 0;
        height: 2px;
        background: linear-gradient(to right, var(--green-pale) 0%, var(--border) 100%);
    }
    .section-title i {
        color: #fff;
        background: var(--green-mid);
        font-size: 0.72rem;
        width: 22px; height: 22px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-right: 8px;
    }
    .section-title span {
        display: flex;
        align-items: center;
    }

    /* ── Rows (label + value) with soft dividers ── */
    .detail-list {
        margin-bottom: 30px;
    }
    .detail-row {
        display: grid;
        grid-template-columns: 180px 1fr;
        gap: 20px;
        align-items: center;
        padding: 13px 4px;
        border-bottom: 1px solid #eef3ef;
        transition: background .15s;
    }
    .detail-row:last-child { border-bottom: none; }
    .detail-row:hover { background: #fafcfa; }

    .detail-label {
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: var(--muted);
    }
    .detail-value {
        font-size: 0.95rem;
        line-height: 1.5;
        color: var(--charcoal);
        font-weight: 500;
        word-break: break-word;
        display: flex;
        align-items: center;
        min-height: 1.6em;
    }
    .detail-value.title-value {
        font-size: 1.02rem;
        font-weight: 700;
        color: var(--green-deep);
    }
    .detail-value.empty,
    .empty-text {
        color: #b4bec6;
        font-style: italic;
        font-weight: 400;
        font-size: 0.9rem;
    }
    .muted-dash { color: #b4bec6; }

    /* ── Codes: ISBN, barcode, call number ── */
    .code {
        font-family: 'DM Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 0.86rem;
        font-weight: 500;
        letter-spacing: 0.02em;
        color: var(--green-deep);
        background: var(--green-pale);
        border: 1px solid #d5eadc;
        padding: 4px 11px;
        border-radius: 8px;
        display: inline-block;
        line-height: 1.4;
    }

    /* ── Person chips ── */
    .chip {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 4px 14px 4px 4px;
        border-radius: 99px;
        font-size: 0.9rem;
    }
    .chip-green { background: var(--green-pale); }
    .chip-blue  { background: #eff6ff; }
    .chip-avatar {
        width: 30px; height: 30px;
        border-radius: 50%;
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .78rem;
        font-weight: 700;
        flex-shrink: 0;
    }

    /* ── Actions ── */
    .detail-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding-top: 20px;
        border-top: 1px solid var(--border);
    }

    /* ── Buttons (green theme) ── */
    .page-wrap .btn-ghost,
    .page-wrap .btn-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 20px;
        border-radius: 10px;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.85rem;
        font-weight: 600;
        line-height: 1;
        text-decoration: none;
        cursor: pointer;
        white-space: nowrap;
        transition: background .15s, border-color .15s, box-shadow .15s, transform .1s;
    }
    .page-wrap .btn-ghost:active,
    .page-wrap .btn-primary:active { transform: translateY(0) scale(0.98); }
    .page-wrap .btn-ghost:focus-visible,
    .page-wrap .btn-primary:focus-visible {
        outline: 3px solid rgba(34,160,90,0.35);
        outline-offset: 2px;
    }

    .page-wrap .btn-ghost {
        background: var(--green-pale);
        color: var(--green-deep);
        border: 1px solid #cfe6d7;
    }
    .page-wrap .btn-ghost:hover {
        background: #d5eadc;
        border-color: var(--green-mid);
        color: var(--green-deep);
        transform: translateY(-1px);
    }

    .page-wrap .btn-primary {
        background: linear-gradient(135deg, var(--green-mid), var(--green-deep));
        color: #fff;
        border: 1px solid var(--green-deep);
        box-shadow: 0 2px 8px rgba(15,76,42,0.22);
    }
    .page-wrap .btn-primary:hover {
        background: linear-gradient(135deg, var(--green-deep), var(--green-deep));
        box-shadow: 0 6px 16px rgba(15,76,42,0.28);
        transform: translateY(-1px);
    }

    /* ── Mobile ── */
    @media(max-width:640px){
        .detail-card { padding: 20px; }
        .detail-row {
            grid-template-columns: 1fr;
            gap: 4px;
            padding: 12px 0;
        }
        .detail-row:hover { background: transparent; }
    }

    /* ── PRINT — COMPACT ── */
    @media print {
        /* Page setup */
        @page {
            margin: 8mm 10mm;
            size: A4 portrait;
        }

        /* ── Show print-only elements ── */
        .print-only {
            display: block !important;
            font-family: 'DM Serif Display', serif !important;
            font-size: 11pt !important;
            font-weight: 400 !important;
            color: #0f4c2a !important;
            text-align: center !important;
            margin-bottom: 2pt !important;
        }

        /* Hide non-printable elements */
        .detail-actions,
        .page-wrap .btn-ghost,
        .page-wrap .btn-primary,
        .page-wrap .flex > a.btn-ghost,
        .photo-actions {
            display: none !important;
        }

        /* Reset backgrounds and shadows */
        .detail-row:hover { background: transparent !important; }
        .detail-card {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            max-width: 100% !important;
            background: #fff !important;
        }
        .page-wrap {
            max-width: 100% !important;
            margin: 0 !important;
        }

        /* ── HEADER — compact ── */
        .page-wrap .flex {
            display: block !important;
            text-align: center !important;
            margin-bottom: 8pt !important;
            padding-bottom: 4pt !important;
            border-bottom: 1.5px solid #0f4c2a !important;
            page-break-after: avoid;
        }
        .page-wrap .flex > div:first-of-type {
            display: none !important; /* Hide icon box */
        }
        .page-wrap h1 {
            font-size: 14pt !important;
            color: #0f4c2a !important;
            margin: 0 0 2pt 0 !important;
        }
        .page-wrap h1 + p {
            font-size: 8pt !important;
            color: #5a7265 !important;
            margin: 0 !important;
        }

        /* ── SECTION TITLES — compact ── */
        .section-title {
            page-break-after: avoid;
            margin-top: 6pt !important;
            margin-bottom: 3pt !important;
            font-size: 8pt !important;
            padding-bottom: 3pt !important;
            border-bottom: 1px solid #c6e8d4 !important;
        }
        .section-title::after { display: none !important; }
        .section-title i {
            width: 14px !important;
            height: 14px !important;
            font-size: 7pt !important;
            background: #0f4c2a !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ── ROWS — compact ── */
        .detail-list { margin-bottom: 4pt !important; }
        .detail-row {
            page-break-inside: avoid;
            padding: 2pt 2pt !important;
            border-bottom: 1px solid #eef3ef !important;
            grid-template-columns: 110px 1fr !important;
            gap: 6pt !important;
        }
        .detail-label { font-size: 7.5pt !important; }
        .detail-value {
            font-size: 8.5pt !important;
            min-height: auto !important;
        }
        .detail-value.title-value { font-size: 9.5pt !important; }

        /* ── CODES — compact ── */
        .code {
            font-size: 7.5pt !important;
            padding: 1pt 5pt !important;
            border: 1px solid #c6e8d4 !important;
            background: #f0fdf4 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ── CHIPS — compact ── */
        .chip {
            font-size: 8pt !important;
            padding: 1pt 6pt 1pt 1pt !important;
            border: 1px solid #c6e8d4 !important;
        }
        .chip-green { background: #f0fdf4 !important; }
        .chip-blue  { background: #eff6ff !important; }
        .chip-avatar {
            width: 14px !important;
            height: 14px !important;
            font-size: 6pt !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ── PILLS — compact ── */
        .pill {
            font-size: 7.5pt !important;
            padding: 1pt 6pt !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* ── PHOTO — gamay kaayo para ma-fit ── */
        .photo-section {
            margin-bottom: 0 !important;
            page-break-before: avoid !important;
            page-break-inside: avoid !important;
        }
        .photo-box {
            padding: 6pt !important;
            max-width: 260px !important;
            margin: 0 auto !important;
        }
        .damage-photo {
            max-width: 100% !important;
            max-height: 90pt !important;
            border-radius: 6pt !important;
        }

        /* ── FORCE COLORS ── */
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>

@endsection