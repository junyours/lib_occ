@extends('layouts.admin')

@section('content')

<style>
    :root {
        --shadow-soft: 0 1px 2px rgba(15,76,42,0.04), 0 8px 24px rgba(15,76,42,0.06);
        --shadow-lift: 0 4px 10px rgba(15,76,42,0.08), 0 16px 32px rgba(15,76,42,0.08);
    }

    .detail-card {
        background: #fff;
        border-radius: 20px;
        border: 1px solid var(--border);
        box-shadow: var(--shadow-soft);
        padding: 32px;
        max-width: 920px;
        margin: 0 auto;
    }

    .page-header-wrap {
        max-width: 920px;
        margin: 0 auto 22px auto;
    }

    .section-title {
        font-family: 'DM Sans', sans-serif;
        font-size: 0.75rem;
        font-weight: 800;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: var(--green-deep);
        padding-bottom: 12px;
        margin-bottom: 20px;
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
    .section-title .title-left { display:flex; align-items:center; gap:8px; }
    .section-title i {
        color: #fff;
        background: var(--green-mid);
        font-size: 0.72rem;
        width: 22px; height: 22px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .detail-grid {
        display: grid;
        grid-template-columns: 170px 1fr;
        gap: 14px 20px;
        margin-bottom: 32px;
    }
    .detail-row {
        display: contents;
    }
    .detail-label {
        font-size: 0.8rem;
        font-weight: 700;
        color: var(--muted);
        padding: 6px 0;
        display: flex;
        align-items: center;
    }
    .detail-value {
        font-size: 0.9rem;
        color: var(--charcoal);
        font-weight: 500;
        padding: 6px 0;
        word-break: break-word;
        display: flex;
        align-items: center;
        min-height: 1.6em;
    }
    .detail-value.mono {
        font-family: 'Courier New', monospace;
        font-size: 0.82rem;
        letter-spacing: 0.02em;
        color: var(--green-deep);
    }
    .detail-value.empty { color: #c3cbd1; font-style: italic; font-weight: 400; }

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
        transition: background .15s, border-color .15s, transform .1s;
    }
    .btn-ghost:hover { background: var(--green-pale); color: var(--green-deep); border-color: var(--green-mid); }
    .btn-ghost:active { transform: scale(0.98); }

    .btn-primary {
        background: var(--green-mid);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 9px 20px;
        font-size: 0.85rem;
        font-weight: 600;
        font-family: 'DM Sans', sans-serif;
        cursor: pointer;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: background .15s, transform .1s;
        box-shadow: 0 2px 8px rgba(15,76,42,0.18);
    }
    .btn-primary:hover { background: var(--green-deep); }
    .btn-primary:active { transform: scale(0.98); }

    .image-box {
        border: 1.5px dashed var(--border);
        border-radius: 16px;
        padding: 24px;
        text-align: center;
        background: var(--green-pale);
        color: var(--muted);
        font-size: 0.85rem;
    }
    .image-box.has-image {
        border-style: solid;
        background: #fff;
        padding: 14px;
        transition: box-shadow .2s;
        max-width: 420px;
        margin: 0 auto;
    }
    .image-box.has-image:hover { box-shadow: var(--shadow-lift); }
    .image-box img {
        width: 100%;
        height: auto;
        max-height: 320px;
        object-fit: contain;
        border-radius: 12px;
        border: 1px solid var(--border);
        display: block;
        margin: 0 auto;
        cursor: zoom-in;
        transition: opacity .15s;
    }

    .badge-status {
        display: inline-flex;
        align-items: center;
        border-radius: 99px;
        padding: 5px 13px;
        font-size: 0.74rem;
        font-weight: 700;
        letter-spacing: 0.03em;
    }
    .badge-dot {
        width: 6px; height: 6px;
        border-radius: 50%;
        margin-right: 6px;
        display: inline-block;
    }

    .borrower-chip {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        background: var(--green-pale);
        padding: 4px 12px 4px 4px;
        border-radius: 99px;
    }
    .borrower-avatar {
        width: 30px; height: 30px;
        border-radius: 50%;
        background: var(--green-mid);
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .78rem;
        font-weight: 700;
        flex-shrink: 0;
    }

    /* ✅ NEW: Guarantor chip style (blue) */
    .guarantor-chip {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        background: #eff6ff;
        padding: 4px 12px 4px 4px;
        border-radius: 99px;
    }
    .guarantor-avatar {
        width: 30px; height: 30px;
        border-radius: 50%;
        background: #2563eb;
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: .78rem;
        font-weight: 700;
        flex-shrink: 0;
    }

    .header-icon {
        width: 46px; height: 46px;
        border-radius: 13px;
        background: var(--green-pale);
        color: var(--green-deep);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    @media(max-width:640px){
        .detail-card { padding: 20px; border-radius: 16px; }
        .detail-grid { grid-template-columns: 1fr; gap: 2px 0; margin-bottom: 24px; }
        .detail-label { padding-top: 12px; padding-bottom: 0; }
        .detail-value { padding-bottom: 8px; border-bottom: 1px solid var(--border); }
        .image-box.has-image { max-width: 100%; }
    }
</style>

<!-- Page Header -->
<div class="page-header-wrap" style="display:flex;align-items:center;gap:14px;">
    <a href="{{ route('admin.damaged-books.index') }}" class="btn-ghost" style="padding:9px 14px;">
        <i class="fas fa-arrow-left" style="font-size:.78rem;"></i> Back
    </a>
    <div class="header-icon">
        <i class="fas fa-book-medical"></i>
    </div>
    <div>
        <h1 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;line-height:1.2;">
            Damaged Book Details
        </h1>
        <p style="color:var(--muted);font-size:.8rem;margin-top:3px;">
            Report #{{ $damageReport->id }}
        </p>
    </div>
</div>

<!-- Flash Messages -->
@if(session('success'))
    <div class="page-header-wrap" style="background:#dcfce7;border:1px solid #bbf7d0;color:#1a7a42;padding:12px 16px;border-radius:10px;font-size:0.875rem;font-weight:500;display:flex;align-items:center;margin-top:-6px;">
        <i class="fas fa-check-circle" style="margin-right:8px;"></i>{{ session('success') }}
    </div>
@endif

<div class="detail-card">

    {{-- ── BOOK INFORMATION ── --}}
    <div class="section-title">
        <span class="title-left"><i class="fas fa-book"></i> Book Information</span>
    </div>
    <div class="detail-grid">
        <div class="detail-label">Book Title</div>
        <div class="detail-value {{ $damageReport->book->title ?? false ? '' : 'empty' }}">
            {{ $damageReport->book->title ?? 'Not available' }}
        </div>

        <div class="detail-label">Author</div>
        <div class="detail-value {{ $damageReport->book->author ?? false ? '' : 'empty' }}">
            {{ $damageReport->book->author ?? 'Not available' }}
        </div>

        <div class="detail-label">ISBN</div>
        <div class="detail-value mono">{{ $damageReport->book->isbn ?? '—' }}</div>

        <div class="detail-label">Barcode</div>
        <div class="detail-value mono">{{ $damageReport->copy->barcode ?? '—' }}</div>

        <div class="detail-label">Category</div>
        <div class="detail-value">{{ $damageReport->book->category->name ?? '—' }}</div>

        <div class="detail-label">Call Number</div>
        <div class="detail-value mono">{{ $damageReport->book->call_number ?? '—' }}</div>
    </div>

    {{-- ── DAMAGE INFORMATION ── --}}
    <div class="section-title">
        <span class="title-left"><i class="fas fa-tools"></i> Damage Information</span>
    </div>
    <div class="detail-grid">
        <div class="detail-label">Borrower</div>
        <div class="detail-value">
            @if($damageReport->borrower_name)
                <span class="borrower-chip">
                    <span class="borrower-avatar">
                        {{ strtoupper(substr($damageReport->borrower_name, 0, 1)) }}
                    </span>
                    <span style="font-weight:600;color:var(--green-deep);">{{ $damageReport->borrower_name }}</span>
                </span>
            @else
                <span class="detail-value empty" style="padding:0;">No borrower on record</span>
            @endif
        </div>

        {{-- ✅ NEW: Guarantor Row --}}
        <div class="detail-label">Guarantor</div>
        <div class="detail-value">
            @if($damageReport->guarantor_name)
                <span class="guarantor-chip">
                    <span class="guarantor-avatar">
                        {{ strtoupper(substr($damageReport->guarantor_name, 0, 1)) }}
                    </span>
                    <span style="font-weight:600;color:#2563eb;">{{ $damageReport->guarantor_name }}</span>
                </span>
            @else
                <span class="detail-value empty" style="padding:0;">No guarantor on record</span>
            @endif
        </div>

        <div class="detail-label">Description</div>
        <div class="detail-value">{{ $damageReport->description ?? '—' }}</div>

        <div class="detail-label">Date Reported</div>
        <div class="detail-value">
            <i class="far fa-calendar" style="color:var(--muted);font-size:.8rem;margin-right:7px;"></i>
            {{ $damageReport->created_at ? $damageReport->created_at->format('F d, Y - h:i A') : '—' }}
        </div>

        <div class="detail-label">Reported By</div>
        <div class="detail-value">{{ $damageReport->reporter->name ?? '—' }}</div>

        <div class="detail-label">Status</div>
        <div class="detail-value">
            @if($damageReport->status === 'pending')
                <span class="badge-status" style="background:#fef3c7;color:#92400e;">
                    <span class="badge-dot" style="background:#d97706;"></span>Damaged
                </span>
            @elseif($damageReport->status === 'repaired')
                <span class="badge-status" style="background:#dcfce7;color:#1a7a42;">
                    <span class="badge-dot" style="background:#22c55e;"></span>Repaired
                </span>
            @else
                <span class="badge-status" style="background:#f1f5f9;color:#475569;">
                    <span class="badge-dot" style="background:#94a3b8;"></span>{{ ucfirst($damageReport->status) }}
                </span>
            @endif
        </div>
    </div>

    {{-- ── DAMAGE PHOTO ── --}}
    <div class="section-title">
        <span class="title-left"><i class="fas fa-camera"></i> Damage Photo</span>
    </div>
    <div style="margin-bottom:28px;">
        @if($damageReport->image_path)
            <div class="image-box has-image">
                <img src="{{ asset('storage/' . $damageReport->image_path) }}"
                     alt="Damage Photo"
                     onclick="window.open(this.src, '_blank')">
                <div style="margin-top:14px;">
                    <a href="{{ asset('storage/' . $damageReport->image_path) }}" target="_blank" class="btn-ghost" style="font-size:.78rem;padding:6px 14px;">
                        <i class="fas fa-external-link-alt"></i> Open in New Tab
                    </a>
                </div>
            </div>
        @else
            <div class="image-box">
                <i class="fas fa-camera-slash" style="font-size:1.8rem;opacity:.5;display:block;margin-bottom:10px;"></i>
                <div style="font-weight:600;">No damage photo uploaded.</div>
                <div style="font-size:.78rem;margin-top:4px;">Walay litrato nga gi-attach sa pag-report.</div>
            </div>
        @endif
    </div>

    {{-- ── ACTIONS ── --}}
    <div style="display:flex;justify-content:flex-end;gap:10px;padding-top:20px;border-top:1px solid var(--border);">
        <a href="{{ route('admin.damaged-books.index') }}" class="btn-ghost">Close</a>
        <button type="button" class="btn-primary" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
    </div>
</div>

@endsection