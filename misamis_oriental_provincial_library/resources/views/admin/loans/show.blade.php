@extends('layouts.admin')

@section('content')
<style>
    /* Scoped to this page; reuses the same tokens (--green-deep, --border,
       --muted, --charcoal, --green-pale, --green-light, --green-mid) the
       rest of the admin panel already defines, so this page matches
       instead of looking like a different app. */
    .detail-card {
        background: #fff;
        border-radius: 18px;
        border: 1px solid var(--border);
        box-shadow: 0 1px 6px rgba(15,76,42,0.05);
        padding: 22px 24px;
        margin-bottom: 18px;
    }
    .detail-card h3 {
        font-size: 0.95rem;
        font-weight: 700;
        color: var(--green-deep);
        border-bottom: 1px solid var(--border);
        padding-bottom: 10px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .info-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px 24px;
    }
    @media (max-width: 640px) {
        .info-grid { grid-template-columns: 1fr; }
    }
    .info-field label {
        display: block;
        font-size: 0.68rem;
        font-weight: 800;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--muted);
        margin-bottom: 4px;
    }
    .info-field .val {
        font-size: 0.9rem;
        color: var(--charcoal);
        font-weight: 500;
    }
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        font-size: 0.85rem;
        font-weight: 600;
        color: var(--muted);
        text-decoration: none;
        transition: color .15s;
    }
    .back-link:hover { color: var(--green-deep); }

    .pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        border-radius: 99px;
        padding: 3px 10px;
        font-size: 0.74rem;
        font-weight: 700;
        white-space: nowrap;
        border: 1px solid transparent;
    }
    .pill::before {
        content: '';
        width: 5px; height: 5px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .pill-returned { background: #dcfce7; color: #1a7a42; border-color: #bbf7d0; }
    .pill-returned::before { background: #1a7a42; }
    .pill-overdue  { background: #fee2e2; color: #ef4444; border-color: #fecaca; }
    .pill-overdue::before  { background: #ef4444; }
    .pill-active   { background: #fef3c7; color: #92400e; border-color: #fde68a; }
    .pill-active::before   { background: #f59e0b; }
    .pill-in       { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .pill-in::before       { background: #3b82f6; }
    .pill-out      { background: #f5f3ff; color: #5b21b6; border-color: #ddd6fe; }
    .pill-out::before      { background: #8b5cf6; }

    .btn-primary {
        background: var(--green-mid);
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 10px 22px;
        font-size: 0.85rem;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background .15s, box-shadow .15s;
    }
    .btn-primary:hover {
        background: var(--green-deep);
        box-shadow: 0 4px 12px rgba(15,76,42,0.18);
    }
</style>

<div class="px-6 py-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="{{ route('admin.loans.index') }}" class="back-link">
            <i class="fas fa-arrow-left"></i> Back
        </a>
        <h2 style="font-family:'DM Serif Display',serif;font-size:1.5rem;color:var(--green-deep);margin:0;">
            Loan Details
        </h2>
    </div>

    <div class="detail-card">
        <h3><i class="fas fa-book" style="color:var(--green-mid);font-size:.85rem;"></i> Book Information</h3>
        <div class="info-grid">
            <div class="info-field">
                <label>Title</label>
                <div class="val">{{ $loan->book->title ?? 'N/A' }}</div>
            </div>
            <div class="info-field">
                <label>Author</label>
                <div class="val">{{ $loan->book->author ?? 'N/A' }}</div>
            </div>
            <div class="info-field">
                <label>Copy Barcode</label>
                <div class="val">
                    <span style="font-family:monospace;font-size:0.82rem;background:var(--green-pale);border:1px solid var(--border);border-radius:6px;padding:2px 8px;">
                        {{ $loan->copy->barcode ?? '—' }}
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="detail-card">
        <h3><i class="fas fa-file-invoice" style="color:var(--green-mid);font-size:.85rem;"></i> Transaction Information</h3>
        <div class="info-grid">
            <div class="info-field">
                <label>Borrowed Date</label>
                <div class="val">{{ $loan->borrowed_at ? $loan->borrowed_at->format('F d, Y H:i') : '—' }}</div>
            </div>
            <div class="info-field">
                <label>Due Date</label>
                <div class="val">
                    @if($loan->due_date)
                        {{ $loan->due_date->format('F d, Y H:i') }}
                    @elseif(($loan->type ?? '') === 'borrowed_in')
                        <span style="color:var(--muted);">— (library use, no due date)</span>
                    @else
                        <span style="color:var(--muted);">—</span>
                    @endif
                </div>
            </div>
            <div class="info-field">
                <label>Returned Date</label>
                <div class="val">{{ $loan->returned_at ? $loan->returned_at->format('F d, Y H:i') : '—' }}</div>
            </div>
            <div class="info-field">
                <label>Transaction Type</label>
                <div class="val">
                    @if(($loan->type ?? '') === 'borrowed_in')
                        <span class="pill pill-in">In‑Library</span>
                    @elseif(($loan->type ?? '') === 'borrowed_out')
                        <span class="pill pill-out">Take Home</span>
                    @else
                        <span style="color:var(--muted);">—</span>
                    @endif
                </div>
            </div>
            <div class="info-field">
                <label>Status</label>
                <div class="val">
                    @php
                        $status = 'active';
                        if ($loan->returned_at) {
                            $status = 'returned';
                        } elseif (($loan->type ?? '') === 'borrowed_in') {
                            $status = 'active';
                        } elseif ($loan->due_date && $loan->due_date->isPast()) {
                            $status = 'overdue';
                        }
                    @endphp
                    @if($status === 'returned')
                        <span class="pill pill-returned">Returned</span>
                    @elseif($status === 'overdue')
                        <span class="pill pill-overdue">Overdue</span>
                    @else
                        <span class="pill pill-active">Active</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if(!$loan->returned_at && ($loan->type ?? '') !== 'borrowed_in')
    <div class="mt-2 flex justify-end">
        <form action="{{ route('admin.loans.return', $loan) }}" method="POST">
            @csrf
            @method('PUT')
            <button type="submit" class="btn-primary">
                <i class="fas fa-check"></i> Mark as Returned
            </button>
        </form>
    </div>
    @endif
</div>
@endsection